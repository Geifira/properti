<?php
session_start();
include '../includes/koneksi.php';

// pastikan login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$properti_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($properti_id <= 0) {
    die("<p>Properti tidak valid.</p>");
}

// ambil data properti + penjual
$q = mysqli_query($conn, "
    SELECT p.*, 
           u.user_id AS penjual_id, 
           u.nama_lengkap AS nama_penjual, 
           u.no_hp, 
           u.email, 
           u.foto_profil
    FROM properti p
    JOIN user u ON p.penjual_id = u.user_id
    WHERE p.properti_id = $properti_id
");

if (!$q || mysqli_num_rows($q) == 0) {
    die("<p>Data tidak ditemukan.</p>");
}

$data = mysqli_fetch_assoc($q);

// normalisasi nomor whatsapp
$no_wa = preg_replace('/[^0-9]/', '', $data['no_hp']);
if (substr($no_wa, 0, 1) === "0") {
    $no_wa = "62" . substr($no_wa, 1); // ubah 08xxx jadi 628xxx
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hubungi Penjual</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .hubungi-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
            font-family: Arial, sans-serif;
        }
        .hubungi-container img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 2px solid #ddd;
        }
        .hubungi-container h2 {
            margin: 0;
            font-size: 20px;
            color: #333;
        }
        .hubungi-container p {
            margin: 6px 0;
            color: #666;
        }
        .btn-wa, .btn-chat {
            display: inline-block;
            margin: 12px 8px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: bold;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn-wa {
            background: #25D366;
            color: #fff;
        }
        .btn-wa:hover {
            background: #1ebe5d;
        }
        .btn-chat {
            background: #007bff;
            color: #fff;
        }
        .btn-chat:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<div class="hubungi-container">
    <img src="<?= !empty($data['foto_profil']) ? '../images/profil/' . $data['foto_profil'] : '../assets/img/default-user.png'; ?>" 
     alt="<?= htmlspecialchars($data['nama_penjual']) ?>">

    <h2><?= htmlspecialchars($data['nama_penjual']); ?></h2>
    <p>Email: <?= htmlspecialchars($data['email']); ?></p>
    <p>Telepon: <?= htmlspecialchars($data['no_hp']); ?></p>

    <a href="https://wa.me/<?= $no_wa ?>?text=Halo%20saya%20tertarik%20dengan%20properti%20Anda%20(<?= urlencode($data['judul']) ?>)" 
       class="btn-wa" target="_blank">💬 Hubungi via WhatsApp</a>

    <a href="inquiry.php?penjual_id=<?= $data['penjual_id'] ?>&properti_id=<?= $data['properti_id'] ?>" class="btn-chat">💌 Chat di Website</a>

</div>

</body>
</html>
