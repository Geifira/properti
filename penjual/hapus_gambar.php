<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    die("❌ Anda harus login");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gambar_id   = intval($_POST['gambar_id']);
    $properti_id = intval($_POST['properti_id']);
    $user_id     = intval($_SESSION['user_id']);

    // Ambil path gambar dulu
    $sql = "SELECT g.nama_file 
            FROM gambar_properti g
            JOIN properti p ON g.properti_id = p.properti_id
            WHERE g.gambar_id=$gambar_id AND g.properti_id=$properti_id AND p.penjual_id=$user_id";
    $result = mysqli_query($conn, $sql);

    if ($row = mysqli_fetch_assoc($result)) {
        $file_path = "../" . $row['nama_file'];

        // Hapus dari DB
        mysqli_query($conn, "DELETE FROM gambar_properti WHERE gambar_id=$gambar_id");

        // Hapus file fisik
        if (file_exists($file_path)) {
            unlink($file_path);
        }

        $_SESSION['notif'] = "✅ Foto berhasil dihapus.";
    } else {
        $_SESSION['notif'] = "❌ Foto tidak ditemukan atau bukan milik Anda.";
    }

    header("Location: edit_properti.php?id=$properti_id");
    exit();
}
