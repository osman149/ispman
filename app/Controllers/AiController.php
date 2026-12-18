<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Session};
use App\Services\{AiService, AuditService, PdfService, SettingsService};

final class AiController extends Controller
{
    /** AI Intelligence dashboard. */
    public function index(): void
    {
        $snapshot = AiService::businessSnapshot(true);
        $forecast = AiService::forecastRevenue(3, 12);
        $churnAll = AiService::churnPrediction(400);
        $anomalies = AiService::networkAnomalies();

        $churnCounts = ['high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($churnAll as $r) {
            $churnCounts[$r['risk']]++;
        }
        $anomalyCounts = ['high' => 0, 'medium' => 0, 'low' => 0, 'total' => count($anomalies)];
        foreach ($anomalies as $a) {
            $anomalyCounts[$a['severity']]++;
        }

        $this->view('ai/index', [
            'title'          => __('ai.title'),
            'snapshot'       => $snapshot,
            'forecast'       => $forecast,
            'churnCounts'    => $churnCounts,
            'churnTop'       => array_slice($churnAll, 0, 5),
            'anomalies'      => array_slice($anomalies, 0, 5),
            'anomalyCounts'  => $anomalyCounts,
            'cfg'            => AiService::config(),
        ], 'layouts/main');
    }

    // ─────────────────────────── Management Assistant ───────────────────────────

    public function assistant(): void
    {
        $u = Auth::user();
        $conversations = Database::all(
            'SELECT id, title, updated_at, created_at FROM ai_conversations WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 30',
            [$u['id']]
        );

        $cid = (int) $this->request->query('c', 0);
        $conversation = null;
        $messages = [];
        if ($cid > 0) {
            $conversation = Database::one('SELECT * FROM ai_conversations WHERE id = ? AND user_id = ?', [$cid, $u['id']]);
            if ($conversation) {
                foreach (Database::all('SELECT * FROM ai_messages WHERE conversation_id = ? ORDER BY id ASC', [$cid]) as $m) {
                    $m['meta_arr'] = $m['meta'] ? json_decode((string) $m['meta'], true) : null;
                    $messages[] = $m;
                }
            }
        }

        $this->view('ai/assistant', [
            'title'         => __('ai.assistant'),
            'conversations' => $conversations,
            'conversation'  => $conversation,
            'messages'      => $messages,
            'cfg'           => AiService::config(),
            'suggestions'   => [
                __('ai.q.revenue_today'),
                __('ai.q.outstanding'),
                __('ai.q.customers'),
                __('ai.q.forecast'),
                __('ai.q.churn'),
                __('ai.q.anomalies'),
                __('ai.q.summary'),
            ],
        ], 'layouts/main');
    }

    public function assistantAsk(): void
    {
        $in = $this->request->post();
        $question = trim((string) ($in['question'] ?? ''));
        $cid = (int) ($in['conversation_id'] ?? 0);
        $ajax = $this->request->isAjax();

        if ($question === '' || mb_strlen($question) > 1000) {
            if ($ajax) {
                $this->json(['ok' => false, 'error' => __('ai.question_invalid')], 422);
            }
            Session::flash('danger', __('ai.question_invalid'));
            $this->redirect('/ai/assistant' . ($cid > 0 ? '?c=' . $cid : ''));
        }

        $u = Auth::user();
        $conversation = null;
        if ($cid > 0) {
            $conversation = Database::one('SELECT * FROM ai_conversations WHERE id = ? AND user_id = ?', [$cid, $u['id']]);
        }
        if (!$conversation) {
            $cid = Database::insert('ai_conversations', [
                'user_id' => (int) $u['id'],
                'title'   => mb_substr($question, 0, 120),
            ]);
        }

        Database::insert('ai_messages', [
            'conversation_id' => $cid,
            'role'            => 'user',
            'content'         => $question,
        ]);

        $res = AiService::ask($question);
        $meta = [
            'intent' => $res['intent'] ?? 'unknown',
            'link'   => $res['link'] ?? null,
            'table'  => $res['table'] ?? null,
            'source' => $res['source'] ?? 'local',
        ];

        Database::insert('ai_messages', [
            'conversation_id' => $cid,
            'role'            => 'assistant',
            'content'         => $res['answer'],
            'meta'            => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'source'          => $res['source'] ?? 'local',
        ]);
        Database::execute('UPDATE ai_conversations SET updated_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $cid]);
        AuditService::log('ai.assistant.ask', 'ai_conversation', $cid, null, ['intent' => $meta['intent'], 'source' => $meta['source']]);

        if ($ajax) {
            $this->json([
                'ok'              => true,
                'conversation_id' => $cid,
                'answer'          => $res['answer'],
                'meta'            => $meta,
            ]);
        }
        $this->redirect('/ai/assistant?c=' . $cid);
    }

    public function assistantDelete(string $id): void
    {
        $u = Auth::user();
        $cid = (int) $id;
        $conversation = Database::one('SELECT id FROM ai_conversations WHERE id = ? AND user_id = ?', [$cid, $u['id']]);
        if ($conversation) {
            Database::execute('DELETE FROM ai_conversations WHERE id = ?', [$cid]);
            AuditService::log('ai.assistant.delete', 'ai_conversation', $cid);
            Session::flash('success', __('ai.conversation_deleted'));
        }
        $this->redirect('/ai/assistant');
    }

    // ─────────────────────────── Forecasting ───────────────────────────

    public function forecast(): void
    {
        $fc = AiService::forecastRevenue(3, 12);
        $labels = array_merge($fc['history_labels'], $fc['forecast_labels']);
        $n = count($fc['history_values']);
        $actual = array_merge($fc['history_values'], array_fill(0, count($fc['forecast_labels']), null));
        $projected = array_fill(0, max(0, $n - 1), null);
        $projected[] = $fc['history_values'][$n - 1] ?? 0;
        foreach ($fc['forecast_values'] as $v) {
            $projected[] = $v;
        }

        $this->view('ai/forecast', [
            'title'         => __('ai.forecast'),
            'fc'            => $fc,
            'chartLabels'   => $labels,
            'chartActual'   => $actual,
            'chartProjected'=> $projected,
        ], 'layouts/main');
    }

    // ─────────────────────────── Churn prediction ───────────────────────────

    public function churn(): void
    {
        $risk = trim((string) $this->request->query('risk', ''));
        if (!in_array($risk, ['high', 'medium', 'low'], true)) {
            $risk = '';
        }
        $all = AiService::churnPrediction(400);

        $counts = ['high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($all as $r) {
            $counts[$r['risk']]++;
        }
        $rows = $risk !== '' ? array_values(array_filter($all, fn($r) => $r['risk'] === $risk)) : $all;
        $rows = array_slice($rows, 0, 100);

        $this->view('ai/churn', [
            'title'  => __('ai.churn'),
            'rows'   => $rows,
            'counts' => $counts,
            'risk'   => $risk,
            'total'  => count($all),
        ], 'layouts/main');
    }

    // ─────────────────────────── Network anomalies ───────────────────────────

    public function anomalies(): void
    {
        $list = AiService::networkAnomalies();
        $counts = ['high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($list as $a) {
            $counts[$a['severity']]++;
        }
        $this->view('ai/anomalies', [
            'title'  => __('ai.anomalies'),
            'rows'   => $list,
            'counts' => $counts,
        ], 'layouts/main');
    }

    // ─────────────────────────── Automated reports ───────────────────────────

    public function reports(): void
    {
        $data = AiService::executiveReport();
        if ((string) $this->request->query('export', '') === 'pdf') {
            $this->streamReportPdf($data);
        }
        $this->view('ai/reports', [
            'title' => __('ai.reports'),
            'r'     => $data,
        ], 'layouts/main');
    }

    public function reportPdf(): void
    {
        $this->streamReportPdf(AiService::executiveReport());
    }

    private function streamReportPdf(array $data): never
    {
        $pdf = PdfService::render('ai/pdf_report', ['r' => $data]);
        PdfService::stream($pdf, 'bol-ai-report-' . date('Ymd-His') . '.pdf');
    }

    // ─────────────────────────── Settings ───────────────────────────

    public function settings(): void
    {
        $this->view('ai/settings', [
            'title'         => __('ai.settings'),
            'cfg'           => AiService::config(),
            'providers'     => AiService::PROVIDERS,
            'defaultModels' => AiService::DEFAULT_MODELS,
        ], 'layouts/main');
    }

    public function saveSettings(): void
    {
        $in = $this->request->post();
        $data = [
            'provider'    => trim((string) ($in['provider'] ?? 'openai')),
            'model'       => trim((string) ($in['model'] ?? '')),
            'api_key'     => trim((string) ($in['api_key'] ?? '')),
            'temperature' => trim((string) ($in['temperature'] ?? '0.3')),
            'max_tokens'  => trim((string) ($in['max_tokens'] ?? '800')),
            'base_url'    => trim((string) ($in['base_url'] ?? '')),
        ];

        $this->validate([
            'provider'    => ['required', 'in:openai,claude,gemini'],
            'model'       => ['nullable', 'max:100'],
            'api_key'     => ['nullable', 'max:300'],
            'temperature' => ['required', 'numeric', 'between:0,1'],
            'max_tokens'  => ['required', 'integer', 'between:128,4096'],
            'base_url'    => ['nullable', 'max:255', static function ($v) {
                return filter_var((string) $v, FILTER_VALIDATE_URL) ? null : __('ai.invalid_base_url');
            }],
        ], $data, '/ai/settings');

        $enabled = !empty($in['enabled']) ? '1' : '0';
        $clearKey = !empty($in['clear_key']);
        $old = AiService::config();
        $oldAudit = [
            'enabled'     => $old['enabled'] ? '1' : '0',
            'provider'    => $old['provider'],
            'model'       => $old['model'],
            'temperature' => $old['temperature'],
            'max_tokens'  => $old['max_tokens'],
            'base_url'    => $old['base_url'],
            'api_key_set' => $old['api_key'] !== '',
        ];
        $newAudit = [
            'enabled'     => $enabled,
            'provider'    => $data['provider'],
            'model'       => $data['model'],
            'temperature' => (float) $data['temperature'],
            'max_tokens'  => (int) $data['max_tokens'],
            'base_url'    => $data['base_url'],
            'api_key_set' => $clearKey ? false : ($data['api_key'] !== '' || $old['api_key'] !== ''),
        ];

        Database::transaction(function () use ($data, $enabled, $clearKey, $oldAudit, $newAudit) {
            SettingsService::set('ai.enabled', $enabled);
            SettingsService::set('ai.provider', $data['provider']);
            SettingsService::set('ai.model', $data['model']);
            SettingsService::set('ai.temperature', (string) round((float) $data['temperature'], 2));
            SettingsService::set('ai.max_tokens', (string) (int) $data['max_tokens']);
            SettingsService::set('ai.base_url', $data['base_url']);
            if ($clearKey) {
                SettingsService::set('ai.api_key', null);
            } elseif ($data['api_key'] !== '') {
                SettingsService::set('ai.api_key', $data['api_key'], true);
            }
            AuditService::log('ai.settings.update', 'settings', null, $oldAudit, $newAudit);
        });

        Session::flash('success', __('ai.settings_saved'));
        $this->redirect('/ai/settings');
    }

    public function test(): void
    {
        $res = AiService::testConnection();
        if ($this->request->isAjax()) {
            $this->json($res);
        }
        Session::flash($res['ok'] ? 'success' : 'danger', $res['message']);
        $this->redirect('/ai/settings');
    }
}
