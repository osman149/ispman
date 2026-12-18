<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session, Validator};
use App\Services\{AuditService, BackupService, ConfigValidator, SettingsService};

final class SettingsController extends Controller
{
    private const FIELDS = ['company.name', 'company.tagline', 'company.phone', 'company.email', 'company.address', 'billing.default_mode', 'billing.default_grace_days', 'billing.due_days', 'billing.tax_percent'];

    public function index(): void
    {
        $this->view('settings/index', [
            'title' => __('nav.settings'), 'values' => SettingsService::all(),
            'testedRouters' => (int) Database::value('SELECT COUNT(*) FROM routers WHERE integration_tested_at IS NOT NULL'),
        ]);
    }

    public function update(): void
    {
        $in = $this->request->post();
        $flat = [];
        foreach (self::FIELDS as $k) { $flat[str_replace('.', '_', $k)] = trim((string) ($in[str_replace('.', '_', $k)] ?? '')); }
        $this->validate([
            'company_name' => ['required', 'max:150'], 'company_tagline' => ['nullable', 'max:190'], 'company_phone' => ['nullable', 'max:30'],
            'company_email' => ['nullable', 'email'], 'company_address' => ['nullable', 'max:300'],
            'billing_default_mode' => ['required', 'in:fixed_monthly,calendar,anniversary'], 'billing_default_grace_days' => ['required', 'integer', 'between:0,60'],
            'billing_due_days' => ['required', 'integer', 'between:1,60'], 'billing_tax_percent' => ['required', 'numeric', 'between:0,100'],
        ], $flat, '/settings');

        $autoOps = !empty($in['network_auto_ops_enabled']) ? '1' : '0';
        if ($autoOps === '1' && !Database::value('SELECT COUNT(*) FROM routers WHERE integration_tested_at IS NOT NULL')) {
            Session::flash('danger', __('settings.autoops_blocked'));
            $this->redirect('/settings');
        }
        $old = SettingsService::all();
        Database::transaction(function () use ($flat, $autoOps, $old) {
            foreach (self::FIELDS as $k) { SettingsService::set($k, $flat[str_replace('.', '_', $k)]); }
            SettingsService::set('network.auto_ops_enabled', $autoOps);
            AuditService::log('settings.update', 'settings', null, array_intersect_key($old, array_flip([...self::FIELDS, 'network.auto_ops_enabled'])), $flat + ['network.auto_ops_enabled' => $autoOps]);
        });
        Session::flash('success', __('settings.saved'));
        $this->redirect('/settings');
    }

    public function system(): void
    {
        $this->view('settings/system', ['title' => __('settings.system'), 'checks' => ConfigValidator::runtime(), 'version' => \App\Core\Config::get('version'), 'php' => PHP_VERSION, 'migrations' => (new \App\Services\Migrator(Database::pdo(), BASE_PATH . '/database/migrations'))->status()]);
    }

    /** Applies pending SQL migrations (upgrade path on hosts without shell access). Takes a backup first. */
    public function migrate(): void
    {
        try {
            $pending = array_filter((new \App\Services\Migrator(Database::pdo(), BASE_PATH . '/database/migrations'))->status(), fn($m) => !$m['applied']);
            if (!$pending) { Session::flash('info', __('settings.nothing_pending')); $this->redirect('/settings/system'); }
            BackupService::create('manual', \App\Core\Auth::id());
            $applied = (new \App\Services\Migrator(Database::pdo(), BASE_PATH . '/database/migrations'))->run();
            AuditService::log('system.migrate', 'system', null, null, ['applied' => $applied]);
            Session::flash('success', __('settings.migrated', ['n' => count($applied)]));
        } catch (\Throwable $e) {
            \App\Services\Logger::error('Migration failed: ' . $e->getMessage());
            Session::flash('danger', __('settings.migrate_failed') . ' ' . $e->getMessage());
        }
        $this->redirect('/settings/system');
    }

    public function backups(): void
    {
        $this->view('settings/backups', ['title' => __('settings.backups'), 'backups' => BackupService::list()]);
    }

    public function backupCreate(): void
    {
        try {
            $b = BackupService::create('manual', \App\Core\Auth::id());
            Session::flash('success', __('settings.backup_done', ['f' => $b['file_name']]));
        } catch (\Throwable $e) {
            \App\Services\Logger::error('Backup failed: ' . $e->getMessage());
            Session::flash('danger', __('settings.backup_failed'));
        }
        $this->redirect('/settings/backups');
    }

    public function backupDownload(string $name): void
    {
        $path = BackupService::path($name) ?? Response::abort(404);
        AuditService::log('backup.download', 'backup', $name);
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}
