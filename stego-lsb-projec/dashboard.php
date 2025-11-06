<?php
require 'config.php';
require 'helpers.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$uid = $_SESSION['user_id'];

// handle embed/upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $shift = (int)($_POST['shift'] ?? 3);
    $message = trim($_POST['message'] ?? '');
    $text_algo = $_POST['text_algo'] ?? 'Caesar+Blowfish';
    $file_algo = $_POST['file_algo'] ?? 'DES';
    $db_algo = $_POST['db_algo'] ?? 'AES-192';

    if ($message === '') { $error = 'Pesan kosong'; }
    else {
        // ---- apply text algorithm ----
        // Currently only "Caesar+Blowfish" is implemented as requested
        if ($text_algo === 'Caesar+Blowfish') {
            $after_caesar = caesar_encrypt($message, $shift);
            $after_blow = blowfish_encrypt($after_caesar); // hex
            $cipher_text_for_embedding = $after_blow;
        } else {
            // fallback: store plain message
            $cipher_text_for_embedding = $message;
        }

        // save original file
        $file = $_FILES['image'];
        $origName = base_filename($file['name']);
        $tmp = $file['tmp_name'];
        $original_path = UPLOAD_DIR . 'orig_' . time() . '_' . $origName;
        move_uploaded_file($tmp, $original_path);

        // embed into PNG (we embed the text-cipher hex)
        $stego_png = UPLOAD_DIR . 'stego_' . time() . '.png';
        $embed_ok = embed_lsb($original_path, $cipher_text_for_embedding, $stego_png);

        if ($embed_ok) {
            // ---- file algorithm: DES or None ----
            if ($file_algo === 'DES') {
                $fileContent = file_get_contents($stego_png);
                $stego_saved_hex = des_encrypt_file_content($fileContent); // hex
                $stego_name = 'stego_' . time() . '.dat';
                file_put_contents(UPLOAD_DIR . $stego_name, $stego_saved_hex);
            } else {
                // no file encryption -> save direct png
                $stego_name = 'stego_' . time() . '.png';
                // move generated png to final name
                rename($stego_png, UPLOAD_DIR . $stego_name);
            }

            // ---- DB algorithm for message_summary ----
            $summary_plain = substr($message, 0, 60);
            if ($db_algo === 'AES-192') {
                $summary_store = aes_encrypt_db($summary_plain);
            } else {
                $summary_store = $summary_plain;
            }

            // store record with chosen algorithms
            $stmt = $pdo->prepare('INSERT INTO uploads (user_id,original_filename,stego_filename,message_summary,encrypted_message,shift,text_algo,file_algo,db_algo) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$uid, $origName, $stego_name, $summary_store, $cipher_text_for_embedding, $shift, $text_algo, $file_algo, $db_algo]);

            $success = 'Embedding berhasil. File tersimpan: ' . $stego_name;
            @unlink($stego_png);
        } else {
            $error = 'Gagal embed: pesan terlalu besar atau file bukan gambar yang didukung (gunakan PNG).';
        }
    }
}

// fetch uploads for this user
$uploads = [];
try {
    $stmt = $pdo->prepare('SELECT * FROM uploads WHERE user_id=? ORDER BY created_at DESC');
    $stmt->execute([$uid]);
    $uploads = $stmt->fetchAll();
} catch (Exception $e) {
    $uploads = [];
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <title>Dashboard</title>
</head>
<body class="bg-dark text-light">
<nav class="navbar navbar-dark bg-secondary">
  <div class="container-fluid">
    <span class="navbar-brand">Stego LSB - <?=htmlspecialchars($_SESSION['username'])?></span>
    <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
  </div>
</nav>
<div class="container py-4">
  <div class="row">
    <div class="col-md-8">
      <div class="card bg-secondary text-light mb-3">
        <div class="card-body">
          <h5>Embed pesan ke gambar (PNG direkomendasikan)</h5>
          <?php if (!empty($error)): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
          <?php if (!empty($success)): ?><div class="alert alert-success"><?=htmlspecialchars($success)?></div><?php endif; ?>

          <form method="post" enctype="multipart/form-data">
            <div class="mb-2">
              <label>Gambar (PNG)</label>
              <input name="image" type="file" class="form-control" accept="image/png,image/*" required>
            </div>

            <div class="mb-2">
              <label>Pesan</label>
              <textarea name="message" class="form-control" rows="4" required></textarea>
            </div>

            <div class="mb-2 row">
              <div class="col-md-4">
                <label>Algoritma Teks Super</label>
                <select name="text_algo" class="form-control">
                  <option value="Caesar+Blowfish">Caesar + Blowfish</option>
                </select>
              </div>
              <div class="col-md-4">
                <label>Shift Caesar</label>
                <input name="shift" class="form-control" value="3">
              </div>
              <div class="col-md-4">
                <label>Algoritma File</label>
                <select name="file_algo" class="form-control">
                  <option value="DES">DES (encrypt .png -> .dat)</option>
                  <option value="None">None (simpan .png)</option>
                </select>
              </div>
            </div>

            <div class="mb-2">
              <label>Algoritma Database (message preview)</label>
              <select name="db_algo" class="form-control">
                <option value="AES-192">AES-192 (encrypt summary)</option>
                <option value="None">None (store plaintext summary)</option>
              </select>
            </div>

            <button class="btn btn-primary">Embed & Simpan</button>
          </form>
        </div>
      </div>

      <div class="card bg-secondary text-light">
        <div class="card-body">
          <h5>Daftar Upload</h5>
          <table class="table table-dark table-striped">
            <thead>
              <tr>
                <th>#</th><th>Original</th><th>Stego File</th><th>Text Algo</th><th>File Algo</th><th>DB Algo</th><th>Preview</th><th>Aksi</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach($uploads as $u): ?>
              <tr>
                <td><?=htmlspecialchars($u['id'])?></td>
                <td><?=htmlspecialchars($u['original_filename'])?></td>
                <td><?=htmlspecialchars($u['stego_filename'])?></td>
                <td><?=htmlspecialchars($u['text_algo'] ?? '')?></td>
                <td><?=htmlspecialchars($u['file_algo'] ?? '')?></td>
                <td><?=htmlspecialchars($u['db_algo'] ?? '')?></td>
                <td>
                  <?php
                    $summary_enc = $u['message_summary'] ?? '';
                    $preview = '';
                    if ($u['db_algo'] === 'AES-192' && $summary_enc) {
                        $preview = aes_decrypt_db($summary_enc);
                    } else {
                        $preview = $summary_enc;
                    }
                    echo htmlspecialchars($preview);
                  ?>
                </td>
                <td>
                  <a class="btn btn-sm btn-outline-light" href="extract.php?id=<?= $u['id'] ?>">Extract</a>
                  <a class="btn btn-sm btn-outline-light" href="uploads/<?= urlencode($u['stego_filename']) ?>" download>Download</a>
                </td>
              </tr>
            <?php endforeach; if (empty($uploads)): ?>
              <tr><td colspan="8" class="text-center">Belum ada upload</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>
</body>
</html>
