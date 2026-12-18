<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    private const REFRESH_SECONDS = 300;

    public static function attempt(string $username, string $password, string $ip): array
    {
        $max = (int) Config::get('login.max_attempts', 5);
        $win = (int) Config::get('login.window_minutes', 15);
        $recent = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at > (NOW() - INTERVAL ? MINUTE) AND (username = ? OR ip = ?)',
            [$win, $username, $ip]
        );
        if ($recent >= $max) {
            return ['ok' => false, 'error' => __('auth.locked', ['m' => $win])];
        }
        $user = Database::one('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = ? OR u.email = ? LIMIT 1', [$username, $username]);
        // Always run password_verify to keep timing similar for unknown users.
        $hash = $user['password_hash'] ?? '$2y$10$DLDyE2bZ5SG/CAd9zAKIMO89s5s7Edvvf.tJrIcHxEIhUbKpZHZp2';
        $ok = password_verify($password, $hash) && $user && (int) $user['is_active'] === 1;

        Database::insert('login_attempts', ['username' => mb_substr($username, 0, 60), 'ip' => $ip, 'success' => $ok ? 1 : 0]);
        if (!$ok) {
            return ['ok' => false, 'error' => __('auth.invalid')];
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }
        Database::update('users', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => $ip], 'id = ?', [$user['id']]);
        Database::execute('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 7 DAY)');
        Session::regenerate();
        self::load((int) $user['id']);
        Session::set('locale', $user['locale']);
        return ['ok' => true, 'user' => $user];
    }

    private static function load(int $id): bool
    {
        $u = Database::one('SELECT u.id, u.name, u.username, u.email, u.locale, u.is_active, u.reseller_id, u.role_id, r.slug AS role_slug, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]);
        if (!$u || !(int) $u['is_active']) {
            return false;
        }
        $u['permissions'] = array_column(Database::all('SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?', [$u['role_id']]), 'slug');
        if ($u['role_slug'] === 'super_admin') {
            $u['permissions'][] = '*';
        }
        Session::set('auth_user', $u);
        Session::set('auth_loaded', time());
        return true;
    }

    public static function user(): ?array
    {
        $u = Session::get('auth_user');
        if (!$u) {
            return null;
        }
        if (time() - (int) Session::get('auth_loaded', 0) > self::REFRESH_SECONDS && !self::load((int) $u['id'])) {
            self::logout();
            return null;
        }
        return Session::get('auth_user');
    }

    public static function check(): bool { return self::user() !== null; }
    public static function id(): ?int { return self::user()['id'] ?? null; }

    public static function can(string $permission): bool
    {
        $p = self::user()['permissions'] ?? [];
        return in_array('*', $p, true) || in_array($permission, $p, true);
    }

    public static function logout(): void
    {
        Session::forget('auth_user');
        Session::destroy();
    }
}
