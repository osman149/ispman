<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Rules: 'required','nullable','string','email','numeric','integer','min:n','max:n',
 * 'between:a,b','in:a,b','date','phone_bd','username','unique:table,col[,exceptId]','exists:table,col','confirmed',
 * or a closure fn($value,$all): ?string returning an error message.
 */
final class Validator
{
    public static function run(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $list) {
            $list = is_string($list) ? explode('|', $list) : $list;
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $empty = $value === null || $value === '';
            $nullable = in_array('nullable', $list, true);
            foreach ($list as $rule) {
                if ($rule === 'nullable') { continue; }
                if (is_string($rule) && str_starts_with($rule, 'required_if:')) {
                    [$f, $val] = explode(',', substr($rule, 12), 2);
                    if ($empty && (string) ($data[$f] ?? '') === $val) { $errors[$field] = __('validation.required'); break; }
                    continue;
                }
                if ($empty) {
                    if ($rule === 'required') { $errors[$field] = __('validation.required'); break; }
                    continue; // optional and empty: skip other rules
                }
                $numericField = in_array('numeric', $list, true) || in_array('integer', $list, true);
                $err = $rule instanceof \Closure ? $rule($value, $data) : self::check((string) $rule, $field, $value, $data, $numericField);
                if ($err) { $errors[$field] = $err; break; }
            }
        }
        return $errors;
    }

    private static function check(string $rule, string $field, mixed $v, array $data, bool $numericField): ?string
    {
        [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
        $args = $arg === null ? [] : explode(',', $arg);
        $isNum = is_numeric($v);
        switch ($name) {
            case 'required': case 'string': return null;
            case 'email': return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : __('validation.email');
            case 'numeric': return $isNum ? null : __('validation.numeric');
            case 'integer': return filter_var($v, FILTER_VALIDATE_INT) !== false ? null : __('validation.integer');
            case 'min': return ($numericField && $isNum ? (float) $v < (float) $args[0] : mb_strlen((string) $v) < (int) $args[0]) ? __('validation.min', ['n' => $args[0]]) : null;
            case 'max': return ($numericField && $isNum ? (float) $v > (float) $args[0] : mb_strlen((string) $v) > (int) $args[0]) ? __('validation.max', ['n' => $args[0]]) : null;
            case 'between': return ($isNum && (float) $v >= (float) $args[0] && (float) $v <= (float) $args[1]) ? null : __('validation.between', ['a' => $args[0], 'b' => $args[1]]);
            case 'in': return in_array((string) $v, $args, true) ? null : __('validation.in');
            case 'date': $d = \DateTime::createFromFormat('Y-m-d', (string) $v); return ($d && $d->format('Y-m-d') === $v) ? null : __('validation.date');
            case 'phone_bd': return preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s\-]/', '', (string) $v)) ? null : __('validation.phone_bd');
            case 'username': return preg_match('/^[A-Za-z0-9._\-@]{3,60}$/', (string) $v) ? null : __('validation.username');
            case 'confirmed': return ($data[$field . '_confirmation'] ?? null) === $v ? null : __('validation.confirmed');
            case 'unique':
                [$table, $col, $except] = array_pad($args, 3, null);
                self::ident($table); self::ident($col);
                $sql = "SELECT COUNT(*) FROM `$table` WHERE `$col` = ?" . ($except ? ' AND id <> ?' : '');
                return (int) Database::value($sql, $except ? [$v, (int) $except] : [$v]) > 0 ? __('validation.unique') : null;
            case 'exists':
                self::ident($args[0]); self::ident($args[1]);
                return (int) Database::value("SELECT COUNT(*) FROM `{$args[0]}` WHERE `{$args[1]}` = ?", [$v]) > 0 ? null : __('validation.exists');
        }
        throw new \InvalidArgumentException("Unknown validation rule: $rule");
    }

    private static function ident(string $s): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $s)) {
            throw new \InvalidArgumentException('Bad identifier in validation rule');
        }
    }
}
