<?php
/* App settings. Database details are in db.php. */
defined('APP') or exit;

const APP_NAME = 'Manager';   // shown in the header and on login. The logo is its first letter.
const TIMEZONE = 'Asia/Kolkata';

// A business day starts at 4 AM. Entries before 4 AM belong to the previous date.
const DAY_START_HOUR = 4;

// Login lock after wrong PINs
const LOCK_AFTER_ATTEMPTS = 5;
const LOCK_MINUTES = 15;

// A device stays logged in for this many days
const REMEMBER_DAYS = 30;

date_default_timezone_set(TIMEZONE);

// Visitors never see PHP errors. They go to the server's error log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
