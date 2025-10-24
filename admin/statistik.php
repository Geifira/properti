<?php
session_start();
include '../includes/koneksi.php';

// cek role admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil statistik
$qPenjual = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user WHERE role='penjual'");
$totalPenjual = mysqli_fetch_assoc($qPenjual)['total'];

$qPembeli = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user WHERE role='pembeli'");
$totalPembeli = mysqli_fetch_assoc($qPembeli)['total'];

$qNonaktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM user WHERE status='nonaktif'");
$totalNonaktif = mysqli_fetch_assoc($qNonaktif)['total'];

$qInquiryBaru = mysqli_query($conn, "SELECT COUNT(*) AS total FROM inquiry WHERE status='baru'");
$totalInquiryBaru = mysqli_fetch_assoc($qInquiryBaru)['total'];

// Data grafik
$labelsBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$propertiBaru = [];
$inquiryPerBulan = [];
for($i=1;$i<=12;$i++){
    // Properti baru per bulan
    $q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM properti WHERE MONTH(tanggal_dibuat)=$i");
    $propertiBaru[] = intval(mysqli_fetch_assoc($q)['total']);
    // Inquiry per bulan
    $q2 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM inquiry WHERE MONTH(tanggal_kirim)=$i");
    $inquiryPerBulan[] = intval(mysqli_fetch_assoc($q2)['total']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistik</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family: Arial, sans-serif; background: #f3f8f3; padding: 20px; }
h2 { text-align: center; margin-bottom: 30px; }
.dashboard { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; }
.card { flex: 1 1 200px; background: #fff; padding: 20px; border-radius: 20px; box-shadow: 0 0 20px rgba(0,0,0,0.1); text-align: center; }
.card h3 { margin: 0 0 10px; font-size: 18px; color: #333; }
.card p { font-size: 24px; font-weight: bold; margin: 0; }
.card.total-penjual { background: #007BFF; color: #fff; }
.card.total-pembeli { background: #28a745; color: #fff; }
.card.user-nonaktif { background: #6c757d; color: #fff; }
.card.inquiry-baru { background: #dc3545; color: #fff; }
canvas { margin-top:50px; background:#fff; border-radius:10px; padding:20px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
</style>
</head>
<body>
<div class="dashboard">
    <div class="card total-penjual">
        <h3>Total Penjual</h3>
        <p><?= $totalPenjual ?></p>
    </div>
    <div class="card total-pembeli">
        <h3>Total Pembeli</h3>
        <p><?= $totalPembeli ?></p>
    </div>
    <div class="card user-nonaktif">
        <h3>User Nonaktif</h3>
        <p><?= $totalNonaktif ?></p>
    </div>
    <div class="card inquiry-baru">
        <h3>Inquiry Baru</h3>
        <p><?= $totalInquiryBaru ?></p>
    </div>
</div>

<h2 style="text-align:center;">Grafik Statistik</h2>
<div style="max-width:800px;margin:auto;">
    <canvas id="grafikProperti"></canvas>
    <canvas id="grafikInquiry"></canvas>
</div>

<script>
// Properti Baru per Bulan
const ctxProperti = document.getElementById('grafikProperti').getContext('2d');
const grafikProperti = new Chart(ctxProperti, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsBulan) ?>,
        datasets: [{
            label: 'Properti Baru',
            data: <?= json_encode($propertiBaru) ?>,
            backgroundColor: 'rgba(0, 123, 255, 0.7)',
            borderColor: 'rgba(0, 123, 255, 1)',
            borderWidth: 1
        }]
    },
    options: { scales: { y: { beginAtZero: true } }, responsive: true }
});

// Inquiry Masuk per Bulan
const ctxInquiry = document.getElementById('grafikInquiry').getContext('2d');
const grafikInquiry = new Chart(ctxInquiry, {
    type: 'line',
    data: {
        labels: <?= json_encode($labelsBulan) ?>,
        datasets: [{
            label: 'Inquiry Masuk',
            data: <?= json_encode($inquiryPerBulan) ?>,
            fill: false,
            borderColor: 'rgba(220,53,69,1)',
            tension: 0.1
        }]
    },
    options: { scales: { y: { beginAtZero: true } }, responsive: true }
});
</script>

</body>
</html>
