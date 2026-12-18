<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database, Request};

/** Append-only audit trail. Each row is chained to the previous row's SHA-256 so tampering is detectable. */
final class AuditService
{
    private const ZERO = '0000000000000000000000000000000000000000000000000000000000000000';

    public static function log(string $action, ?string $entityType = null, string|int|null $entityId = null, ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        $userId ??= Auth::id();
        $oldJson = $old === null ? null : json_encode(self::scrub($old), JSON_UNESCAPED_UNICODE);
        $newJson = $new === null ? null : json_encode(self::scrub($new), JSON_UNESCAPED_UNICODE);
        $req = PHP_SAPI === 'cli' ? null : new Request();
        $ts = (new \DateTimeImmutable())->format('Y-m-d H:i:s.u');

        Database::transaction(function () use ($action, $entityType, $entityId, $oldJson, $newJson, $userId, $req, $ts) {
            $prev = Database::value('SELECT row_hash FROM audit_logs ORDER BY id DESC LIMIT 1 FOR UPDATE') ?? self::ZERO;
            $hash = self::hash($prev, $ts, $userId, $action, $entityType, $entityId, $oldJson, $newJson);
            Database::insert('audit_logs', [
                'user_id' => $userId, 'action' => $action, 'entity_type' => $entityType, 'entity_id' => $entityId === null ? null : (string) $entityId,
                'old_values' => $oldJson, 'new_values' => $newJson, 'ip' => $req?->ip(), 'user_agent' => $req?->userAgent(),
                'prev_hash' => $prev, 'row_hash' => $hash, 'created_at' => $ts,
            ]);
        });
    }

    /** Returns the id of the first row whose hash chain is broken, or null if the chain is intact. */
    public static function verifyChain(int $limit = 50000): ?int
    {
        $prev = self::ZERO;
        $rows = Database::all('SELECT * FROM audit_logs ORDER BY id ASC LIMIT ' . (int) $limit);
        foreach ($rows as $r) {
            $expected = self::hash($prev, $r['created_at'], $r['user_id'], $r['action'], $r['entity_type'], $r['entity_id'], $r['old_values'], $r['new_values']);
            if ($r['prev_hash'] !== $prev || $r['row_hash'] !== $expected) {
                return (int) $r['id'];
            }
            $prev = $r['row_hash'];
        }
        return null;
    }

    private static function hash(string $prev, string $ts, mixed $uid, string $action, mixed $type, mixed $id, ?string $old, ?string $new): string
    {
        return hash('sha256', implode('|', [$prev, $ts, (string) $uid, $action, (string) $type, (string) $id, (string) $old, (string) $new]));
    }

    private static function scrub(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = self::scrub($v);
            } elseif (preg_match('/pass|secret|token|_enc$|key/i', (string) $k)) {
                $data[$k] = '***';
            }
        }
        return $data;
    }
}
