<?php
// Unggah berkas lama di folder uploads/ ke Supabase Storage.
// Jalankan SEKALI dari lokal:  php database/migrate_uploads_to_storage.php
// Path di database tidak perlu diubah (tetap "uploads/<sub>/<file>").
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/helpers.php';

if (!supabaseConfigured()) {
    fwrite(STDERR, "SUPABASE_URL / SUPABASE_SERVICE_ROLE_KEY belum diisi di .env\n");
    exit(1);
}

$base = realpath(__DIR__ . '/../uploads');
if ($base === false) {
    fwrite(STDERR, "Folder uploads tidak ditemukan.\n");
    exit(1);
}

$mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
$ok = 0; $skip = 0; $fail = 0;

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile()) continue;
    $name = $file->getFilename();
    if ($name === '.htaccess' || $name === '.gitkeep') continue;

    $abs = str_replace('\\', '/', $file->getPathname());
    $rel = 'uploads/' . str_replace('\\', '/', substr($abs, strlen(str_replace('\\', '/', $base)) + 1));
    $b = storageBucketFor($rel);
    if (!$b) { fwrite(STDERR, "SKIP (path tak dikenal): $rel\n"); $skip++; continue; }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $mime = $mimes[$ext] ?? 'application/octet-stream';
    try {
        supabaseUpload($rel, $abs, $mime);
        echo "OK   $rel -> {$b['bucket']}\n";
        $ok++;
    } catch (Throwable $e) {
        fwrite(STDERR, "FAIL $rel : " . $e->getMessage() . "\n");
        $fail++;
    }
}

echo "Selesai: ok=$ok skip=$skip fail=$fail\n";
exit($fail > 0 ? 1 : 0);
