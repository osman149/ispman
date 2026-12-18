<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Session};
use App\Services\{AuditService, IntegrationService, SettingsService};

final class IntegrationController extends Controller
{
    public function index(): void
    {
        $this->view('integrations/index', [
            'title' => __('integrations.title'),
            'sms' => IntegrationService::smsConfig(),
            'email' => IntegrationService::emailConfig(),
            'whatsapp' => IntegrationService::whatsappConfig(),
            'queue' => IntegrationService::queueStats(),
            'logs' => IntegrationService::recentLogs(25),
            'smsProviders' => ['generic' => __('integrations.sms_generic'), 'bulksmsbd' => 'BulkSMSBD', 'infobip' => 'Infobip-compatible'],
            'waProviders' => ['meta' => __('integrations.wa_meta'), 'generic' => __('integrations.wa_generic')],
        ]);
    }

    public function save(): void
    {
        $in = $this->request->post();
        $section = (string) ($in['section'] ?? '');

        if ($section === 'sms') {
            $data = $this->validate([
                'sms_provider' => ['required', 'in:generic,bulksmsbd,infobip'],
                'sms_gateway_url' => ['nullable', 'max:500'],
                'sms_http_method' => ['required', 'in:GET,POST'],
                'sms_sender_id' => ['nullable', 'max:80'],
                'sms_param_to' => ['nullable', 'max:60'],
                'sms_param_message' => ['nullable', 'max:60'],
                'sms_param_sender' => ['nullable', 'max:60'],
                'sms_extra_params' => ['nullable', 'max:1000'],
                'sms_timeout' => ['required', 'integer', 'between:5,60'],
                'sms_locale' => ['required', 'in:en,bn'],
            ], [
                'sms_provider' => trim((string) ($in['sms_provider'] ?? 'generic')),
                'sms_gateway_url' => trim((string) ($in['sms_gateway_url'] ?? '')),
                'sms_http_method' => strtoupper(trim((string) ($in['sms_http_method'] ?? 'GET'))),
                'sms_sender_id' => trim((string) ($in['sms_sender_id'] ?? '')),
                'sms_param_to' => trim((string) ($in['sms_param_to'] ?? 'to')),
                'sms_param_message' => trim((string) ($in['sms_param_message'] ?? 'message')),
                'sms_param_sender' => trim((string) ($in['sms_param_sender'] ?? 'sender')),
                'sms_extra_params' => trim((string) ($in['sms_extra_params'] ?? '')),
                'sms_timeout' => trim((string) ($in['sms_timeout'] ?? '20')),
                'sms_locale' => trim((string) ($in['sms_locale'] ?? 'en')),
            ], '/integrations');

            $url = $data['sms_gateway_url'];
            if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
                Session::flashInput($in, ['sms_gateway_url' => __('integrations.invalid_url')]);
                Session::flash('danger', __('errors.fix_form'));
                $this->redirect('/integrations');
            }

            $old = SettingsService::all();
            Database::transaction(function () use ($in, $data, $old) {
                SettingsService::set('notify.queue_sms', !empty($in['notify_queue_sms']) ? '1' : '0');
                SettingsService::set('notify.sms_provider', $data['sms_provider']);
                SettingsService::set('notify.sms_gateway_url', $data['sms_gateway_url']);
                SettingsService::set('notify.sms_http_method', $data['sms_http_method']);
                SettingsService::set('notify.sms_sender_id', $data['sms_sender_id']);
                SettingsService::set('notify.sms_param_to', $data['sms_param_to'] ?: 'to');
                SettingsService::set('notify.sms_param_message', $data['sms_param_message'] ?: 'message');
                SettingsService::set('notify.sms_param_sender', $data['sms_param_sender'] ?: 'sender');
                SettingsService::set('notify.sms_extra_params', $data['sms_extra_params']);
                SettingsService::set('notify.sms_timeout', $data['sms_timeout']);
                SettingsService::set('notify.sms_locale', $data['sms_locale']);
                $apiKey = trim((string) ($in['sms_api_key'] ?? ''));
                if ($apiKey !== '') {
                    SettingsService::set('sms.api_key', $apiKey, true);
                } elseif (!empty($in['clear_sms_api_key'])) {
                    SettingsService::set('sms.api_key', null);
                }
                AuditService::log('integrations.sms.save', 'settings', null, self::pick($old, 'notify.queue_sms,notify.sms_provider,notify.sms_gateway_url,notify.sms_http_method,notify.sms_sender_id,notify.sms_locale'), [
                    'provider' => $data['sms_provider'],
                    'enabled' => !empty($in['notify_queue_sms']) ? '1' : '0',
                    'gateway_url' => $data['sms_gateway_url'],
                ]);
            });
            Session::flash('success', __('integrations.saved'));
            $this->redirect('/integrations#sms');
        }

        if ($section === 'email') {
            $data = $this->validate([
                'email_transport' => ['required', 'in:smtp,phpmail'],
                'smtp_host' => ['nullable', 'max:190'],
                'smtp_port' => ['required', 'integer', 'between:1,65535'],
                'smtp_encryption' => ['required', 'in:tls,ssl,none'],
                'smtp_username' => ['nullable', 'max:190'],
                'smtp_timeout' => ['required', 'integer', 'between:5,60'],
                'mail_from_address' => ['nullable', 'email', 'max:150'],
                'mail_from_name' => ['nullable', 'max:150'],
                'email_locale' => ['required', 'in:en,bn'],
            ], [
                'email_transport' => trim((string) ($in['email_transport'] ?? 'smtp')),
                'smtp_host' => trim((string) ($in['smtp_host'] ?? '')),
                'smtp_port' => trim((string) ($in['smtp_port'] ?? '587')),
                'smtp_encryption' => trim((string) ($in['smtp_encryption'] ?? 'tls')),
                'smtp_username' => trim((string) ($in['smtp_username'] ?? '')),
                'smtp_timeout' => trim((string) ($in['smtp_timeout'] ?? '20')),
                'mail_from_address' => trim((string) ($in['mail_from_address'] ?? '')),
                'mail_from_name' => trim((string) ($in['mail_from_name'] ?? '')),
                'email_locale' => trim((string) ($in['email_locale'] ?? 'en')),
            ], '/integrations');

            $old = SettingsService::all();
            Database::transaction(function () use ($in, $data, $old) {
                SettingsService::set('notify.queue_email', !empty($in['notify_queue_email']) ? '1' : '0');
                SettingsService::set('notify.email_transport', $data['email_transport']);
                SettingsService::set('notify.smtp_host', $data['smtp_host']);
                SettingsService::set('notify.smtp_port', $data['smtp_port']);
                SettingsService::set('notify.smtp_encryption', $data['smtp_encryption']);
                SettingsService::set('notify.smtp_username', $data['smtp_username']);
                SettingsService::set('notify.smtp_timeout', $data['smtp_timeout']);
                SettingsService::set('notify.mail_from_address', $data['mail_from_address']);
                SettingsService::set('notify.mail_from_name', $data['mail_from_name'] ?: 'Baizid Online (BOL)');
                SettingsService::set('notify.email_locale', $data['email_locale']);
                $pass = (string) ($in['smtp_password'] ?? '');
                if ($pass !== '') {
                    SettingsService::set('smtp.password', $pass, true);
                } elseif (!empty($in['clear_smtp_password'])) {
                    SettingsService::set('smtp.password', null);
                }
                AuditService::log('integrations.email.save', 'settings', null, self::pick($old, 'notify.queue_email,notify.email_transport,notify.smtp_host,notify.smtp_port,notify.mail_from_address,notify.email_locale'), [
                    'enabled' => !empty($in['notify_queue_email']) ? '1' : '0',
                    'transport' => $data['email_transport'],
                    'host' => $data['smtp_host'],
                ]);
            });
            Session::flash('success', __('integrations.saved'));
            $this->redirect('/integrations#email');
        }

        if ($section === 'whatsapp') {
            $data = $this->validate([
                'whatsapp_provider' => ['required', 'in:meta,generic'],
                'whatsapp_api_version' => ['nullable', 'max:20'],
                'whatsapp_phone_number_id' => ['nullable', 'max:80'],
                'whatsapp_gateway_url' => ['nullable', 'max:500'],
                'whatsapp_default_country_code' => ['nullable', 'max:6'],
                'whatsapp_timeout' => ['required', 'integer', 'between:5,60'],
                'whatsapp_locale' => ['required', 'in:en,bn'],
            ], [
                'whatsapp_provider' => trim((string) ($in['whatsapp_provider'] ?? 'meta')),
                'whatsapp_api_version' => trim((string) ($in['whatsapp_api_version'] ?? 'v20.0')),
                'whatsapp_phone_number_id' => trim((string) ($in['whatsapp_phone_number_id'] ?? '')),
                'whatsapp_gateway_url' => trim((string) ($in['whatsapp_gateway_url'] ?? '')),
                'whatsapp_default_country_code' => preg_replace('/\D+/', '', (string) ($in['whatsapp_default_country_code'] ?? '880')) ?: '880',
                'whatsapp_timeout' => trim((string) ($in['whatsapp_timeout'] ?? '20')),
                'whatsapp_locale' => trim((string) ($in['whatsapp_locale'] ?? 'en')),
            ], '/integrations');

            if ($data['whatsapp_gateway_url'] !== '' && !filter_var($data['whatsapp_gateway_url'], FILTER_VALIDATE_URL)) {
                Session::flashInput($in, ['whatsapp_gateway_url' => __('integrations.invalid_url')]);
                Session::flash('danger', __('errors.fix_form'));
                $this->redirect('/integrations');
            }

            $old = SettingsService::all();
            Database::transaction(function () use ($in, $data, $old) {
                SettingsService::set('notify.queue_whatsapp', !empty($in['notify_queue_whatsapp']) ? '1' : '0');
                SettingsService::set('notify.whatsapp_provider', $data['whatsapp_provider']);
                SettingsService::set('notify.whatsapp_api_version', $data['whatsapp_api_version'] ?: 'v20.0');
                SettingsService::set('notify.whatsapp_phone_number_id', $data['whatsapp_phone_number_id']);
                SettingsService::set('notify.whatsapp_gateway_url', $data['whatsapp_gateway_url']);
                SettingsService::set('notify.whatsapp_default_country_code', $data['whatsapp_default_country_code']);
                SettingsService::set('notify.whatsapp_timeout', $data['whatsapp_timeout']);
                SettingsService::set('notify.whatsapp_locale', $data['whatsapp_locale']);
                $token = trim((string) ($in['whatsapp_access_token'] ?? ''));
                if ($token !== '') {
                    SettingsService::set('whatsapp.access_token', $token, true);
                } elseif (!empty($in['clear_whatsapp_access_token'])) {
                    SettingsService::set('whatsapp.access_token', null);
                }
                AuditService::log('integrations.whatsapp.save', 'settings', null, self::pick($old, 'notify.queue_whatsapp,notify.whatsapp_provider,notify.whatsapp_phone_number_id,notify.whatsapp_locale'), [
                    'enabled' => !empty($in['notify_queue_whatsapp']) ? '1' : '0',
                    'provider' => $data['whatsapp_provider'],
                ]);
            });
            Session::flash('success', __('integrations.saved'));
            $this->redirect('/integrations#whatsapp');
        }

        Session::flash('danger', __('errors.fix_form'));
        $this->redirect('/integrations');
    }

    public function test(): void
    {
        $in = $this->request->post();
        $channel = (string) ($in['channel'] ?? '');
        $recipient = trim((string) ($in['recipient'] ?? ''));
        $message = trim((string) ($in['message'] ?? ''));
        if (!in_array($channel, IntegrationService::CHANNELS, true) || $recipient === '') {
            Session::flash('danger', __('integrations.test_invalid'));
            $this->redirect('/integrations');
        }
        $res = IntegrationService::sendTest($channel, $recipient, $message !== '' ? $message : null);
        if ($res['ok']) {
            Session::flash('success', __('integrations.test_ok'));
        } else {
            Session::flash('danger', __('integrations.test_failed') . ' ' . (string) ($res['error'] ?? ''));
        }
        $this->redirect('/integrations#' . $channel);
    }

    public function processQueue(): void
    {
        $limit = max(1, min(100, (int) $this->request->post('limit', 25)));
        $stats = IntegrationService::processQueue($limit);
        AuditService::log('integrations.queue.process', 'notification_queue', null, null, $stats);
        Session::flash('success', __('integrations.queue_processed', [
            'n' => (int) $stats['processed'],
            'sent' => (int) $stats['sent'],
            'failed' => (int) $stats['failed'],
        ]));
        $this->redirect('/integrations');
    }

    /** @param array<string,mixed> $source */
    private static function pick(array $source, string $keys): array
    {
        $out = [];
        foreach (explode(',', $keys) as $k) {
            $k = trim($k);
            if ($k !== '' && array_key_exists($k, $source)) {
                $out[$k] = $source[$k];
            }
        }
        return $out;
    }
}
