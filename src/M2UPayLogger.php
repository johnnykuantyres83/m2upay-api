<?php

namespace M2UPay;

class M2UPayLogger
{
    protected $logPath;

    public function __construct($logPath)
    {
        $this->logPath = rtrim($logPath, DIRECTORY_SEPARATOR);
        $this->ensureDirectory();
    }

    public function info($message, array $context = array())
    {
        $this->write('INFO', $message, $context);
    }

    public function error($message, array $context = array())
    {
        $this->write('ERROR', $message, $context);
    }

    public function paymentRequest(array $context)
    {
        $this->info('payment_request', $context);
    }

    public function encryptionRequest(array $context)
    {
        $this->info('encryption_request', $context);
    }

    public function encryptionResponse(array $context)
    {
        $this->info('encryption_response', $context);
    }

    public function callbackResponse(array $context)
    {
        $this->info('callback_response', $context);
    }

    protected function write($level, $message, array $context = array())
    {
        $line = sprintf(
            "[%s] [%s] %s %s%s",
            date('c'),
            $level,
            $message,
            $this->encodeContext($context),
            PHP_EOL
        );

        file_put_contents($this->logFile(), $line, FILE_APPEND);
    }

    protected function encodeContext(array $context)
    {
        $sanitized = $this->sanitize($context);
        $json = json_encode($sanitized);

        if ($json === false) {
            $json = '{"error":"unable_to_encode_context"}';
        }

        return $json;
    }

    protected function sanitize(array $context)
    {
        $redactedKeys = array(
            'merchant_key',
            'secret',
            'secret_key',
            'password',
            'token'
        );

        $sanitized = array();
        foreach ($context as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);
                continue;
            }

            if (in_array(strtolower((string) $key), $redactedKeys, true)) {
                $sanitized[$key] = '[redacted]';
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    protected function ensureDirectory()
    {
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0777, true);
        }
    }

    protected function logFile()
    {
        return $this->logPath . DIRECTORY_SEPARATOR . 'm2upay.log';
    }
}
