<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'encrypt';
    if ($mode === 'encrypt' && isset($_FILES['file'])) {
        $f = $_FILES['file'];
        $tmp = $f['tmp_name'];
        $name = pathinfo($f['name'], PATHINFO_FILENAME);
        $content = @file_get_contents($tmp);
        if ($content === false) { $message = 'Baca file gagal'; }
        else {
            $hex = des_encrypt_file_content($content); // iv+cipher hex
            $outname = 'des_' . time() . '_' . $name . '.dat';
            file_put_contents(UPLOAD_DIR . $outname, $hex);
            $message = "File terenkripsi: uploads/$outname";
        }
    } elseif ($mode === 'decrypt' && isset($_FILES['file'])) {
        $f = $_FILES['file'];
        $tmp = $f['tmp_name'];
        $hex = @file_get_contents($tmp);
        if ($hex === false) { $message = 'Baca file gagal'; }
        else {
            $png = des_decrypt_file_content($hex);
            if ($png === false) $message = "DES decrypt gagal (cek DES_KEY)";
            else {
                $outname = 'des_decrypted_' . time() . '.png';
                file_put_contents(UPLOAD_DIR . $outname, $png);
                $message = "File didekripsi: uploads/$outname";
            }
        }
    } else $message = 'Pilih file dan mode';
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Enkripsi File (DES)</title></head>
<body class="bg-dark text-light">
<div class="container py-4">
  <a href="index.php" class="btn btn-sm btn-outline-light mb-3">← Kembali</a>
  <div class="card bg-secondary text-light p-3">
    <h4>Enkripsi File (DES)</h4>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-2">
        <label>Mode</label>
        <select name="mode" class="form-control">
          <option value="encrypt">Encrypt (.png → .dat)</option>
          <option value="decrypt">Decrypt (.dat → .png)</option>
        </select>
      </div>
      <div class="mb-2"><label>File</label><input type="file" name="file" class="form-control" required></div>
      <button class="btn btn-primary">Proses</button>
    </form>
    <?php if ($message): ?><hr><div class="alert alert-info"><?=htmlspecialchars($message)?></div><?php endif; ?>
  </div>
</div>
</body></html>
