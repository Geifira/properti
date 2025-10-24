<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

$sql = "SELECT b.*, p.judul 
        FROM booking b
        JOIN properti p ON b.properti_id = p.properti_id
        WHERE b.penjual_id = $user_id
        ORDER BY b.tanggal_booking DESC";

$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Booking Kunjungan - Dashboard Penjual</title>
  <style>
    table {width:100%; border-collapse:collapse; margin-top:20px}
    th, td {padding:10px; border:1px solid #ddd; text-align:center}
    th {background:#f4f4f4}
  </style>
</head>
<body>
  <h2>Daftar Booking Kunjungan</h2>

  <table>
    <tr>
      <th>Properti</th>
      <th>Nama Pembeli</th>
      <th>Email</th>
      <th>No HP</th>
      <th>Tanggal</th>
      <th>Waktu</th>
      <th>Pesan</th>
    </tr>
    <?php while($row = mysqli_fetch_assoc($result)): ?>
      <tr>
        <td><?= htmlspecialchars($row['judul']) ?></td>
        <td><?= htmlspecialchars($row['nama']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td><?= htmlspecialchars($row['no_hp']) ?></td>
        <td><?= htmlspecialchars($row['tanggal_booking']) ?></td>
        <td><?= htmlspecialchars($row['waktu']) ?></td>
        <td><?= htmlspecialchars($row['pesan']) ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
</body>
</html>
