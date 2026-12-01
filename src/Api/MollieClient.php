<?php

declare(strict_types=1);

namespace Ghekko\Plugin\System\GhekkoMollie\Api;

\defined('_JEXEC') or die;

use Joomla\CMS\Http\HttpFactory;
use JsonException;
use RuntimeException;

/**
 * Minimal Mollie Payments API v2 client.
 *
 * Used by Ghekko extensions through the plugin's onGhekkoMollie* events.
 * The API key never
 * leaves this class: it is not returned, logged or put in exception messages.
 */
final class MollieClient
{
    private const API_BASE = 'https://api.mollie.com/v2';

    public function __construct(
        private readonly string $apiKey,
        private readonly bool $testMode,
        private readonly string $userAgent = 'Ghekko-Mollie/1.0'
    ) {
    }

    public function isTestMode(): bool
    {
        return $this->testMode;
    }

    public function isConfigured(): bool
    {
        return str_starts_with($this->apiKey, $this->testMode ? 'test_' : 'live_');
    }

    /**
     * Throws when the key does not match the mode, or live mode runs without HTTPS.
     */
    public function assertConfiguration(string $siteRoot): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('The configured Mollie API key does not match the selected mode.');
        }

        if (!$this->testMode && !str_starts_with(strtolower($siteRoot), 'https://')) {
            throw new RuntimeException('Live Mollie payments require an HTTPS site URL.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload  Mollie "create payment" body.
     *
     * @return array<string, mixed>
     */
    public function createPayment(array $payload): array
    {
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayment(string $paymentId): array
    {
        self::validatePaymentId($paymentId);

        return $this->request('GET', '/payments/' . rawurlencode($paymentId));
    }

    /**
     * Refunds (part of) a paid payment.
     *
     * @return array<string, mixed>
     */
    public function createRefund(string $paymentId, string $amount, string $currency, string $description = ''): array
    {
        self::validatePaymentId($paymentId);
        $payload = ['amount' => ['currency' => strtoupper($currency), 'value' => $amount]];

        if ($description !== '') {
            $payload['description'] = mb_substr($description, 0, 140);
        }

        return $this->request('POST', '/payments/' . rawurlencode($paymentId) . '/refunds', $payload);
    }

    public static function validatePaymentId(string $paymentId): void
    {
        if (!preg_match('/^tr_[A-Za-z0-9]+$/', $paymentId)) {
            throw new RuntimeException('Invalid Mollie payment ID.');
        }
    }

    public static function formatAmount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * @param  array<string, mixed>|null  $payload
     *
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent' => $this->userAgent,
        ];
        $url = self::API_BASE . $path;
        $http = HttpFactory::getHttp();

        $response = match (strtoupper($method)) {
            'GET' => $http->get($url, $headers, 30),
            'POST' => $http->post(
                $url,
                json_encode($payload ?? [], JSON_THROW_ON_ERROR),
                $headers,
                30
            ),
            default => throw new RuntimeException('Unsupported Mollie HTTP method.'),
        };

        try {
            $body = json_decode((string) $response->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Mollie returned an invalid response.', 0, $exception);
        }

        if ($response->code < 200 || $response->code >= 300 || !is_array($body)) {
            $status = is_array($body) ? (string) ($body['status'] ?? $response->code) : (string) $response->code;
            $title = is_array($body) ? (string) ($body['title'] ?? 'API error') : 'API error';
            throw new RuntimeException('Mollie API error ' . $status . ': ' . $title);
        }

        return $body;
    }
}
