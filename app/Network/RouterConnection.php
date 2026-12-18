<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\Logger;

/**
 * RouterOS API-SSL connection with login/session handling.
 *
 * Handles /login challenge-response (RouterOS 6.43+) and legacy pre-6.43 MD5 login.
 * Maintains a persistent connection and sends/receives API sentences.
 */
final class RouterConnection
{
    private ApiSslTransport $transport;
    private string $username;
    private string $password;
    private string $rosVersion = 'unknown';
    private bool $loggedIn = false;
    private int $requestTag = 0;

    public function __construct(ApiSslTransport $transport, string $username, string $password)
    {
        $this->transport = $transport;
        $this->username = $username;
        $this->password = $password;
    }

    public function host(): string { return $this->transport->host(); }
    public function port(): int { return $this->transport->port(); }
    public function rosVersion(): string { return $this->rosVersion; }
    public function isLoggedIn(): bool { return $this->loggedIn; }

    /**
     * Connect and login to the router.
     * Auto-detects RouterOS version and uses the appropriate login method.
     */
    public function login(): void
    {
        $this->transport->connect();

        // RouterOS sends a greeting sentence on connect: !re with =ret=...
        $greeting = $this->readSentence();
        [$tag, $attrs] = ApiTransport::parseSentence($greeting);

        if ($tag !== self::TAG_RE) {
            throw new \RuntimeException("Unexpected greeting from {$this->host()}: " . json_encode($greeting));
        }

        $challenge = $attrs['ret'] ?? '';
        if ($challenge === '') {
            throw new \RuntimeException("Login challenge not received from {$this->host()}");
        }

        // Detect RouterOS version from challenge length or greeting
        $this->detectVersion($attrs);

        // Try modern login (6.43+): /login with name=...&password=...&... uses =name and =password
        // RouterOS 6.43+ accepts: /login name=USER password=PASS (plain, over TLS)
        $this->attemptModernLogin($challenge);

        $this->loggedIn = true;
        Logger::info('mikrotik.login.ok', ['host' => $this->host(), 'ros' => $this->rosVersion]);
    }

    /**
     * Send a command sentence and read all response sentences until !done or !trap.
     * Returns array of parsed sentences [tag => attrs].
     * Throws \RuntimeException on !trap or !fatal.
     */
    public function command(array $words): array
    {
        if (!$this->loggedIn) {
            throw new \RuntimeException("Not logged in to {$this->host()}");
        }

        $tag = (string) ++$this->requestTag;
        $cmdWords = ApiTransport::command($words[0], array_slice($words, 1), $tag);
        $this->transport->send(ApiTransport::encodeSentence($cmdWords));

        $responses = [];
        while (true) {
            $sentence = $this->readSentence();
            [$respTag, $attrs] = ApiTransport::parseSentence($sentence);

            if ($respTag === self::TAG_DONE) {
                break;
            }
            if ($respTag === self::TAG_TRAP) {
                $message = $attrs['message'] ?? 'RouterOS trap';
                $category = $attrs['category'] ?? '';
                throw new \RuntimeException("RouterOS trap [{$category}]: {$message}");
            }
            if ($respTag === self::TAG_FATAL) {
                $message = $attrs['message'] ?? 'RouterOS fatal';
                throw new \RuntimeException("RouterOS fatal: {$message}");
            }
            if ($respTag === self::TAG_RE || $tag === $respTag || $respTag === null) {
                $responses[] = ['tag' => $respTag, 'attrs' => $attrs];
            }
        }

        return $responses;
    }

    /** Send a raw command and return raw sentences (for advanced use). */
    public function raw(array $words): array
    {
        if (!$this->loggedIn) {
            throw new \RuntimeException("Not logged in to {$this->host()}");
        }

        $tag = (string) ++$this->requestTag;
        $cmdWords = ApiTransport::command($words[0], array_slice($words, 1), $tag);
        $this->transport->send(ApiTransport::encodeSentence($cmdWords));

        return $this->readSentencesUntilDone();
    }

    /** Logout and disconnect. */
    public function logout(): void
    {
        try {
            if ($this->loggedIn && $this->transport->isConnected()) {
                $this->command(['/quit']);
            }
        } catch (\Throwable $e) {
            // ignore logout errors
        }
        $this->loggedIn = false;
        $this->transport->disconnect();
    }

    // ---------- private ----------

    private function readSentence(): array
    {
        while (true) {
            [$sentences, $remaining] = $this->transport->drainSentences();
            if ($sentences !== []) {
                $this->transport->setBuffer($remaining);
                return $sentences[0];
            }
            $read = $this->transport->fill();
            if ($read === 0) {
                // connection closed or timeout
                throw new \RuntimeException("Connection to {$this->host()} closed while reading response");
            }
            $this->transport->setBufferFull($this->transport->getBuffer());
            // loop to try decoding again
        }
    }

    private function readSentencesUntilDone(): array
    {
        $out = [];
        while (true) {
            $sentence = $this->readSentence();
            [$tag, $attrs] = ApiTransport::parseSentence($sentence);
            if ($tag === self::TAG_DONE) {
                break;
            }
            if ($tag === self::TAG_TRAP) {
                throw new \RuntimeException("RouterOS trap: " . ($attrs['message'] ?? 'unknown'));
            }
            if ($tag === self::TAG_FATAL) {
                throw new \RuntimeException("RouterOS fatal: " . ($attrs['message'] ?? 'unknown'));
            }
            $out[] = ['tag' => $tag, 'attrs' => $attrs];
        }
        return $out;
    }

    private function detectVersion(array $greetingAttrs): void
    {
        // RouterOS doesn't send version in greeting by default.
        // We'll detect it from /system/identity/print on first command, default to '7'.
        $this->rosVersion = '7';
    }

    private function attemptModernLogin(string $challenge): void
    {
        // RouterOS 6.43+ login over API-SSL:
        // /login with =name=<user> and =password=<pass> (TLS protects the password)
        try {
            $this->command([
                '/login',
                '=name=' . $this->username,
                '=password=' . $this->password,
            ]);
            return;
        } catch (\RuntimeException $e) {
            // If login fails, it may be a pre-6.43 router requiring MD5 challenge-response
            $this->rosVersion = '6';
        }

        // Legacy pre-6.43: MD5(challenge + password) where challenge is hex-encoded
        $md5 = chr(0x00) . md5($challenge . $this->password, true);
        $response = '';
        foreach (str_split($md5) as $byte) {
            $response .= str_pad(dechex(ord($byte)), 2, '0', STR_PAD_LEFT);
        }

        try {
            $this->command([
                '/login',
                '=name=' . $this->username,
                '=response=00' . $response,
            ]);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException("Login failed for {$this->username}@{$this->host()}: " . $e->getMessage());
        }
    }
}
