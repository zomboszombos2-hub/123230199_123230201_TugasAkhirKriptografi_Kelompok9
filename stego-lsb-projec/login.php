<?php
require 'config.php';
require 'helpers.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username=?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && pbkdf2_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: index.php'); exit;
    } else $error = 'Login gagal';
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Login</title></head>
<body class="bg-dark text-light">
<div class="container py-5">
  <div class="row justify-content-center"><div class="col-md-5">
    <div class="card bg-secondary text-light p-3">
      <h4>Login</h4>
      <?php if (!empty($error)): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
      <form method="post">
        <div class="mb-2"><label>Username</label><input name="username" class="form-control" required></div>
        <div class="mb-2"><label>Password</label><input name="password" type="password" class="form-control" required></div>
        <button class="btn btn-primary">Login</button>
        <a href="register.php" class="btn btn-link">Register</a>
      </form>
    </div>
  </div></div>
</div>
</body></html>
