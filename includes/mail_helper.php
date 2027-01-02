<?php
// Load PHPMailer via Composer autoload or manual source fallback
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';
    require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Send a password reset email containing a 6-digit code and reset link via SMTP
function sendPasswordResetEmail(string $toEmail, string $toName, string $resetCode, string $resetLink): array
{
    // Mailtrap sandbox SMTP configuration
    $smtpHost = 'sandbox.smtp.mailtrap.io';
    $smtpPort = 2525;
    $smtpUser = '';
    $smtpPass = '';
    $fromEmail = 'no-reply@mindcare-utem.local';
    $fromName = 'MindCare UTeM';

    $mail = new PHPMailer(true);

    try {
        // Configure SMTP transport and authentication
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;

        // Set sender and recipient addresses
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName);

        // Escape dynamic values before embedding into email templates
        $safeName = htmlspecialchars($toName);
        $safeCode = htmlspecialchars($resetCode);
        $safeLink = htmlspecialchars($resetLink);

        // Compose HTML and plain-text reset instructions
        $mail->isHTML(true);
        $mail->Subject = 'MindCare Password Reset Request';
        $mail->Body    = "
            <div style='font-family: Segoe UI, Arial, sans-serif; color: #263d50; max-width: 520px; margin: 0 auto; padding: 24px; border: 1px solid #d5e6f2; border-radius: 12px;'>
                <h2 style='color: #234e6e; margin-top: 0;'>Reset Your Password</h2>
                <p>Hello <strong>{$safeName}</strong>,</p>
                <p>We received a request to reset your MindCare password. Use the 6-digit verification code below or click the button to continue:</p>
                <div style='text-align: center; margin: 22px 0; padding: 14px; background: #eff6fb; border-radius: 10px; font-size: 26px; font-weight: 700; letter-spacing: 6px; color: #234e6e;'>
                    {$safeCode}
                </div>
                <p style='text-align: center; margin: 24px 0;'>
                    <a href='{$safeLink}' style='display: inline-block; background: #285d82; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 700;'>Reset Password</a>
                </p>
                <p style='font-size: 13px; color: #526c80;'>This code and link will expire in <strong>15 minutes</strong>. If you did not request a password reset, you can safely ignore this email.</p>
            </div>
        ";
        $mail->AltBody = "Hello {$toName},\n\nYour MindCare password reset code is: {$resetCode}\nReset link: {$resetLink}\n\nThis code expires in 15 minutes.";

        // Dispatch message and return delivery status
        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (Exception $e) {
        // Log SMTP failure details without exposing internals to callers
        error_log("Mailtrap SMTP Error: " . $mail->ErrorInfo);
        return ['ok' => false, 'error' => $mail->ErrorInfo];
    }
}