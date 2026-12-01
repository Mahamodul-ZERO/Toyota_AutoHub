
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// Load private SMTP credentials
$mailConfig = require __DIR__ . '/mail_secrets.php';

function send_mail($toEmail, $toName, $subject, $htmlBody, $altBody = '')
{
    global $mailConfig;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();

        $mail->Host = 'smtp-relay.brevo.com';
        $mail->SMTPAuth = true;

        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 20;

        $mail->setFrom(
            $mailConfig['sender_email'],
            $mailConfig['sender_name']
        );

        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $altBody ?: strip_tags($htmlBody);

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log('Auvex Motors Email Error: ' . $mail->ErrorInfo);

        return false;
    }
}
