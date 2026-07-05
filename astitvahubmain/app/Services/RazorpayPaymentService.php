<?php

namespace App\Services;

final class RazorpayPaymentService
{
    private array $config;

    public function __construct()
    {
        $this->config = config('payment.razorpay', []);
    }

    public function isConfigured(): bool
    {
        return trim((string) ($this->config['key_id'] ?? '')) !== ''
            && trim((string) ($this->config['key_secret'] ?? '')) !== '';
    }

    public function mode(): string
    {
        return str_starts_with((string) ($this->config['key_id'] ?? ''), 'rzp_live_') ? 'live' : 'test';
    }

    public function keyId(): string
    {
        return (string) ($this->config['key_id'] ?? '');
    }

    public function checkoutUrl(): string
    {
        return (string) ($this->config['checkout_url'] ?? 'https://checkout.razorpay.com/v1/checkout.js');
    }

    public function createOrder(array $user, array $checkout, string $receipt): array
    {
        $amount = (float) ($checkout['total'] ?? $checkout['price'] ?? 0);
        $currency = strtoupper((string) ($checkout['currency'] ?? 'INR'));
        $items = $checkout['items'] ?? [];
        $itemCount = is_array($items) ? count($items) : 1;

        $payload = [
            'amount' => $this->amountInSubunits($amount),
            'currency' => $currency,
            'receipt' => mb_substr($receipt, 0, 40),
            'partial_payment' => false,
            'notes' => [
                'user_id' => (string) ($user['id'] ?? ''),
                'plan_slug' => (string) ($checkout['plan_slug'] ?? ''),
                'item_count' => (string) $itemCount,
                'local_receipt' => mb_substr($receipt, 0, 40),
            ],
        ];

        return $this->request('POST', '/orders', $payload);
    }

    public function fetchOrder(string $orderId): array
    {
        return $this->request('GET', '/orders/' . rawurlencode($orderId));
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->request('GET', '/payments/' . rawurlencode($paymentId));
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = trim((string) ($this->config['key_secret'] ?? ''));
        if ($orderId === '' || $paymentId === '' || $signature === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    private function amountInSubunits(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Razorpay credentials are not configured.');
        }

        $url = rtrim($this->baseUrl(), '/') . $path;
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->config['key_id'] . ':' . $this->config['key_secret']),
        ];

        if (function_exists('curl_init')) {
            $body = $this->curlRequest($method, $url, $headers, $payload, $statusCode);
        } else {
            $body = $this->streamRequest($method, $url, $headers, $payload, $statusCode);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Razorpay returned an unreadable response.');
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $error = isset($decoded['error']) && is_array($decoded['error']) ? $decoded['error'] : [];
            $message = (string) ($error['description'] ?? $error['code'] ?? 'Razorpay request failed.');
            throw new \RuntimeException($message);
        }

        return $decoded;
    }

    private function curlRequest(string $method, string $url, array $headers, ?array $payload, ?int &$statusCode): string
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);

        if ($payload !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }

        $body = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new \RuntimeException($error ?: 'Razorpay request failed.');
        }

        return (string) $body;
    }

    private function streamRequest(string $method, string $url, array $headers, ?array $payload, ?int &$statusCode): string
    {
        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers),
                'content' => $payload === null ? '' : json_encode($payload, JSON_THROW_ON_ERROR),
                'ignore_errors' => true,
                'timeout' => 30,
            ],
        ]);

        $body = file_get_contents($url, false, $context);
        $statusCode = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches)) {
                $statusCode = (int) $matches[1];
                break;
            }
        }

        if ($body === false) {
            throw new \RuntimeException('Razorpay request failed.');
        }

        return (string) $body;
    }

    private function baseUrl(): string
    {
        return (string) ($this->config['api_url'] ?? 'https://api.razorpay.com/v1');
    }
}
