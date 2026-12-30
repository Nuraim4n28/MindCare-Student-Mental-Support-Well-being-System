<?php
require_once __DIR__ . '/../config/mail.php';

/**
 * Send HTML email using SMTP TLS (zero external libraries required for XAMPP).
 */
function sendMindCareEmail(string $toEmail, string $subject, string $htmlBody): array {
    // Always log in debug mode so developers can test locally on XAMPP if SMTP isn't filled in yet
    if (defined('MAIL_DEBUG_LOG') && MAIL_DEBUG_LOG === true) {
        $logLine = "[" . date('Y-m-d H:i:s') . "] TO: $toEmail | SUBJECT: $subject\nBODY: " . strip_tags($htmlBody) . "\n" . str_repeat('-', 50) . "\n";
        @file_put_contents(__DIR__ . '/../mail_debug.log', $logLine, FILE_APPEND);
    }

    if (SMTP_USER === 'your_email@gmail.com' || SMTP_PASS === 'your_16_char_app_password') {
        return ['ok' => false, 'error' => 'SMTP belum dikonfigurasi dalam config/mail.php (kod juga direkod dalam mail_debug.log untuk ujian tempatan).'];
    }

    $timeout = 15;
    $errno = 0;
    $errstr = '';

    $socket = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, $timeout);
    if (!$socket) {
        return ['ok' => false, 'error' => "SMTP connection failed: $errstr ($errno)"];
    }

    $read = function() use ($socket) {
        $data = '';
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === ' ') break;
        }
        return $data;
    };

    $cmd = function(string $command, int $expect) use ($socket, $read) {
        fwrite($socket, $command . "\r\n");
        $resp = $read();
        if (strpos($resp, (string)$expect) !== 0) {
            return [false, $resp];
        }
        return [true, $resp];
    };

    $read(); // banner
    $ok = $cmd('EHLO localhost', 250);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'EHLO failed: ' . $ok[1]]; }

    $ok = $cmd('STARTTLS', 220);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'STARTTLS failed: ' . $ok[1]]; }

    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        return ['ok' => false, 'error' => 'Unable to start TLS encryption.'];
    }

    $ok = $cmd('EHLO localhost', 250);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'EHLO after TLS failed.']; }

    $ok = $cmd('AUTH LOGIN', 334);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'AUTH LOGIN failed.']; }

    $ok = $cmd(base64_encode(SMTP_USER), 334);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'SMTP username rejected.']; }

    $ok = $cmd(base64_encode(SMTP_PASS), 235);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'SMTP password rejected.']; }

    $ok = $cmd('MAIL FROM:<' . SMTP_FROM_EMAIL . '>', 250);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'MAIL FROM failed.']; }

    $ok = $cmd('RCPT TO:<' . $toEmail . '>', 250);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'RCPT TO failed.']; }

    $ok = $cmd('DATA', 354);
    if (!$ok[0]) { fclose($socket); return ['ok' => false, 'error' => 'DATA failed.']; }

    $headers = [
        'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
        'To: <' . $toEmail . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Date: ' . date('r')
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
    $ok = $cmd($message, 250);
    $cmd('QUIT', 221);
    fclose($socket);

    if (!$ok[0]) {
        return ['ok' => false, 'error' => 'Sending message failed: ' . $ok[1]];
    }
    return ['ok' => true, 'error' => ''];
}
?>
