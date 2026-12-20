<?php
/**
 * Shared SMTP mailer (PHPMailer), configured from api/.config.json's "smtp"
 * key. Used by registration (verify-email) and password-reset emails.
 */
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * @throws PHPMailerException if the message couldn't be sent (caller should
 *   catch this and respond generically - never leak SMTP details to the client).
 */
function gr_send_email(string $toEmail, string $toName, string $subject, string $bodyHtml): void
{
    $smtp = gr_config()['smtp'];

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtp['host'];
    $mail->Port = $smtp['port'];
    $mail->SMTPAuth = true;
    $mail->Username = $smtp['username'];
    $mail->Password = $smtp['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->setFrom($smtp['from_email'], $smtp['from_name']);
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $bodyHtml;
    $mail->AltBody = strip_tags(str_replace('</p>', "\n\n", $bodyHtml));

    $mail->send();
}
