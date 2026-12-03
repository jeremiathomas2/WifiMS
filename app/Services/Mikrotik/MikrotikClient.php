<?php

namespace App\Services\Mikrotik;

use App\Models\Router;
use RuntimeException;

/**
 * Minimal RouterOS API client speaking the native binary protocol over the
 * API socket (port 8728, or 8729 with TLS). Supports the classic login
 * challenge handshake and plain command/print sessions.
 *
 * @see https://help.mikrotik.com/docs/spaces/ROS/pages/47579269/API
 */
class MikrotikClient
{
    /** @var resource|null */
    private $socket = null;

    private ?string $host = null;

    private int $port = 8728;

    private bool $ssl = false;

    public function __construct()
    {
    }

    public function connect(string $host, int $port = 8728, bool $ssl = false): static
    {
        $this->host = $host;
        $this->port = $port;
        $this->ssl = $ssl;

        $transport = $ssl ? 'tls' : 'tcp';
        $errno = 0;
        $errstr = '';

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $socket = stream_socket_client(
            "{$transport}://{$host}:{$port}",
            $errno,
            $errstr,
            5,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if ($socket === false) {
            throw new RuntimeException("Could not connect to {$host}:{$port} ({$errstr})");
        }

        stream_set_timeout($socket, 5);

        $this->socket = $socket;

        return $this;
    }

    public function login(string $username, string $password): static
    {
        $this->command('/login');

        $sentence = $this->readSentence();
        $challenge = $this->attributeValue($sentence, 'ret');

        if ($challenge !== null) {
            $response = bin2hex(md5($password.hex2bin($challenge), true));

            $this->command('/login', [
                'name' => $username,
                'response' => '00:'.$response,
            ]);
        } else {
            $this->command('/login', [
                'name' => $username,
                'password' => $password,
            ]);
        }

        $reply = $this->readSentence();

        if ($reply[0] === '!trap' || $reply[0] === '!fatal') {
            throw new RuntimeException('RouterOS login failed: '.$this->describeReply($reply));
        }

        return $this;
    }

    /**
     * @param  array<string, string>  $attributes
     * @return array<int, array<int, string>> List of sentences.
     */
    public function command(string $command, array $attributes = [], bool $isQuery = false): array
    {
        $words = [$command];

        foreach ($attributes as $key => $value) {
            $words[] = '='.$key.'='.$value;
        }

        if ($isQuery) {
            $words[] = '?'.$isQuery;
        }

        $this->write($words);

        $sentences = [];

        while (true) {
            $sentence = $this->readSentence();

            if ($sentence === []) {
                continue;
            }

            $tag = $sentence[0];

            if ($tag === '!done') {
                break;
            }

            if ($tag === '!trap' || $tag === '!fatal') {
                throw new RuntimeException($this->describeReply($sentence));
            }

            if ($tag === '!re' || $tag === '!empty') {
                $sentences[] = $sentence;
            }
        }

        return $sentences;
    }

    /**
     * @return array<int, string>
     */
    public function readSentence(): array
    {
        $words = [];

        while (true) {
            $word = $this->readWord();

            if ($word === null) {
                throw new RuntimeException('Connection closed by router while reading response.');
            }

            if ($word === '') {
                break;
            }

            $words[] = $word;
        }

        return $words;
    }

    public function getSystemResource(): array
    {
        $sentences = $this->command('/system/resource/print');

        if (count($sentences) === 0) {
            return [];
        }

        return $this->attributes($sentences[0]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getInterfaces(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/interface/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getHotspotUsers(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/hotspot/user/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getHotspotProfiles(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/hotspot/profile/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getActiveSessions(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/hotspot/active/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getDhcpLeases(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/dhcp-server/lease/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getWirelessRegistrations(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/interface/wireless/registration-table/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getWirelessInterfaces(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/interface/wireless/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getFirewallFilterRules(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/firewall/filter/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getSimpleQueues(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/queue/simple/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getPppoeActiveSessions(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ppp/active/print'));
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function getWalledGardenEntries(): array
    {
        return array_map(fn ($sentence) => $this->attributes($sentence), $this->command('/ip/hotspot/walled-garden/print'));
    }

    public function addHotspotUser(
        string $name,
        string $password,
        string $profile,
        ?int $limitBytesTotal = null,
        ?int $limitUptimeSeconds = null,
    ): void {
        $attributes = [
            'name' => $name,
            'password' => $password,
            'profile' => $profile,
        ];

        if ($limitBytesTotal !== null) {
            $attributes['limit-bytes-total'] = (string) $limitBytesTotal;
        }

        if ($limitUptimeSeconds !== null) {
            $attributes['limit-uptime'] = $limitUptimeSeconds.'s';
        }

        $this->command('/ip/hotspot/user/add', $attributes);
    }

    public function setHotspotUserPassword(string $name, string $password): void
    {
        $this->command('/ip/hotspot/user/set', [
            'number' => $name,
            'password' => $password,
        ]);
    }

    public function setHotspotUserLimits(
        string $name,
        ?int $limitBytesTotal = null,
        ?int $limitUptimeSeconds = null,
    ): void {
        $attributes = ['number' => $name];

        if ($limitBytesTotal !== null) {
            $attributes['limit-bytes-total'] = (string) $limitBytesTotal;
        }

        if ($limitUptimeSeconds !== null) {
            $attributes['limit-uptime'] = $limitUptimeSeconds.'s';
        }

        $this->command('/ip/hotspot/user/set', $attributes);
    }

    public function removeHotspotUser(string $name): void
    {
        $this->command('/ip/hotspot/user/remove', ['numbers' => $name]);
    }

    public function disableHotspotUser(string $name): void
    {
        $this->command('/ip/hotspot/user/disable', ['numbers' => $name]);
    }

    public function enableHotspotUser(string $name): void
    {
        $this->command('/ip/hotspot/user/enable', ['numbers' => $name]);
    }

    /**
     * Apply a per-user throughput cap using the hotspot user's rate-limit
     * attribute (rx-rate/tx-rate in kbps). Passing null for both removes any
     * existing rate limit.
     */
    public function setHotspotUserSpeed(string $name, ?float $upMbps, ?float $downMbps): void
    {
        $attributes = ['number' => $name];
        $rate = [];

        if ($downMbps !== null) {
            $rate[] = ''.(int) round($downMbps * 1024).'k';
        } elseif (func_num_args() >= 3) {
            $rate[] = '0';
        }

        if ($upMbps !== null) {
            $rate[] = ''.(int) round($upMbps * 1024).'k';
        } elseif (func_num_args() >= 3) {
            $rate[] = '0';
        }

        if (count($rate) > 0) {
            $attributes['rate-limit'] = implode('/', $rate);
        }

        $this->command('/ip/hotspot/user/set', $attributes);
    }

    /**
     * Terminate a live hotspot session. Matches by hotspot user name and,
     * when provided, the session MAC address, then issues
     * /ip/hotspot/active/remove with the session id.
     */
    public function kickActiveSession(string $user, ?string $mac = null): void
    {
        $sessions = $this->getActiveSessions();

        foreach ($sessions as $session) {
            $sessionUser = $session['user'] ?? null;
            $sessionMac = $session['mac-address'] ?? null;

            if ($sessionUser !== $user) {
                continue;
            }

            if ($mac !== null && strtoupper((string) $sessionMac) !== strtoupper($mac)) {
                continue;
            }

            $this->command('/ip/hotspot/active/remove', [
                'numbers' => $session['.id'] ?? '',
            ]);

            return;
        }
    }

    /**
     * Discover wireless access points (classic wireless + RouterOS v7 wifi).
     * Calmly reports nothing when the unit has no wireless interfaces.
     *
     * @return array<int, array<string, string>>
     */
    public function getAccessPoints(): array
    {
        $aps = [];

        foreach ($this->wirelessApRows() as $row) {
            $aps[] = [
                'vendor_ap_id' => $row['.id'] ?? null,
                'name' => $row['name'] ?? 'Unnamed AP',
                'mac' => $row['mac-address'] ?? null,
                'model' => $row['name'] ?? null,
                'status' => ($row['disabled'] ?? 'false') === 'true' ? 'offline' : 'online',
                'channel' => $row['frequency'] ?? null,
                'signal' => $row['signal-strength'] ?? null,
                'tx_rate' => $row['current-tx-rate'] ?? null,
                'rx_rate' => $row['current-rx-rate'] ?? null,
                'firmware' => $row['version'] ?? null,
            ];
        }

        return $aps;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function wirelessApRows(): array
    {
        foreach (['/interface/wireless/print', '/interface/wifi/print'] as $menu) {
            try {
                $rows = $this->command($menu);
                $parsed = array_map(fn ($sentence) => $this->attributes($sentence), $rows);

                if ($parsed !== []) {
                    return $parsed;
                }
            } catch (\Throwable $e) {
                // Menu not available on this unit (e.g. no wireless package).
            }
        }

        return [];
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }

        $this->socket = null;
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    public function resource(Router $router): static
    {
        $this->connect($router->ip_address, $router->api_port, $router->api_ssl);

        if ($router->username !== '') {
            $this->login($router->username, $router->password ?? '');
        }

        return $this;
    }

    /**
     * @param  array<int, string>  $words
     */
    private function write(array $words): void
    {
        if (! is_resource($this->socket)) {
            throw new RuntimeException('Not connected to router.');
        }

        $data = '';

        foreach ($words as $word) {
            $data .= $word."\0";
        }

        $data .= "\0";

        $written = fwrite($this->socket, $data);

        if ($written !== strlen($data)) {
            throw new RuntimeException('Failed to write to router socket.');
        }
    }

    private function readWord(): ?string
    {
        if (! is_resource($this->socket)) {
            return null;
        }

        $buffer = '';

        while (true) {
            $byte = fread($this->socket, 1);

            if ($byte === false) {
                $meta = stream_get_meta_data($this->socket);

                if ($meta['timed_out']) {
                    throw new RuntimeException('Router socket timed out.');
                }

                return null;
            }

            if ($byte === '') {
                return null;
            }

            if ($byte === "\0") {
                return $buffer;
            }

            $buffer .= $byte;
        }
    }

    /**
     * @param  array<int, string>  $sentence
     * @return array<string, string>
     */
    private function attributes(array $sentence): array
    {
        $attributes = [];

        foreach ($sentence as $word) {
            if (str_starts_with($word, '=')) {
                $parts = explode('=', substr($word, 1), 2);
                $attributes[$parts[0]] = $parts[1] ?? '';
            }
        }

        return $attributes;
    }

    /**
     * @param  array<int, string>  $sentence
     */
    private function attributeValue(array $sentence, string $key): ?string
    {
        foreach ($sentence as $word) {
            if (str_starts_with($word, '='.$key.'=')) {
                return substr($word, strlen($key) + 2);
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $sentence
     */
    private function describeReply(array $sentence): string
    {
        $details = [];

        foreach ($sentence as $word) {
            if (str_starts_with($word, '=')) {
                $details[] = trim(substr($word, 1), "=\t");
            }
        }

        return implode(', ', $details) ?: 'unknown router error';
    }
}
