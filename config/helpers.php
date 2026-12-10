<?php
require_once __DIR__ . '/database.php';

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function clean($s): string { return trim(strip_tags((string)$s)); }
function url(string $p = ''): string {
    if ($p !== '' && strpos($p, 'uploads/') === 0) {
        $public = storagePublicUrl($p);
        if ($public !== null) return $public;
    }
    return BASE_URL . '/' . ltrim($p, '/');
}
function absUrl(string $p = ''): string {
    if ($p !== '' && strpos($p, 'uploads/') === 0) {
        $public = storagePublicUrl($p);
        if ($public !== null) return $public;
    }
    if (APP_URL !== '') return APP_URL . '/' . ltrim($p, '/');
    $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function redirect(string $p) {
    header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p)));
    exit;
}
function safeNext(?string $n): ?string {
    if (!$n || !preg_match('#^[A-Za-z0-9_\-/.?=&%\#]+$#', $n) || strpos($n, '..') !== false || strpos($n, '//') !== false || $n[0] === '/') return null;
    return $n;
}
function pgArr(array $ids): string { return '{' . implode(',', array_map('intval', $ids)) . '}'; }

// ---------- flash & CSRF ----------
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_html(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $out .= '<div class="flash flash-' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
    return $out;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman.'); }
}

// ---------- tanggal ----------
const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
function tgl($d): string { if (!$d) return '-'; $t = strtotime($d); return date('j', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y', $t); }
function bulanTahun($d): string { $t = strtotime($d); return BULAN[(int)date('n', $t)] . ' ' . date('Y', $t); }

// ---------- badge ----------
function badge(string $text, string $cls = 'teal'): string { return '<span class="badge badge-' . $cls . '">' . e($text) . '</span>'; }
function statusBadge(string $kind, string $v): string {
    $m = [
        'payment' => ['PENDING' => ['Menunggu verifikasi', 'amber'], 'PAID' => ['Lunas', 'teal'], 'REJECTED' => ['Ditolak', 'red']],
        'doc'     => ['PENDING' => ['Menunggu', 'amber'], 'APPROVED' => ['Disetujui', 'teal'], 'REJECTED' => ['Ditolak', 'red']],
        'ticket'  => ['OPEN' => ['Terbuka', 'amber'], 'IN_PROGRESS' => ['Diproses', 'amber'], 'RESOLVED' => ['Selesai', 'teal']],
        'room'    => ['AVAILABLE' => ['Tersedia', 'teal'], 'ON_HOLD' => ['Ditahan', 'amber'], 'OCCUPIED' => ['Terisi', 'gray']],
    ];
    [$t, $c] = $m[$kind][$v] ?? [$v, 'gray'];
    return badge($t, $c);
}
function kategoriLabel(string $k): string { return ucfirst(strtolower($k)); }
const DOC_LABEL = ['KTP' => 'KTP', 'KK' => 'Kartu Keluarga (KK)', 'BUKU_NIKAH' => 'Buku Nikah', 'LAINNYA' => 'Dokumen lainnya'];

// ---------- upload ----------
function normalizeFiles(string $key): array {
    if (empty($_FILES[$key])) return [];
    $f = $_FILES[$key]; $out = [];
    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $n) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    } elseif ($f['error'] !== UPLOAD_ERR_NO_FILE) $out[] = $f;
    return $out;
}
// ---------- Supabase Storage ----------
function supabaseConfigured(): bool {
    return SUPABASE_URL !== '' && SUPABASE_SERVICE_ROLE_KEY !== '';
}
// Petakan "uploads/<sub>/<name>" ke bucket + object key.
function storageBucketFor(string $rel): ?array {
    if (!preg_match('#^uploads/([a-z]+)/([A-Za-z0-9._-]+)$#', $rel, $m)) return null;
    $sub = $m[1];
    $publicSubs = ['rooms', 'qris'];
    $isPublic = in_array($sub, $publicSubs, true);
    return [
        'bucket' => $isPublic ? SUPABASE_BUCKET_PUBLIC : SUPABASE_BUCKET_PRIVATE,
        'key'    => $sub . '/' . $m[2],
        'public' => $isPublic,
    ];
}
function storagePublicUrl(string $rel): ?string {
    if (!supabaseConfigured()) return null;
    $b = storageBucketFor($rel);
    if (!$b || !$b['public']) return null;
    return SUPABASE_URL . '/storage/v1/object/public/' . $b['bucket'] . '/' . $b['key'];
}
function supabaseRequest(string $method, string $endpoint, ?string $body = null, ?string $contentType = null): array {
    $ch = curl_init(SUPABASE_URL . $endpoint);
    $headers = [
        'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
        'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
    ];
    if ($contentType !== null) $headers[] = 'Content-Type: ' . $contentType;
    $opts = [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ];
    if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    if ($resp === false) throw new RuntimeException('Koneksi ke Supabase Storage gagal: ' . $err);
    return ['status' => $status, 'body' => (string)$resp];
}
function supabaseUpload(string $rel, string $tmp, string $mime): void {
    $b = storageBucketFor($rel);
    if (!$b) throw new RuntimeException('Path unggahan tidak valid.');
    $endpoint = '/storage/v1/object/' . $b['bucket'] . '/' . $b['key'];
    $bytes = file_get_contents($tmp);
    if ($bytes === false) throw new RuntimeException('File sementara tidak terbaca.');
    $ch = curl_init(SUPABASE_URL . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
            'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
            'Content-Type: ' . $mime,
            'x-upsert: true',
        ],
        CURLOPT_POSTFIELDS     => $bytes,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    if ($resp === false) throw new RuntimeException('Koneksi ke Supabase Storage gagal: ' . $err);
    if ($status < 200 || $status >= 300) {
        error_log('[KosKita storage] upload gagal status=' . $status . ' body=' . substr((string)$resp, 0, 500));
        throw new RuntimeException('Unggah ke Supabase Storage gagal (' . $status . ').');
    }
}
function supabaseDelete(string $rel): void {
    $b = storageBucketFor($rel);
    if (!$b) return;
    try {
        supabaseRequest('DELETE', '/storage/v1/object/' . $b['bucket'] . '/' . $b['key']);
    } catch (Throwable $e) {
        error_log('[KosKita storage] Hapus gagal: ' . $e->getMessage());
    }
}
function supabaseDownload(string $rel): ?array {
    $b = storageBucketFor($rel);
    if (!$b) return null;
    $res = supabaseRequest('GET', '/storage/v1/object/' . $b['bucket'] . '/' . $b['key']);
    if ($res['status'] < 200 || $res['status'] >= 300) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($res['body']) ?: 'application/octet-stream';
    return ['body' => $res['body'], 'mime' => $mime];
}

// ---------- upload ----------
function saveUpload(array $f, string $sub, array $allow = ['jpg', 'png', 'webp']): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Gagal mengunggah file.');
    if ($f['size'] > MAX_UPLOAD) throw new RuntimeException('Ukuran file maksimal 4 MB.');
    $mimes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
    $ext = array_search((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']), $mimes, true);
    if (!$ext || !in_array($ext, $allow, true)) throw new RuntimeException('Format file tidak didukung (' . strtoupper(implode('/', $allow)) . ').');
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    $rel = "uploads/$sub/$name";
    if (supabaseConfigured()) {
        supabaseUpload($rel, $f['tmp_name'], $mimes[$ext]);
        return $rel;
    }
    $dir = __DIR__ . '/../uploads/' . $sub;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('File tidak dapat disimpan. Periksa izin folder uploads.');
    return $rel;
}
function deleteFile(?string $rel): void {
    if (!$rel || strpos($rel, 'uploads/') !== 0 || strpos($rel, '..') !== false) return;
    if (supabaseConfigured() && storageBucketFor($rel) !== null) { supabaseDelete($rel); return; }
    $p = __DIR__ . '/../' . $rel;
    if (is_file($p)) @unlink($p);
}
function jsonList($t): array { $a = json_decode((string)$t, true); return is_array($a) ? $a : []; }
function isImage(string $path): bool { return (bool)preg_match('/\.(jpe?g|png|webp)$/i', $path); }

// ---------- fasilitas ----------
function allFacilities(): array { return db()->query('SELECT * FROM facilities ORDER BY nama_fasilitas')->fetchAll(); }

// ---------- email (SMTP + kotak email simulasi) ----------
function kosanAdminEmails(PDO $db, int $idKosan): array {
    require_once __DIR__ . '/mail_config.php';
    $emails = [];
    if ($idKosan > 0) {
        $s = $db->prepare("SELECT DISTINCT u.email FROM users u JOIN admin_kosan_access a ON a.id_user=u.id_user WHERE a.id_kosan=? AND u.role='ADMIN'");
        $s->execute([$idKosan]);
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) $emails[] = $email;
        }
    }
    return $emails ? array_values(array_unique($emails)) : [OWNER_FALLBACK_EMAIL];
}
function sendMail(int $idUser, string $to, string $subject, string $bodyHtml, ?array $button = null, string $toName = ''): bool {
    require_once __DIR__ . '/mailer.php';
    $html = $bodyHtml;
    if ($button) {
        $html .= '<p style="margin-top:24px"><a href="' . e($button[1]) . '" style="background:#0F766E;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block">' . e($button[0]) . '</a></p>';
    }
    $ok = sendKosKitaEmail($to, $toName, $subject, $html);
    if (!$ok) {
        error_log('[KosKita mail] Delivery failed for user_id=' . $idUser . ', subject=' . json_encode($subject) . '; see the mailer log above for the specific cause.');
    }
    try {
        $stmt = db()->prepare('INSERT INTO email_outbox(id_user,to_email,subject,body_html,sent) VALUES (?,?,?,?,?)');
        $stmt->bindValue(1, $idUser, PDO::PARAM_INT);
        $stmt->bindValue(2, $to, PDO::PARAM_STR);
        $stmt->bindValue(3, $subject, PDO::PARAM_STR);
        $stmt->bindValue(4, $html, PDO::PARAM_STR);
        $stmt->bindValue(5, $ok, PDO::PARAM_BOOL);
        $stmt->execute();
    } catch (PDOException $exception) {
        error_log('[KosKita mail] Failed to record email_outbox for user_id=' . $idUser . ', subject=' . json_encode($subject) . ': ' . $exception->getMessage());
    }
    return $ok;
}
