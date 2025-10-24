<?php
session_start();
include 'includes/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap     = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username         = mysqli_real_escape_string($conn, $_POST['username']);
    $email            = mysqli_real_escape_string($conn, $_POST['email']);
    $password         = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role             = mysqli_real_escape_string($conn, $_POST['role']);

    // cek konfirmasi password
    if ($password !== $confirm_password) {
        echo "<script>alert('❌ Konfirmasi password tidak cocok!');window.location='register.php';</script>";
        exit();
    }

    // cek username/email sudah ada atau belum
    // simpan user baru (prepared statement lebih aman)
    $status = 'aktif'; // user baru otomatis aktif
    $stmt = $conn->prepare("INSERT INTO user (nama_lengkap, username, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $nama_lengkap, $username, $email, $hashedPassword, $role, $status);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result && $result->num_rows > 0){
        echo "<script>alert('❌ Username atau email sudah digunakan!');window.location='register.php';</script>";
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // simpan user baru (prepared statement lebih aman)
    $stmt = $conn->prepare("INSERT INTO user (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $nama_lengkap, $username, $email, $hashedPassword, $role);

    if($stmt->execute()){
        echo "<script>alert('✅ Registrasi berhasil! Silakan login');window.location='login.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
