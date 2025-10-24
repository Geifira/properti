<?php
session_start();
include '../includes/koneksi.php';

// cek admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ambil parameter
if(isset($_GET['id'], $_GET['action'])){
    $user_id = intval($_GET['id']);
    $action  = $_GET['action'];

    // validasi action
    if(!in_array($action, ['aktif','nonaktif'])){
        die("Action tidak valid");
    }

    // update status
    $stmt = $conn->prepare("UPDATE user SET status=? WHERE user_id=?");
    $stmt->bind_param("si", $action, $user_id);
    if($stmt->execute()){
        header("Location: data_user.php");
        exit();
    } else {
        die("Gagal update status: " . $stmt->error);
    }
} else {
    die("Parameter tidak lengkap");
}
?>
