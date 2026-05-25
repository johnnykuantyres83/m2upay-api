<?php

namespace M2UPay;

class M2UPayEncryption
{
    protected $config;
    protected $logger;

    public function __construct(array $config, M2UPayLogger $logger = null)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    public function generate(array $paymentData)
    {
        $sendString = $this->buildSendString($paymentData);
        $merchantKey = $this->normalizeKey($this->getConfigValue('merchant_key'));
        $salt = $this->getConfigValue('salt', 'Maybank2u simple encryption');
        $iterations = (int) $this->getConfigValue('iterations', 2);
        $environment = $this->getConfigValue('environment', 'uat');

        if ($merchantKey === '') {
            throw new \RuntimeException('M2UPAY_MERCHANT_KEY is not configured.');
        }

        if ($this->logger) {
            $this->logger->encryptionRequest(array(
                'environment' => $environment,
                'send_string_preview' => $this->redactSendString($sendString),
                'payee_code' => isset($paymentData['payeeCode']) ? $paymentData['payeeCode'] : '',
                'amount' => isset($paymentData['amount']) ? $paymentData['amount'] : '',
                'ref_number' => isset($paymentData['refNumber']) ? $paymentData['refNumber'] : ''
            ));
        }

        $encrypted = $sendString;
        $i = 0;
        while ($i < $iterations) {
            $encrypted = $this->encryptOnce($salt . $encrypted, $merchantKey);
            $i++;
        }

        $actionUrl = $this->resolveActionUrl($environment);
        $encoded = urlencode($encrypted);

        if ($this->logger) {
            $this->logger->encryptionResponse(array(
                'action_url' => $actionUrl,
                'encrypted_preview' => substr($encoded, 0, 24) . '...'
            ));
        }

        return array(
            'encryptedString' => $encoded,
            'actionUrl' => $actionUrl,
            'sendString' => $sendString,
            'environment' => $environment
        );
    }

    public function buildSendString(array $paymentData)
    {
        $amount = $this->formatAmount(isset($paymentData['amount']) ? $paymentData['amount'] : '');
        $accountNumber = $this->stringValue(isset($paymentData['accountNumber']) ? $paymentData['accountNumber'] : '');
        $payeeCode = $this->stringValue(isset($paymentData['payeeCode']) ? $paymentData['payeeCode'] : '');
        $refNumber = $this->stringValue(isset($paymentData['refNumber']) ? $paymentData['refNumber'] : '');
        $callbackUrl = $this->stringValue(isset($paymentData['callbackUrl']) ? $paymentData['callbackUrl'] : '');

        if ($accountNumber === '' && $refNumber !== '') {
            return 'Login$' . $payeeCode . '$1$' . $amount . '$1$' . $refNumber . '$$$' . $callbackUrl;
        }

        if ($accountNumber !== '' && $refNumber === '') {
            return 'Login$' . $payeeCode . '$1$' . $amount . '$$$1$' . $accountNumber . '$' . $callbackUrl;
        }

        return 'Login$' . $payeeCode . '$1$' . $amount . '$1$' . $refNumber . '$1$' . $accountNumber . '$' . $callbackUrl;
    }

    protected function encryptOnce($value, $secretKey)
    {
        $blockSize = 16;
        $padded = $this->pkcs5Pad($value, $blockSize);
        $encrypted = openssl_encrypt(
            $padded,
            'AES-128-ECB',
            $secretKey,
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING
        );

        if ($encrypted === false) {
            throw new \RuntimeException('Unable to encrypt payment payload.');
        }

        return base64_encode($encrypted);
    }

    protected function pkcs5Pad($plainText, $blockSize)
    {
        $pad = $blockSize - (strlen($plainText) % $blockSize);

        return $plainText . str_repeat(chr($pad), $pad);
    }

    protected function normalizeKey($key)
    {
        $key = trim((string) $key);

        if ($key === '') {
            return '';
        }

        if (preg_match('/^[0-9a-fA-F]{32}$/', $key)) {
            return pack('H*', $key);
        }

        if (strlen($key) >= 16) {
            return substr($key, 0, 16);
        }

        return str_pad($key, 16, "\0");
    }

    protected function resolveActionUrl($environment)
    {
        $actionUrls = $this->getConfigValue('action_urls', array());
        $environment = strtolower(trim((string) $environment));

        if (isset($actionUrls[$environment]) && $actionUrls[$environment] !== '') {
            return $actionUrls[$environment];
        }

        if ($environment === 'production' && isset($actionUrls['production'])) {
            return $actionUrls['production'];
        }

        if ($environment === 'sandbox' && isset($actionUrls['sandbox'])) {
            return $actionUrls['sandbox'];
        }

        if (isset($actionUrls['uat'])) {
            return $actionUrls['uat'];
        }

        return 'https://m2upayuat.maybank2u.com.my/testM2uPayment';
    }

    protected function getConfigValue($key, $default = null)
    {
        if (isset($this->config[$key])) {
            return $this->config[$key];
        }

        return $default;
    }

    protected function formatAmount($amount)
    {
        $amount = trim((string) $amount);

        if ($amount === '') {
            return '0.00';
        }

        return number_format((float) $amount, 2, '.', '');
    }

    protected function stringValue($value)
    {
        return trim((string) $value);
    }

    protected function redactSendString($sendString)
    {
        if (strlen($sendString) <= 24) {
            return $sendString;
        }

        return substr($sendString, 0, 24) . '...';
    }
}
