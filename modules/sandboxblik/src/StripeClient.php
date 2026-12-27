<?php

declare(strict_types=1);

namespace KartonyWisnik\SandboxBlik;

/**
 * The two calls a BLIK payment needs. A live key is refused here, so nothing in this module can take real money, whatever
 * stands in the settings.
 *
 * @phpstan-type Payment array{id: string, status: string, amount: int}
 */
final class StripeClient
{
    private const ADDRESS = 'https://api.stripe.com/v1/payment_intents';
    private const API_VERSION = '2026-09-30.endive';
    private const TIMEOUT_SECONDS = 15;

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

    /** Stripe counts in the smallest unit. */
    public static function inGrosze(float $zlotys): int
    {
        return (int) round($zlotys * 100);
    }

    /**
     * Stripe gets the amount, the number of the cart and the code, nothing about the customer.
     *
     * @param string $onceKey the same key sent twice starts one payment
     *
     * @return Payment
     */
    public function start(int $grosze, string $blikCode, int $cartId, string $onceKey): array
    {
        return $this->call(self::ADDRESS, ['Idempotency-Key: ' . $onceKey], [
            'amount' => $grosze,
            'currency' => 'pln',
            'automatic_payment_methods' => ['enabled' => 'true', 'allow_redirects' => 'never'],
            'payment_method_data' => ['type' => 'blik'],
            'payment_method_options' => ['blik' => ['code' => $blikCode]],
            'confirm' => 'true',
            'metadata' => ['cart_id' => $cartId],
        ]);
    }

    /** @return Payment */
    public function read(string $paymentId): array
    {
        return $this->call(self::ADDRESS . '/' . rawurlencode($paymentId), []);
    }

    /**
     * @param list<string> $headers
     * @param array<string, mixed>|null $fields sent with POST when given
     *
     * @return Payment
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

        $payment = json_decode($reply, true);
        if (curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200 || !isset($payment['id'], $payment['status'], $payment['amount'])) {
            throw new StripeError((string) ($payment['error']['message'] ?? 'Unexpected answer from Stripe.'));
        }

        return $payment;
    }
}
