<?php
session_start();
include '../includes/koneksi.php';

// kalau belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']); // id penjual yang login

// ambil pesan masuk
$sql = "
    SELECT i.inquiry_id, i.pesan, i.tanggal_kirim, i.status,
           u.nama AS nama_pengirim, u.email AS email_pengirim,
           p.judul AS judul_properti
    FROM inquiry i
    JOIN user u ON i.pengirim_id = u.user_id
    JOIN properti p ON i.properti_id = p.properti_id
    WHERE i.penerima_id = $user_id
    ORDER BY i.tanggal_kirim DESC
";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pesan Masuk</title>
  <style>
    body {font-family: Arial, sans-serif; background:#f8f9fa; padding:30px;}
    .container {max-width:900px; margin:0 auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 3px 10px rgba(0,0,0,.1);}
    h2 {margin-bottom:20px; text-align:center;}
    .message-card {border-bottom:1px solid #ddd; padding:15px 10px;}
    .message-card:last-child {border-bottom:none;}
    .message-header {display:flex; justify-content:space-between; align-items:center;}
    .message-header b {color:#007bff;}
    .message-body {margin:10px 0;}
    .status-baru {color:#fff; background:red; padding:3px 8px; border-radius:6px; font-size:12px;}
    .status-dibaca {color:#fff; background:green; padding:3px 8px; border-radius:6px; font-size:12px;}
  </style>
</head>
<body>
<div class="container">
  <h2>📩 Pesan Masuk</h2>

  <?php if (!$result || mysqli_num_rows($result) === 0): ?>
    <p>Tidak ada pesan masuk.</p>
  <?php else: ?>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
      <div class="message-card">
        <div class="message-header">
          <div>
            <b><?= htmlspecialchars($row['nama_pengirim']) ?></b> 
            (<i><?= htmlspecialchars($row['email_pengirim']) ?></i>)  
            <span> ➝ <?= htmlspecialchars($row['judul_properti']) ?></span>
          </div>
          <span class="<?= $row['status']=='baru' ? 'status-baru' : 'status-dibaca' ?>">
            <?= ucfirst($row['status']) ?>
          </span>
        </div>
        <div class="message-body">
          <?= nl2br(htmlspecialchars($row['pesan'])) ?>
        </div>
        <small>Dikirim: <?= $row['tanggal_kirim'] ?></small>
      </div>
    <?php endwhile; ?>
  <?php endif; ?>
</div>
</body>
</html>
