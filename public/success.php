<?php

function m2upay_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$orderId = isset($_GET['order_id']) ? $_GET['order_id'] : '';
$amount = isset($_GET['amount']) ? $_GET['amount'] : '';
$transactionRef = isset($_GET['transaction_ref']) ? $_GET['transaction_ref'] : '';
$message = isset($_GET['message']) ? $_GET['message'] : 'Payment completed successfully.';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Success</title>
</head>
<body>
    <h1>Payment Success</h1>
    <p><strong>Order ID:</strong> <?php echo m2upay_h($orderId); ?></p>
    <p><strong>Amount:</strong> <?php echo m2upay_h($amount); ?></p>
    <p><strong>Transaction Reference:</strong> <?php echo m2upay_h($transactionRef); ?></p>
    <p><strong>Status:</strong> success</p>
    <p><strong>Message:</strong> <?php echo m2upay_h($message); ?></p>
</body>
</html>
