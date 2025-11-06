<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$result = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'encrypt';
    $input = $_POST['input'] ?? '';
    $shift = (int)($_POST['shift'] ?? 3);
    if ($mode === 'encrypt') {
        $after_caesar = caesar_encrypt($input, $shift);
        $after_blow = blowfish_encrypt($after_caesar);
        $result = $after_blow; // hex string
    } else {
        $after_caesar = blowfish_decrypt($input);
        if ($after_caesar === false) $result = 'Blowfish decrypt gagal (cek key)';
        else $result = caesar_decrypt($after_caesar, $shift);
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<title>Enkripsi Teks</title></head>
<body class="bg-dark text-light">
<div class="container py-4">
  <a href="index.php" class="btn btn-sm btn-outline-light mb-3">← Kembali</a>
  <div class="card bg-secondary text-light p-3">
    <h4>Enkripsi Teks (Caesar + Blowfish)</h4>
    <form method="post">
      <div class="mb-2">
        <label>Mode</label>
        <select name="mode" class="form-control">
          <option value="encrypt">Encrypt</option>
          <option value="decrypt">Decrypt</option>
        </select>
      </div>
      <div class="mb-2"><label>Shift Caesar</label><input name="shift" class="form-control" value="3"></div>
      <div class="mb-2"><label>Input</label><textarea name="input" class="form-control" rows="5"></textarea></div>
      <button class="btn btn-primary">Proses</button>
    </form>
    <?php if ($result !== ''): ?>
      <hr><h6>Result</h6><pre class="bg-dark p-3"><?=htmlspecialchars($result)?></pre>
    <?php endif; ?>
  </div>
</div>
</body></html>
