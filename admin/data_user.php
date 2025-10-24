<?php
session_start();
include '../includes/koneksi.php';

// cek session role admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ambil semua user kecuali admin
$qUsers = mysqli_query($conn, "SELECT * FROM user WHERE role IN ('pembeli','penjual') ORDER BY tanggal_dibuat DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data User - Admin</title>
<style>
body { font-family: Arial, sans-serif; background: #f3f8f3; padding: 20px; }
table { width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);}
th, td { padding: 10px; border: 1px solid #ddd; text-align: left; vertical-align: middle; }
th { background: #1abc9c; color: #fff; }
tr:nth-child(even) { background: #f2f2f2; }
img { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; }
a.status-link { font-weight:bold; text-decoration:none; }
</style>
</head>
<body>

<h2>Data User</h2>
<table>
    <tr>
        <th>ID</th>
        <th>Username</th>
        <th>Email</th>
        <th>No HP</th>
        <th>Nama Lengkap</th>
        <th>Role</th>
        <th>Status</th>
        <th>Tanggal Dibuat</th>
    </tr>
    <?php while($user = mysqli_fetch_assoc($qUsers)) : ?>
    <tr>
        <td><?= $user['user_id'] ?></td>
        <td><?= htmlspecialchars($user['username']) ?></td>
        <td><?= htmlspecialchars($user['email']) ?></td>
        <td><?= htmlspecialchars($user['no_hp']) ?></td>
        <td><?= htmlspecialchars($user['nama_lengkap']) ?></td>
        <td><?= ucfirst($user['role']) ?></td>
        <td>
            <?php
            $nextAction = ($user['status'] === 'aktif') ? 'nonaktif' : 'aktif';
            $color = ($user['status'] === 'aktif') ? 'green' : 'red';
            echo "<a href='toggle_status.php?id={$user['user_id']}&action={$nextAction}' 
                  class='status-link' style='color:{$color}'>" . ucfirst($user['status']) . "</a>";
            ?>
        </td>
        <td><?= $user['tanggal_dibuat'] ?></td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>
