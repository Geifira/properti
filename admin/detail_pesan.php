<?php
session_start();
include '../includes/koneksi.php';

// cek admin login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ambil id inquiry
if (!isset($_GET['id'])) {
    die("Inquiry tidak ditemukan");
}
$inquiry_id = intval($_GET['id']);

// update status jadi 'dibaca'
$sql_update = "UPDATE inquiry SET status='dibaca' WHERE inquiry_id=?";
$stmt = $conn->prepare($sql_update);
if (!$stmt) {
    die("Query UPDATE gagal: " . $conn->error);
}
$stmt->bind_param("i", $inquiry_id);
$stmt->execute();
$stmt->close();

// ambil detail inquiry (join ke tabel user & properti)
$sql_detail = "
    SELECT 
        i.inquiry_id,
        i.pesan,
        i.tanggal_kirim,
        i.status,
        u.nama_lengkap AS pengirim,
        p.judul AS nama_properti
    FROM inquiry i
    LEFT JOIN user u ON i.pengirim_id = u.user_id
    LEFT JOIN properti p ON i.properti_id = p.properti_id
    WHERE i.inquiry_id = ?
";

$stmt = $conn->prepare($sql_detail);
if (!$stmt) {
    die("Query SELECT gagal: " . $conn->error);
}
$stmt->bind_param("i", $inquiry_id);
$stmt->execute();
$result = $stmt->get_result();
$inq = $result->fetch_assoc();
$stmt->close();

if (!$inq) {
    die("Inquiry tidak ditemukan di database");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Inquiry - Admin</title>
<style>
body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 20px; }
.card { background: #fff; padding: 20px; box-shadow: 0 0 10px rgba(0,0,0,0.1); max-width: 600px; margin: auto; }
h2 { text-align: center; }
p { margin: 10px 0; }
label { font-weight: bold; }
</style>
</head>
<body>

<div class="card">
    <h2>Detail Inquiry</h2>
    <p><label>Pengirim:</label>
        <?= htmlspecialchars(isset($inq['pengirim']) ? $inq['pengirim'] : '-') ?>
    </p>

    <p><label>Properti:</label>
        <?= htmlspecialchars(isset($inq['judul']) ? $inq['judul'] : '-') ?>
    </p>

    <p><label>Pesan:</label><br>
        <?= nl2br(htmlspecialchars(isset($inq['pesan']) ? $inq['pesan'] : '-')) ?>
    </p>

    <p><label>Tanggal Kirim:</label>
        <?= htmlspecialchars(isset($inq['tanggal_kirim']) ? $inq['tanggal_kirim'] : '-') ?>
    </p>

    <p><label>Status:</label>
        <?= htmlspecialchars(isset($inq['status']) ? ucfirst($inq['status']) : '-') ?>
    </p>

    <p><a href="list_pesan.php">Kembali ke daftar inquiry</a></p>
</div>

</body>
</html>
