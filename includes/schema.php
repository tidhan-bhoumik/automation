<?php
// Creates tables and the first admin user automatically.
function install(){
 global $db;
 $t=["CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100),email VARCHAR(150) UNIQUE,pass VARCHAR(255))",
 "CREATE TABLE IF NOT EXISTS branches(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,code VARCHAR(30),owner_name VARCHAR(120),owner_email VARCHAR(150),created DATETIME DEFAULT CURRENT_TIMESTAMP)",
 "CREATE TABLE IF NOT EXISTS employees(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(150),phone VARCHAR(30),designation VARCHAR(100),branch_id INT NULL,created DATETIME DEFAULT CURRENT_TIMESTAMP)",
 "CREATE TABLE IF NOT EXISTS uploads(id INT AUTO_INCREMENT PRIMARY KEY,filename VARCHAR(200),doc_type VARCHAR(30) DEFAULT 'other',meta MEDIUMTEXT,created DATETIME DEFAULT CURRENT_TIMESTAMP)",
 "CREATE TABLE IF NOT EXISTS upload_rows(id INT AUTO_INCREMENT PRIMARY KEY,upload_id INT,sheet TINYINT DEFAULT 0,data MEDIUMTEXT,INDEX(upload_id,sheet))",
 "CREATE TABLE IF NOT EXISTS tasks(id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(200) NOT NULL,descr TEXT,assignee_id INT NULL,due_date DATE NULL,priority VARCHAR(10) DEFAULT 'Medium',status VARCHAR(15) DEFAULT 'open',recur VARCHAR(10) DEFAULT 'none',is_template TINYINT DEFAULT 0,next_date DATE NULL,next_run DATETIME NULL,active TINYINT DEFAULT 1,last_reminder DATE NULL,created DATETIME DEFAULT CURRENT_TIMESTAMP)",
 "CREATE TABLE IF NOT EXISTS email_log(id INT AUTO_INCREMENT PRIMARY KEY,to_email TEXT,subject VARCHAR(250),cc_email TEXT,bcc_email TEXT,ok TINYINT,error VARCHAR(250),created DATETIME DEFAULT CURRENT_TIMESTAMP)"];
 $t[]="CREATE TABLE IF NOT EXISTS app_state(k VARCHAR(50) PRIMARY KEY,v VARCHAR(255))";
 $t[]="CREATE TABLE IF NOT EXISTS contacts(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,code VARCHAR(40),email VARCHAR(250),phone VARCHAR(30),created DATETIME DEFAULT CURRENT_TIMESTAMP)";
 foreach($t as $q)$db->query($q);
 if(!rows("SHOW COLUMNS FROM email_log LIKE 'cc_email'"))$db->query("ALTER TABLE email_log ADD cc_email TEXT, ADD bcc_email TEXT");
 if(!rows("SHOW COLUMNS FROM tasks LIKE 'next_run'"))$db->query("ALTER TABLE tasks ADD next_run DATETIME NULL");
 if(!rows("SHOW COLUMNS FROM contacts LIKE 'code'"))$db->query("ALTER TABLE contacts ADD code VARCHAR(40) AFTER name");
 $db->query("ALTER TABLE contacts MODIFY email VARCHAR(250)");$db->query("ALTER TABLE branches MODIFY owner_email VARCHAR(250)");$db->query("ALTER TABLE employees MODIFY email VARCHAR(250)");
 if(!rows("SHOW COLUMNS FROM uploads LIKE 'doc_type'"))$db->query("ALTER TABLE uploads ADD doc_type VARCHAR(30) DEFAULT 'other'");
 if(!one("SELECT id FROM users LIMIT 1"))ex("INSERT INTO users(name,email,pass) VALUES(?,?,?)",[ADMIN_NAME,ADMIN_EMAIL,password_hash(ADMIN_PASS,PASSWORD_DEFAULT)]);
}
if(!rows("SHOW TABLES LIKE 'tasks'")||!rows("SHOW TABLES LIKE 'email_log'")||!rows("SHOW TABLES LIKE 'upload_rows'")||!rows("SHOW TABLES LIKE 'contacts'")||!rows("SHOW COLUMNS FROM uploads LIKE 'doc_type'")||!rows("SHOW COLUMNS FROM email_log LIKE 'cc_email'")||!rows("SHOW COLUMNS FROM contacts LIKE 'code'")||!rows("SHOW COLUMNS FROM tasks LIKE 'next_run'")||!rows("SHOW TABLES LIKE 'app_state'"))install();
