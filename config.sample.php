<?php
// ======================================================================
//  TaskAutomate settings. Edit only this file to set up the system.
// ======================================================================

// ---- Database (Hostinger: hPanel > Databases > MySQL Databases) ----
define('DB_HOST','localhost');
define('DB_USER','your_db_user');
define('DB_PASS','your_db_password');
define('DB_NAME','your_db_name');

// ---- Email (SMTP) ----
// RECOMMENDED for a "no-reply" sender: in Hostinger hPanel > Emails, create a mailbox such as
// no-reply@yourdomain.com and use its details below. Works from your local XAMPP too.
define('SMTP_HOST','smtp.hostinger.com');
define('SMTP_PORT',465);                      // 465 with 'ssl'  |  587 with 'tls'
define('SMTP_SECURE','ssl');                  // 'ssl' or 'tls'
define('SMTP_USER','no-reply@yourdomain.com');   // full mailbox address
define('SMTP_PASS','your_mailbox_password');
define('MAIL_FROM','no-reply@yourdomain.com');   // address the receiver sees (same mailbox)
define('MAIL_FROM_NAME','Tidhan Software Solutions');
define('MAIL_REPLY_TO','');                   // optional: where replies should go, for example support@yourdomain.com
define('MAIL_NOREPLY',true);                  // adds a "please do not reply" line to every mail
define('MAIL_DEFAULT_CC','');                 // optional: pre-fill the CC box, for example manager@yourdomain.com
define('MAIL_DEFAULT_BCC','');                // optional: pre-fill the BCC box
define('SMTP_VERIFY_SSL',true);               // certificate check (skipped automatically on localhost)
//
// Using Gmail instead? Use: smtp.gmail.com, 465, 'ssl', your Gmail address, a 16-letter App Password.
// Gmail always shows your own Gmail address as sender, so it cannot be a no-reply address.

// ---- First login (created automatically on first run; change the password after login) ----
define('ADMIN_NAME','Admin');
define('ADMIN_EMAIL','admin@example.com');
define('ADMIN_PASS','ChangeMe@123');

// ---- General ----
define('APP_NAME','TaskAutomate');
define('TIMEZONE','Asia/Kolkata');
define('MAX_UPLOAD_MB',10);                   // largest sheet you can upload
define('MAX_ROWS',20000);                     // rows stored per uploaded file

// ---- Cron (only needed if you run cron through a URL instead of php CLI) ----
define('CRON_KEY','put-a-long-random-string-here');
