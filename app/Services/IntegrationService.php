<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Crypto, Database};
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class IntegrationService
{
    public const CHANNELS = ['sms', 'email', 'whatsapp'];
    public const SMS_PROVIDERS = ['generic', 'bulksmsbd', 'infobip'];
    public const WHATSAPP_PROVIDERS = ['meta', 'generic'];

    public static function smsConfig(): array
    {
        return [
            'enabled'      => SettingsService::get('notify.queue_sms', '0') === '1',
            'locale'       => self::locale(SettingsService::get('notify.sms_locale', 'en')),
            'provider'     => (string) SettingsService::get('notify.sms_provider', 'generic'),
            'gateway_url'  => trim((string) SettingsService::get('notify.sms_gateway_url', '')),
            'http_method'  => strtoupper((string) SettingsService::get('notify.sms_http_method', 'GET')),
            'sender_id'    => trim((string) SettingsService::get('notify.sms_sender_id', '')),
            'api_key'      => (string) (SettingsService::get('sms.api_key', '') ?? ''),
            'param_to'     => trim((string) SettingsService::get('notify.sms_param_to', 'to')) ?: 'to',
            'param_message'=> trim((string) SettingsService::get('notify.sms_param_message', 'message')) ?: 'message',
            'param_sender' => trim((string) SettingsService::get('notify.sms_param_sender', 'sender')) ?: 'sender',
            'extra_params' => (string) SettingsService::get('notify.sms_extra_params', ''),
            'timeout'      => max(5, min(60, (int) SettingsService::get('notify.sms_timeout', '20'))),
        ];
    }

    public static function emailConfig(): array
    {
        $from = trim((string) SettingsService::get('notify.mail_from_address', ''));
        if ($from === '') {
            $from = trim((string) SettingsService::get('company.email', ''));
        }
        return [
            'enabled'     => SettingsService::get('notify.queue_email', '0') === '1',
            'locale'      => self::locale(SettingsService::get('notify.email_locale', 'en')),
            'transport'   => (string) SettingsService::get('notify.email_transport', 'smtp'),
            'host'        => trim((string) SettingsService::get('notify.smtp_host', '')),
            'port'        => max(1, min(65535, (int) SettingsService::get('notify.smtp_port', '587'))),
            'encryption'  => strtolower(trim((string) SettingsService::get('notify.smtp_encryption', 'tls'))),
            'username'    => trim((string) SettingsService::get('notify.smtp_username', '')),
            'password'    => (string) (SettingsService::get('smtp.password', '') ?? ''),
            'from'        => $from,
            'from_name'   => trim((string) SettingsService::get('notify.mail_from_name', SettingsService::get('company.name', 'Baizid Online (BOL)'))) ?: 'BOL ISP Manager',
            'timeout'     => max(5, min(60, (int) SettingsService::get('notify.smtp_timeout', '20'))),
        ];
    }

    public static function whatsappConfig(): array
    {
        return [
            'enabled'      => SettingsService::get('notify.queue_whatsapp', '0') === '1',
            'locale'       => self::locale(SettingsService::get('notify.whatsapp_locale', 'en')),
            'provider'     => (string) SettingsService::get('notify.whatsapp_provider', 'meta'),
            'api_version'  => trim((string) SettingsService::get('notify.whatsapp_api_version', 'v20.0')) ?: 'v20.0',
            'phone_number_id' => trim((string) SettingsService::get('notify.whatsapp_phone_number_id', '')),
            'access_token' => (string) (SettingsService::get('whatsapp.access_token', '') ?? ''),
            'gateway_url'  => trim((string) SettingsService::get('notify.whatsapp_gateway_url', '')),
            'default_cc'   => preg_replace('/\D+/', '', (string) SettingsService::get('notify.whatsapp_default_country_code', '880')) ?: '880',
            'timeout'      => max(5, min(60, (int) SettingsService::get('notify.whatsapp_timeout', '20'))),
        ];
    }

    public static function queueEvent(int $customerId, string $template, array $vars): array
    {
        $out = ['sms' => false, 'email' => false, 'whatsapp' => false];
        $customer = Database::one('SELECT id, full_name, phone, email FROM customers WHERE id = ? AND deleted_at IS NULL', [$customerId]);
        if (!$customer) {
            return $out;
        }
        $vars += ['name' => (string) $customer['full_name']];

        if (self::smsConfig()['enabled']) {
            $out['sms'] = self::queueTemplate($customer, 'sms', $template, $vars);
        }
        if (self::emailConfig()['enabled']) {
            $out['email'] = self::queueTemplate($customer, 'email', $template, $vars);
        }
        if (self::whatsappConfig()['enabled']) {
            $out['whatsapp'] = self::queueTemplate($customer, 'whatsapp', $template, $vars);
        }
        return $out;
    }

    public static function queueTemplate(array $customer, string $channel, string $template, array $vars): bool
    {
        if (!in_array($channel, self::CHANNELS, true)) {
            return false;
        }
        $cfg = match ($channel) {
            'sms' => self::smsConfig(),
            'email' => self::emailConfig(),
            'whatsapp' => self::whatsappConfig(),
        };
        $recipient = self::recipientFor($channel, $customer);
        if ($recipient === '') {
            return false;
        }
        $tpl = Database::one("SELECT subject, body FROM notification_templates WHERE template_key = ? AND channel = ? AND locale = ? AND is_active = 1", [$template, $channel, $cfg['locale']]);
        if (!$tpl && $cfg['locale'] !== 'en') {
            $tpl = Database::one("SELECT subject, body FROM notification_templates WHERE template_key = ? AND channel = ? AND locale = 'en' AND is_active = 1", [$template, $channel]);
        }
        if (!$tpl) {
            return false;
        }
        $subject = trim((string) self::render((string) ($tpl['subject'] ?? ''), $vars));
        $body = trim((string) self::render((string) $tpl['body'], $vars));
        if ($body === '') {
            return false;
        }
        Database::insert('notification_queue', [
            'customer_id' => (int) $customer['id'],
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject !== '' ? $subject : null,
            'body' => $body,
            'status' => 'queued',
            'attempts' => 0,
            'send_after' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public static function processQueue(int $limit = 25): array
    {
        $limit = max(1, min(100, $limit));
        $rows = Database::all("SELECT * FROM notification_queue WHERE status = 'queued' AND send_after <= NOW() ORDER BY id ASC LIMIT $limit");
        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($rows as $row) {
            $stats['processed']++;
            $claimed = Database::execute("UPDATE notification_queue SET status = 'sending', attempts = attempts + 1 WHERE id = ? AND status = 'queued'", [$row['id']]);
            if ($claimed < 1) {
                $stats['skipped']++;
                continue;
            }
            $result = self::dispatch($row);
            if ($result['ok']) {
                Database::update('notification_queue', [
                    'status' => 'sent',
                    'sent_at' => date('Y-m-d H:i:s'),
                    'last_error' => null,
                ], 'id = ?', [$row['id']]);
                $stats['sent']++;
            } else {
                $attempts = ((int) $row['attempts']) + 1;
                $failed = $attempts >= 5;
                Database::update('notification_queue', [
                    'status' => $failed ? 'failed' : 'queued',
                    'last_error' => mb_substr((string) $result['error'], 0, 300),
                    'send_after' => $failed ? (string) $row['send_after'] : date('Y-m-d H:i:s', time() + min(900, 60 * $attempts)),
                ], 'id = ?', [$row['id']]);
                $stats['failed']++;
            }
            self::log($row['channel'], 'queue_send', $result['ok'] ? 'success' : 'failed', $row['recipient'] ?? null, $row['subject'] ?? null, $row['body'] ?? null, $result['response'] ?? null, $result['error'] ?? null, isset($row['customer_id']) ? (int) $row['customer_id'] : null);
        }
        return $stats;
    }

    public static function dispatch(array $row): array
    {
        return match ((string) $row['channel']) {
            'sms' => self::sendSms((string) $row['recipient'], (string) $row['body']),
            'email' => self::sendEmail((string) $row['recipient'], (string) ($row['subject'] ?? 'BOL Notification'), (string) $row['body']),
            'whatsapp' => self::sendWhatsApp((string) $row['recipient'], (string) $row['body']),
            default => ['ok' => false, 'error' => 'Unsupported channel', 'response' => null],
        };
    }

    public static function sendSms(string $to, string $message): array
    {
        $cfg = self::smsConfig();
        $to = trim($to);
        $message = trim($message);
        if ($cfg['gateway_url'] === '' || $cfg['api_key'] === '') {
            return ['ok' => false, 'error' => 'SMS gateway is not configured.', 'response' => null];
        }
        $params = self::parseExtraParams($cfg['extra_params']);
        $provider = strtolower($cfg['provider']);
        if ($provider === 'bulksmsbd') {
            $params = array_merge(['api_key' => $cfg['api_key'], 'senderid' => $cfg['sender_id'], 'number' => $to, 'message' => $message, 'type' => 'text'], $params);
        } elseif ($provider === 'infobip') {
            $params = array_merge(['from' => $cfg['sender_id'], 'to' => $to, 'text' => $message], $params);
        } else {
            $params = array_merge([$cfg['param_to'] => $to, $cfg['param_message'] => $message], $params);
            if ($cfg['sender_id'] !== '') {
                $params[$cfg['param_sender']] = $cfg['sender_id'];
            }
            $params['api_key'] = $cfg['api_key'];
        }
        $res = self::http($cfg['gateway_url'], $params, $cfg['http_method'], [], $cfg['timeout']);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => $res['error'] ?: ('HTTP ' . $res['status']), 'response' => $res['body']];
        }
        if ($provider === 'bulksmsbd' && preg_match('/^\s*(202|1001|1002|1003|1005|1006|1007|1008|1009|1010|1011)\b/', $res['body']) && !preg_match('/^\s*(202|200)\b/', $res['body'])) {
            return ['ok' => false, 'error' => 'BulkSMSBD error: ' . trim($res['body']), 'response' => $res['body']];
        }
        return ['ok' => true, 'error' => null, 'response' => mb_substr($res['body'], 0, 1000)];
    }

    public static function sendEmail(string $to, string $subject, string $body): array
    {
        $cfg = self::emailConfig();
        $to = trim($to);
        $subject = trim($subject) !== '' ? trim($subject) : 'BOL Notification';
        $body = (string) $body;
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Invalid email recipient.', 'response' => null];
        }
        if ($cfg['from'] === '' || !filter_var($cfg['from'], FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Sender email is not configured.', 'response' => null];
        }
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = $cfg['timeout'];
            $mail->setFrom($cfg['from'], $cfg['from_name']);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->isHTML(false);
            $mail->Body = $body;
            $mail->AltBody = $body;

            if ($cfg['transport'] === 'phpmail') {
                $mail->isMail();
            } else {
                $mail->isSMTP();
                $mail->Host = $cfg['host'];
                $mail->Port = $cfg['port'];
                $mail->SMTPAuth = $cfg['username'] !== '' || $cfg['password'] !== '';
                $mail->Username = $cfg['username'];
                $mail->Password = $cfg['password'];
                if ($cfg['encryption'] === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($cfg['encryption'] === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
                if ($cfg['host'] === '') {
                    return ['ok' => false, 'error' => 'SMTP host is not configured.', 'response' => null];
                }
            }
            $mail->send();
            return ['ok' => true, 'error' => null, 'response' => 'accepted'];
        } catch (MailException $e) {
            $msg = $mail->ErrorInfo ?: $e->getMessage();
            return ['ok' => false, 'error' => mb_substr($msg, 0, 300), 'response' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 300), 'response' => null];
        }
    }

    public static function sendWhatsApp(string $to, string $message): array
    {
        $cfg = self::whatsappConfig();
        $to = self::normalizePhone($to, $cfg['default_cc']);
        $message = trim($message);
        if ($cfg['access_token'] === '') {
            return ['ok' => false, 'error' => 'WhatsApp access token is not configured.', 'response' => null];
        }
        if ($to === '') {
            return ['ok' => false, 'error' => 'Invalid WhatsApp recipient.', 'response' => null];
        }
        $provider = strtolower($cfg['provider']);
        if ($provider === 'meta') {
            if ($cfg['phone_number_id'] === '') {
                return ['ok' => false, 'error' => 'WhatsApp phone number ID is not configured.', 'response' => null];
            }
            $url = 'https://graph.facebook.com/' . rawurlencode($cfg['api_version']) . '/' . rawurlencode($cfg['phone_number_id']) . '/messages';
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => $message],
            ];
            $res = self::http($url, $payload, 'POST_JSON', ['Authorization: Bearer ' . $cfg['access_token'], 'Content-Type: application/json'], $cfg['timeout']);
        } else {
            if ($cfg['gateway_url'] === '') {
                return ['ok' => false, 'error' => 'WhatsApp gateway URL is not configured.', 'response' => null];
            }
            $payload = ['to' => $to, 'message' => $message];
            $res = self::http($cfg['gateway_url'], $payload, 'POST_JSON', ['Authorization: Bearer ' . $cfg['access_token'], 'Content-Type: application/json'], $cfg['timeout']);
        }
        if (!$res['ok']) {
            $msg = $res['error'] ?: ('HTTP ' . $res['status']);
            $decoded = json_decode($res['body'], true);
            if (is_array($decoded) && isset($decoded['error']['message'])) {
                $msg = (string) $decoded['error']['message'];
            }
            return ['ok' => false, 'error' => mb_substr($msg, 0, 300), 'response' => $res['body']];
        }
        return ['ok' => true, 'error' => null, 'response' => mb_substr($res['body'], 0, 1000)];
    }

    public static function sendTest(string $channel, string $recipient, ?string $message = null): array
    {
        $recipient = trim($recipient);
        $message = trim((string) ($message ?? 'This is a BOL ISP Manager integration test message.'));
        $result = match ($channel) {
            'sms' => self::sendSms($recipient, $message),
            'email' => self::sendEmail($recipient, 'BOL ISP Manager test', $message),
            'whatsapp' => self::sendWhatsApp($recipient, $message),
            default => ['ok' => false, 'error' => 'Unsupported channel', 'response' => null],
        };
        self::log($channel, 'test', $result['ok'] ? 'success' : 'failed', $recipient, $channel === 'email' ? 'BOL ISP Manager test' : null, $message, $result['response'] ?? null, $result['error'] ?? null, null);
        return $result;
    }

    public static function log(string $channel, string $event, string $status, ?string $recipient, ?string $subject, ?string $message, ?string $response, ?string $error, ?int $customerId): void
    {
        try {
            Database::insert('integration_logs', [
                'channel' => in_array($channel, self::CHANNELS, true) ? $channel : 'sms',
                'event' => mb_substr($event, 0, 60),
                'status' => in_array($status, ['success', 'failed', 'skipped'], true) ? $status : 'failed',
                'recipient' => $recipient !== null ? mb_substr($recipient, 0, 190) : null,
                'subject' => $subject !== null ? mb_substr($subject, 0, 190) : null,
                'message' => $message !== null ? mb_substr($message, 0, 5000) : null,
                'response' => $response !== null ? mb_substr($response, 0, 5000) : null,
                'error_text' => $error !== null ? mb_substr($error, 0, 500) : null,
                'customer_id' => $customerId,
                'created_by' => class_exists(\App\Core\Auth::class) ? \App\Core\Auth::id() : null,
            ]);
        } catch (\Throwable $e) {
            Logger::warning('Integration log write failed: ' . $e->getMessage());
        }
    }

    public static function recentLogs(int $limit = 25): array
    {
        $limit = max(1, min(100, $limit));
        try {
            return Database::all("SELECT l.*, c.full_name AS customer_name FROM integration_logs l LEFT JOIN customers c ON c.id = l.customer_id ORDER BY l.id DESC LIMIT $limit");
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function queueStats(): array
    {
        $out = [];
        foreach (self::CHANNELS as $ch) {
            $out[$ch] = ['queued' => 0, 'sent' => 0, 'failed' => 0];
        }
        try {
            $rows = Database::all("SELECT channel, status, COUNT(*) c FROM notification_queue WHERE channel IN ('sms','email','whatsapp') GROUP BY channel, status");
            foreach ($rows as $r) {
                $ch = (string) $r['channel'];
                $st = (string) $r['status'];
                if (isset($out[$ch][$st])) {
                    $out[$ch][$st] = (int) $r['c'];
                }
            }
        } catch (\Throwable $e) {
            // table may not exist before migration
        }
        return $out;
    }

    private static function recipientFor(string $channel, array $customer): string
    {
        if ($channel === 'email') {
            $email = trim((string) ($customer['email'] ?? ''));
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
        }
        $phone = trim((string) ($customer['phone'] ?? ''));
        if ($phone === '') {
            return '';
        }
        if ($channel === 'whatsapp') {
            return self::normalizePhone($phone, self::whatsappConfig()['default_cc']);
        }
        return $phone;
    }

    private static function render(string $text, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }
        return $text;
    }

    private static function locale(string $loc): string
    {
        return $loc === 'bn' ? 'bn' : 'en';
    }

    private static function parseExtraParams(string $raw): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim((string) $line);
            if ($line === '' || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if ($k !== '') {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    private static function normalizePhone(string $phone, string $defaultCc): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        $digits = ltrim($digits, '0');
        if (str_starts_with($digits, $defaultCc)) {
            return $digits;
        }
        if (strlen($digits) <= 11) {
            return $defaultCc . $digits;
        }
        return $digits;
    }

    /** @return array{ok:bool,status:int,body:string,error:?string} */
    private static function http(string $url, array $params, string $method, array $headers = [], int $timeout = 20): array
    {
        $method = strtoupper($method);
        $ch = curl_init();
        if ($ch === false) {
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'cURL is not available.'];
        }
        $body = '';
        if ($method === 'GET') {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . http_build_query($params);
        } elseif ($method === 'POST_JSON') {
            $body = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        } else {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $resp = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = $resp === false ? curl_error($ch) : null;
        curl_close($ch);
        $respBody = is_string($resp) ? $resp : '';
        $ok = $resp !== false && $status >= 200 && $status < 300;
        return ['ok' => $ok, 'status' => $status, 'body' => $respBody, 'error' => $err];
    }
}
