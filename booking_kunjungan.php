<?php
include 'includes/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Booking Kunjungan</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f2f2f2;
            margin: 0;
            padding: 0;
        }

        .booking-container {
            max-width: 600px;
            margin: 50px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .booking-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .booking-form label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        .booking-form input,
        .booking-form select,
        .booking-form textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        .booking-form button {
            margin-top: 20px;
            background-color: #2e7c86;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: bold;
            width: 100%;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .booking-form button:hover {
            background-color: #256a73;
        }
    </style>
</head>
<body>

<div class="booking-container">
    <h2>Booking Kunjungan Properti</h2>
    <form class="booking-form" action="proses_booking.php" method="POST">
        <label for="nama">Nama Lengkap</label>
        <input type="text" name="nama" id="nama" required>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" required>

        <label for="telepon">Nomor Telepon</label>
        <input type="text" name="telepon" id="telepon" required>

        <label for="tanggal">Tanggal Kunjungan</label>
        <input type="date" name="tanggal" id="tanggal" required>

        <label for="waktu">Waktu Kunjungan</label>
        <select name="waktu" id="waktu" required>
            <option value="">-- Pilih Waktu --</option>
            <option value="09:00">09:00 - 10:00</option>
            <option value="11:00">11:00 - 12:00</option>
            <option value="14:00">14:00 - 15:00</option>
            <option value="16:00">16:00 - 17:00</option>
        </select>

        <label for="pesan">Catatan / Permintaan Khusus</label>
        <textarea name="pesan" id="pesan" rows="4"></textarea>

        <button type="submit">Kirim Booking</button>
    </form>
</div>

<!-- Footer opsional -->
<!-- 
<?php include 'includes/footer.php'; ?> 
Hapus komentar ini jika kamu punya footer.php di folder includes/
-->

</body>
</html>
