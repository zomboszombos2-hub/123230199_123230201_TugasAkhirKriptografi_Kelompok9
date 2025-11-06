<?php
// helpers.php
require_once 'config.php';

/* ============================================================
   PBKDF2 PASSWORD HASHING
   ============================================================ */
function pbkdf2_hash($password, $iterations = 100000, $salt_len = 16) {
    $salt = random_bytes($salt_len);
    $hash = hash_pbkdf2('sha256', $password, $salt, $iterations, 32, true);
    return $iterations . ':' . bin2hex($salt) . ':' . bin2hex($hash);
}

function pbkdf2_verify($password, $stored) {
    if (!$stored) return false;
    $parts = explode(':', $stored);
    if (count($parts) !== 3) return false;
    list($iterations, $saltHex, $hashHex) = $parts;
    $salt = hex2bin($saltHex);
    $expected = hex2bin($hashHex);
    $test = hash_pbkdf2('sha256', $password, $salt, (int)$iterations, strlen($expected), true);
    return hash_equals($expected, $test);
}

/* ============================================================
   AES-192-CBC ENCRYPTION (FOR DATABASE FIELDS)
   ============================================================ */
function aes_encrypt_db($plaintext) {
    $method = 'aes-192-cbc';
    $key = substr(hash('sha256', AES_KEY, true), 0, 24);
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plaintext, $method, $key, OPENSSL_RAW_DATA, $iv);
    return bin2hex($iv . $cipher);
}

function aes_decrypt_db($hex) {
    $data = @hex2bin($hex);
    if ($data === false || strlen($data) < 16) return false;
    $iv = substr($data, 0, 16);
    $cipher = substr($data, 16);
    $method = 'aes-192-cbc';
    $key = substr(hash('sha256', AES_KEY, true), 0, 24);
    return openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
}

/* ============================================================
   CAESAR CIPHER 
   ============================================================ */
function caesar_encrypt($text, $shift = 3) {
    $result = '';
    $shift = $shift % 26;
    for ($i = 0; $i < strlen($text); $i++) {
        $c = $text[$i];
        if (ctype_alpha($c)) {
            $base = ctype_upper($c) ? ord('A') : ord('a');
            $result .= chr((ord($c) - $base + $shift + 26) % 26 + $base);
        } else {
            $result .= $c;
        }
    }
    return $result;
}

function caesar_decrypt($text, $shift = 3) {
    return caesar_encrypt($text, 26 - ($shift % 26));
}


/* ============================================================
   BLOWFISH (BF-CBC) 
   ============================================================ */
function blowfish_encrypt($plaintext) {
    $method = in_array('bf-cbc', openssl_get_cipher_methods()) ? 'bf-cbc' : 'bf';
    $key = substr(hash('sha256', BLOWFISH_KEY, true), 0, 56); // max 448-bit
    $iv = random_bytes(openssl_cipher_iv_length($method));
    $cipher = openssl_encrypt($plaintext, $method, $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        error_log('Blowfish encryption failed: ' . openssl_error_string());
        return false;
    }
    return bin2hex($iv . $cipher);
}

function blowfish_decrypt($hex) {
    $data = @hex2bin($hex);
    if ($data === false) return false;
    $method = in_array('bf-cbc', openssl_get_cipher_methods()) ? 'bf-cbc' : 'bf';
    $ivlen = openssl_cipher_iv_length($method);
    if (strlen($data) < $ivlen) return false;

    $iv = substr($data, 0, $ivlen);
    $cipher = substr($data, $ivlen);
    $key = substr(hash('sha256', BLOWFISH_KEY, true), 0, 56);
    $plain = openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
    if ($plain === false) {
        error_log('Blowfish decrypt failed: ' . openssl_error_string());
        return false;
    }
    return $plain;
}


/* ============================================================
   DES (FOR FILE CONTENT)
   ============================================================ */
function des_encrypt_file_content($content) {
    $method = 'des-cbc';
    $key = substr(hash('md5', DES_KEY, true), 0, 8);
    $iv = random_bytes(8);
    $cipher = openssl_encrypt($content, $method, $key, OPENSSL_RAW_DATA, $iv);
    return bin2hex($iv . $cipher);
}

function des_decrypt_file_content($hex) {
    $data = @hex2bin($hex);
    if ($data === false || strlen($data) < 8) return false;
    $iv = substr($data, 0, 8);
    $cipher = substr($data, 8);
    $method = 'des-cbc';
    $key = substr(hash('md5', DES_KEY, true), 0, 8);
    return openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
}

/* ============================================================
   LSB STEGANOGRAPHY
   ============================================================ */
function embed_lsb($inputImagePath, $message, $outputImagePath) {
    if (empty($inputImagePath) || !is_readable($inputImagePath)) {
        @copy($inputImagePath, $outputImagePath);
        return false;
    }

    $data = @file_get_contents($inputImagePath);
    if ($data === false) return false;

    if (!function_exists('imagecreatefromstring')) {
        @copy($inputImagePath, $outputImagePath);
        file_put_contents($outputImagePath . '.msg.txt', $message);
        return true;
    }

    $img = @imagecreatefromstring($data);
    if (!$img) {
        @copy($inputImagePath, $outputImagePath);
        return false;
    }

    $width = imagesx($img);
    $height = imagesy($img);
    $maxBits = $width * $height * 3;

    $message .= "\0";
    $bin = '';
    for ($i = 0; $i < strlen($message); $i++) {
        $bin .= str_pad(decbin(ord($message[$i])), 8, '0', STR_PAD_LEFT);
    }

    if (strlen($bin) > $maxBits) {
        imagedestroy($img);
        return false;
    }

    $idx = 0;
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            if ($idx < strlen($bin)) $r = ($r & 0xFE) | (int)$bin[$idx++];
            if ($idx < strlen($bin)) $g = ($g & 0xFE) | (int)$bin[$idx++];
            if ($idx < strlen($bin)) $b = ($b & 0xFE) | (int)$bin[$idx++];

            $color = imagecolorallocate($img, $r, $g, $b);
            imagesetpixel($img, $x, $y, $color);

            if ($idx >= strlen($bin)) break 2;
        }
    }

    $saved = imagepng($img, $outputImagePath);
    imagedestroy($img);
    return $saved;
}

function extract_lsb($srcPath) {
    if (empty($srcPath) || !is_readable($srcPath)) return false;

    $data = @file_get_contents($srcPath);
    if ($data === false) return false;

    if (!function_exists('imagecreatefromstring')) {
        $msgFile = $srcPath . '.msg.txt';
        return file_exists($msgFile) ? file_get_contents($msgFile) : false;
    }

    $img = @imagecreatefromstring($data);
    if (!$img) return false;

    $width = imagesx($img);
    $height = imagesy($img);
    $bits = '';

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $bits .= ($r & 1) . ($g & 1) . ($b & 1);
        }
    }

    $msg = '';
    for ($i = 0; $i < strlen($bits); $i += 8) {
        $byte = substr($bits, $i, 8);
        if (strlen($byte) < 8) break;
        $chr = chr(bindec($byte));
        if ($chr === "\0") break;
        $msg .= $chr;
    }

    imagedestroy($img);
    return $msg;
}

/* ============================================================
   UTILITY
   ============================================================ */
function base_filename($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
}
