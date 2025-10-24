<?php
session_start();
include '../includes/koneksi.php';

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

if ($booking_id <= 0) {
    die("ID booking tidak valid.");
}

// ambil data booking + properti
$sql = "
    SELECT b.*, p.judul, p.harga, p.luas_bangunan, p.kamar_tidur, p.kota, p.provinsi, g.nama_file
    FROM booking b
    JOIN properti p ON b.properti_id = p.properti_id
    LEFT JOIN gambar_properti g ON p.properti_id = g.properti_id AND g.is_utama = 1
    WHERE b.booking_id = $booking_id AND b.user_id = $user_id
    LIMIT 1
";
$q = mysqli_query($conn, $sql);
$booking = mysqli_fetch_assoc($q);

if (!$booking) {
    die("Data booking tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Booking</title>
    <link rel="stylesheet" href="detail_booking.css">
</head>
<body>
<div class="container">
    <h1>Detail Booking</h1>

    <div class="booking-card">
        <div class="image">
            <img src="../<?= htmlspecialchars($booking['nama_file']) ?>" 
     alt="<?= htmlspecialchars($booking['judul']) ?>" 
     style="width:100%;max-width:500px;border-radius:10px;">
        </div>
        
        <div class="info">
            <h2><?= htmlspecialchars($booking['judul']) ?></h2>
            <p><strong>Harga:</strong> Rp. <?= number_format($booking['harga'], 0, ',', '.') ?></p>
            <p><strong>Luas:</strong> <?= $booking['luas_bangunan'] ?> m²</p>
            <p><strong>Kamar Tidur:</strong> <?= $booking['kamar_tidur'] ?></p>
            <p><strong>Lokasi:</strong> <?= $booking['kota'] ?>, <?= $booking['provinsi'] ?></p>
            <hr>
            <p><strong>Nama Pemesan:</strong> <?= htmlspecialchars($booking['nama']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($booking['email']) ?></p>
            <p><strong>No HP:</strong> <?= htmlspecialchars($booking['no_hp']) ?></p>
            <p><strong>Tanggal Booking:</strong> <?= htmlspecialchars($booking['tanggal_booking']) ?></p>
            <p><strong>Waktu:</strong> <?= htmlspecialchars($booking['waktu']) ?></p>
            <?php if (!empty($booking['pesan'])): ?>
                <p><strong>Pesan:</strong> <?= nl2br(htmlspecialchars($booking['pesan'])) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
