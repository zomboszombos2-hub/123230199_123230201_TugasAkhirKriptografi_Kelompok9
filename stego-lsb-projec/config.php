<?php
// config.php
session_start();

$db_host = '127.0.0.1';
$db_name = 'kripto_app';
$db_user = 'root';
$db_pass = ''; // set jika ada password

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('DB connect error: ' . $e->getMessage());
}

define('UPLOAD_DIR', __DIR__ . '/uploads/');
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);

// === CHANGE THESE KEYS BEFORE PRODUCTION ===
// AES-192 key must be 24 bytes (24 characters recommended)
define('AES_KEY', 'change_this_24_byte_aes_key!!'); // replace with exactly 24 chars
define('BLOWFISH_KEY', 'change_blowfish_secret');    // any length ok (used with 8-byte iv)
define('DES_KEY', '8bytekey');                       // must be 8 bytes (8 chars)
