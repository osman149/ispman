<?php
declare(strict_types=1);

/**
 * Minimal MikroTik RouterOS API client (API v6 and v7, plain or TLS "api-ssl").
 * Protocol: sentences of length-prefixed words, terminated by an empty word. Replies: !re (row), !done, !trap (error), !fatal.
 * Login: RouterOS >= 6.43 sends name+password in one step; older versions answer with a challenge (MD5) which is also handled.
 */
final class RouterOsException extends RuntimeException
{
    public bool $trap = false;        // the router refused the command (bad value, no such item, ...)
    public bool $connection = false;  // transport problem (timeout, refused, closed)
    public bool $auth = false;        // login rejected
}

final class RouterOs
{
    /** @var resource|null */
    private $sock = null;

    /** @param array{host:string,port?:int,ssl?:bool,username:string,password:string,timeout?:int,verify_peer?:bool,tls_fingerprint_sha256?:string,ssl_ciphers?:string} $cfg */
    public function __construct(private array $cfg) {}

    public function connect(): void
    {
        $host = $this->cfg['host']; $ssl = !empty($this->cfg['ssl']);
        $port = (int) ($this->cfg['port'] ?? ($ssl ? 8729 : 8728));
        $timeout = (int) ($this->cfg['timeout'] ?? 8);
        $opts = [];
        if ($ssl) {
            $opts['ssl'] = ['verify_peer' => !empty($this->cfg['verify_peer']), 'verify_peer_name' => false, 'allow_self_signed' => true, 'capture_peer_cert' => true]
                + (!empty($this->cfg['ssl_ciphers']) ? ['ciphers' => $this->cfg['ssl_ciphers']] : []);
        }
        $ctx = stream_context_create($opts);
        $errno = 0; $errstr = '';
        $sock = @stream_socket_client(($ssl ? 'ssl' : 'tcp') . "://$host:$port", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) { throw $this->conn("Cannot connect to $host:$port ($errstr)"); }
        stream_set_timeout($sock, $timeout);
        $this->sock = $sock;
        if ($ssl && !empty($this->cfg['tls_fingerprint_sha256'])) {
            $cert = stream_context_get_params($sock)['options']['ssl']['peer_certificate'] ?? null;
            $fp = $cert ? openssl_x509_fingerprint($cert, 'sha256') : false;
            $want = strtolower(str_replace(':', '', (string) $this->cfg['tls_fingerprint_sha256']));
            if (!$fp || !hash_equals($want, strtolower($fp))) { $this->close(); throw $this->conn('TLS certificate fingerprint mismatch for ' . $host); }
        }
        $this->login();
    }

    public function close(): void
    {
        if ($this->sock) { @fclose($this->sock); }
        $this->sock = null;
    }

    public function isConnected(): bool { return $this->sock !== null; }

    private function login(): void
    {
        $r = $this->exchange(['/login', '=name=' . $this->cfg['username'], '=password=' . $this->cfg['password']], true);
        if (isset($r['ret'])) { // pre-6.43 challenge-response
            $resp = '00' . md5("\x00" . $this->cfg['password'] . hex2bin($r['ret']));
            $this->exchange(['/login', '=name=' . $this->cfg['username'], '=response=' . $resp], true);
        }
    }

    /**
     * Runs one command and returns its rows.
     * @param array<string,string|int> $attrs  "=key=value" words
     * @param array<string,string|int> $query  "?key=value" filter words
     * @return list<array<string,string>>
     */
    public function command(string $cmd, array $attrs = [], array $query = [], ?string $proplist = null): array
    {
        $words = [$cmd];
        foreach ($attrs as $k => $v) { $words[] = '=' . $k . '=' . $v; }
        if ($proplist !== null) { $words[] = '=.proplist=' . $proplist; }
        foreach ($query as $k => $v) { $words[] = '?' . $k . '=' . $v; }
        return $this->exchange($words, false);
    }

    /** @return list<array<string,string>> rows matching name (e.g. find('/ppp/secret', ['name' => 'x'])) */
    public function find(string $path, array $query = [], ?string $proplist = null): array
    {
        return $this->command($path . '/print', [], $query, $proplist);
    }

    public function add(string $path, array $attrs): string
    {
        $r = $this->command($path . '/add', $attrs);
        return (string) ($r[0]['ret'] ?? '');
    }

    public function set(string $path, string $id, array $attrs): void { $this->command($path . '/set', ['.id' => $id] + $attrs); }
    public function unset(string $path, string $id, string $prop): void { $this->command($path . '/unset', ['.id' => $id, 'value-name' => $prop]); }
    public function remove(string $path, string $id): void { $this->command($path . '/remove', ['.id' => $id]); }

    // ---- wire protocol -------------------------------------------------------------------------------------------------

    /** @return array<string,string>|list<array<string,string>> */
    private function exchange(array $words, bool $single): array
    {
        if (!$this->sock) { throw $this->conn('Not connected'); }
        $out = '';
        foreach ($words as $w) { $out .= self::encodeLength(strlen($w)) . $w; }
        $out .= "\0";
        $this->writeAll($out);

        $rows = []; $trap = null; $ret = [];
        while (true) {
            $sentence = $this->readSentence();
            $type = array_shift($sentence['words']);
            $attrs = $sentence['attrs'];
            if ($type === '!re') { $rows[] = $attrs; }
            elseif ($type === '!done') { $ret = $attrs; break; }
            elseif ($type === '!trap') { $trap = $attrs['message'] ?? 'trap'; }
            elseif ($type === '!fatal') { $this->close(); throw $this->conn('Router closed the connection: ' . ($sentence['words'][0] ?? 'fatal')); }
        }
        if ($trap !== null) {
            $e = new RouterOsException($single ? 'Login failed: ' . $trap : $trap);
            $e->trap = true; $e->auth = $single;
            throw $e;
        }
        if ($single) { return $ret; }
        if ($ret) { $rows[] = $ret; } // commands such as add return their id in the !done reply (=ret=)
        return $rows;
    }

    /** @return array{words:list<string>,attrs:array<string,string>} */
    private function readSentence(): array
    {
        $words = []; $attrs = [];
        while (true) {
            $len = $this->readLength();
            if ($len === 0) { break; }
            $w = $this->readBytes($len);
            $words[] = $w;
            if ($w !== '' && $w[0] === '=' && ($p = strpos($w, '=', 1)) !== false) { $attrs[substr($w, 1, $p - 1)] = substr($w, $p + 1); }
        }
        return ['words' => $words, 'attrs' => $attrs];
    }

    public static function encodeLength(int $l): string
    {
        if ($l < 0x80) { return chr($l); }
        if ($l < 0x4000) { return pack('n', $l | 0x8000); }
        if ($l < 0x200000) { $l |= 0xC00000; return chr(($l >> 16) & 0xFF) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF); }
        if ($l < 0x10000000) { return pack('N', $l | 0xE0000000); }
        return "\xF0" . pack('N', $l);
    }

    private function readLength(): int
    {
        $c = ord($this->readBytes(1));
        if (($c & 0x80) === 0) { return $c; }
        if (($c & 0xC0) === 0x80) { return (($c & 0x3F) << 8) | ord($this->readBytes(1)); }
        if (($c & 0xE0) === 0xC0) { $b = $this->readBytes(2); return (($c & 0x1F) << 16) | (ord($b[0]) << 8) | ord($b[1]); }
        if (($c & 0xF0) === 0xE0) { $b = $this->readBytes(3); return (($c & 0x0F) << 24) | (ord($b[0]) << 16) | (ord($b[1]) << 8) | ord($b[2]); }
        if ($c === 0xF0) { return (int) unpack('N', $this->readBytes(4))[1]; }
        throw $this->conn('Invalid length byte from router');
    }

    private function readBytes(int $n): string
    {
        $buf = '';
        while (strlen($buf) < $n) {
            $chunk = @fread($this->sock, $n - strlen($buf));
            if ($chunk === false || $chunk === '') {
                $meta = $this->sock ? stream_get_meta_data($this->sock) : [];
                $this->close();
                throw $this->conn(!empty($meta['timed_out']) ? 'Router timed out' : 'Connection closed by router');
            }
            $buf .= $chunk;
        }
        return $buf;
    }

    private function writeAll(string $data): void
    {
        $off = 0; $len = strlen($data);
        while ($off < $len) {
            $n = @fwrite($this->sock, substr($data, $off));
            if ($n === false || $n === 0) { $this->close(); throw $this->conn('Write to router failed'); }
            $off += $n;
        }
    }

    private function conn(string $msg): RouterOsException
    {
        $e = new RouterOsException($msg); $e->connection = true;
        return $e;
    }
}
