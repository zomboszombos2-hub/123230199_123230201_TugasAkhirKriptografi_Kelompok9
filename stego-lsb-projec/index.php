<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$user = $_SESSION['username'];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <title>Dashboard</title>
  <style>
  body { background:#0f1720; color:#e6eef6; }
  .card-menu { background:#3b4650; border-radius:10px; }
  .card-menu .title { font-weight:700; }
  .btn-accent { background:#f03b3b; color:#fff; border:none; }
  .btn-accent:hover{ opacity:0.9; }
  .section { margin-top:18px; }
  </style>
</head>
<body>
<nav class="navbar navbar-dark" style="background:#1f2933;">
  <div class="container-fluid">
    <span class="navbar-brand">Stego LSB App — <?=htmlspecialchars($user)?></span>
    <div>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h3>Dashboard — Pilih fitur</h3>
  <div class="row mt-3 g-3">
    <div class="col-md-6">
      <div class="p-3 card-menu">
        <h5 class="title">1. Enkripsi Teks (Caesar + Blowfish)</h5>
        <p>Enkripsi / dekripsi teks menggunakan Caesar lalu Blowfish. Klik untuk buka fitur.</p>
        <a href="encrypt_text.php" class="btn btn-accent">Buka</a>
      </div>
    </div>

    <div class="col-md-6">
      <div class="p-3 card-menu">
        <h5 class="title">2. Enkripsi File (DES)</h5>
        <p>Enkripsi file gambar (.png) menjadi .dat menggunakan DES, dan decrypt kembali.</p>
        <a href="encrypt_file.php" class="btn btn-accent">Buka</a>
      </div>
    </div>

    <div class="col-md-6 section">
      <div class="p-3 card-menu">
        <h5 class="title">3. Enkripsi Database (AES-192)</h5>
        <p>Simpan ringkasan pesan (preview) terenkripsi di database menggunakan AES-192.</p>
        <a href="encrypt_db.php" class="btn btn-accent">Buka</a>
      </div>
    </div>

    <div class="col-md-6 section">
      <div class="p-3 card-menu">
        <h5 class="title">4. Steganografi (LSB)</h5>
        <p>Sisipkan pesan (yang sudah dienkripsi teks-super) ke gambar PNG, atau ekstrak pesan dari gambar.</p>
        <a href="steganografi.php" class="btn btn-accent">Buka</a>
      </div>
    </div>

  </div>
</div>
</body>
</html>
