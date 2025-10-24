<?php
session_start();
include '../includes/koneksi.php';

// 🔒 Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// 🔒 Cek apakah ada properti_id
if (!isset($_POST['properti_id'])) {
    die("❌ Properti tidak ditemukan");
}

$properti_id = intval($_POST['properti_id']);
$user_id     = intval($_SESSION['user_id']);

// 🔒 Cek apakah properti milik user
$cek = mysqli_query($conn, "SELECT * FROM properti WHERE properti_id=$properti_id AND penjual_id=$user_id");
if (!$cek || mysqli_num_rows($cek) === 0) {
    die("❌ Akses ditolak");
}

// ✅ Update status properti + set tanggal_terjual hari ini
$sql = "UPDATE properti 
        SET status='terjual', tanggal_terjual = CURDATE() 
        WHERE properti_id=$properti_id";

if (mysqli_query($conn, $sql)) {
    $_SESSION['notif'] = "✅ Properti berhasil ditandai sebagai terjual.";
} else {
    $_SESSION['notif'] = "❌ Gagal update status: " . mysqli_error($conn);
}

// 🔙 Balik ke dashboard penjual
header("Location: dashboard_penjual.php");
exit();
?>
