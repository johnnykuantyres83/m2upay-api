<?php

namespace M2UPay;

class M2UPayCheckout
{
    protected $config;
    protected $logger;
    protected $encryption;

    public function __construct(array $config, M2UPayLogger $logger, M2UPayEncryption $encryption)
    {
        $this->config = $config;
        $this->logger = $logger;
        $this->encryption = $encryption;
    }

    public function prepare(array $requestData)
    {
        $data = $this->normalize($requestData);
        $errors = $this->validate($data);

        if (!empty($errors)) {
            return array(
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $errors
            );
        }

        $paymentRequest = array(
            'amount' => $data['amount'],
            'accountNumber' => $this->getConfigValue('account_number', ''),
            'payeeCode' => $this->getConfigValue('payee_code', ''),
            'refNumber' => $data['order_id'],
            'callbackUrl' => $this->getConfigValue('callback_url', '')
        );

        $this->logger->paymentRequest(array(
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'order_id' => $data['order_id'],
            'item_name' => $data['item_name'],
            'amount' => $data['amount'],
            'remarks' => $data['remarks']
        ));

        $encryption = $this->encryption->generate($paymentRequest);

        return array(
            'success' => true,
            'message' => 'Encrypted payload generated successfully.',
            'order' => $data,
            'paymentRequest' => $paymentRequest,
            'encryptedString' => $encryption['encryptedString'],
            'actionUrl' => $encryption['actionUrl'],
            'environment' => $encryption['environment'],
            'subService' => $this->getConfigValue('sub_service', 'OT')
        );
    }

    public function normalize(array $requestData)
    {
        return array(
            'customer_name' => $this->cleanString($this->getValue($requestData, 'customer_name')),
            'customer_email' => $this->cleanString($this->getValue($requestData, 'customer_email')),
            'customer_phone' => $this->cleanString($this->getValue($requestData, 'customer_phone')),
            'order_id' => $this->cleanString($this->getValue($requestData, 'order_id')),
            'item_name' => $this->cleanString($this->getValue($requestData, 'item_name')),
            'amount' => $this->cleanString($this->getValue($requestData, 'amount')),
            'remarks' => $this->cleanString($this->getValue($requestData, 'remarks'))
        );
    }

    public function validate(array $data)
    {
        $errors = array();

        $required = array('customer_name', 'customer_email', 'customer_phone', 'order_id', 'item_name', 'amount');
        foreach ($required as $field) {
            if ($data[$field] === '') {
                $errors[$field] = 'This field is required.';
            }
        }

        if ($data['customer_email'] !== '' && !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['customer_email'] = 'Invalid email address.';
        }

        if ($data['amount'] !== '' && !is_numeric($data['amount'])) {
            $errors['amount'] = 'Amount must be numeric.';
        }

        if ($data['amount'] !== '' && (float) $data['amount'] <= 0) {
            $errors['amount'] = 'Amount must be greater than zero.';
        }

        return $errors;
    }

    protected function getValue(array $data, $key)
    {
        if (isset($data[$key])) {
            return $data[$key];
        }

        return '';
    }

    protected function cleanString($value)
    {
        return trim((string) $value);
    }

    protected function getConfigValue($key, $default = null)
    {
        if (isset($this->config[$key])) {
            return $this->config[$key];
        }

        return $default;
    }
}
