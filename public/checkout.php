<?php

$config = require_once dirname(__FILE__) . '/../config/m2upay.php';
require_once dirname(__FILE__) . '/../src/M2UPayLogger.php';
require_once dirname(__FILE__) . '/../src/M2UPayEncryption.php';
require_once dirname(__FILE__) . '/../src/M2UPayCheckout.php';
require_once dirname(__FILE__) . '/../src/M2UPayClient.php';

use M2UPay\M2UPayClient;
use M2UPay\M2UPayLogger;

$logger = new M2UPayLogger($config['log_path']);
$client = new M2UPayClient($config, $logger);

$defaults = array(
    'customer_name' => '',
    'customer_email' => '',
    'customer_phone' => '',
    'order_id' => date('YmdHis'),
    'item_name' => 'Demo Item',
    'amount' => '60.00',
    'remarks' => 'Maybank2u Pay sample checkout'
);

function m2upay_h($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maybank2u Pay Checkout</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            color: #1f2937;
            margin: 0;
            padding: 24px;
        }
        .wrap {
            max-width: 920px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
            padding: 24px;
        }
        h1 {
            margin-top: 0;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
        }
        input, textarea, select {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            background: #fff;
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        .actions {
            margin-top: 18px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        button {
            border: 0;
            border-radius: 999px;
            padding: 12px 18px;
            font-weight: bold;
            cursor: pointer;
        }
        .primary {
            background: #0f766e;
            color: #fff;
        }
        .secondary {
            background: #e2e8f0;
            color: #0f172a;
        }
        .notice {
            margin-bottom: 16px;
            padding: 12px 14px;
            background: #ecfeff;
            border: 1px solid #a5f3fc;
            border-radius: 8px;
        }
        .error {
            color: #b91c1c;
            margin-top: 6px;
            font-size: 13px;
        }
        .status {
            margin-top: 16px;
            white-space: pre-wrap;
            font-family: Consolas, Monaco, monospace;
            font-size: 13px;
            background: #0f172a;
            color: #dbeafe;
            padding: 12px;
            border-radius: 8px;
            min-height: 36px;
        }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Maybank2u Pay Checkout</h1>
    <div class="notice">
        Fill in the order details, generate an encrypted payload, then continue to the Maybank2u Pay flow.
    </div>

    <form id="m2upay-checkout-form" method="post" action="encrypt.php" novalidate>
        <div class="grid">
            <div>
                <label for="customer_name">Customer name</label>
                <input type="text" id="customer_name" name="customer_name" value="<?php echo m2upay_h($defaults['customer_name']); ?>" required>
            </div>
            <div>
                <label for="customer_email">Customer email</label>
                <input type="email" id="customer_email" name="customer_email" value="<?php echo m2upay_h($defaults['customer_email']); ?>" required>
            </div>
            <div>
                <label for="customer_phone">Customer phone</label>
                <input type="text" id="customer_phone" name="customer_phone" value="<?php echo m2upay_h($defaults['customer_phone']); ?>" required>
            </div>
            <div>
                <label for="order_id">Order ID</label>
                <input type="text" id="order_id" name="order_id" value="<?php echo m2upay_h($defaults['order_id']); ?>" required>
            </div>
            <div>
                <label for="item_name">Item name</label>
                <input type="text" id="item_name" name="item_name" value="<?php echo m2upay_h($defaults['item_name']); ?>" required>
            </div>
            <div>
                <label for="amount">Total amount</label>
                <input type="text" id="amount" name="amount" value="<?php echo m2upay_h($defaults['amount']); ?>" required>
            </div>
        </div>

        <div style="margin-top: 16px;">
            <label for="remarks">Remarks / description</label>
            <textarea id="remarks" name="remarks"><?php echo m2upay_h($defaults['remarks']); ?></textarea>
        </div>

        <div class="actions">
            <button class="primary" type="submit">Pay with Maybank2u Pay</button>
            <button class="secondary" type="reset">Reset</button>
        </div>
    </form>

    <div id="m2upay"></div>
    <div class="status" id="checkout-status">Idle.</div>
</div>

<script src="assets/js/m2upay.js"></script>
<script>
(function() {
    var form = document.getElementById('m2upay-checkout-form');
    var statusBox = document.getElementById('checkout-status');

    function setStatus(message) {
        statusBox.textContent = message;
    }

    form.addEventListener('submit', function(event) {
        event.preventDefault();
        setStatus('Preparing payment request...');

        var formData = new FormData(form);
        var xhr = new XMLHttpRequest();

        xhr.open('POST', 'encrypt.php', true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function() {
            if (xhr.readyState !== 4) {
                return;
            }

            if (xhr.status !== 200) {
                setStatus('Encrypt endpoint returned HTTP ' + xhr.status);
                return;
            }

            var response = {};
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                setStatus('Invalid JSON response from encrypt.php');
                return;
            }

            if (!response.success) {
                setStatus(response.message || 'Payment request failed validation.');
                return;
            }

            setStatus('Opening Maybank2u Pay popup...');
            m2upay.initPayment(response.encryptedString, response.actionUrl, response.subService || 'OT');
        };

        xhr.send(formData);
    });
})();
</script>
</body>
</html>
