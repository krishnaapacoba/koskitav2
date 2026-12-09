<?php
require_once __DIR__ . '/helpers.php';

// Session berbasis DB (dibutuhkan di lingkungan serverless Vercel: filesystem tidak persisten).
class KosKitaDbSessionHandler implements SessionHandlerInterface {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        try {
            $s = $this->db->prepare('SELECT data FROM php_sessions WHERE id=? AND expires_at>NOW()');
            $s->execute([$id]);
            $d = $s->fetchColumn();
            return $d === false ? '' : (string)$d;
        } catch (Throwable $e) { return ''; }
    }
    public function write(string $id, string $data): bool {
        try {
            $s = $this->db->prepare("INSERT INTO php_sessions(id,data,expires_at)
                VALUES(?,?,NOW() + INTERVAL '2 hours')
                ON CONFLICT (id) DO UPDATE SET data=EXCLUDED.data, expires_at=EXCLUDED.expires_at");
            $s->execute([$id, $data]);
            return true;
        } catch (Throwable $e) {
            error_log('[KosKita session] write gagal: ' . $e->getMessage());
            return false;
        }
    }
    public function destroy(string $id): bool {
        try { $this->db->prepare('DELETE FROM php_sessions WHERE id=?')->execute([$id]); } catch (Throwable $e) {}
        return true;
    }
    public function gc(int $max_lifetime): int|false {
        try {
            $s = $this->db->prepare('DELETE FROM php_sessions WHERE expires_at<NOW()');
            $s->execute();
            return $s->rowCount();
        } catch (Throwable $e) { return 0; }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
    try {
        session_set_save_handler(new KosKitaDbSessionHandler(db()), true);
    } catch (Throwable $e) {
        error_log('[KosKita session] handler DB gagal, fallback file: ' . $e->getMessage());
    }
    session_start();
}

function currentUser(): ?array {
    static $cache = false;
    if ($cache !== false) return $cache;
    if (empty($_SESSION['uid'])) return $cache = null;
    $st = db()->prepare('SELECT u.*, r.nomor_kamar, r.harga_per_bulan, r.status_kamar, r.id_kosan, k.nama_kos, k.qris_path
        FROM users u LEFT JOIN rooms r ON r.id_room=u.id_room LEFT JOIN kosan k ON k.id_kosan=r.id_kosan WHERE u.id_user=?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) { unset($_SESSION['uid']); return $cache = null; }
    $u = restoreCheckedOutUser($u);
    $u = releaseAvailableRoomAssignment($u);
    if ($u['user_status'] === 'INACTIVE') { unset($_SESSION['uid']); return $cache = null; }
    return $cache = $u;
}

function restoreCheckedOutUser(array $u): array {
    if ($u['role'] !== 'USER' || $u['user_status'] !== 'INACTIVE') return $u;
    db()->prepare("UPDATE users SET user_status='GUEST',id_room=NULL WHERE id_user=? AND role='USER' AND user_status='INACTIVE'")
        ->execute([$u['id_user']]);
    $u['user_status'] = 'GUEST';
    $u['id_room'] = null;
    return $u;
}

function releaseAvailableRoomAssignment(array $u): array {
    if ($u['role'] !== 'USER' || $u['user_status'] !== 'GUEST' || empty($u['id_room'])) return $u;

    $stmt = db()->prepare("UPDATE users u SET id_room=NULL
        WHERE u.id_user=? AND u.user_status='GUEST' AND u.id_room=?
          AND EXISTS (SELECT 1 FROM rooms r WHERE r.id_room=u.id_room AND r.status_kamar='AVAILABLE')
        RETURNING u.id_room");
    $stmt->execute([$u['id_user'], $u['id_room']]);
    if ($stmt->fetchColumn() === false) return $u;

    $u['id_room'] = null;
    $u['nomor_kamar'] = null;
    $u['harga_per_bulan'] = null;
    $u['status_kamar'] = null;
    $u['id_kosan'] = null;
    $u['nama_kos'] = null;
    $u['qris_path'] = null;
    return $u;
}

function homeFor(array $u): string {
    if ($u['role'] === 'SUPERADMIN') return 'superadmin/dashboard.php';
    if ($u['role'] === 'ADMIN') return 'admin/dashboard.php';
    if ($u['user_status'] === 'TENANT') return 'tenant/dashboard.php';
    if ($u['user_status'] === 'PAYMENT_PENDING') return 'first_payment.php';
    if (!empty($u['id_room'])) return 'onboarding.php';
    return 'index.php';
}

function checkLogin(): array {
    $u = currentUser();
    if (!$u) {
        $next = ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen(BASE_URL)), '/');
        redirect('login.php' . (safeNext($next) ? '?next=' . urlencode($next) : ''));
    }
    return $u;
}
function checkRole(array $roles): array {
    $u = checkLogin();
    if (!in_array($u['role'], $roles, true)) { flash('error', 'Anda tidak memiliki akses ke halaman tersebut.'); redirect(homeFor($u)); }
    return $u;
}
function requireTenant(): array {
    $u = checkRole(['USER']);
    if ($u['user_status'] !== 'TENANT') { flash('error', 'Dashboard penghuni terbuka setelah pembayaran pertama diverifikasi admin.'); redirect(homeFor($u)); }
    return $u;
}
function adminKosanIds(): array {
    $u = currentUser();
    if (!$u || $u['role'] !== 'ADMIN') return [];
    $st = db()->prepare('SELECT id_kosan FROM admin_kosan_access WHERE id_user=?');
    $st->execute([$u['id_user']]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
function loginUser(int $id): void { session_regenerate_id(true); $_SESSION['uid'] = $id; }
