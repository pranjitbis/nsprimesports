<?php
/**
 * NS Prime Sports - Razorpay Payment Gateway Integration Service
 * Supports Test Mode (rzp_test_*) & Live Mode (rzp_live_*) editable from Super Admin Settings.
 */

require_once __DIR__ . '/functions.php';

class RazorpayService {
    private const API_BASE = 'https://api.razorpay.com/v1/';

    /**
     * Read current Razorpay settings from website_settings.
     */
    public static function getConfig(): array {
        $enabled = getSetting('enable_razorpay', '1') === '1';
        $mode = strtolower(trim(getSetting('razorpay_mode', 'test')));
        if (!in_array($mode, ['test', 'live'], true)) {
            $mode = 'test';
        }

        $keyId = trim(getSetting('razorpay_key_id', ''));
        $keySecret = trim(getSetting('razorpay_key_secret', ''));
        $webhookSecret = trim(getSetting('razorpay_webhook_secret', ''));
        $currency = strtoupper(trim(getSetting('currency_code', 'INR'))) ?: 'INR';

        $configured = ($keyId !== '' && $keySecret !== '');
        $keyPrefixMode = null;
        if (str_starts_with($keyId, 'rzp_test_')) {
            $keyPrefixMode = 'test';
        } elseif (str_starts_with($keyId, 'rzp_live_')) {
            $keyPrefixMode = 'live';
        }

        $keyMismatch = ($configured && $keyPrefixMode !== null && $keyPrefixMode !== $mode);

        return [
            'enabled'         => $enabled,
            'mode'            => $mode,
            'key_id'          => $keyId,
            'key_secret'      => $keySecret,
            'webhook_secret'  => $webhookSecret,
            'currency'        => $currency,
            'configured'      => $configured,
            'key_prefix_mode' => $keyPrefixMode,
            'key_mismatch'    => $keyMismatch,
        ];
    }

    /**
     * Execute an authenticated HTTPS request against Razorpay REST API v1.
     */
    public static function request(
        string $method,
        string $endpoint,
        ?array $payload = null,
        ?string $customKeyId = null,
        ?string $customKeySecret = null
    ): array {
        $cfg = self::getConfig();
        $keyId = trim($customKeyId ?? $cfg['key_id']);
        $keySecret = trim($customKeySecret ?? $cfg['key_secret']);

        if ($keyId === '' || $keySecret === '') {
            return [
                'success'   => false,
                'http_code' => 0,
                'data'      => null,
                'error'     => 'Razorpay Key ID and Key Secret are required.',
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'success'   => false,
                'http_code' => 0,
                'data'      => null,
                'error'     => 'PHP cURL extension is not enabled on the server.',
            ];
        }

        $url = self::API_BASE . ltrim($endpoint, '/');
        $ch = curl_init($url);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        $methodUpper = strtoupper($method);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => $keyId . ':' . $keySecret,
            CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($methodUpper === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? []));
        } elseif ($methodUpper !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $methodUpper);
            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            }
        }

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErr !== '') {
            return [
                'success'   => false,
                'http_code' => $httpCode,
                'data'      => null,
                'error'     => 'Network error connecting to Razorpay: ' . ($curlErr ?: 'Empty response'),
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [
                'success'   => false,
                'http_code' => $httpCode,
                'data'      => null,
                'error'     => 'Invalid JSON response from Razorpay (HTTP ' . $httpCode . ').',
            ];
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success'   => true,
                'http_code' => $httpCode,
                'data'      => $decoded,
                'error'     => null,
            ];
        }

        $apiMsg = $decoded['error']['description']
            ?? $decoded['error']['reason']
            ?? ('Razorpay API error (HTTP ' . $httpCode . ')');

        return [
            'success'   => false,
            'http_code' => $httpCode,
            'data'      => $decoded,
            'error'     => $apiMsg,
        ];
    }

    /**
     * Test live Razorpay authentication credentials (used in Super Admin Settings).
     */
    public static function testConnection(?string $customKeyId = null, ?string $customKeySecret = null): array {
        $cfg = self::getConfig();
        $keyId = trim($customKeyId ?? $cfg['key_id']);
        $keySecret = trim($customKeySecret ?? $cfg['key_secret']);

        if ($keyId === '' || $keySecret === '') {
            return [
                'success'       => false,
                'message'       => 'Please enter both Razorpay Key ID and Key Secret first.',
                'detected_mode' => null,
                'http_code'     => 0,
            ];
        }

        $detectedMode = str_starts_with($keyId, 'rzp_live_') ? 'live' : (str_starts_with($keyId, 'rzp_test_') ? 'test' : 'unknown');
        $res = self::request('GET', 'payments?count=1', null, $keyId, $keySecret);

        if ($res['success']) {
            return [
                'success'       => true,
                'message'       => 'Connected! Razorpay API accepted your credentials (' . strtoupper($detectedMode) . ' key verified).',
                'detected_mode' => $detectedMode,
                'http_code'     => $res['http_code'],
            ];
        }

        return [
            'success'       => false,
            'message'       => $res['error'] ?: 'Authentication failed. Check your Razorpay Key ID & Key Secret.',
            'detected_mode' => $detectedMode,
            'http_code'     => $res['http_code'],
        ];
    }

    /**
     * Create a Razorpay Order for server-side verified checkout.
     */
    public static function createOrder(float $amountMajor, string $receipt, array $notes = []): array {
        $cfg = self::getConfig();
        if (!$cfg['configured']) {
            return ['success' => false, 'error' => 'Razorpay API keys are not configured in Admin Settings.'];
        }

        $amountSubunits = (int)round($amountMajor * 100);
        if ($amountSubunits < 100) {
            return ['success' => false, 'error' => 'Minimum online order amount for Razorpay is ₹1.00.'];
        }

        $payload = [
            'amount'          => $amountSubunits,
            'currency'        => $cfg['currency'],
            'receipt'         => substr($receipt, 0, 40),
            'payment_capture' => 1,
        ];
        if (!empty($notes)) {
            $payload['notes'] = array_slice($notes, 0, 15, true);
        }

        $res = self::request('POST', 'orders', $payload);
        if (!$res['success'] || empty($res['data']['id'])) {
            return [
                'success' => false,
                'error'   => $res['error'] ?? 'Could not initialize Razorpay order.',
                'data'    => $res['data'],
            ];
        }

        return [
            'success' => true,
            'order'   => $res['data'],
        ];
    }

    /**
     * Fetch a Razorpay payment record directly from Razorpay servers.
     */
    public static function fetchPayment(string $paymentId): array {
        if (!preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId)) {
            return ['success' => false, 'error' => 'Invalid Razorpay payment ID format.'];
        }
        return self::request('GET', 'payments/' . urlencode($paymentId));
    }

    /**
     * Capture an authorized Razorpay payment if auto-capture did not trigger.
     */
    public static function capturePayment(string $paymentId, int $amountSubunits, string $currency = 'INR'): array {
        return self::request('POST', 'payments/' . urlencode($paymentId) . '/capture', [
            'amount'   => $amountSubunits,
            'currency' => $currency,
        ]);
    }

    /**
     * Verify official Razorpay Checkout HMAC-SHA256 payment signature.
     */
    public static function verifyPaymentSignature(
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature,
        ?string $customSecret = null
    ): bool {
        $secret = trim($customSecret ?? self::getConfig()['key_secret']);
        if ($secret === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
        return hash_equals($expected, $razorpaySignature);
    }

    /**
     * Verify Razorpay Webhook X-Razorpay-Signature header.
     */
    public static function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool {
        $webhookSecret = trim(self::getConfig()['webhook_secret']);
        if ($webhookSecret === '' || $signatureHeader === '' || $rawBody === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        return hash_equals($expected, $signatureHeader);
    }
}
