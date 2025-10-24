<?php
if (session_status() == PHP_SESSION_NONE) session_start();
include 'includes/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email_or_username = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email_or_username) || empty($password)) {
        echo "<script>alert('❌ Email/Username dan Password wajib diisi!');window.location='login.php';</script>";
        exit();
    }

    // Hapus session lama agar bersih
    session_unset();
    session_destroy();
    session_start();

    // Cek username atau email
    $stmt = $conn->prepare("SELECT * FROM user WHERE username = ? OR email = ? LIMIT 1");
    $stmt->bind_param("ss", $email_or_username, $email_or_username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true); // buat session baru, hapus session lama

    $_SESSION['user_id']  = $user['user_id'];       
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    // redirect sesuai role
    switch($user['role']){
        case 'penjual':
            header("Location: penjual/dashboard_penjual.php"); break;
        case 'pembeli':
            header("Location: pembeli/dasboard.php"); break;
        case 'admin':
            header("Location: admin/dasboard_admin.php"); break;
        default:
            header("Location: login.php"); break;
    }
    exit();
    } else {
        echo "<script>alert('❌ Username/Email atau Password salah!');window.location='login.php';</script>";
        exit();
    }
}
?>
