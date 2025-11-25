<?php
// config/init.php

// --- 1. ENVIRONMENT & ERROR REPORTING ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- 2. DEFINE CORE CONSTANTS ---
// FIX: Changed from '2' to '1' to set BASE_DIR to the project root (/deptrepo)
define('BASE_DIR', dirname(__DIR__, 1));

// --- 3. START SESSION ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 4. INCLUDE CORE DEPENDENCIES ---
// db.php is expected to set the global $pdo variable.
require_once BASE_DIR . '/config/db.php';

// Assuming functions.php defines core helpers like redirect, esc, and all CRUD logic
require_once BASE_DIR . '/config/functions.php';




// --- 5. SET DEFAULT TIMEZONE (recommended) ---
date_default_timezone_set('Asia/Manila');