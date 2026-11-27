<?php
/**
 * SMTP Configuration for Gmail email sending
 * Edit this file with your Gmail credentials to send password reset emails.
 *
 * To get an App Password for Gmail:
 * 1. Enable 2-Factor Authentication on your Google account
 * 2. Go to Google Account > Security > 2-Step Verification > App passwords
 * 3. Generate an app password for "Mail"
 * 4. Enter your Gmail address and the app password below
 */

return array(
    'host'       => 'smtp.gmail.com',
    'port'       => 587,             // TLS port (use 465 for SSL)
    'secure'     => 'tls',           // 'tls' or 'ssl'
    'user'       => 'abishifera2018@gmail.com',
    'pass'       => '',              // <-- 16-char App Password, NO spaces
    'from_email' => 'abishifera2018@gmail.com',
    'from_name'  => 'Hawwi Academy ELMS',
);
