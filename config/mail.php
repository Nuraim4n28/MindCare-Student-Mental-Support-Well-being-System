<?php
// SMTP server connection and authentication settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'your_16_char_app_password');
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('SMTP_FROM_NAME', 'MindCare Wellbeing System');

// Log outgoing OTP and reset links locally when SMTP credentials are unconfigured
define('MAIL_DEBUG_LOG', true);
?>