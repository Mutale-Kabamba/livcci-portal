<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LencoPaymentService
{
    public function isConfigured(): bool
    {
        return ! blank($this->getPublicKey()) && ! blank($this->getSecretKey());
    }

    public function isLive(): bool
    {
        $env = strtolower(trim((string) config('services.lenco.environment', '')));
        if ($env !== '') {
            return $env === 'live' || $env === 'production';
        }

        $baseUrl = strtolower((string) config('services.lenco.base_url', ''));
        if ($baseUrl !== '') {
            return ! str_contains($baseUrl, 'sandbox');
        }

        return false;
    }

    public function getPublicKey(): string
    {
        $key = trim((string) config('services.lenco.public_key', ''));

        // Guard against accidental doubled "pub-pub-" prefix in .env
        return (string) preg_replace('/^pub-pub-/i', 'pub-', $key);
    }

    public function getSecretKey(): string
    {
        return trim((string) config('services.lenco.secret_key', ''));
    }

    public function getBaseUrl(): string
    {
        $configured = rtrim(trim((string) config('services.lenco.base_url', '')), '/');
        if ($configured !== '') {
            return $configured;
        }

        return $this->isLive()
            ? 'https://api.lenco.co/access/v2'
            : 'https://sandbox.lenco.co/access/v2';
    }

    public function getWidgetScriptUrl(): string
    {
        return $this->isLive()
            ? 'https://pay.lenco.co/js/v1/inline.js'
            : 'https://pay.sandbox.lenco.co/js/v1/inline.js';
    }

    /**
     * Verify a Lenco collection transaction server-side by reference.
     *
     * @return array{verified: bool, status: string, amount: float, currency: string, channel: string, payload: array, message: string}
     */
    public function verifyTransaction(string $reference): array
    {
        if (blank($this->getSecretKey())) {
            return [
                'verified' => false,
                'status' => 'unconfigured',
                'amount' => 0.0,
                'currency' => 'ZMW',
                'channel' => 'Lenco Online',
                'payload' => [],
                'message' => 'Lenco secret key is not configured in .env.',
            ];
        }

        try {
            $http = Http::withToken($this->getSecretKey())
                ->acceptJson()
                ->timeout(20);

            if (app()->isLocal()) {
                $http = $http->withoutVerifying();
            }

            $response = $http->get($this->getBaseUrl() . '/collections/status/' . urlencode($reference));

            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];
            $status = strtolower((string) ($data['status'] ?? ''));
            $amount = (float) ($data['amount'] ?? 0);
            $currency = strtoupper((string) ($data['currency'] ?? 'ZMW'));
            $channel = (string) ($data['type'] ?? $data['paymentMethod'] ?? 'Lenco Online');

            $isSuccessful = $response->successful()
                && ($json['status'] ?? false) === true
                && $status === 'successful';

            return [
                'verified' => $isSuccessful,
                'status' => $status ?: 'unknown',
                'amount' => $amount,
                'currency' => $currency,
                'channel' => $this->formatChannelLabel($channel),
                'payload' => $json,
                'message' => $isSuccessful
                    ? 'Payment verified successfully with Lenco.'
                    : ((string) ($json['message'] ?? 'Payment has not completed yet (status: ' . ($status ?: 'unknown') . ').')),
            ];
        } catch (\Throwable $e) {
            Log::error('Lenco transaction verification failed', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);

            return [
                'verified' => false,
                'status' => 'error',
                'amount' => 0.0,
                'currency' => 'ZMW',
                'channel' => 'Lenco Online',
                'payload' => [],
                'message' => 'Could not reach Lenco to verify payment: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Verify HMAC-SHA512 webhook signature from X-Lenco-Signature header.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        if (blank($signature)) {
            return false;
        }

        $configuredHashKey = (string) config('services.lenco.webhook_hash_key', '');
        $secretKey = $this->getSecretKey();

        $hashKey = ! blank($configuredHashKey)
            ? $configuredHashKey
            : hash('sha256', $secretKey);

        if (blank($hashKey)) {
            return false;
        }

        $expected = hash_hmac('sha512', $rawBody, $hashKey);

        if (! hash_equals($expected, $signature)) {
            \Illuminate\Support\Facades\Log::warning('Lenco webhook rejected: signature mismatch.', ['ip' => request()->ip()]);

            return false;
        }

        return true;
    }

    private function formatChannelLabel(string $channel): string
    {
        $normalized = strtolower(trim($channel));

        return match (true) {
            str_contains($normalized, 'mobile') || str_contains($normalized, 'momo') => 'Lenco Mobile Money',
            str_contains($normalized, 'card') => 'Lenco Card',
            str_contains($normalized, 'bank') => 'Lenco Bank Transfer',
            default => 'Lenco Online',
        };
    }
}
