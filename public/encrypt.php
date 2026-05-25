<?php

$config = require_once dirname(__FILE__) . '/../config/m2upay.php';
require_once dirname(__FILE__) . '/../src/M2UPayLogger.php';
require_once dirname(__FILE__) . '/../src/M2UPayEncryption.php';
require_once dirname(__FILE__) . '/../src/M2UPayCheckout.php';
require_once dirname(__FILE__) . '/../src/M2UPayClient.php';

use M2UPay\M2UPayClient;
use M2UPay\M2UPayLogger;

header('Content-Type: application/json; charset=UTF-8');

$logger = new M2UPayLogger($config['log_path']);
$client = new M2UPayClient($config, $logger);

$rawBody = file_get_contents('php://input');
$requestData = $_POST;

if (empty($requestData) && $rawBody !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $requestData = $decoded;
    }
}

try {
    $result = $client->createPayment($requestData);
    echo json_encode($result);
} catch (Exception $e) {
    $logger->error('encrypt_endpoint_failed', array(
        'message' => $e->getMessage()
    ));

    echo json_encode(array(
        'success' => false,
        'message' => $e->getMessage()
    ));
}
