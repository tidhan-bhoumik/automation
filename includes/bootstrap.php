<?php
// Loads settings and all core modules. Used by index.php and cron.php.
require_once __DIR__.'/../config.php';
foreach(['db','schema','mailer','reader','doctypes','directory','reports','messages','tasks'] as $f)require_once __DIR__."/$f.php";
