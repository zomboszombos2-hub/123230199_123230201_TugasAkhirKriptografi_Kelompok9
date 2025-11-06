<?php
require 'config.php';
require 'helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $nim = $_POST['nim'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) $error = 'Username & password required';
    else {
        $hash = pbkdf2_hash($password);
        $stmt = $pdo->prepare('INSERT INTO users (nama,nim,username,password) VALUES (?,?,?,?)');
        $stmt->execute([$nama,$nim,$username,$hash]);
        header('Location: login.php'); exit;
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Register</title></head>
<body class="bg-dark text-light">
<div class="container py-5">
  <div class="row justify-content-center"><div class="col-md-6">
    <div class="card bg-secondary text-light p-3">
      <h4>Register</h4>
      <?php if (!empty($error)): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
      <form method="post">
        <div class="mb-2"><label>Nama</label><input name="nama" class="form-control"></div>
        <div class="mb-2"><label>NIM</label><input name="nim" class="form-control"></div>
        <div class="mb-2"><label>Username</label><input name="username" class="form-control" required></div>
        <div class="mb-2"><label>Password</label><input name="password" type="password" class="form-control" required></div>
        <button class="btn btn-primary">Register</button>
        <a href="login.php" class="btn btn-link">Login</a>
      </form>
    </div>
  </div></div>
</div>
</body></html>
