<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\Logger;

/**
 * TLS socket transport for RouterOS API-SSL (TCP 8729 by default).
 *
 * Opens a persistent stream_socket_client connection with TLS verification.
 * Reads raw bytes into a buffer and delegates sentence framing to ApiTransport.
 */
final class ApiSslTransport
{
    private $stream = null;
    private string $buffer = '';

    public function __construct(private string $host, private int $port, private int $connectTimeout = 10, private int $readTimeout = 30, private ?string $certFingerprint = null)
    {
        if (!extension_loaded('openssl')) {
            throw new \RuntimeException('OpenSSL extension is required for API-SSL transport');
        }
    }

    public function connect(): void
    {
        if ($this->stream !== null && is_resource($this->stream)) {
            return; // already connected
        }

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => false, // RouterOS uses self-signed certs; we verify fingerprint instead
                'allow_self_signed' => true,
                'capture_peer_cert' => true,
                'capture_peer_cert_chain' => true,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $this->stream = @stream_socket_client(
            'tls://' . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $this->connectTimeout,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if ($this->stream === false) {
            throw new \RuntimeException("Cannot connect to {$this->host}:{$this->port} via TLS: {$errstr} ({$errno})");
        }

        stream_set_timeout($this->stream, $this->readTimeout);
        stream_set_blocking($this->stream, true);

        // Optional certificate fingerprint verification
        if ($this->certFingerprint !== null) {
            $meta = stream_get_meta_data($this->stream);
            $peerCert = $meta['peer_certificate'] ?? null;
            if ($peerCert === false || $peerCert === null) {
                throw new \RuntimeException("TLS certificate not presented by {$this->host}");
            }
            $fp = openssl_x509_fingerprint($peerCert, 'sha256', false);
            if (strtolower($fp) !== strtolower($this->certFingerprint)) {
                $this->disconnect();
                throw new \RuntimeException("TLS certificate fingerprint mismatch for {$this->host}");
            }
        }

        Logger::info('mikrotik.api.connect', ['host' => $this->host, 'port' => $this->port, 'ssl' => true]);
    }

    public function disconnect(): void
    {
        if ($this->stream !== null && is_resource($this->stream)) {
            @fclose($this->stream);
        }
        $this->stream = null;
        $this->buffer = '';
    }

    public function isConnected(): bool
    {
        return $this->stream !== null && is_resource($this->stream) && !feof($this->stream);
    }

    /** Send raw bytes to the router. */
    public function send(string $data): void
    {
        if (!$this->isConnected()) {
            throw new \RuntimeException("Not connected to {$this->host}:{$this->port}");
        }
        $written = @fwrite($this->stream, $data);
        if ($written === false || $written !== strlen($data)) {
            throw new \RuntimeException("Failed to write to {$this->host}:{$this->port}");
        }
        @fflush($this->stream);
    }

    /** Read available bytes into the internal buffer. Returns number of bytes read. */
    public function fill(): int
    {
        if (!$this->isConnected()) {
            return 0;
        }
        $chunk = @fread($this->stream, 8192);
        if ($chunk === false || $chunk === '') {
            return 0;
        }
        $this->buffer .= $chunk;
        return strlen($chunk);
    }

    /** Get all complete sentences from the buffer, leaving partial data. */
    public function drainSentences(): array
    {
        return ApiTransport::decodeSentences($this->buffer);
    }

    /** Replace internal buffer with remaining data after a partial decode. */
    public function setBuffer(string $remaining): void
    {
        $this->buffer = $remaining;
    }

    public function getBuffer(): string
    {
        return $this->buffer;
    }

    public function setBufferFull(string $full): void
    {
        $this->buffer = $full;
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
