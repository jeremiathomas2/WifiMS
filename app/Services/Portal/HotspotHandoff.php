<?php

namespace App\Services\Portal;

use App\Models\Router;
use App\Models\Subscriber;
use App\Services\Mikrotik\HotspotService;
use Illuminate\Http\RedirectResponse;

/**
 * Builds the return path from the Laravel billing app back to the RouterOS
 * captive portal. RouterOS serves the hosted login.html itself, so the app
 * cannot hold a session there — credentials are handed back through the URL
 * and the page's hidden form performs the real /login POST.
 */
class HotspotHandoff
{
    private const CONTEXT_KEYS = ['login_url', 'dst', 'popup', 'mac', 'ip', 'ssid'];

    public function __construct(private readonly HotspotService $hotspot)
    {
    }

    /**
     * Keep only the RouterOS macros we actually forward. Values arrive from a
     * public form, so they are treated as untrusted strings.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function contextFrom(array $data): array
    {
        $context = [];

        foreach (self::CONTEXT_KEYS as $key) {
            $value = $data[$key] ?? null;

            if (is_scalar($value)) {
                $context[$key] = (string) $value;
            }
        }

        return $context;
    }

    /**
     * Redirect a successfully connected subscriber back to their hotspot with
     * credentials ready for the hidden login form. Falls back to the app's own
     * success page when the supplied login URL is not a configured router.
     *
     * @param  array<string, string>  $context
     */
    public function connectRedirect(array $context, Subscriber $subscriber): RedirectResponse
    {
        $url = $this->connectUrl($context, $subscriber);

        return redirect()->to($url ?? route('portal.success'));
    }

    /**
     * @param  array<string, string>  $context
     */
    public function connectUrl(array $context, Subscriber $subscriber): ?string
    {
        $loginUrl = $this->sanitizeLoginUrl($context['login_url'] ?? null);

        if ($loginUrl === null) {
            return null;
        }

        $query = [
            'username' => $this->hotspot->usernameFor($subscriber),
            'password' => $this->hotspot->passwordFor($subscriber),
        ];

        foreach (['dst', 'popup'] as $key) {
            if (($context[$key] ?? '') !== '') {
                $query[$key] = $context[$key];
            }
        }

        return $this->withQuery($loginUrl, $query);
    }

    /**
     * Surface voucher/validation errors on the captive page itself when we
     * have a trusted router URL to go back to.
     *
     * @param  array<string, string>  $context
     */
    public function errorRedirect(array $context, string $message): RedirectResponse
    {
        $loginUrl = $this->sanitizeLoginUrl($context['login_url'] ?? null);

        if ($loginUrl === null) {
            return redirect()->to(route('portal.index').'?'.http_build_query(['error' => $message]));
        }

        return redirect()->to($this->withQuery($loginUrl, ['error' => $message]));
    }

    /**
     * Only router addresses registered in the app may receive credentials.
     * This prevents the public captive endpoints from becoming an open redirect.
     */
    public function sanitizeLoginUrl(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $parts = parse_url($value);

        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }

        $host = (string) ($parts['host'] ?? '');

        if ($host === '' || ! in_array($host, $this->allowedHosts(), true)) {
            return null;
        }

        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';
        $path = (string) ($parts['path'] ?? '');

        if ($path === '') {
            $path = '/';
        }

        return strtolower((string) $parts['scheme']).'://'.$host.$port.$path;
    }

    /**
     * @return array<int, string>
     */
    private function allowedHosts(): array
    {
        $hosts = Router::query()
            ->whereNotNull('ip_address')
            ->pluck('ip_address')
            ->map(fn ($ip) => (string) $ip)
            ->all();

        // Convenient for local development without a router record.
        $hosts[] = '127.0.0.1';
        $hosts[] = 'localhost';

        return array_values(array_unique(array_filter($hosts)));
    }

    /**
     * @param  array<string, string>  $query
     */
    private function withQuery(string $url, array $query): string
    {
        return $url.'?'.http_build_query($query);
    }
}
