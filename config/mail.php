<?php
// SMTP Configuration for MindCare (Works on XAMPP without Composer)
// For Gmail SMTP: enable 2-Step Verification -> create an App Password (16 characters)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');     // Tukar ke emel Gmail penghantar anda
define('SMTP_PASS', 'your_16_char_app_password'); // Tukar ke App Password Gmail
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('SMTP_FROM_NAME', 'MindCare Wellbeing System');

// Set to true ONLY for local testing if SMTP is not configured yet
// When true, OTP/reset link will be logged to mail_debug.log instead of failing silently
define('MAIL_DEBUG_LOG', true);
?>
