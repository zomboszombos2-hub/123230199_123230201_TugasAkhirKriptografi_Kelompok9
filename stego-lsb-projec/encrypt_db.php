<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$result = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['encrypt'])) {
        $text = trim($_POST['text'] ?? '');
        if ($text === '') {
            $message = 'Isi teks dulu sebelum dienkripsi!';
        } else {
            $enc = aes_encrypt_db($text);
            $result = $enc;
            // simpan ke database
            $stmt = $pdo->prepare("INSERT INTO data_enkripsi (user_id, plain_text, cipher_hex) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $text, $enc]);
            $message = 'Teks berhasil dienkripsi dan disimpan ke database.';
        }
    } elseif (isset($_POST['decrypt'])) {
        $hex = trim($_POST['hex'] ?? '');
        if ($hex === '') {
            $message = 'Isi hex dulu sebelum didekripsi!';
        } else {
            $dec = aes_decrypt_db($hex);
            $result = $dec === false ? 'Decrypt gagal (hex salah atau rusak)' : $dec;
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Enkripsi Database (AES-192)</title>
<style>
body{background:#0f1720;color:#e6eef6;}
.card{background:#3b4650;border:none;border-radius:10px;}
.btn-accent{background:#f03b3b;color:#fff;border:none;}
.btn-accent:hover{opacity:0.9;}
</style>
</head>
<body>
<div class="container py-4">
  <a href="index.php" class="btn btn-sm btn-outline-light mb-3">← Kembali</a>
  <div class="card p-4">
    <h4>Encrypt / Decrypt (AES-192) — demo untuk DB field</h4>

    <?php if ($message): ?>
      <div class="alert alert-info mt-2"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>

    <form method="post" class="mb-3">
      <label>Plain text (preview)</label>
      <input name="text" class="form-control mb-2" placeholder="Masukkan teks...">
      <button name="encrypt" class="btn btn-accent">Encrypt &amp; Simpan ke DB</button>
    </form>

    <form method="post" class="mb-3">
      <label>Hex (AES-192 hex)</label>
      <input name="hex" class="form-control mb-2" placeholder="Masukkan hex terenkripsi...">
      <button name="decrypt" class="btn btn-warning">Decrypt &amp; Tampilkan Plain</button>
    </form>

    <?php if ($result): ?>
      <hr>
      <h6>Result:</h6>
      <pre class="bg-dark text-light p-3"><?=htmlspecialchars($result)?></pre>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
