<?php

declare(strict_types=1);

namespace KartonyWisnik\SandboxCard;

/**
 * The payment page of a Stripe sandbox. Card numbers are typed there, so none ever reaches this shop. A live key is refused
 * here, so nothing in this module can take real money, whatever stands in the settings.
 *
 * @phpstan-type Session array{id: string, url: ?string, payment_status: string, amount_total: int, currency: string, payment_intent: ?string, metadata: array<string, string>}
 */
final class StripeCheckout
{
    private const ADDRESS = 'https://api.stripe.com/v1/checkout/sessions';
    private const API_VERSION = '2026-09-30.endive';
    private const TIMEOUT_SECONDS = 15;
    /** Without an address Stripe asks for one, and a demo shop has no use for it. */
    private const NOBODYS_EMAIL = 'visitor@example.com';

    public function __construct(#[\SensitiveParameter] private readonly string $secretKey)
    {
        if (!self::isTestKey($secretKey)) {
            throw new StripeError('Only a Stripe test key is accepted.');
        }
    }

    public static function isTestKey(#[\SensitiveParameter] string $secretKey): bool
    {
        return (bool) preg_match('/^[rs]k_test_\w+$/', $secretKey);
    }

    public static function isSessionId(string $text): bool
    {
        return (bool) preg_match('/^cs_test_\w+$/', $text);
    }

    /** Stripe counts in the smallest unit. */
    public static function inPence(float $amount): int
    {
        return (int) round($amount * 100);
    }

    /**
     * Stripe gets the amount and the number of the cart, nothing about the customer.
     *
     * @param array{shop: string, name: string, pence: int, currency: string, cart_id: int} $order
     * @param array{paid: string, left: string} $addresses where the customer comes back to
     * @param string $onceKey the same key sent twice opens one page
     *
     * @return Session
     */
    public function open(array $order, array $addresses, string $onceKey): array
    {
        return $this->call(self::ADDRESS, ['Idempotency-Key: ' . $onceKey], [
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'wallet_options' => ['link' => ['display' => 'never']],
            // Stripe would offer to pay in the money of the visitor's country, and the amount has to match the cart.
            'adaptive_pricing' => ['enabled' => 'false'],
            'branding_settings' => ['display_name' => $order['shop']],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($order['currency']),
                    'unit_amount' => $order['pence'],
                    'product_data' => ['name' => $order['name']],
                ],
            ]],
            'customer_email' => self::NOBODYS_EMAIL,
            'metadata' => ['cart_id' => $order['cart_id']],
            'success_url' => $addresses['paid'],
            'cancel_url' => $addresses['left'],
        ]);
    }

    /** @return Session */
    public function read(string $sessionId): array
    {
        return $this->call(self::ADDRESS . '/' . rawurlencode($sessionId), []);
    }

    /**
     * @param list<string> $headers
     * @param array<string, mixed>|null $fields sent with POST when given
     *
     * @return Session
     */
    private function call(string $address, array $headers, ?array $fields = null): array
    {
        $request = curl_init($address);
        curl_setopt_array($request, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->secretKey, 'Stripe-Version: ' . self::API_VERSION, ...$headers],
        ]);
        if ($fields !== null) {
            curl_setopt($request, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        $reply = curl_exec($request);
        if (!is_string($reply)) {
            throw new StripeError('No answer: ' . curl_error($request));
        }

        $session = json_decode($reply, true);
        if (curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200 || !isset($session['id'], $session['payment_status'], $session['amount_total'])) {
            throw new StripeError((string) ($session['error']['message'] ?? 'Unexpected answer from Stripe.'));
        }

        return $session;
    }
}
