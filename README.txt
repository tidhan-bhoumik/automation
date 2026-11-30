TASKAUTOMATE - SETUP

FOLDER STRUCTURE
  config.php              All settings (database, Gmail, admin login). EDIT THIS ONLY.
  index.php               Entry point and page router
  cron.php                Recurring tasks and reminders (run by cron)
  includes/
    bootstrap.php         Loads everything
    db.php, schema.php    Database connection, automatic table creation
    mailer.php            Gmail SMTP sending
    reader.php            Reads xlsx, xls, csv and html-table sheets
    doctypes.php          Document types (outstanding, sales register, DOB ...) and their filters
    reports.php           Filtering, grouping, totals, email lookup
    messages.php          Email subject and message that change with the filter
    tasks.php             Task emails and cron logic
    web.php, layout.php   Page helpers and layout
  pages/                  One file per screen
  assets/style.css        Design
  lib/                    Free Excel readers (SimpleXLSX, SimpleXLS, MIT license)

SETUP
1. hPanel > Databases: create a MySQL database and user.
2. Edit config.php: database, Gmail App Password, admin login, CRON_KEY.
3. Upload the whole taskautomate folder to public_html (keep the structure).
4. Open https://yourdomain.com/taskautomate/ and log in. Tables are created automatically
   (an older install is upgraded automatically too).
5. Email Log > "Send test email" to confirm Gmail works.
6. hPanel > Advanced > Cron Jobs, every 30 minutes or hourly:
   php /home/USER/domains/YOURDOMAIN/public_html/taskautomate/cron.php

HOW TO SEND A REPORT
1. Send Report > choose the document type > upload the sheet.
2. Check the detected columns, set the filters, press Apply.
3. Type any missing email in the Email column and press Save emails (remembered next time).
4. Tick rows, optionally add people for a combined copy, press Send email.

NOTE: for old .xls files enable the PHP "mbstring" extension (hPanel > PHP Configuration > Extensions).
