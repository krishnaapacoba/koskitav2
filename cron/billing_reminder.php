<?php
if (PHP_SAPI !== 'cli' && !defined('KOSKITA_CRON')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/helpers.php';

try {
    $db = db();

    $today = new DateTimeImmutable('today');
    $todayText = $today->format('Y-m-d');
    $tenants = $db->query("SELECT u.id_user,u.nama_lengkap,u.email,r.nomor_kamar,r.harga_per_bulan,k.nama_kos,
            (SELECT MAX(p.due_date) FROM payments p
             WHERE p.id_user=u.id_user AND p.payment_status IN ('PAID','PENDING')) AS last_due_date
        FROM users u
        JOIN rooms r ON r.id_room=u.id_room
        JOIN kosan k ON k.id_kosan=r.id_kosan
        WHERE u.user_status='TENANT'
        ORDER BY u.id_user")->fetchAll();

    $claim = $db->prepare("INSERT INTO email_reminders(id_user,due_date,reminder_type,status,attempted_at)
        VALUES (?,?,?,'SENDING',CURRENT_TIMESTAMP)
        ON CONFLICT (id_user,due_date,reminder_type) DO UPDATE
        SET status='SENDING',attempted_at=CURRENT_TIMESTAMP,error_message=NULL
        WHERE email_reminders.status='FAILED'
           OR (email_reminders.status='SENDING' AND email_reminders.attempted_at < CURRENT_TIMESTAMP - INTERVAL '15 minutes')
        RETURNING id_reminder");
    $markSent = $db->prepare("UPDATE email_reminders SET status='SENT',sent_at=CURRENT_TIMESTAMP,error_message=NULL WHERE id_reminder=?");
    $markFailed = $db->prepare("UPDATE email_reminders SET status='FAILED',error_message=? WHERE id_reminder=?");
    $counts = ['H-3' => 0, 'DUE' => 0, 'FAILED' => 0];

    foreach ($tenants as $tenant) {
        $due = $tenant['last_due_date']
            ? (new DateTimeImmutable($tenant['last_due_date']))->modify('+1 month')
            : $today;
        $daysUntilDue = (int)$today->diff($due)->format('%r%a');
        if ($daysUntilDue !== 3 && $daysUntilDue !== 0) continue;

        $reminderType = $daysUntilDue === 3 ? 'H-3' : 'DUE';
        $dueDate = $due->format('Y-m-d');
        $claim->execute([(int)$tenant['id_user'], $dueDate, $reminderType]);
        $reminderId = $claim->fetchColumn();
        if ($reminderId === false) continue;

        $when = $reminderType === 'H-3' ? 'tiga hari lagi' : 'hari ini';
        $subject = $reminderType === 'H-3' ? 'Pengingat tagihan sewa — H-3' : 'Tagihan sewa jatuh tempo hari ini';
        $body = '<p>Halo ' . e($tenant['nama_lengkap']) . ',</p>'
            . '<p>Tagihan sewa bulanan Anda jatuh tempo ' . $when . '.</p>'
            . '<p>Kos: <b>' . e($tenant['nama_kos']) . '</b><br>'
            . 'Nomor kamar: <b>' . e($tenant['nomor_kamar']) . '</b><br>'
            . 'Tanggal jatuh tempo: <b>' . e(tgl($dueDate)) . '</b><br>'
            . 'Nominal: <b>' . rupiah($tenant['harga_per_bulan']) . '</b></p>'
            . '<p>Silakan masuk ke akun KosKita untuk menyelesaikan pembayaran sewa.</p>';
        $sent = sendMail((int)$tenant['id_user'], $tenant['email'], $subject, $body,
            ['Bayar sewa', absUrl('tenant/pay.php')], $tenant['nama_lengkap']);

        if ($sent) {
            $markSent->execute([(int)$reminderId]);
            $counts[$reminderType]++;
        } else {
            $markFailed->execute(['SMTP delivery failed; see PHP error log.', (int)$reminderId]);
            $counts['FAILED']++;
        }
    }

    echo 'Billing reminders complete (' . $todayText . '): H-3=' . $counts['H-3']
        . ', due-today=' . $counts['DUE'] . ', failed=' . $counts['FAILED'] . PHP_EOL;
} catch (Throwable $exception) {
    error_log('Billing reminder failed: ' . $exception->getMessage());
    if (PHP_SAPI === 'cli') fwrite(STDERR, 'Billing reminder failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
