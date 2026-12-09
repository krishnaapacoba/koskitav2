<?php
// Endpoint cron: pengingat & pelepasan hold kamar (jadwalkan tiap 5 menit via cron eksternal).
$secret = (string)getenv('CRON_SECRET');
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($secret !== '' && !hash_equals('Bearer ' . $secret, $auth)) {
    http_response_code(401);
    exit('Unauthorized');
}
define('KOSKITA_CRON', true);
require __DIR__ . '/../../cron/hold_expiry.php';
