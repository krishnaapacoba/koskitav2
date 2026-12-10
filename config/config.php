<?php
// ====== Konfigurasi KosKita ======
// Semua nilai sensitif dibaca dari environment variables.
// Di local: isi berkas .env (tidak di-commit). Di Vercel: Settings > Environment Variables.

// Muat .env lokal bila ada (di Vercel env var asli sudah tersedia via getenv()).
$__envFile = dirname(__DIR__) . '/.env';
if (is_file($__envFile)) {
    foreach (file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $__line) {
        $__line = trim($__line);
        if ($__line === '' || str_starts_with($__line, '#') || !str_contains($__line, '=')) {
            continue;
        }
        [$__k, $__v] = explode('=', $__line, 2);
        $__k = trim($__k);
        $__v = trim($__v, " \t\n\r\0\x0B\"'");
        if ($__k !== '' && getenv($__k) === false) {
            putenv("{$__k}={$__v}");
            $_ENV[$__k] = $__v;
        }
    }
    unset($__line, $__k, $__v);
}
unset($__envFile);

// Pembaca env dengan default.
function __koskita_env(string $key, ?string $default = null): ?string {
    $v = getenv($key);
    return $v === false ? $default : $v;
}

define('DB_HOST', (string)__koskita_env('DB_HOST', ''));
define('DB_PORT', (string)__koskita_env('DB_PORT', '5432'));
define('DB_NAME', (string)__koskita_env('DB_NAME', ''));
define('DB_USER', (string)__koskita_env('DB_USER', ''));
define('DB_PASS', (string)__koskita_env('DB_PASS', ''));

// Supabase Storage (untuk unggahan berkas di lingkungan serverless).
define('SUPABASE_URL', rtrim((string)__koskita_env('SUPABASE_URL', ''), '/'));
define('SUPABASE_SERVICE_ROLE_KEY', (string)__koskita_env('SUPABASE_SERVICE_ROLE_KEY', ''));
define('SUPABASE_BUCKET_PUBLIC', (string)__koskita_env('SUPABASE_BUCKET_PUBLIC', 'koskita-public'));
define('SUPABASE_BUCKET_PRIVATE', (string)__koskita_env('SUPABASE_BUCKET_PRIVATE', 'koskita-private'));

define('APP_DEBUG', filter_var((string)__koskita_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('APP_URL', rtrim((string)__koskita_env('APP_URL', ''), '/'));
define('MAX_UPLOAD', 4 * 1024 * 1024);     // 4 MB per file (limit body Vercel Functions ~4.5 MB)
define('HOLD_DURATION_HOURS', 12);         // batas waktu calon penghuni mengunggah berkas sejak booking
define('HOLD_REMINDER_HOURS', 3);          // kirim pengingat sekian jam sebelum hold kedaluwarsa

date_default_timezone_set('Asia/Jakarta');

// Kontrol error: di produksi (APP_DEBUG=false) jangan tampilkan notice/warning ke output
// agar tidak merusak header() (mis. notice deprecation PHP 8.5). Tetap dicatat ke log.
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// BASE_URL: prefix path aplikasi.
// - Vercel (serverless, root domain): '' kecuali di-override lewat env BASE_URL.
// - Lokal: deteksi otomatis seperti sebelumnya (mis. "/koskita" di XAMPP/Laragon).
$__forcedBase = getenv('BASE_URL');
if ($__forcedBase !== false) {
    define('BASE_URL', rtrim($__forcedBase, '/'));
} elseif (getenv('VERCEL') !== false) {
    define('BASE_URL', '');
} else {
    $__root = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $__app  = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    define('BASE_URL', ($__root !== '' && strpos($__app, $__root) === 0) ? substr($__app, strlen($__root)) : '');
    unset($__root, $__app);
}
unset($__forcedBase);
