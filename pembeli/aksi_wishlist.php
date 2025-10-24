<?php
session_start();
include '../includes/koneksi.php';

// cek login & role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    echo "Belum login";
    exit;
}

$user_id     = $_SESSION['user_id'];
$properti_id = intval($_POST['properti_id']);

$cek = $conn->query("SELECT * FROM wishlist WHERE user_id=$user_id AND properti_id=$properti_id");
if ($cek->num_rows > 0) {
    $conn->query("DELETE FROM wishlist WHERE user_id=$user_id AND properti_id=$properti_id");
    echo "hapus";
} else {
    $conn->query("INSERT INTO wishlist (user_id, properti_id, tanggal_ditambahkan) 
                  VALUES ($user_id, $properti_id, NOW())");
    echo "tambah";
}
