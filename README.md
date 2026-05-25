# Maybank2u Pay Demo API

Standalone PHP 5.6-compatible Maybank2u Pay demo integration.

## Purpose

This project isolates the M2U Pay flow into a small, standalone PHP module:

- checkout form
- encryption payload generation
- Maybank2u Pay popup trigger
- callback handling
- success, failed, and cancel pages
- request/response logging

## Folder Structure

```text
config/m2upay.php
public/checkout.php
public/encrypt.php
public/response.php
public/success.php
public/failed.php
public/cancel.php
public/assets/js/m2upay.js
src/M2UPayClient.php
src/M2UPayCheckout.php
src/M2UPayEncryption.php
src/M2UPayResponseHandler.php
src/M2UPayLogger.php
logs/
composer.json
```

## Setup

1. Put this project under your web root.
2. Edit `config/m2upay.php` and set:
   - `environment`
   - `payee_code`
   - `merchant_key`
   - `account_number` if required by your Maybank setup
   - `return_url`
   - `callback_url`
3. Make sure the `logs/` folder is writable by PHP.
4. Open `public/checkout.php` in a browser and test the checkout flow.

## Environment Variables

You can override the config file by setting these environment variables:

- `M2UPAY_ENV`
- `M2UPAY_PAYEE_CODE`
- `M2UPAY_MERCHANT_KEY`
- `M2UPAY_ACCOUNT_NUMBER`
- `M2UPAY_RETURN_URL`
- `M2UPAY_CALLBACK_URL`

## Checkout Flow

1. User fills in the checkout form.
2. `public/encrypt.php` validates the input.
3. `src/M2UPayEncryption.php` generates the encrypted payload.
4. `public/checkout.php` passes the payload to `public/assets/js/m2upay.js`.
5. The Maybank2u Pay popup opens and submits the payment request.

## Callback Flow

1. Maybank returns to `public/response.php`.
2. The response handler logs the raw request.
3. The handler extracts status, order ID, amount, and transaction reference.
4. The request redirects to:
   - `public/success.php`
   - `public/failed.php`
   - `public/cancel.php`

## Logging

Logs are written to:

```text
logs/m2upay.log
```

The logger redacts sensitive values such as secrets and tokens.

## UAT vs Production

The default config ships with safe placeholder values only.

- UAT action URL is configured in `config/m2upay.php`
- Production action URL is also listed there
- Do not store real merchant secrets in the source tree


## Notes for Maybank M2uPay

You still need the official values from Maybank before production use, please contact them to apply.

- UAT payee code
- production payee code
- merchant key / encryption key
- official success, failed, and cancelled response fields
- callback parameter list
- production endpoint confirmation
