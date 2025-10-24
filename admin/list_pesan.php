<?php
session_start();
include '../includes/koneksi.php';

// cek admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ambil semua inquiry
$qInquiry = mysqli_query($conn, "
    SELECT i.*, u.nama_lengkap AS pengirim, p.judul
    FROM inquiry i
    LEFT JOIN user u ON i.pengirim_id = u.user_id
    LEFT JOIN properti p ON i.properti_id = p.properti_id
    ORDER BY i.tanggal_kirim DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Inquiry - Admin</title>
<style>
body { font-family: Arial, sans-serif; background: #f3f8f3; padding: 20px; }
table { width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); }
th, td { padding: 10px; border: 1px solid #ddd; text-align: left; vertical-align: middle; }
th { background: #1abc9c; color: #fff; }
tr:nth-child(even) { background: #f2f2f2; }
a.btn { padding: 5px 10px; background: #28a745; color: #fff; text-decoration: none; border-radius: 3px; }
a.btn:hover { background: #218838; }
.status-baru { color: red; font-weight: bold; }
.status-dibaca { color: green; font-weight: bold; }
</style>
</head>
<body>

<h2>Daftar Inquiry</h2>
<table>
    <tr>
        <th>No</th>
        <th>Pengirim</th>
        <th>Properti</th>
        <th>Pesan</th>
        <th>Tanggal Kirim</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>
    <?php $no=1; while($inq = mysqli_fetch_assoc($qInquiry)): ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($inq['pengirim']) ?></td>
        <td><?= htmlspecialchars($inq['judul']) ?></td>
        <td><?= htmlspecialchars(substr($inq['pesan'],0,50)) ?>...</td>
        <td><?= $inq['tanggal_kirim'] ?></td>
        <td>
            <span class="<?= $inq['status'] === 'baru' ? 'status-baru' : 'status-dibaca' ?>">
                <?= ucfirst($inq['status']) ?>
            </span>
        </td>
        <td>
            <a href="detail_pesan.php?id=<?= $inq['inquiry_id'] ?>" class="btn">Lihat</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
