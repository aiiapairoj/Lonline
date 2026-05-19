<?php
/**
 * Lonline - Configuration
 * Database connection (PDO), session, CSRF, base path
 */

// ----- Database -----
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'webappwe_lonline');
define('DB_USER', 'webappwe_lonline');
define('DB_PASS', 'SJWoa3a2rk9xsl*!');
define('DB_CHAR', 'utf8mb4');

// ----- App -----
define('APP_NAME',    'Lonline');
define('APP_URL',     '/Lonline');           // ปรับให้ตรง path ใน xampp
define('APP_TIMEZONE','Asia/Bangkok');
define('APP_VERSION', '1.0.0');

// ----- Upload -----
define('UPLOAD_DIR',       __DIR__ . '/../uploads');
define('UPLOAD_MAX_SIZE',  5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED',   ['jpg','jpeg','png','pdf']);

// ----- Init -----
date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ----- PDO Connection (singleton) -----
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHAR);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

require_once __DIR__ . '/helpers.php';
