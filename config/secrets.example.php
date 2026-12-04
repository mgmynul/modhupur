<?php
declare(strict_types=1);

// Copy this file to config/secrets.php and fill in your credentials
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'modhupur_db',
    'db_user' => 'root',
    'db_pass' => '',

    'bkash_base_url' => 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout',
    'bkash_username' => '',
    'bkash_password' => '',
    'bkash_app_key' => '',
    'bkash_app_secret' => '',
    'bkash_default_payer' => '01700000000',
];
