<?php
/* SMTP e-mail through PHPMailer. All credentials come from environment / .env — never from source. */

function mail_configured(): bool
{
    return (string)env('SMTP_HOST', '') !== '' && (string)env('SMTP_FROM', '') !== '';
}

/**
 * Sends one HTML e-mail and records the attempt in email_logs.
 * @return array{0:bool,1:string} [success, message]
 */
function send_mail(string $to, string $subject, string $message, ?int $adminId = null, string $action = 'notification'): array
{
    if (!mail_configured()) {
        return [false, 'E-mail is not configured. Set the SMTP_* values in the .env file.'];
    }
    $autoload = ROOT_DIR . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        return [false, 'PHPMailer is not installed (vendor/ folder is missing).'];
    }
    require_once $autoload;

    $ok = false;
    $err = '';
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string)env('SMTP_HOST');
        $mail->Port = (int)env('SMTP_PORT', '587');
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';
        $user = (string)env('SMTP_USER', '');
        $mail->SMTPAuth = ($user !== '');
        if ($user !== '') {
            $mail->Username = $user;
            $mail->Password = (string)env('SMTP_PASS', '');
        }
        $secure = strtolower((string)env('SMTP_SECURE', 'tls'));
        if ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $mail->setFrom((string)env('SMTP_FROM'), (string)env('SMTP_FROM_NAME', 'CSMSS Polytechnic Grievance Portal'));
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = nl2br(e($message));
        $mail->AltBody = $message;
        $mail->send();
        $ok = true;
    } catch (Throwable $ex) {
        $err = substr($ex->getMessage(), 0, 250);
        error_log('[ICAN] Mail failed: ' . $err);
    }
    try {
        db_exec(
            'INSERT INTO email_logs (recipient_email, subject, message, status, error_message, action, sent_by_admin_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$to, substr($subject, 0, 255), $message, $ok ? 'success' : 'failed', $ok ? null : $err, substr($action, 0, 50), $adminId]
        );
    } catch (Throwable $ex) {
        error_log('[ICAN] Could not write email_logs: ' . $ex->getMessage());
    }
    return $ok ? [true, 'E-mail sent.'] : [false, 'E-mail could not be sent: ' . $err];
}
