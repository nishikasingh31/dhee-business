<?php
// ---- Database (XAMPP defaults shown; use your hosting details when live) ----
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'dhee_booking');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// ---- Business details ----
const TIMEZONE       = 'Asia/Kolkata';
const SLOT_MINUTES   = 30;
const OFFICE_ADDRESS = 'Dhee Business Development, Bengaluru.';   // shown for office meetings
const MEETING_LINK   = '';   // your Google Meet / Zoom room, used for online meetings

// ---- Google Calendar sync (optional, see README) ----
const GOOGLE_CALENDAR_ID = '';  // e.g. yourname@gmail.com
const GOOGLE_KEY_FILE    = '';  // full path to the service-account JSON, outside the web folder

date_default_timezone_set(TIMEZONE);
