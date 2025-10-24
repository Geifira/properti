<?php
session_start();
include '../includes/koneksi.php';

// ✅ Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// ✅ Cek properti_id dikirim
if (!isset($_POST['properti_id'])) {
    die("❌ Properti tidak ditemukan");
}

$properti_id = intval($_POST['properti_id']);
$user_id = intval($_SESSION['user_id']);

// ✅ Cek apakah properti benar milik user
$cek = mysqli_query($conn, "SELECT * FROM properti WHERE properti_id = $properti_id AND penjual_id = $user_id");
if (!$cek || mysqli_num_rows($cek) === 0) {
    die("❌ Akses ditolak. Properti tidak ditemukan atau bukan milik Anda.");
}

// 🖼️ Ambil semua nama file gambar (supaya bisa dihapus dari folder)
$q_gambar = mysqli_query($conn, "SELECT nama_file FROM gambar_properti WHERE properti_id = $properti_id");
while ($row = mysqli_fetch_assoc($q_gambar)) {
    $file_path = "../properties/" . $row['nama_file'];
    if (file_exists($file_path)) {
        @unlink($file_path); // hapus file fisik
    }
}

// ⚙️ Hapus data dari tabel 'properti'
// Catatan: tabel lain akan otomatis terhapus kalau sudah pakai ON DELETE CASCADE
$result = mysqli_query($conn, "DELETE FROM properti WHERE properti_id = $properti_id AND penjual_id = $user_id");

if (!$result) {
    die("❌ Error hapus properti: " . mysqli_error($conn));
}

// ✅ Cek apakah benar-benar terhapus
if (mysqli_affected_rows($conn) === 0) {
    die("⚠️ Tidak ada data yang dihapus. Pastikan ID dan pemilik sesuai.");
}

// ✅ Sukses
$_SESSION['notif'] = "✅ Properti berhasil dihapus.";
header("Location: dashboard_penjual.php");
exit();
?>
