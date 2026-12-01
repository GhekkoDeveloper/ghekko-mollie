<?php

/**
 * @package     Ghekko Mollie
 * @copyright   Copyright (C) 2026 Ghekko Dev
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace Ghekko\Plugin\System\GhekkoMollie\Extension;

\defined('_JEXEC') or die;

use Ghekko\Plugin\System\GhekkoMollie\Api\MollieClient;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\DispatcherInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use RuntimeException;
use Throwable;

/**
 * Shared Mollie connection for Ghekko extensions (for example Ghekko Package
 * Manager). Extensions dispatch the onGhekkoMollie* events below; the API key
 * stays in this plugin and is never returned. Results are set in the "result"
 * argument, failures in "error".
 */
final class GhekkoMollie extends CMSPlugin implements SubscriberInterface
{
    private const VERSION = '1.0.2';
    private const USER_AGENT = 'Ghekko-Mollie/' . self::VERSION;
    private const LOG_CATEGORY = 'plg_system_ghekko_mollie';

    protected $autoloadLanguage = true;

    public function __construct(DispatcherInterface $dispatcher, array $config)
    {
        parent::__construct($dispatcher, $config);

        Log::addLogger(['text_file' => 'ghekko_mollie.php'], Log::ALL, [self::LOG_CATEGORY]);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'onGhekkoMollieStatus' => 'onGhekkoMollieStatus',
            'onGhekkoMollieCreatePayment' => 'onGhekkoMollieCreatePayment',
            'onGhekkoMollieGetPayment' => 'onGhekkoMollieGetPayment',
            'onGhekkoMollieRefund' => 'onGhekkoMollieRefund',
        ];
    }

    /**
     * Result: ['available' => true, 'configured' => bool, 'mode' => 'test'|'live', 'version' => string].
     */
    public function onGhekkoMollieStatus(Event $event): void
    {
        $client = $this->client();
        $event->setArgument('result', [
            'available' => true,
            'configured' => $client->isConfigured(),
            'mode' => $client->isTestMode() ? 'test' : 'live',
            'version' => self::VERSION,
        ]);
    }

    /**
     * Arguments: amount (float|string), currency (ISO 4217), description,
     * redirectUrl, webhookUrl, metadata (array), optional locale and method.
     * Result: ['id', 'status', 'checkoutUrl', 'mode', 'amount', 'currency'].
     */
    public function onGhekkoMollieCreatePayment(Event $event): void
    {
        try {
            $client = $this->client();
            $client->assertConfiguration(Uri::root());

            $amount = MollieClient::formatAmount((float) $event->getArgument('amount', 0));
            $currency = strtoupper((string) $event->getArgument('currency', $this->params->get('currency', 'EUR')));
            $redirectUrl = (string) $event->getArgument('redirectUrl', '');
            $webhookUrl = (string) $event->getArgument('webhookUrl', '');
            $metadata = $event->getArgument('metadata', []);

            if ((float) $amount <= 0 || !preg_match('/^[A-Z]{3}$/', $currency)) {
                throw new RuntimeException('Invalid amount or currency.');
            }

            if (!filter_var($redirectUrl, FILTER_VALIDATE_URL) || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Invalid redirect or webhook URL.');
            }

            $payload = [
                'amount' => ['currency' => $currency, 'value' => $amount],
                'description' => mb_substr(trim((string) $event->getArgument('description', '')), 0, 255) ?: 'Payment',
                'redirectUrl' => $redirectUrl,
                'webhookUrl' => $webhookUrl,
                'metadata' => is_array($metadata) ? $metadata : [],
            ];

            $locale = (string) ($event->getArgument('locale', '') ?: $this->params->get('locale', ''));

            if ($locale !== '' && preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale)) {
                $payload['locale'] = $locale;
            }

            $method = (string) $event->getArgument('method', '');

            if ($method !== '' && preg_match('/^[a-z0-9_]+$/', $method)) {
                $payload['method'] = $method;
            }

            $payment = $client->createPayment($payload);
            $paymentId = (string) ($payment['id'] ?? '');
            MollieClient::validatePaymentId($paymentId);
            $checkoutUrl = (string) ($payment['_links']['checkout']['href'] ?? '');

            if (!filter_var($checkoutUrl, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Mollie did not return a checkout URL.');
            }

            $this->debug('Created Mollie payment ' . $paymentId);
            $event->setArgument('result', [
                'id' => $paymentId,
                'status' => strtolower((string) ($payment['status'] ?? 'open')),
                'checkoutUrl' => $checkoutUrl,
                'mode' => $client->isTestMode() ? 'test' : 'live',
                'amount' => $amount,
                'currency' => $currency,
            ]);
        } catch (Throwable $exception) {
            $this->logFailure('Could not create payment', $exception);
            $event->setArgument('error', $exception->getMessage());
        }
    }

    /**
     * Argument: id (tr_...). Result: normalized payment with id, status,
     * amount, currency, amountRefunded, amountChargedBack, method, paidAt,
     * metadata and mode. Callers must verify amount, currency and metadata.
     */
    public function onGhekkoMollieGetPayment(Event $event): void
    {
        try {
            $client = $this->client();
            $payment = $client->getPayment((string) $event->getArgument('id', ''));

            $event->setArgument('result', [
                'id' => (string) ($payment['id'] ?? ''),
                'status' => strtolower((string) ($payment['status'] ?? '')),
                'amount' => (string) ($payment['amount']['value'] ?? ''),
                'currency' => strtoupper((string) ($payment['amount']['currency'] ?? '')),
                'amountRefunded' => (string) ($payment['amountRefunded']['value'] ?? '0.00'),
                'amountChargedBack' => (string) ($payment['amountChargedBack']['value'] ?? '0.00'),
                'method' => (string) ($payment['method'] ?? ''),
                'paidAt' => (string) ($payment['paidAt'] ?? ''),
                'metadata' => is_array($payment['metadata'] ?? null) ? $payment['metadata'] : [],
                'mode' => (string) ($payment['mode'] ?? ($client->isTestMode() ? 'test' : 'live')),
            ]);
        } catch (Throwable $exception) {
            $this->logFailure('Could not fetch payment', $exception);
            $event->setArgument('error', $exception->getMessage());
        }
    }

    /**
     * Arguments: id (tr_...), amount (float|string), currency, optional description.
     * Result: ['id' (re_...), 'status', 'amount', 'currency']. The calling
     * extension checks that the amount fits the order before dispatching.
     */
    public function onGhekkoMollieRefund(Event $event): void
    {
        try {
            $client = $this->client();
            $amount = MollieClient::formatAmount((float) $event->getArgument('amount', 0));
            $currency = strtoupper((string) $event->getArgument('currency', $this->params->get('currency', 'EUR')));

            if ((float) $amount <= 0 || !preg_match('/^[A-Z]{3}$/', $currency)) {
                throw new RuntimeException('Invalid refund amount or currency.');
            }

            $refund = $client->createRefund((string) $event->getArgument('id', ''), $amount, $currency, trim((string) $event->getArgument('description', '')));
            $this->debug('Created Mollie refund ' . (string) ($refund['id'] ?? '') . ' of ' . $amount . ' ' . $currency);
            $event->setArgument('result', [
                'id' => (string) ($refund['id'] ?? ''),
                'status' => strtolower((string) ($refund['status'] ?? '')),
                'amount' => (string) ($refund['amount']['value'] ?? $amount),
                'currency' => strtoupper((string) ($refund['amount']['currency'] ?? $currency)),
            ]);
        } catch (Throwable $exception) {
            $this->logFailure('Could not create refund', $exception);
            $event->setArgument('error', $exception->getMessage());
        }
    }

    private function client(): MollieClient
    {
        $testMode = (bool) (int) $this->params->get('test_mode', 1);
        $key = trim((string) $this->params->get($testMode ? 'test_api_key' : 'live_api_key', ''));

        return new MollieClient($key, $testMode, self::USER_AGENT);
    }

    private function debug(string $message): void
    {
        if ((bool) (int) $this->params->get('debug', 0)) {
            Log::add($message, Log::DEBUG, self::LOG_CATEGORY);
        }
    }

    private function logFailure(string $context, Throwable $exception): void
    {
        Log::add($context . ': ' . $exception->getMessage(), Log::ERROR, self::LOG_CATEGORY);
    }
}
