<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$id = $_GET['id'] ?? null;
if (!$id) die('ID required');

$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id=? AND user_id=?');
$stmt->execute([$id, $_SESSION['user_id']]);
$u = $stmt->fetch();
if (!$u) die('Not found');

$file_algo = $u['file_algo'] ?? 'DES';
$text_algo = $u['text_algo'] ?? 'Caesar+Blowfish';
$stego = UPLOAD_DIR . $u['stego_filename'];
if (!file_exists($stego)) die('File not found');

if ($file_algo === 'DES') {
    $hex = file_get_contents($stego);
    $png = des_decrypt_file_content($hex);
    if ($png === false) die('DES decrypt gagal (cek kunci)');
    $tmp = UPLOAD_DIR . 'tmp_' . uniqid() . '.png';
    file_put_contents($tmp, $png);
    $embedded = extract_lsb($tmp);
    @unlink($tmp);
} else {
    $embedded = extract_lsb($stego);
}
if ($embedded === false) die('Extract gagal');

if ($text_algo === 'Caesar+Blowfish') {
    $after_caesar = blowfish_decrypt($embedded);
    $message = caesar_decrypt($after_caesar, (int)$u['shift']);
} else $message = $embedded;
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Extract</title></head>
<body class="bg-dark text-light">
<div class="container py-4">
  <a href="index.php" class="btn btn-sm btn-outline-light mb-3">← Kembali</a>
  <div class="card bg-secondary text-light p-3">
    <h4>Pesan dari upload #<?=htmlspecialchars($u['id'])?></h4>
    <pre class="bg-dark p-3"><?=htmlspecialchars($message)?></pre>
  </div>
</div>
</body></html>
