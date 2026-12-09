<?php
// Front controller untuk Vercel Serverless (runtime vercel-php).
// Semua request dialihkan ke sini lewat vercel.json; REQUEST_URI asli tetap dipertahankan.

$root = dirname(__DIR__);

$uri = $_SERVER['REQUEST_URI'] ?? '/';
if ($uri === '' || $uri === '/api/index.php') {
    foreach (['HTTP_X_FORWARDED_URI', 'HTTP_X_ORIGINAL_URI', 'REDIRECT_URL'] as $h) {
        if (!empty($_SERVER[$h])) { $uri = $_SERVER[$h]; break; }
    }
}

$path = parse_url($uri, PHP_URL_PATH);
$path = '/' . ltrim((string)$path, '/');
if ($path === '/' || $path === '') $path = '/index.php';
$path = rawurldecode($path);

// Tolak path berbahaya / selain skrip PHP.
if (strpos($path, "\0") !== false
    || strpos($path, '..') !== false
    || !preg_match('#^/[A-Za-z0-9_\-/]+\.php$#', $path)) {
    http_response_code(404);
    exit('Not found');
}

$target = realpath($root . $path);
if ($target === false
    || strpos($target, $root . DIRECTORY_SEPARATOR) !== 0
    || !is_file($target)) {
    http_response_code(404);
    exit('Not found');
}

$rel = str_replace('\\', '/', substr($target, strlen($root) + 1));
$rootScripts = [
    'index.php', 'login.php', 'logout.php', 'register.php', 'booking.php',
    'onboarding.php', 'first_payment.php', 'mailbox.php', 'file.php',
];
$allowed = in_array($rel, $rootScripts, true)
    || preg_match('#^(admin|tenant|superadmin)/[A-Za-z0-9_\-]+\.php$#', $rel) === 1;
if (!$allowed) {
    http_response_code(404);
    exit('Not found');
}

$_SERVER['SCRIPT_NAME'] = $path;
$_SERVER['SCRIPT_FILENAME'] = $target;
$_SERVER['PHP_SELF'] = $path;

require $target;
