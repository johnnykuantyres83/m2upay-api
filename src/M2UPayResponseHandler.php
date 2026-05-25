<?php

namespace M2UPay;

class M2UPayResponseHandler
{
    protected $config;
    protected $logger;

    public function __construct(array $config, M2UPayLogger $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    public function handle(array $requestData, $rawBody = '')
    {
        $this->logger->callbackResponse(array(
            'request' => $requestData,
            'raw_body' => $rawBody
        ));

        $status = $this->getStatus($requestData);
        $orderId = $this->firstValue($requestData, array('order_id', 'orderId', 'refNumber', 'ref_no', 'reference', 'merchantOrderId'));
        $amount = $this->firstValue($requestData, array('amount', 'amt', 'transactionAmount'));
        $transactionRef = $this->firstValue($requestData, array('transaction_ref', 'transactionRef', 'txnRef', 'ref', 'reference_no', 'bankRef', 'bankReference'));
        $message = $this->firstValue($requestData, array('message', 'status_message', 'response_message', 'desc', 'description'));

        return array(
            'status' => $status,
            'order_id' => $orderId,
            'amount' => $amount,
            'transaction_ref' => $transactionRef,
            'message' => $message,
            'request' => $requestData
        );
    }

    public function getRedirectTarget(array $result)
    {
        $status = strtolower($result['status']);
        $params = array(
            'order_id' => $result['order_id'],
            'amount' => $result['amount'],
            'transaction_ref' => $result['transaction_ref'],
            'message' => $result['message']
        );

        if ($status === 'success') {
            return array('success.php', $params);
        }

        if ($status === 'cancelled' || $status === 'canceled' || $status === 'cancel') {
            return array('cancel.php', $params);
        }

        return array('failed.php', $params);
    }

    public function getStatus(array $requestData)
    {
        $statusValue = strtolower(trim((string) $this->firstValue($requestData, array(
            'status',
            'payment_status',
            'txn_status',
            'transactionStatus',
            'result',
            'paymentResult'
        ))));

        if ($statusValue === '') {
            if (!empty($requestData)) {
                return 'failed';
            }

            return 'unknown';
        }

        $successTokens = array('success', 'succeeded', 'approved', 'paid', 'complete', 'completed', '00', 'ok', '0');
        $cancelTokens = array('cancel', 'cancelled', 'canceled', 'aborted', 'void');
        $failedTokens = array('fail', 'failed', 'error', 'declined', 'rejected', 'reject', '99');

        if (in_array($statusValue, $successTokens, true)) {
            return 'success';
        }

        if (in_array($statusValue, $cancelTokens, true)) {
            return 'cancelled';
        }

        if (in_array($statusValue, $failedTokens, true)) {
            return 'failed';
        }

        return $statusValue;
    }

    protected function firstValue(array $data, array $keys)
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return '';
    }
}
