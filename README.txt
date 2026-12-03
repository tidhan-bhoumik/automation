TASKAUTOMATE - SETUP

FOLDER STRUCTURE
  config.php              All settings (database, email, admin login). EDIT THIS ONLY. (Not in GitHub.)
  config.sample.php       Template. Copy it to config.php on a new setup.
  index.php               Entry point and page router
  cron.php                Recurring tasks and reminders (run by cron)
  includes/
    bootstrap.php         Loads everything
    db.php, schema.php    Database connection, automatic table creation
    mailer.php            Gmail SMTP sending
    reader.php            Reads xlsx, xls, csv and html-table sheets
    doctypes.php          Document types (outstanding, sales register, DOB ...) and their filters
    directory.php         Finds emails from Employee Master / Branch Master (branch name, code, incharge name)
    reports.php           Filtering, grouping, totals
    messages.php          Email subject and message that change with the filter
    tasks.php             Task emails and cron logic
    web.php, layout.php   Page helpers and layout
  pages/                  One file per screen
  assets/style.css        Design
  lib/                    Free Excel readers (SimpleXLSX, SimpleXLS, MIT license)

SETUP
1. hPanel > Databases: create a MySQL database and user.
2. Edit config.php: database, email (SMTP) details, admin login, CRON_KEY.
   NO-REPLY SENDER: in Hostinger hPanel > Emails create a mailbox like no-reply@yourdomain.com and put its
   address and password in SMTP_USER, SMTP_PASS and MAIL_FROM (host smtp.hostinger.com, port 465 ssl or 587 tls).
   Gmail always shows your own Gmail address, so use a domain mailbox for a real no-reply sender.
3. Upload the whole taskautomate folder to public_html (keep the structure).
4. Open https://yourdomain.com/taskautomate/ and log in. Tables are created automatically
   (an older install is upgraded automatically too).
5. Email Log > "Send test email" to confirm email works.
6. hPanel > Advanced > Cron Jobs, every 30 minutes or hourly:
   php /home/USER/domains/YOURDOMAIN/public_html/taskautomate/cron.php

HOW TO SEND A REPORT
1. Send Report > choose the document type > upload the sheet.
2. Check the detected columns, set the filters, press Apply.
3. Type any missing email in the Email column and press Save emails (remembered next time).
4. Tick rows, optionally add people for a combined copy, press Send email.

NOTE: for old .xls files enable the PHP "mbstring" extension (hPanel > PHP Configuration > Extensions).

HOW EMAILS ARE FOUND (no email column needed in the sheet)
  Priority: 1) email you saved in Parties and Contacts  2) email column in the sheet
            3) Employee Master / Branch Master, using what the sheet has:
               - incharge name (Vivek Mishra, Sandeep)  -> Employee Master (partial and close spellings work)
               - branch code (RPR, BSP, SKT)            -> Branch Master code, then the branch incharge
               - branch name (Raipur, Bilaspur)         -> Branch Master name, then the branch incharge
  Branch incharge = employee of that branch whose Designation says Incharge, Head or Manager.
  If none, the Branch Master owner email is used, then any employee of that branch.
  If two employees match one name (two Sandeeps) the row is left empty so you can type the right email.

PARTY / CLIENT SHEETS (outstanding, bill, delivery): emails come from Parties and Contacts.
  Matched by party code first, then party name. Extra words (M/S, Pvt, Ltd, and, &) and small spelling
  differences are ignored. Several emails for one party are allowed (separate with commas).
  Missing ones: type the email on the send screen and press Save emails. It is saved for next time.

CC / BCC: boxes on the send screen. Defaults can be set with MAIL_DEFAULT_CC / MAIL_DEFAULT_BCC in config.php.

GITHUB: config.php holds passwords. Keep it in .gitignore. If it was pushed earlier run:
  git rm --cached config.php   then commit and push, and change the passwords.

FILTERS: on the report screen use the quick filter (status, amount, dates, birthdays) and up to 4 own filter lines
  (column + condition + value: contains, is, is not, is one of, at least, at most, is empty ...). All lines must match.
  Changing a filter applies at once. "Clear filters" resets. Column choices are under "Columns".

TESTING CRON: Tasks > Repeat > "Every 5 minutes (testing only)", then press "Run cron now (test)" or schedule cron.php every minute.
  Windows: schtasks /create /sc minute /mo 1 /tn "TaskAutomate Cron" /tr "C:\xampp\php\php.exe C:\xampp\htdocs\taskautomate\cron.php"
  Remove the test task (Pause or Delete under "Recurring schedules") when finished.
