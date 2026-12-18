<?php
declare(strict_types=1);
namespace App\Services;

/**
 * AI Provider Manager.
 *
 * Provider-independent abstraction over LLM endpoints:
 *   openai, claude, gemini, openrouter, groq, custom (OpenAI-compatible).
 *
 * Never logs or returns raw API keys. All request/response snippets are
 * redacted before storage in ai_usage_logs.
 */
final class AiProviderManager
{
    public const PROVIDERS = [
        'openai'     => 'OpenAI',
        'claude'     => 'Anthropic Claude',
        'gemini'     => 'Google Gemini',
        'openrouter' => 'OpenRouter',
        'groq'       => 'Groq',
        'custom'     => 'Custom OpenAI-Compatible',
    ];

    public const DEFAULT_MODELS = [
        'openai'     => 'gpt-4o-mini',
        'claude'     => 'claude-3-5-sonnet-latest',
        'gemini'     => 'gemini-1.5-flash',
        'openrouter' => 'openai/gpt-4o-mini',
        'groq'       => 'llama-3.1-8b-instant',
        'custom'     => '',
    ];

    /** Redact a string for safe storage/logging. */
    public static function redact(string $text, int $max = 200): string
    {
        $t = trim((string) $text);
        // Redact likely secrets: sk-, gor-, gsk-, eyJ (JWT), long hex tokens
        $t = preg_replace('/sk-[A-Za-z0-9]{20,}/', '[REDACTED_KEY]', $t);
        $t = preg_replace('/gsk_[A-Za-z0-9]{20,}/', '[REDACTED_KEY]', $t);
        $t = preg_replace('/gor_[A-Za-z0-9]{20,}/', '[REDACTED_KEY]', $t);
        $t = preg_replace('/eyJ[A-Za-z0-9_-]{20,}/', '[REDACTED_JWT]', $t);
        $t = preg_replace('/\b[0-9a-f]{32,}\b/i', '[REDACTED_TOKEN]', $t);
        if (mb_strlen($t) > $max) {
            $t = mb_substr($t, 0, $max) . '…';
        }
        return $t;
    }

    public static function auditLog(string $action, string $entityType, ?int $entityId, array $details = []): void
    {
        try {
            $u = \App\Core\Auth::user();
            \App\Core\Database::insert('ai_audit_logs', [
                'user_id'      => $u ? (int) $u['id'] : null,
                'action'       => $action,
                'entity_type'  => $entityType,
                'entity_id'    => $entityId,
                'new_values'   => json_encode($details, JSON_UNESCAPED_UNICODE),
                'ip_address'   => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }

    public static function modelFor(array $cfg, ?string $provider = null): string
    {
        $p = $provider ?? ($cfg['provider'] ?? 'openai');
        $m = trim((string) ($cfg['model'] ?? ''));
        return $m !== '' ? $m : (self::DEFAULT_MODELS[$p] ?? 'gpt-4o-mini');
    }

    public static function baseUrl(array $cfg): string
    {
        return rtrim(trim((string) ($cfg['base_url'] ?? '')), '/');
    }

    /**
     * Send a chat completion to the configured provider.
     * Returns the assistant text content.
     */
    public static function complete(array $cfg, string $system, string $prompt): string
    {
        $provider = $cfg['provider'] ?? 'openai';
        $key = (string) ($cfg['api_key'] ?? '');
        $model = self::modelFor($cfg, $provider);
        $temp = max(0.0, min(1.0, (float) ($cfg['temperature'] ?? 0.3)));
        $maxTokens = max(128, min(4096, (int) ($cfg['max_tokens'] ?? 800)));
        $base = self::baseUrl($cfg);

        try {
            switch ($provider) {
                case 'openai':
                    return self::openai(($base ?: 'https://api.openai.com/v1') . '/chat/completions', $key, $model, $system, $prompt, $temp, $maxTokens);
                case 'claude':
                    return self::claude(($base ?: 'https://api.anthropic.com/v1') . '/messages', $key, $model, $system, $prompt, $temp, $maxTokens);
                case 'gemini':
                    return self::gemini(($base ?: 'https://generativelanguage.googleapis.com/v1beta'), $key, $model, $system, $prompt, $temp, $maxTokens);
                case 'openrouter':
                    return self::openrouter(($base ?: 'https://openrouter.ai/api/v1') . '/chat/completions', $key, $model, $system, $prompt, $temp, $maxTokens);
                case 'groq':
                    return self::groq(($base ?: 'https://api.groq.com/openai/v1') . '/chat/completions', $key, $model, $system, $prompt, $temp, $maxTokens);
                case 'custom':
                    if ($base === '') {
                        throw new \RuntimeException('Custom provider requires a base URL.');
                    }
                    return self::openai($base . '/chat/completions', $key, $model, $system, $prompt, $temp, $maxTokens);
                default:
                    throw new \RuntimeException('Unsupported AI provider: ' . $provider);
            }
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    private static function httpPostJson(string $url, array $payload, array $headers, int $timeout = 25): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Could not encode provider request.');
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false) {
                throw new \RuntimeException('HTTP request failed: ' . $err);
            }
            $data = json_decode((string) $body, true);
            if (!is_array($data)) {
                throw new \RuntimeException('Invalid response from provider (HTTP ' . $code . ').');
            }
            if ($code < 200 || $code >= 300) {
                $msg = $data['error']['message'] ?? ($data['error'] ?? ('HTTP ' . $code));
                if (is_array($msg)) { $msg = json_encode($msg, JSON_UNESCAPED_UNICODE); }
                throw new \RuntimeException('Provider error (HTTP ' . $code . '): ' . mb_substr((string) $msg, 0, 240));
            }
            return $data;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers)),
                'content'       => $json,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new \RuntimeException('HTTP request failed (file_get_contents).');
        }
        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Invalid response from provider.');
        }
        if (isset($data['error'])) {
            $msg = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : (string) $data['error'];
            throw new \RuntimeException('Provider error: ' . mb_substr((string) $msg, 0, 240));
        }
        return $data;
    }

    private static function openai(string $url, string $key, string $model, string $system, string $prompt, float $temp, int $maxTokens): string
    {
        $data = self::httpPostJson($url, [
            'model'       => $model,
            'messages'    => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
            'temperature' => $temp,
            'max_tokens'  => $maxTokens,
        ], ['Authorization: Bearer ' . $key]);
        return (string) ($data['choices'][0]['message']['content'] ?? '');
    }

    private static function claude(string $url, string $key, string $model, string $system, string $prompt, float $temp, int $maxTokens): string
    {
        $data = self::httpPostJson($url, [
            'model'       => $model,
            'max_tokens'  => $maxTokens,
            'temperature' => $temp,
            'system'      => $system,
            'messages'    => [['role' => 'user', 'content' => $prompt]],
        ], ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01']);
        $text = '';
        foreach (($data['content'] ?? []) as $part) {
            if (($part['type'] ?? '') === 'text') { $text .= (string) ($part['text'] ?? ''); }
        }
        return $text;
    }

    private static function gemini(string $base, string $key, string $model, string $system, string $prompt, float $temp, int $maxTokens): string
    {
        $url = $base . '/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);
        $data = self::httpPostJson($url, [
            'system_instruction' => ['parts' => [['text' => $system]]],
            'contents'           => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig'   => ['temperature' => $temp, 'maxOutputTokens' => $maxTokens],
        ], []);
        $text = '';
        foreach (($data['candidates'][0]['content']['parts'] ?? []) as $part) {
            $text .= (string) ($part['text'] ?? '');
        }
        return $text;
    }

    private static function openrouter(string $url, string $key, string $model, string $system, string $prompt, float $temp, int $maxTokens): string
    {
        return self::httpPostJson($url, [
            'model'       => $model,
            'messages'    => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
            'temperature' => $temp,
            'max_tokens'  => $maxTokens,
        ], ['Authorization: Bearer ' . $key, 'HTTP-Referer: https://ispman.local', 'X-Title: BOL ISP Manager']);
    }

    private static function groq(string $url, string $key, string $model, string $system, string $prompt, float $temp, int $maxTokens): string
    {
        return self::httpPostJson($url, [
            'model'       => $model,
            'messages'    => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
            'temperature' => $temp,
            'max_tokens'  => $maxTokens,
        ], ['Authorization: Bearer ' . $key]);
    }
}
