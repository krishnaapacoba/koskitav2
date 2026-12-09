<?php
// Pengingat & pelepasan otomatis hold kamar untuk calon penghuni yang belum mengunggah berkas.
// Jalankan setiap 5 menit, mis. lewat Windows Task Scheduler / cron:
//   php C:\laragon\www\koskitav2\cron\hold_expiry.php
if (PHP_SAPI !== 'cli' && !defined('KOSKITA_CRON')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/hold.php';

try {
    $db = db();
    $counts = ['reminder' => 0, 'expired' => 0, 'email_failed' => 0];

    // ---- Pass 1: pengingat H-3 jam sebelum hold kedaluwarsa (hanya calon penghuni GUEST) ----
    $reminderSql = "SELECT r.id_room, r.hold_expires_at, u.id_user, u.nama_lengkap, u.email,
            k.nama_kos, r.nomor_kamar
        FROM rooms r
        JOIN users u ON u.id_room=r.id_room AND u.role='USER' AND u.user_status='GUEST'
        JOIN kosan k ON k.id_kosan=r.id_kosan
        WHERE r.status_kamar='ON_HOLD'
          AND r.hold_expires_at IS NOT NULL
          AND r.hold_expires_at > NOW()
          AND r.hold_expires_at <= NOW() + (CAST(? AS integer) * INTERVAL '1 hour')
          AND r.hold_reminder_sent_at IS NULL
        ORDER BY r.hold_expires_at";
    $reminderStmt = $db->prepare($reminderSql);
    $reminderStmt->execute([HOLD_REMINDER_HOURS]);
    $reminders = $reminderStmt->fetchAll();

    $claim = $db->prepare("UPDATE rooms SET hold_reminder_sent_at=NOW()
        WHERE id_room=? AND status_kamar='ON_HOLD' AND hold_reminder_sent_at IS NULL
          AND hold_expires_at IS NOT NULL AND hold_expires_at > NOW()
          AND hold_expires_at <= NOW() + (CAST(? AS integer) * INTERVAL '1 hour')
        RETURNING id_room");

    foreach ($reminders as $row) {
        $claim->execute([(int)$row['id_room'], HOLD_REMINDER_HOURS]);
        if ($claim->fetchColumn() === false) {
            continue;
        }

        $deadline = tgl($row['hold_expires_at']) . ' pukul ' . date('H:i', strtotime($row['hold_expires_at']));
        $body = '<p>Halo ' . e($row['nama_lengkap']) . ',</p>'
            . '<p>Pesanan kamar <b>' . e($row['nama_kos']) . ' · Kamar ' . e($row['nomor_kamar']) . '</b> masih kami tahan untuk Anda.</p>'
            . '<p>Berkas identitas belum diunggah. Mohon lengkapi sebelum <b>' . e($deadline) . '</b> (sekitar ' . HOLD_REMINDER_HOURS . ' jam lagi).</p>'
            . '<p>Bila berkas belum diunggah hingga batas waktu, pemesanan akan dilepas otomatis agar kamar dapat dipesan orang lain.</p>';

        $sent = sendMail((int)$row['id_user'], $row['email'], 'Pengingat: lengkapi berkas sebelum hold kamar berakhir',
            $body, ['Lengkapi berkas', absUrl('onboarding.php')], $row['nama_lengkap']);

        if ($sent) {
            $counts['reminder']++;
        } else {
            // lepas kembali klaim agar dicoba pada putaran berikutnya
            $db->prepare('UPDATE rooms SET hold_reminder_sent_at=NULL WHERE id_room=?')->execute([(int)$row['id_room']]);
            $counts['email_failed']++;
        }
    }

    // ---- Pass 2: pelepasan otomatis hold yang sudah kedaluwarsa (hanya calon penghuni GUEST) ----
    $expired = $db->query("SELECT r.id_room
        FROM rooms r
        JOIN users u ON u.id_room=r.id_room AND u.role='USER' AND u.user_status='GUEST'
        WHERE r.status_kamar='ON_HOLD' AND r.hold_expires_at IS NOT NULL AND r.hold_expires_at <= NOW()
        ORDER BY r.hold_expires_at")->fetchAll();

    foreach ($expired as $row) {
        $info = releaseRoomHold($db, (int)$row['id_room']);
        if (!$info) {
            continue;
        }
        $counts['expired']++;

        $body = '<p>Halo ' . e($info['nama_lengkap']) . ',</p>'
            . '<p>Batas waktu ' . HOLD_DURATION_HOURS . ' jam untuk melengkapi berkas identitas telah berakhir, sehingga pemesanan kamar <b>'
            . e($info['nama_kos']) . ' · Kamar ' . e($info['nomor_kamar']) . '</b> <b>dilepas otomatis</b>.</p>'
            . '<p>Kamar kini tersedia untuk umum. Jika masih berminat, silakan pilih kamar kembali dan unggah berkas identitas dengan lengkap.</p>';

        $sent = sendMail((int)$info['id_user'], $info['email'], 'Pemesanan kamar dilepas otomatis',
            $body, ['Pilih kamar', absUrl('index.php#kamar')], $info['nama_lengkap']);
        if (!$sent) {
            $counts['email_failed']++;
        }
    }

    echo 'Hold expiry complete: reminder=' . $counts['reminder']
        . ', expired=' . $counts['expired']
        . ', email_failed=' . $counts['email_failed'] . PHP_EOL;
} catch (Throwable $exception) {
    error_log('Hold expiry failed: ' . $exception->getMessage());
    if (PHP_SAPI === 'cli') fwrite(STDERR, 'Hold expiry failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
