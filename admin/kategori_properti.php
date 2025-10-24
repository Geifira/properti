<?php
session_start();
include '../includes/koneksi.php';

// pastikan admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$notif = "";

// Tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nama_kategori'])) {
    $nama = trim($_POST['nama_kategori']);
    if ($nama !== "") {
        $nama_esc = mysqli_real_escape_string($conn, $nama);
        $sql = "INSERT INTO kategori_properti (nama_kategori) VALUES ('$nama_esc')";
        if (mysqli_query($conn, $sql)) {
            $notif = "✅ Kategori berhasil ditambahkan.";
        } else {
            $notif = "❌ Gagal menambah kategori: " . mysqli_error($conn);
        }
    } else {
        $notif = "⚠️ Nama kategori tidak boleh kosong.";
    }
}

// Hapus kategori
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM kategori_properti WHERE kategori_id=$id");
    header("Location: kategori_properti.php");
    exit();
}

// Ambil semua kategori
$result = mysqli_query($conn, "SELECT * FROM kategori_properti ORDER BY nama_kategori ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Manajemen Kategori Properti - Admin</title>
<link rel="stylesheet" href="data_properti.css">
<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background: #f3f8f3;
  margin: 0;
}
.container {
  padding: 40px 30px;
  max-width: 1200px;
  margin-right: auto;
}
h1 {
  font-size: 24px;
  color: #2c3e50;
  margin-bottom: 20px;
}
.notif {
  margin-bottom: 15px;
  font-weight: 600;
}

/* === FORM TAMBAH KATEGORI BAR === */
.add-bar {
  display: flex;
  align-items: center;
  background: #fff;
  padding: 12px 16px;
  border-radius: 8px;
  box-shadow: 0 3px 8px rgba(0,0,0,0.05);
  margin-bottom: 25px;
}
.add-bar input[type="text"] {
  flex: 1;
  padding: 10px 14px;
  border: 1px solid #ccc;
  border-radius: 6px;
  margin-right: 10px;
  font-size: 15px;
}
.add-bar button {
  background: #1abc9c;
  color: white;
  border: none;
  padding: 10px 18px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: 0.2s;
}
.add-bar button:hover {
  background: #16a085;
}

/* === TABEL KATEGORI === */
table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}
th, td {
  padding: 12px 15px;
  border-bottom: 1px solid #eee;
  text-align: left;
}
thead {
  background: #1abc9c;
  color: #fff;
  text-transform: uppercase;
}
tbody tr:nth-child(even) {
  background: #f9f9f9;
}
a.btn-delete {
  background: #e74c3c;
  color: white;
  text-decoration: none;
  padding: 6px 12px;
  border-radius: 6px;
  transition: 0.3s;
}
a.btn-delete:hover {
  background: #c0392b;
}
</style>
</head>
<body>

<div class="container">
  <h1>Manajemen Kategori Properti</h1>

  <?php if ($notif): ?>
    <div class="notif"><?= $notif ?></div>
  <?php endif; ?>

  <!-- Form tambah kategori (panjang ke kanan) -->
  <form method="POST" class="add-bar">
    <input type="text" name="nama_kategori" placeholder="Masukkan nama kategori... (contoh: Rumah, Apartemen, Ruko)" required>
    <button type="submit">+ Tambah</button>
  </form>

  <!-- Daftar kategori -->
  <table>
    <thead>
      <tr>
        <th width="10%">ID</th>
        <th>Nama Kategori</th>
        <th width="15%">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= $row['kategori_id'] ?></td>
          <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
          <td>
            <a href="?hapus=<?= $row['kategori_id'] ?>" class="btn-delete" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

</body>
</html>
