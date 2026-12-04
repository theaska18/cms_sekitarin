<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$env = strtolower((string) (getenv('DUITKU_ENV') ?: 'sandbox'));

$config['duitku_env'] = $env === 'production' ? 'production' : 'sandbox';
$config['duitku_merchant_code'] = (string) (getenv('DUITKU_MERCHANT_CODE') ?: '');
$config['duitku_api_key'] = (string) (getenv('DUITKU_API_KEY') ?: '');
$config['duitku_callback_url'] = (string) (getenv('DUITKU_CALLBACK_URL')
    ?: 'https://sekitarin.ckamal.com/api/v1/callback');
$config['duitku_return_url'] = (string) (getenv('DUITKU_RETURN_URL')
    ?: 'https://sekitarin.ckamal.com/');
$config['duitku_inquiry_url'] = $config['duitku_env'] === 'production'
    ? 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry'
    : 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry';
$config['duitku_methods_url'] = $config['duitku_env'] === 'production'
    ? 'https://passport.duitku.com/webapi/api/merchant/paymentmethod/getpaymentmethod'
    : 'https://sandbox.duitku.com/webapi/api/merchant/paymentmethod/getpaymentmethod';
