<?php

return array(
    'environment' => getenv('M2UPAY_ENV') ? getenv('M2UPAY_ENV') : 'uat',
    'payee_code' => getenv('M2UPAY_PAYEE_CODE') ? getenv('M2UPAY_PAYEE_CODE') : '',
    'merchant_key' => getenv('M2UPAY_MERCHANT_KEY') ? getenv('M2UPAY_MERCHANT_KEY') : '',
    'account_number' => getenv('M2UPAY_ACCOUNT_NUMBER') ? getenv('M2UPAY_ACCOUNT_NUMBER') : '',
    'return_url' => getenv('M2UPAY_RETURN_URL') ? getenv('M2UPAY_RETURN_URL') : 'http://localhost/m2upay-api/public/success.php',
    'callback_url' => getenv('M2UPAY_CALLBACK_URL') ? getenv('M2UPAY_CALLBACK_URL') : 'http://localhost/m2upay-api/public/response.php',
    'log_path' => __DIR__ . '/../logs',
    'salt' => 'Maybank2u simple encryption',
    'iterations' => 2,
    'sub_service' => '',
    'action_urls' => array(
        'uat' => 'https://m2upayuat1.maybank2u.com.my/testM2uPayment', //please verify with m2upay's latest document on this url
        'production' => 'https://www.maybank2u.com.my/mbb/m2u/m90061_enc/m2uMerchantLogin.do',
        'sandbox' => 'https://api1.maybanksandbox.com/v1.0/testM2uPayment'
    )
);
