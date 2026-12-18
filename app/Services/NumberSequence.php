<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Gap-free, race-safe document numbering (row lock inside the caller's transaction). */
final class NumberSequence
{
    public static function next(string $key, string $period = ''): string
    {
        return (string) Database::transaction(function () use ($key, $period) {
            $row = Database::one('SELECT * FROM number_sequences WHERE seq_key = ? AND period_key = ? FOR UPDATE', [$key, $period]);
            if (!$row) {
                $tpl = Database::one("SELECT prefix, padding FROM number_sequences WHERE seq_key = ? AND period_key = '' ", [$key]) ?? ['prefix' => strtoupper($key) . '-', 'padding' => 6];
                Database::query('INSERT IGNORE INTO number_sequences (seq_key, period_key, prefix, padding, next_value) VALUES (?, ?, ?, ?, 1)', [$key, $period, $tpl['prefix'], $tpl['padding']]);
                $row = Database::one('SELECT * FROM number_sequences WHERE seq_key = ? AND period_key = ? FOR UPDATE', [$key, $period]);
            }
            $n = (int) $row['next_value'];
            Database::execute('UPDATE number_sequences SET next_value = next_value + 1 WHERE seq_key = ? AND period_key = ?', [$key, $period]);
            return $row['prefix'] . ($period !== '' ? $period . '-' : '') . str_pad((string) $n, (int) $row['padding'], '0', STR_PAD_LEFT);
        });
    }
}
