<?php
include 'includes/koneksi.php'; // pastikan koneksi ke database aktif

$nama_lengkap = 'Admin 123'; // ganti sesuai username yang ingin diubah
$password_baru = 'admin123'; // password asli yang ingin kamu hash

// Hash password-nya
$password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);

// Update ke database
$sql = "UPDATE user SET password = '$password_hashed' WHERE nama_lengkap = '$nama_lengkap'";

if (mysqli_query($conn, $sql)) {
    echo "Password berhasil diupdate untuk user '$nama_lengkap'.";
} else {
    echo "Gagal update password: " . mysqli_error($conn);
}
?>
