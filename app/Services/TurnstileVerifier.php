<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class TurnstileVerifier
{
    public function assertValid(Request $request, string $expectedAction = 'signup'): void
    {
        $token = $request->input('cf-turnstile-response');
        $hostnames = $this->expectedHostnames();

        if (! is_string($token) || $token === '' || strlen($token) > 2048 || $hostnames === []) {
            $this->fail();
        }

        $secret = (string) config('services.turnstile.secret');
        if ($secret === '') {
            $this->fail();
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => (string) $request->ip(),
                ]);
        } catch (\Throwable) {
            $this->fail();
        }

        if (! $response->ok()) {
            $this->fail();
        }

        $result = $response->json();
        $hostname = is_string($result['hostname'] ?? null) ? $result['hostname'] : '';
        $action = is_string($result['action'] ?? null) ? $result['action'] : '';
        $allowedHosts = array_values(array_unique(array_merge($hostnames, array_filter([
            $request->getHost(),
        ]))));

        if (! ($result['success'] ?? false) || ! in_array($hostname, $allowedHosts, true)) {
            $this->fail();
        }

        if ($action !== '' && $action !== $expectedAction) {
            $this->fail();
        }
    }

    /**
     * @return list<string>
     */
    private function expectedHostnames(): array
    {
        $configured = config('services.turnstile.hostnames', []);
        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        $hosts = array_values(array_filter(array_map('trim', (array) $configured)));
        if ($hosts !== []) {
            return $hosts;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $hosts = is_string($host) && $host !== '' ? [$host] : [];

        if (app()->environment('local')) {
            $hosts = array_values(array_unique(array_merge($hosts, ['localhost', '127.0.0.1'])));
        }

        return $hosts;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages([
            'cf-turnstile-response' => __('auth.register_turnstile_failed'),
        ]);
    }
}
