<?php

namespace M2UPay;

class M2UPayClient
{
    protected $config;
    protected $logger;
    protected $encryption;
    protected $checkout;

    public function __construct(array $config, M2UPayLogger $logger = null)
    {
        $this->config = $config;
        $this->logger = $logger ? $logger : new M2UPayLogger($this->getConfigValue('log_path', __DIR__ . '/../logs'));
        $this->encryption = new M2UPayEncryption($this->config, $this->logger);
        $this->checkout = new M2UPayCheckout($this->config, $this->logger, $this->encryption);
    }

    public function createPayment(array $requestData)
    {
        return $this->checkout->prepare($requestData);
    }

    public function getConfig()
    {
        return $this->config;
    }

    protected function getConfigValue($key, $default = null)
    {
        if (isset($this->config[$key])) {
            return $this->config[$key];
        }

        return $default;
    }
}
