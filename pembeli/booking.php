<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Ambil email user
$qUser = mysqli_query($conn, "SELECT email FROM user WHERE user_id=$user_id LIMIT 1");
$userRow = mysqli_fetch_assoc($qUser);
$user_email = $userRow ? $userRow['email'] : '';

// Ambil data booking milik pembeli
$qBooking = mysqli_query($conn, "
    SELECT b.booking_id, b.tanggal_booking, b.pesan AS catatan, p.judul, p.properti_id
    FROM booking b
    JOIN properti p ON b.properti_id = p.properti_id
    WHERE b.user_id = $user_id
    ORDER BY b.tanggal_booking DESC
");


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Booking</title>
    <link rel="stylesheet" href="booking.css">
</head>
<body>
    <div class="container">
        <h1>📅 Riwayat Booking</h1>

        <?php if ($qBooking && mysqli_num_rows($qBooking) > 0): ?>
            <table class="booking-table">
                <thead>
                    <tr>
                        <th>Judul Properti</th>
                        <th>Tanggal Booking</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = mysqli_fetch_assoc($qBooking)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['judul']); ?></td>
                        <td><?php echo date("d M Y", strtotime($row['tanggal_booking'])); ?></td>
                        <td><?php echo !empty($row['catatan']) ? htmlspecialchars($row['catatan']) : '-'; ?></td>
                        <td>
                        <a href="detail_booking.php?id=<?php echo $row['booking_id']; ?>" class="btn-secondary">Detail</a>
                    </td>
                        <td>
                            <a href="hubungi.php?id=<?php echo $row['properti_id']; ?>" class="btn-detail">Hubungi Penjual</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada riwayat booking kunjungan.</p>
        <?php endif; ?>
    </div>
</body>
</html>
