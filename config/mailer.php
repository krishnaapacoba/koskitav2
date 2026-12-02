<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/mail_config.php';

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

function sendKosKitaEmail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('[KosKita mail] Invalid recipient address.');
        return false;
    }

    if (SMTP_PASS === '') {
        error_log('[KosKita mail] SMTP_PASS is not configured.');
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 10;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style>@media(max-width:600px){.mail-card{padding:22px!important}.mail-title{font-size:21px!important}}</style>'
            . '</head><body style="margin:0;padding:24px 12px;background:#f4f7f3;font-family:Arial,sans-serif;color:#24312b">'
            . '<div class="mail-card" style="box-sizing:border-box;max-width:600px;margin:0 auto;padding:32px;background:#fff;border:1px solid #e4ebe2;border-top:4px solid #7D9678;border-radius:18px">'
            . '<div class="mail-title" style="margin:0 0 24px;color:#0F766E;font-size:25px;font-weight:700">KosKita</div>'
            . '<div style="font-size:15px;line-height:1.7">' . $htmlBody . '</div>'
            . '<div style="margin-top:28px;padding-top:16px;border-top:1px solid #e7ece5;color:#718078;font-size:12px">Email otomatis dari KosKita. Mohon tidak membalas email ini.</div>'
            . '</div></body></html>';
        $mail->AltBody = trim(preg_replace('/\s+/', ' ', strip_tags($htmlBody)) ?? '');
        $mail->send();
        return true;
    } catch (PHPMailerException $exception) {
        error_log('[KosKita mail] SMTP send failed: ' . $exception->getMessage());
        return false;
    } catch (Throwable $exception) {
        error_log('[KosKita mail] Email preparation failed: ' . $exception->getMessage());
        return false;
    }
}