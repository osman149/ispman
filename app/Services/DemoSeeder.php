<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Crypto, Database};

/**
 * Optional sample data. Every row is flagged (customers.is_demo = 1, DEMO- prefixes) so it can be purged.
 * Demo routers use RFC 5737 documentation addresses and are never contacted.
 */
final class DemoSeeder
{
    public static function run(int $customers = 40): void
    {
        Database::transaction(function () use ($customers) {
            $areas = [];
            foreach (['Agrabad', 'GEC Circle', 'Halishahar', 'Nasirabad', 'Panchlaish'] as $a) {
                Database::query('INSERT IGNORE INTO areas (name, district) VALUES (?, ?)', [$a, 'Chattogram']);
            }
            $areaIds = array_column(Database::all('SELECT id FROM areas WHERE district = ?', ['Chattogram']), 'id');

            $pkgs = [['DEMO-5M', 'Home 5 Mbps', 5120, 5120, '500.00'], ['DEMO-10M', 'Home 10 Mbps', 10240, 10240, '800.00'], ['DEMO-20M', 'Home 20 Mbps', 20480, 20480, '1200.00'], ['DEMO-50M', 'Business 50 Mbps', 51200, 51200, '3000.00']];
            $pkgIds = [];
            foreach ($pkgs as [$code, $name, $dl, $ul, $price]) {
                Database::query('INSERT IGNORE INTO packages (code, name, auth_type, download_kbps, upload_kbps, price, mikrotik_profile) VALUES (?, ?, \'pppoe\', ?, ?, ?, ?)', [$code, $name, $dl, $ul, $price, strtolower($code)]);
                $pkgIds[] = (int) Database::value('SELECT id FROM packages WHERE code = ?', [$code]);
            }
            $routerIds = [];
            foreach (['DEMO-RTR-1' => '192.0.2.1', 'DEMO-RTR-2' => '192.0.2.2'] as $n => $ip) {
                Database::query("INSERT IGNORE INTO routers (name, lan_host, location) VALUES (?, ?, 'Demo (never contacted)')", [$n, $ip]);
                $routerIds[] = (int) Database::value('SELECT id FROM routers WHERE name = ?', [$n]);
            }
            $first = ['Rahim', 'Karim', 'Jamal', 'Sumon', 'Faruk', 'Nasir', 'Tanvir', 'Imran', 'Shakil', 'Habib', 'Ayesha', 'Fatema', 'Nusrat', 'Rumana', 'Sadia', 'Mitu', 'Shirin', 'Tania', 'Rina', 'Sharmin'];
            $last = ['Uddin', 'Hossain', 'Chowdhury', 'Ahmed', 'Islam', 'Akter', 'Begum', 'Khan', 'Sarker', 'Rahman'];
            mt_srand(20240601);
            for ($i = 0; $i < $customers; $i++) {
                $name = $first[mt_rand(0, 19)] . ' ' . $last[mt_rand(0, 9)];
                $phone = '01' . mt_rand(3, 9) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
                if (Database::value('SELECT COUNT(*) FROM customers WHERE phone = ?', [$phone])) { continue; }
                $mode = ['calendar', 'fixed_monthly', 'anniversary'][$i % 3];
                $reg = date('Y-m-d', strtotime('-' . mt_rand(1, 400) . ' days'));
                $status = ['active', 'active', 'active', 'active', 'suspended', 'pending_install'][mt_rand(0, 5)];
                $cid = Database::insert('customers', [
                    'customer_code' => NumberSequence::next('customer'), 'full_name' => $name, 'phone' => $phone,
                    'address' => 'House ' . mt_rand(1, 90) . ', Road ' . mt_rand(1, 20) . ', Chattogram', 'area_id' => $areaIds[array_rand($areaIds)],
                    'status' => $status, 'billing_mode' => $mode, 'billing_day' => $mode === 'fixed_monthly' ? mt_rand(1, 28) : null,
                    'anniversary_date' => $mode === 'anniversary' ? $reg : null, 'registered_at' => $reg, 'is_demo' => 1,
                ]);
                Database::insert('customer_wallets', ['customer_id' => $cid]);
                $user = 'demo' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
                Database::insert('connections', [
                    'customer_id' => $cid, 'package_id' => $pkgIds[array_rand($pkgIds)], 'router_id' => $routerIds[$i % 2], 'auth_type' => 'pppoe',
                    'username' => $user, 'password_enc' => Crypto::encrypt(bin2hex(random_bytes(5))),
                    'status' => $status === 'active' ? 'active' : ($status === 'suspended' ? 'suspended' : 'pending'),
                    'provision_state' => 'not_required', 'activated_at' => $status === 'pending_install' ? null : $reg . ' 10:00:00',
                ]);
            }
        });
    }

    public static function purge(): array
    {
        $blocked = (int) Database::value('SELECT COUNT(*) FROM customers c WHERE c.is_demo = 1 AND (EXISTS (SELECT 1 FROM invoices i WHERE i.customer_id = c.id) OR EXISTS (SELECT 1 FROM payments p WHERE p.customer_id = c.id))');
        if ($blocked > 0) {
            throw new \DomainException("$blocked demo customers already have financial records and cannot be purged.");
        }
        return Database::transaction(function () {
            $ids = "(SELECT id FROM customers WHERE is_demo = 1)";
            Database::execute("DELETE FROM installations WHERE customer_id IN $ids");
            Database::execute("DELETE FROM tickets WHERE customer_id IN $ids");
            $c = Database::execute("DELETE FROM connections WHERE customer_id IN $ids");
            Database::execute("DELETE FROM customer_wallets WHERE customer_id IN $ids");
            $n = Database::execute('DELETE FROM customers WHERE is_demo = 1');
            Database::execute("DELETE FROM routers WHERE name LIKE 'DEMO-%' AND id NOT IN (SELECT router_id FROM connections)");
            Database::execute("DELETE FROM packages WHERE code LIKE 'DEMO-%' AND id NOT IN (SELECT package_id FROM connections)");
            return ['customers' => $n, 'connections' => $c];
        });
    }
}
