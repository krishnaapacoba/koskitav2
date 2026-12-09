<?php
// Endpoint cron harian: pengingat tagihan. Dipanggil Vercel Cron / cron eksternal.
$secret = (string)getenv('CRON_SECRET');
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($secret !== '' && !hash_equals('Bearer ' . $secret, $auth)) {
    http_response_code(401);
    exit('Unauthorized');
}
define('KOSKITA_CRON', true);
require __DIR__ . '/../../cron/billing_reminder.php';
