<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Crypto, Database, Request, Response};
use App\Services\{AgentAuth, ApiException, Logger, NetworkJobService, NetworkSyncService, RouterHealthService};

/** Machine API for the BOL Network Agent (stateless, bearer-token, JSON, no CSRF/session). */
final class AgentApiController
{
    private array $agent;

    public function __construct(private Request $request) {}

    private function guard(callable $fn): never
    {
        try {
            $this->agent = AgentAuth::authenticate($this->request);
            Response::json($fn() + ['ok' => true, 'server_time' => date('c')]);
        } catch (ApiException $e) {
            Response::json(['ok' => false, 'error' => $e->getMessage()], $e->status);
        } catch (\DomainException $e) {
            Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function ping(): void { $this->guard(fn() => ['agent' => $this->agent['name']]); }

    /** Agent asks for work. Returns leased jobs (with fresh specs) and the routers assigned to it. */
    public function poll(): void
    {
        $this->guard(function () {
            $in = $this->request->post();
            $max = max(1, min(10, (int) ($in['max_jobs'] ?? 5)));
            $jobs = NetworkJobService::lease($this->agent, array_map('intval', (array) ($in['routers'] ?? [])), $max);
            $routers = Database::all('SELECT id, name, lan_host AS host, api_port AS port, api_ssl AS `ssl`, ros_version AS version, credential_mode, is_active, supports_pppoe, supports_hotspot, api_username, api_password_enc FROM routers WHERE agent_id = ?', [$this->agent['id']]);
            foreach ($routers as &$r) { // credentials leave the server only for routers explicitly set to "stored encrypted"
                if ($r['credential_mode'] === 'stored_encrypted' && $r['api_password_enc']) { $r['credentials'] = ['username' => $r['api_username'], 'password' => Crypto::decrypt($r['api_password_enc'])]; }
                unset($r['api_username'], $r['api_password_enc']);
            }
            unset($r);
            return ['jobs' => $jobs, 'routers' => $routers, 'poll_after' => $jobs ? 1 : 5];
        });
    }

    public function result(int $id): void
    {
        $this->guard(function () use ($id) {
            $in = $this->request->post();
            $r = NetworkJobService::complete($this->agent, $id, (string) ($in['lease_token'] ?? ''), !empty($in['success']), (array) ($in['result'] ?? []), isset($in['error']) ? (string) $in['error'] : null, !empty($in['permanent']));
            // A change made while the job was running is picked up right away (no waiting for cron).
            if (empty($r['idempotent'])) { NetworkSyncService::reconcile(false, 50); }
            return $r;
        });
    }

    /** Health and session snapshots. */
    public function health(): void
    {
        $this->guard(fn() => RouterHealthService::ingest($this->agent, $this->request->post()));
    }
}
