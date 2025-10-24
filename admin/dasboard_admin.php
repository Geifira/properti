<?php
session_start();
include '../includes/koneksi.php'; // pastikan path benar

// cek login dan role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']); // id admin

// =======================
// Hitung total data
// =======================
$totalProperti = 0;
$totalUser = 0;
$propertiTerjual = 0;

// Hitung jumlah properti
$sql = "SELECT COUNT(*) AS total FROM properti";
$result = mysqli_query($conn, $sql);
if ($row = mysqli_fetch_assoc($result)) {
    $totalProperti = $row['total'];
}

// Hitung jumlah user
$sql = "SELECT COUNT(*) AS total FROM user";
$result = mysqli_query($conn, $sql);
if ($row = mysqli_fetch_assoc($result)) {
    $totalUser = $row['total'];
}

// Hitung properti terjual
$sql = "SELECT COUNT(*) AS total FROM properti WHERE status='terjual'";
$result = mysqli_query($conn, $sql);
if ($row = mysqli_fetch_assoc($result)) {
    $propertiTerjual = $row['total'];
}

// =======================
// Statistik Bulanan
// =======================

// Properti masuk per bulan (tahun berjalan)
$sql = "SELECT MONTH(tanggal_dibuat) AS bulan, COUNT(*) AS total 
        FROM properti 
        WHERE YEAR(tanggal_dibuat) = YEAR(CURDATE())
        GROUP BY MONTH(tanggal_dibuat)";
$result = mysqli_query($conn, $sql);

$dataProperti = array_fill(1, 12, 0); // isi awal 0 untuk Jan–Des
while ($row = mysqli_fetch_assoc($result)) {
    $dataProperti[intval($row['bulan'])] = $row['total'];
}

// Properti terjual per bulan (tahun berjalan)
$sql = "SELECT MONTH(tanggal_terjual) AS bulan, COUNT(*) AS total 
        FROM properti 
        WHERE status='terjual' 
          AND YEAR(tanggal_terjual) = YEAR(CURDATE())
        GROUP BY MONTH(tanggal_terjual)";
$result = mysqli_query($conn, $sql);

$dataTerjual = array_fill(1, 12, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $dataTerjual[intval($row['bulan'])] = $row['total'];
}

// Kirim ke JavaScript dalam bentuk JSON
$chartDataProperti = json_encode(array_values($dataProperti));
$chartDataTerjual = json_encode(array_values($dataTerjual));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin - BeliRuma.id</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <div class="sidebar">
    <h2>🏠 BeliRuma.id</h2>
    <h3>Admin Panel</h3>
    <ul>
      <li><a href="dasboard_admin.php">Dashboard</a></li>
      <li><a href="data_properti.php">Data Properti</a></li>
      <li><a href="data_user.php">Data User</a></li>
      <li><a href="list_pesan.php">Pesan</a></li>
      <li><a href="statistik.php">Statistik</a></li>
      <li><a href="kategori_properti.php">Kategori Properti</a></li>
      <li><a href="ranking.php">Ranking Properti</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="content">
    <h1>Dashboard</h1>
    <div class="header">
      <div class="card green">
        Total Properti
        <span><?php echo $totalProperti; ?></span>
      </div>
      <div class="card blue">
        Total User
        <span><?php echo $totalUser; ?></span>
      </div>
      <div class="card orange">
        Properti Terjual
        <span><?php echo $propertiTerjual; ?></span>
      </div>
    </div>

    <h2>Statistik Bulanan (<?php echo date("Y"); ?>)</h2>
    <div class="charts">
      <div class="chart-container">
        <canvas id="chart1"></canvas>
      </div>
      <div class="chart-container">
        <canvas id="chart2"></canvas>
      </div>
    </div>
  </div>

  <script>
  const ctx1 = document.getElementById('chart1').getContext('2d');
  const ctx2 = document.getElementById('chart2').getContext('2d');

  const bulan = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", 
                 "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

  const dataProperti = <?php echo $chartDataProperti; ?>;
  const dataTerjual = <?php echo $chartDataTerjual; ?>;

  // Chart 1 - Properti per bulan
  new Chart(ctx1, {
      type: 'bar',
      data: {
          labels: bulan,
          datasets: [{
              label: 'Properti Ditambahkan',
              data: dataProperti,
              backgroundColor: 'rgba(75, 192, 192, 0.6)'
          }]
      }
  });

  // Chart 2 - Properti terjual per bulan
  new Chart(ctx2, {
      type: 'line',
      data: {
          labels: bulan,
          datasets: [{
              label: 'Properti Terjual',
              data: dataTerjual,
              borderColor: 'rgba(255, 99, 132, 1)',
              fill: false,
              tension: 0.3
          }]
      }
  });
  </script>

</body>
</html>
