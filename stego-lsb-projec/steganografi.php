<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

error_reporting(E_ALL);
ini_set('display_errors', 1);

$resultMsg = '';
$outputPath = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- SISIPKAN PESAN ---
    if (isset($_POST['embed'])) {
        if (!empty($_FILES['image']['tmp_name']) && !empty($_POST['message'])) {
            $msg = trim($_POST['message']);
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

            $inputName = base_filename($_FILES['image']['name']);
            $inputPath = $uploadDir . $inputName;
            move_uploaded_file($_FILES['image']['tmp_name'], $inputPath);

            $outputPath = $uploadDir . 'stego_' . $inputName;
            $ok = embed_lsb($inputPath, $msg, $outputPath);

            if ($ok) {
                $resultMsg = "<div class='alert alert-success'>Pesan berhasil disisipkan ke gambar!</div>";
            } else {
                $resultMsg = "<div class='alert alert-danger'>Gagal menyisipkan pesan. Periksa log error atau pastikan gambar valid.</div>";
            }
        } else {
            $resultMsg = "<div class='alert alert-warning'>Pilih gambar dan isi pesan terlebih dahulu.</div>";
        }
    }

    // --- EKSTRAK PESAN ---
    if (isset($_POST['extract'])) {
        if (!empty($_FILES['stego']['tmp_name'])) {
            $uploadDir = 'uploads/';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

            $inputName = base_filename($_FILES['stego']['name']);
            $inputPath = $uploadDir . $inputName;
            move_uploaded_file($_FILES['stego']['tmp_name'], $inputPath);

            $decoded = extract_lsb($inputPath);
            if ($decoded !== false && $decoded !== '') {
                $resultMsg = "<div class='alert alert-info'>Pesan hasil ekstraksi:<br><b>" . htmlspecialchars($decoded) . "</b></div>";
            } else {
                $resultMsg = "<div class='alert alert-danger'>Gagal mengekstrak pesan.</div>";
            }
        } else {
            $resultMsg = "<div class='alert alert-warning'>Pilih gambar stego terlebih dahulu.</div>";
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Steganografi (LSB)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-4">
  <a href="index.php" class="btn btn-outline-light mb-3">← Kembali</a>
  <h3>Steganografi (LSB)</h3>
  <?= $resultMsg ?>

  <div class="card bg-secondary p-3 mb-3">
    <h5>Sisipkan Pesan ke Gambar</h5>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-2"><label>Pesan:</label><input type="text" name="message" class="form-control"></div>
      <div class="mb-2"><label>Pilih Gambar (PNG/JPG):</label><input type="file" name="image" class="form-control"></div>
      <button type="submit" name="embed" class="btn btn-danger">Sisipkan Pesan</button>
    </form>
  </div>

  <div class="card bg-secondary p-3 mb-3">
    <h5>Ekstrak Pesan dari Gambar Stego</h5>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-2"><label>Pilih Gambar Stego:</label><input type="file" name="stego" class="form-control"></div>
      <button type="submit" name="extract" class="btn btn-warning">Ekstrak Pesan</button>
    </form>
  </div>

  <?php if ($outputPath && file_exists($outputPath)): ?>
    <hr>
    <h5>Gambar Hasil:</h5>
    <img src="<?= htmlspecialchars($outputPath) ?>" class="img-fluid rounded border border-light">
  <?php endif; ?>
</div>
</body>
</html>
