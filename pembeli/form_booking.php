<?php
session_start();
include '../includes/koneksi.php';

// cek login (cukup user_id)
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$properti_id = isset($_GET['properti_id']) ? intval($_GET['properti_id']) : 0;
$user_id     = $_SESSION['user_id'];

// ambil penjual_id dari properti
$sql_properti = "SELECT penjual_id, judul FROM properti WHERE properti_id = $properti_id";
$result = mysqli_query($conn, $sql_properti);
if (!$result || mysqli_num_rows($result) == 0) {
    die("Properti tidak ditemukan.");
}
$properti = mysqli_fetch_assoc($result);
$penjual_id = intval($properti['penjual_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = isset($_POST['nama']) ? mysqli_real_escape_string($conn, $_POST['nama']) : '';
    $email   = isset($_POST['email']) ? mysqli_real_escape_string($conn, $_POST['email']) : '';
    $hp      = isset($_POST['no_hp']) ? mysqli_real_escape_string($conn, $_POST['no_hp']) : '';
    $tanggal = isset($_POST['tanggal_booking']) ? mysqli_real_escape_string($conn, $_POST['tanggal_booking']) : '';
    $waktu   = isset($_POST['waktu']) ? mysqli_real_escape_string($conn, $_POST['waktu']) : '';
    $catatan = isset($_POST['pesan']) ? mysqli_real_escape_string($conn, $_POST['pesan']) : '';

    if(empty($nama) || empty($email) || empty($hp) || empty($tanggal) || empty($waktu)){
        $error = "Semua field wajib diisi!";
    } else {
        // INSERT sekarang termasuk user_id dari session
        $sql = "INSERT INTO booking (properti_id, penjual_id, user_id, nama, email, no_hp, tanggal_booking, waktu, pesan)
                VALUES ($properti_id, $penjual_id, $user_id, '$nama', '$email', '$hp', '$tanggal', '$waktu', '$catatan')";
        if (mysqli_query($conn, $sql)) {
            $success = "Booking berhasil dikirim!";
        } else {
            $error = "Terjadi kesalahan: " . mysqli_error($conn);
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Booking Kunjungan</title>
<link rel="stylesheet" href="form_booking.css">
</head>
<body>
<div class="booking-container">
<h2>Booking Kunjungan Properti: <?= htmlspecialchars($properti['judul']) ?></h2>

<?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
<?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

<form method="post">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>No Telepon / No HP</label>
    <input type="text" name="no_hp" required>

    <label>Tanggal Kunjungan</label>
    <input type="date" name="tanggal_booking" required>

    <label>Waktu Kunjungan</label>
    <select name="waktu" required>
        <option value="">-- Pilih Waktu --</option>
        <option value="08:00-10:00">08:00-10:00</option>
        <option value="10:00-12:00">10:00-12:00</option>
        <option value="13:00-15:00">13:00-15:00</option>
        <option value="15:00-17:00">15:00-17:00</option>
    </select>

    <label>Catatan / Permintaan Khusus</label>
    <textarea name="pesan" rows="3"></textarea>

    <button type="submit">Kirim Booking</button>
</form>
</div>
</body>
</html>
