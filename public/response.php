<?php

$config = require_once dirname(__FILE__) . '/../config/m2upay.php';
require_once dirname(__FILE__) . '/../src/M2UPayLogger.php';
require_once dirname(__FILE__) . '/../src/M2UPayResponseHandler.php';

use M2UPay\M2UPayLogger;
use M2UPay\M2UPayResponseHandler;

$logger = new M2UPayLogger($config['log_path']);
$handler = new M2UPayResponseHandler($config, $logger);

$requestData = array_merge($_GET, $_POST);
$rawBody = file_get_contents('php://input');

$result = $handler->handle($requestData, $rawBody);
$target = $handler->getRedirectTarget($result);
$url = $target[0];
$params = $target[1];

$query = http_build_query($params);

header('Location: ' . $url . ($query !== '' ? '?' . $query : ''));
exit;
