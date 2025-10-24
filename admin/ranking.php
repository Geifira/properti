<?php
session_start();
include '../includes/koneksi.php';

// cek apakah admin sudah login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['status']) && $_GET['status'] == 'success') {
    echo "<div style='background:#e8f5e9;border:1px solid #2e7d32;color:#2e7d32;
    padding:10px;border-radius:6px;margin:10px 0'>
    ✅ Perhitungan WASPAS berhasil dilakukan!
    </div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ranking Properti - Admin Panel</title>
<link rel="stylesheet" href="../css/admin.css">
<style>
.container { padding: 20px; }
table { 
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
}
th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
th { background-color: #1abc9c; color: white; }
tr:nth-child(even) { background: #f9f9f9; }

.btn-waspas { padding:8px 14px; border:none; background:#1abc9c; color:white; border-radius:6px; cursor:pointer; }
.btn-waspas:hover { background:#43a047; }

.status-belum { color:#ff9800; font-weight:bold; }
.status-sudah { color:#2e7d32; font-weight:bold; }

.rank-1 { background: linear-gradient(90deg, #ffe082, #fff8e1); font-weight:bold; }
.rank-2 { background: linear-gradient(90deg, #e0e0e0, #f5f5f5); }
.rank-3 { background: linear-gradient(90deg, #ffcc80, #fff3e0); }
</style>
</head>
<body>
<div class="container">
<h2>📊 Ranking Properti Berdasarkan Metode WASPAS</h2>
<p>Halaman ini menampilkan semua properti. Klik tombol di bawah untuk menghitung ulang ranking semua properti.</p>

<form action="hitung_waspas.php" method="POST">
    <button class="btn-waspas" type="submit" name="hitung_waspas">🧮 Hitung Semua WASPAS</button>
</form>

<?php
// ambil waktu terakhir hitung
$cekTanggal = mysqli_query($conn, "SELECT MAX(tanggal_hitung) AS terakhir FROM hasil_waspas");
$dt = mysqli_fetch_assoc($cekTanggal);
if ($dt && $dt['terakhir']) {
    echo "<p><small>Terakhir dihitung: <b>".date('d M Y H:i', strtotime($dt['terakhir']))."</b></small></p>";
}
?>
</div>

<table>
    <thead>
        <tr>
            <th>Peringkat</th>
            <th>Nama Properti</th>
            <th>Nilai Akhir</th>
            <th>Status</th>
            <th>Tanggal Hitung</th>
        </tr>
    </thead>
    <tbody>
<?php
// Ambil semua properti, baik yang sudah dihitung maupun belum
$res = mysqli_query($conn, "
    SELECT 
        p.properti_id, 
        p.judul, 
        h.nilai_akhir, 
        h.peringkat, 
        h.tanggal_hitung
    FROM properti p
    LEFT JOIN hasil_waspas h ON p.properti_id = h.properti_id
    ORDER BY 
        CASE 
            WHEN h.peringkat IS NULL THEN 9999 
            ELSE h.peringkat 
        END ASC
");

if (mysqli_num_rows($res) > 0) {
    while($row = mysqli_fetch_assoc($res)){
        if ($row['peringkat'] === null) {
            echo "<tr>
                    <td>-</td>
                    <td>".htmlspecialchars($row['judul'])."</td>
                    <td><i>Belum dihitung</i></td>
                    <td><span class='status-belum'>🟠 Belum dihitung</span></td>
                    <td>-</td>
                  </tr>";
        } else {
            $rankClass = ($row['peringkat'] == 1) ? 'rank-1' : (($row['peringkat'] == 2) ? 'rank-2' : (($row['peringkat'] == 3) ? 'rank-3' : ''));
            echo "<tr class='{$rankClass}'>
                    <td>{$row['peringkat']}</td>
                    <td>".htmlspecialchars($row['judul'])."</td>
                    <td>".round($row['nilai_akhir'],4)."</td>
                    <td><span class='status-sudah'>🟢 Sudah dihitung</span></td>
                    <td>".date('d M Y H:i', strtotime($row['tanggal_hitung']))."</td>
                  </tr>";
        }
    }
} else {
    echo "<tr><td colspan='5'><span class='status-belum'>Belum ada data properti</span></td></tr>";
}
?>
    </tbody>
</table>
</div>
</body>
</html>
