<?php
// config.php - Configuration file
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Load environment variables
require_once __DIR__ . "/env.php";

// Expose common URL/config constants (fallbacks safe for development)
$baseUrl = $_ENV['BASE_URL'] ?? (isset($_ENV['API_HOST']) ? 'https://' . $_ENV['API_HOST'] : 'http://localhost');
$baseUrl = rtrim($baseUrl, '/');
define('BASE_URL', $baseUrl);
define('MANAGE_URL', rtrim($_ENV['MANAGE_URL'] ?? ($baseUrl . '/manage'), '/'));
define('ASSETS_URL', rtrim($_ENV['ASSETS_URL'] ?? ($baseUrl . '/assets'), '/'));
define('UPLOADS_BASE_URL', rtrim($_ENV['UPLOADS_BASE_URL'] ?? ($baseUrl . '/uploads'), '/'));
define('DEFAULT_USER_PIC', $_ENV['DEFAULT_USER_PIC'] ?? (ASSETS_URL . '/user_pics/default.png'));
define('DEFAULT_SIGNATURE_IMAGE', $_ENV['DEFAULT_SIGNATURE_IMAGE'] ?? (MANAGE_URL . '/images/signure.png'));

// --- Session bootstrap ---
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// --- DB Connection ---
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
  $conn = new mysqli(
    $_ENV['DB_HOST'] ?? 'localhost',
    $_ENV['DB_USER'] ?? 'mails',
    $_ENV['DB_PASS'] ?? 'OcKmJn9/bT*BU[hS',
    $_ENV['DB_NAME'] ?? 'manage'
  );
  $conn->set_charset('utf8mb4');
} catch (Exception $e) {
  http_response_code(500);
  die('DB connection failed.');
}

// --- Include Core Logic ---
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/lang.php";
require_once __DIR__ . "/../../assets/STATICS/statics.php";

// --- Models Bootstrap ---
require_once __DIR__ . "/../../assets/MODELS/MODEL.php";
require_once __DIR__ . "/../../assets/MODELS/USER.php";
require_once __DIR__ . "/../../assets/MODELS/DEPARTMENT.php";
require_once __DIR__ . "/../../assets/MODELS/BRANCH.php";

// Initialize Models
\MODELS\MODEL::setConnection();
\MODELS\USER::setConnection();
\MODELS\DEPARTMENT::setConnection();
\MODELS\BRANCH::setConnection();


