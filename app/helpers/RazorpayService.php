<?php
declare(strict_types=1);

/**
 * Razorpay Integration Service
 * Reads API keys from global settings first, falling back to config/config.php.
 */
final class RazorpayService
{
    public static function credentials(): array
    {
        $keyId         = self::setting('razorpay_key_id') ?: (string) Config::get('razorpay.key_id', '');
        $keySecret     = self::setting('razorpay_key_secret') ?: (string) Config::get('razorpay.key_secret', '');
        $webhookSecret = self::setting('razorpay_webhook_secret') ?: (string) Config::get('razorpay.webhook_secret', '');

        return [
            'key_id'         => trim($keyId),
            'key_secret'     => trim($keySecret),
            'webhook_secret' => trim($webhookSecret),
            'configured'     => trim($keyId) !== '' && trim($keySecret) !== '',
        ];
    }

    /**
     * Create a Razorpay Order via REST API.
     */
    public static function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        $creds = self::credentials();
        if (!$creds['configured']) {
            throw new RuntimeException('Razorpay keys are not configured yet. Use Manual UPI/Bank transfer or configure Razorpay keys in Super Admin settings.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required for Razorpay API calls.');
        }

        $payload = json_encode([
            'amount'          => $amountPaise,
            'currency'        => 'INR',
            'receipt'         => $receipt,
            'payment_capture' => 1,
            'notes'           => $notes,
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_USERPWD        => $creds['key_id'] . ':' . $creds['key_secret'],
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 20,
        ]);

        $responseBody = curl_exec($ch);
        $httpCode     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError    = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            throw new RuntimeException('Razorpay connection failed: ' . $curlError);
        }

        $decoded = json_decode($responseBody, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || empty($decoded['id'])) {
            $errMsg = $decoded['error']['description'] ?? 'Failed to create Razorpay order.';
            throw new RuntimeException($errMsg);
        }

        return $decoded;
    }

    public static function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $creds = self::credentials();
        if ($creds['key_secret'] === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $creds['key_secret']);
        return hash_equals($expected, $signature);
    }

    public static function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $creds = self::credentials();
        if ($creds['webhook_secret'] === '' || $rawBody === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $creds['webhook_secret']);
        return hash_equals($expected, $signature);
    }

    private static function setting(string $key): string
    {
        try {
            $val = Database::fetchColumn('SELECT value FROM settings WHERE `key` = :k LIMIT 1', [':k' => $key]);
            return is_string($val) ? $val : '';
        } catch (Throwable $e) {
            return '';
        }
    }
}
