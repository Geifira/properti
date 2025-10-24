<?php
session_start();
include '../includes/koneksi.php';

// cek login & role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- helper untuk cek table/column ---
function table_exists($conn, $name) {
    $name = mysqli_real_escape_string($conn, $name);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$name'");
    return ($res && mysqli_num_rows($res) > 0);
}
function find_column($conn, $table, $candidates = []) {
    foreach ($candidates as $c) {
        $c_esc = mysqli_real_escape_string($conn, $c);
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$c_esc'");
        if ($res && mysqli_num_rows($res) > 0) return $c;
    }
    return null;
}

// deteksi nama tabel user dan properti
$prop_table = table_exists($conn, 'properti') ? 'properti' : (table_exists($conn, 'property') ? 'property' : null);
$user_table = table_exists($conn, 'users') ? 'users' : (table_exists($conn, 'user') ? 'user' : null);

if (!$prop_table) die("Tabel properti tidak ditemukan (cari 'properti' atau 'property').");
if (!$user_table) die("Tabel user tidak ditemukan (cari 'users' atau 'user').");

// deteksi kolom penting di tabel properti
$col_prop_id        = find_column($conn, $prop_table, ['properti_id','id_properti','id']);
$col_judul          = find_column($conn, $prop_table, ['judul','nama','nama_properti','title']);
$col_harga          = find_column($conn, $prop_table, ['harga','price']);
$col_status         = find_column($conn, $prop_table, ['status']);
$col_tanggal_create = find_column($conn, $prop_table, ['tanggal_dibuat','tanggal_input','created_at','tanggal_input']);
$col_penjual        = find_column($conn, $prop_table, ['penjual_id','user_id','id_user','pemilik_id']);
$col_tanggal_terjual= find_column($conn, $prop_table, ['tanggal_terjual','tanggal_jual','tgl_terjual']);

// deteksi kolom di tabel user
$col_user_id   = find_column($conn, $user_table, ['id','id_user','user_id']);
$col_user_name = find_column($conn, $user_table, ['nama','nama_lengkap','name','username']);

// pastikan kolom minimum ada
$missing = [];
foreach ([
    'prop_id'=>$col_prop_id, 'judul'=>$col_judul, 'harga'=>$col_harga,
    'status'=>$col_status, 'created'=>$col_tanggal_create, 'penjual'=>$col_penjual
] as $k=>$v) {
    if (!$v) $missing[] = $k;
}
if (!$col_user_id) $missing[] = 'user_id (di tabel user)';
if (!$col_user_name) $missing[] = 'nama penjual (di tabel user)';

if (!empty($missing)) {
    die("Kolom yang diperlukan tidak lengkap: ".implode(", ", $missing).".\nSilakan cek struktur tabel `{$prop_table}` dan `{$user_table}`.");
}

// --- aksi update/hapus (gunakan nama kolom yang sesungguhnya) ---
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $aksi = $_GET['aksi'];
    $id = intval($_GET['id']);

    if ($aksi === 'terjual') {
        if ($col_tanggal_terjual) {
            $sql = "UPDATE `$prop_table` SET `$col_status`='terjual', `$col_tanggal_terjual`=NOW() WHERE `$col_prop_id`=$id";
        } else {
            $sql = "UPDATE `$prop_table` SET `$col_status`='terjual' WHERE `$col_prop_id`=$id";
        }
        mysqli_query($conn, $sql) or die("Query error (terjual): ".mysqli_error($conn));
    } elseif ($aksi === 'tersedia') {
        if ($col_tanggal_terjual) {
            $sql = "UPDATE `$prop_table` SET `$col_status`='tersedia', `$col_tanggal_terjual`=NULL WHERE `$col_prop_id`=$id";
        } else {
            $sql = "UPDATE `$prop_table` SET `$col_status`='tersedia' WHERE `$col_prop_id`=$id";
        }
        mysqli_query($conn, $sql) or die("Query error (tersedia): ".mysqli_error($conn));
    } elseif ($aksi === 'hapus') {
        // jika ada relasi gambar/booking perlu dihapus juga — di sini hapus row properti saja
        $sql = "DELETE FROM `$prop_table` WHERE `$col_prop_id`=$id";
        mysqli_query($conn, $sql) or die("Query error (hapus): ".mysqli_error($conn));
    }

    header("Location: data_properti.php");
    exit();
}

// --- build query utama (pakai alias supaya mudah diakses di HTML) ---
$sql = "SELECT
          p.`$col_prop_id` AS prop_id,
          p.`$col_judul`    AS judul,
          p.`$col_harga`    AS harga,
          p.`$col_status`   AS status,
          p.`$col_tanggal_create` AS tanggal_dibuat,
          u.`$col_user_name` AS nama_penjual
        FROM `$prop_table` p
        LEFT JOIN `$user_table` u ON p.`$col_penjual` = u.`$col_user_id`
        ORDER BY p.`$col_tanggal_create` DESC";

$result = mysqli_query($conn, $sql);
if (!$result) {
    die("Query Error: " . mysqli_error($conn) . "\nSQL: " . $sql);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Data Properti - Admin</title>
  <link rel="stylesheet" href="data_properti.css">
</head>
<body>
  <div class="content">
    <h1>Data Properti</h1>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Judul</th>
          <th>Harga</th>
          <th>Status</th>
          <th>Penjual</th>
          <th>Tanggal Dibuat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)) : ?>
          <tr>
            <td><?= htmlspecialchars($row['prop_id']); ?></td>
            <td class="judul-cell"><?= htmlspecialchars($row['judul']); ?></td>
            <td>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
            <td>
              <?php if (strtolower($row['status']) === 'tersedia'): ?>
                <span class="badge badge-tersedia">✅ Tersedia</span>
              <?php elseif (strtolower($row['status']) === 'terjual'): ?>
                <span class="badge badge-terjual">❌ Terjual</span>
              <?php else: ?>
                <span class="badge badge-lain"><?= htmlspecialchars($row['status']); ?></span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['nama_penjual']); ?></td>
            <td><?= htmlspecialchars($row['tanggal_dibuat']); ?></td>
            <td>
              <a class="btn-delete" href="data_properti.php?aksi=hapus&id=<?= $row['prop_id']; ?>" onclick="return confirm('Hapus properti ini?')">Hapus</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>

  </div>
</body>
</html>
