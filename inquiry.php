<?php
session_start();
include 'includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    // kalau belum login → lempar ke login
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['user']['role']; // pastikan role disimpan di session saat login

// Cek role
if ($role !== 'pembeli') {
    // kalau bukan pembeli, jangan izinkan inquiry
    header("Location: index.php?inquiry=forbidden");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pesan = mysqli_real_escape_string($conn, $_POST['pesan']);

    $sql = "INSERT INTO inquiry (properti_id, pengirim_id, penerima_id, pesan, tanggal_kirim, status) 
            VALUES (NULL, '$user_id', NULL, '$pesan', NOW(), 'baru')";

    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?inquiry=success");
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
