<?php
// Logika hold kamar untuk calon penghuni (auto-expire & pelepasan manual).
require_once __DIR__ . '/helpers.php';

// Menahan kamar untuk calon penghuni selama HOLD_DURATION_HOURS sejak sekarang.
function setRoomHold(PDO $db, int $roomId): void {
    $stmt = $db->prepare("UPDATE rooms
        SET status_kamar='ON_HOLD',
            hold_expires_at = NOW() + (CAST(? AS integer) * INTERVAL '1 hour'),
            hold_reminder_sent_at = NULL
        WHERE id_room=?");
    $stmt->execute([HOLD_DURATION_HOURS, $roomId]);
}

// Melepas hold: kamar kembali AVAILABLE dan calon penghuni dilepas dari kamar.
// Hanya berlaku untuk room ON_HOLD yang dipegang calon berstatus GUEST (belum unggah berkas).
// Mengembalikan data penghuni bila berhasil, atau null bila tidak ada yang dilepas.
function releaseRoomHold(PDO $db, int $roomId): ?array {
    $ownTx = !$db->inTransaction();
    if ($ownTx) $db->beginTransaction();
    try {
        $q = $db->prepare("SELECT r.id_room, r.id_kosan, r.nomor_kamar, r.status_kamar, k.nama_kos
            FROM rooms r JOIN kosan k ON k.id_kosan=r.id_kosan
            WHERE r.id_room=? FOR UPDATE");
        $q->execute([$roomId]);
        $room = $q->fetch();
        if (!$room || $room['status_kamar'] !== 'ON_HOLD') {
            if ($ownTx) $db->commit();
            return null;
        }

        $u = $db->prepare("SELECT id_user, nama_lengkap, email, user_status
            FROM users WHERE id_room=? AND role='USER' FOR UPDATE");
        $u->execute([$roomId]);
        $user = $u->fetch();
        if (!$user || $user['user_status'] !== 'GUEST') {
            if ($ownTx) $db->commit();
            return null;
        }

        $db->prepare("UPDATE rooms SET status_kamar='AVAILABLE', hold_expires_at=NULL, hold_reminder_sent_at=NULL
            WHERE id_room=?")->execute([$roomId]);
        $db->prepare("UPDATE users SET id_room=NULL WHERE id_user=? AND role='USER'")
            ->execute([$user['id_user']]);

        if ($ownTx) $db->commit();
        return array_merge($room, $user);
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

// Menghapus timer hold tanpa melepas kamar (dipakai setelah berkas diunggah/diverifikasi).
function clearRoomHold(PDO $db, int $roomId): void {
    $db->prepare("UPDATE rooms SET hold_expires_at=NULL, hold_reminder_sent_at=NULL WHERE id_room=?")
        ->execute([$roomId]);
}
