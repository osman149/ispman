<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Reference data required by every installation (no customers, invoices or payments). */
final class Seeder
{
    public const PERMISSIONS = [
        'dashboard'  => ['dashboard.view'],
        'customers'  => ['customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.export'],
        'packages'   => ['packages.view', 'packages.manage'],
        'network'    => ['routers.view', 'routers.manage', 'agents.manage', 'network.view', 'network.operate'],
        'billing'    => ['invoices.view', 'invoices.create', 'invoices.void', 'billing.run'],
        'payments'   => ['payments.view', 'payments.collect', 'payments.reverse', 'refunds.request', 'refunds.approve', 'adjustments.create'],
        'accounting' => ['accounting.view', 'accounting.post', 'expenses.manage', 'periods.close'],
        'resellers'  => ['resellers.view', 'resellers.manage'],
        'usage'      => ['usage.view', 'usage.manage'],
        'tickets'    => ['tickets.view', 'tickets.manage'],
        'inventory'  => ['inventory.view', 'inventory.manage'],
        'employees'  => ['employees.view', 'employees.manage'],
        'reports'    => ['reports.view', 'reports.export'],
        'importexport' => ['importexport.import', 'importexport.export'],
        'ai'         => ['ai.view', 'ai.manage', 'ai.automation', 'ai.approvals', 'ai.usage'],
            'integrations' => ['integrations.manage'],
        'users'      => ['users.view', 'users.manage', 'roles.manage'],
        'system'     => ['settings.manage', 'audit.view', 'backup.manage', 'areas.manage'],
    ];

    private const ROLES = [
        'super_admin' => ['Super Administrator', '*'],
        'admin'       => ['Administrator', '*-roles.manage'],
        'accountant'  => ['Accountant', ['dashboard.view', 'customers.view', 'customers.export', 'customers.create', 'packages.view', 'invoices.view', 'invoices.create', 'invoices.void', 'billing.run', 'payments.view', 'payments.collect', 'payments.reverse', 'refunds.request', 'refunds.approve', 'adjustments.create', 'accounting.view', 'accounting.post', 'expenses.manage', 'periods.close', 'resellers.view', 'usage.view', 'reports.view', 'reports.export', 'importexport.import', 'importexport.export', 'ai.view']],
        'support'     => ['Support Agent', ['dashboard.view', 'customers.view', 'customers.create', 'customers.edit', 'packages.view', 'invoices.view', 'payments.view', 'network.view', 'tickets.view', 'tickets.manage', 'employees.view', 'usage.view']],
        'technician'  => ['Technician', ['dashboard.view', 'customers.view', 'routers.view', 'network.view', 'network.operate', 'tickets.view', 'tickets.manage', 'inventory.view', 'employees.view', 'employees.manage', 'usage.view']],
        'reseller'    => ['Reseller', ['dashboard.view', 'customers.view', 'customers.create', 'customers.edit', 'packages.view', 'invoices.view', 'payments.view', 'payments.collect', 'tickets.view', 'tickets.manage', 'usage.view']],
    ];

    private const ACCOUNTS = [
        ['1000', 'Cash in Hand', 'asset'], ['1010', 'Bank Accounts', 'asset'], ['1020', 'Mobile Wallets (bKash/Nagad/Rocket)', 'asset'],
        ['1100', 'Accounts Receivable', 'asset'], ['1200', 'Inventory', 'asset'], ['1300', 'Reseller Receivable', 'asset'],
        ['2000', 'Customer Advance Balances', 'liability'], ['2100', 'Reseller Wallet Liability', 'liability'], ['2200', 'Refunds Payable', 'liability'], ['2300', 'Accounts Payable', 'liability'],
        ['3000', "Owner's Equity", 'equity'], ['3100', 'Retained Earnings', 'equity'],
        ['4000', 'Subscription Revenue', 'income'], ['4010', 'Installation Revenue', 'income'], ['4020', 'Late Fee & Other Income', 'income'], ['4900', 'Credit Notes & Discounts (contra)', 'income'],
        ['5000', 'Upstream Bandwidth Cost', 'expense'], ['5010', 'Salaries & Wages', 'expense'], ['5020', 'Office Rent', 'expense'], ['5030', 'Utilities', 'expense'],
        ['5040', 'Equipment & Maintenance', 'expense'], ['5050', 'Reseller Commission', 'expense'], ['5900', 'Bad Debt Written Off', 'expense'],
    ];

    private const SEQUENCES = [
        ['customer', 'BOL-', 6], ['invoice', 'INV-', 6], ['receipt', 'RCT-', 6], ['journal', 'JE-', 6], ['credit_note', 'CN-', 6], ['debit_note', 'DN-', 6],
        ['refund', 'RF-', 6], ['ticket', 'TKT-', 6], ['expense', 'EXP-', 6], ['reseller', 'RSL-', 4],
    ];

    private const SETTINGS = [
        'company.name' => 'Baizid Online (BOL)', 'company.phone' => '', 'company.email' => '', 'company.address' => '', 'company.tagline' => 'Reliable internet for Chattogram',
        'billing.default_mode' => 'calendar', 'billing.default_grace_days' => '5', 'billing.due_days' => '7', 'billing.tax_percent' => '0.00',
        'network.auto_ops_enabled' => '0', 'security.session_timeout_minutes' => '120',
        'usage.auto_suspend' => '1', 'usage.alert_threshold_percent' => '50,75,90,100',
    ];

    public static function run(): void
    {
        Database::transaction(function () {
            $permIds = [];
            foreach (self::PERMISSIONS as $module => $slugs) {
                foreach ($slugs as $slug) {
                    Database::query('INSERT IGNORE INTO permissions (slug, module) VALUES (?, ?)', [$slug, $module]);
                    $permIds[$slug] = (int) Database::value('SELECT id FROM permissions WHERE slug = ?', [$slug]);
                }
            }
            foreach (self::ROLES as $slug => [$name, $perms]) {
                Database::query('INSERT IGNORE INTO roles (slug, name, is_system) VALUES (?, ?, 1)', [$slug, $name]);
                $rid = (int) Database::value('SELECT id FROM roles WHERE slug = ?', [$slug]);
                $list = is_array($perms) ? $perms
                    : (str_starts_with($perms, '*-') ? array_values(array_diff(array_keys($permIds), [substr($perms, 2)])) : array_keys($permIds));
                foreach ($list as $p) {
                    Database::query('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)', [$rid, $permIds[$p]]);
                }
            }
            foreach (self::ACCOUNTS as [$code, $name, $type]) {
                Database::query('INSERT IGNORE INTO accounts (code, name, account_type, is_system) VALUES (?, ?, ?, 1)', [$code, $name, $type]);
            }
            foreach (self::SEQUENCES as [$key, $prefix, $pad]) {
                Database::query("INSERT IGNORE INTO number_sequences (seq_key, period_key, prefix, padding, next_value) VALUES (?, '', ?, ?, 1)", [$key, $prefix, $pad]);
            }
            foreach (self::SETTINGS as $k => $v) {
                Database::query('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)', [$k, $v]);
            }
            $year = (int) date('Y');
            Database::query('INSERT IGNORE INTO fiscal_periods (name, start_date, end_date) VALUES (?, ?, ?)', ["FY $year", "$year-01-01", "$year-12-31"]);
            self::templates();
        });
    }

    private static function templates(): void
    {
        $t = [
            ['invoice_issued', 'en', 'Dear :name, your BOL invoice :invoice of :amount is due on :due. Thank you.'],
            ['invoice_issued', 'bn', 'প্রিয় :name, আপনার BOL ইনভয়েস :invoice (:amount) পরিশোধের শেষ তারিখ :due। ধন্যবাদ।'],
            ['payment_received', 'en', 'Dear :name, we received :amount (receipt :receipt). Thank you for staying with BOL.'],
            ['payment_received', 'bn', 'প্রিয় :name, আমরা :amount পেয়েছি (রশিদ :receipt)। BOL-এর সাথে থাকার জন্য ধন্যবাদ।'],
            ['suspension_warning', 'en', 'Dear :name, your BOL connection will be suspended on :date unless :amount is paid.'],
            ['suspension_warning', 'bn', 'প্রিয় :name, :amount পরিশোধ না করলে :date তারিখে আপনার BOL সংযোগ বন্ধ হয়ে যাবে।'],
            ['suspended', 'en', 'Dear :name, your BOL connection is suspended due to unpaid dues of :amount.'],
            ['suspended', 'bn', 'প্রিয় :name, বকেয়া :amount থাকায় আপনার BOL সংযোগ বন্ধ করা হয়েছে।'],
            ['reactivated', 'en', 'Dear :name, your BOL connection has been reactivated. Enjoy your internet.'],
            ['reactivated', 'bn', 'প্রিয় :name, আপনার BOL সংযোগ আবার চালু করা হয়েছে।'],
        ];
        foreach ($t as [$key, $loc, $body]) {
            Database::query("INSERT IGNORE INTO notification_templates (template_key, channel, locale, body) VALUES (?, 'sms', ?, ?)", [$key, $loc, $body]);
        }
    }
}
