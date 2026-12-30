<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

function load_app_secrets(): array {
    $file = __DIR__ . '/../config/secrets.php';
    if (!is_file($file)) {
        return [];
    }
    $data = require $file;
    return is_array($data) ? $data : [];
}

function send_password_reset_otp(string $toEmail, string $toName, string $otp): bool {
    $secrets = load_app_secrets();
    $smtp = $secrets['smtp'] ?? [];

    $host = trim((string)($smtp['host'] ?? 'smtp.gmail.com'));
    $port = (int)($smtp['port'] ?? 587);
    $encryption = strtolower(trim((string)($smtp['encryption'] ?? 'tls')));
    $username = trim((string)($smtp['username'] ?? ''));
    $password = (string)($smtp['password'] ?? '');
    $fromEmail = trim((string)($smtp['from_email'] ?? $username));
    $fromName = trim((string)($smtp['from_name'] ?? 'Bussinessmen.lk'));

    if ($username === '' || $password === '' || $fromEmail === ''
        || str_contains($username, 'your-gmail@')
        || str_contains($password, 'your-16-char-')) {
        error_log('SMTP not configured: set smtp.username, smtp.password, and smtp.from_email in config/secrets.php');
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPSecure = $encryption === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName);

        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'Your Bussinessmen.lk password reset code';
        $mail->Body =
            '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#111">'
            . '<p>Hello ' . $safeName . ',</p>'
            . '<p>Use this 6-digit code to reset your Bussinessmen.lk password:</p>'
            . '<p style="font-size:28px;font-weight:700;letter-spacing:6px;margin:18px 0">' . $safeOtp . '</p>'
            . '<p>This code expires in <strong>10 minutes</strong> and can only be used once.</p>'
            . '<p>If you did not request a password reset, you can safely ignore this email.</p>'
            . '</div>';
        $mail->AltBody =
            "Hello {$toName},\n\n"
            . "Use this 6-digit code to reset your Bussinessmen.lk password:\n\n"
            . "{$otp}\n\n"
            . "This code expires in 10 minutes and can only be used once.\n"
            . "If you did not request a password reset, you can safely ignore this email.";

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        error_log('PHPMailer error: ' . $mail->ErrorInfo);
        return false;
    } catch (Throwable $e) {
        error_log('Mailer error: ' . $e->getMessage());
        return false;
    }
}
