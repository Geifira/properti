<?php
session_start();
include '../includes/koneksi.php';

// Pastikan user login sebagai penjual
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header("Location: ../login.php");
    exit();
}

// Data properti dari form upload
$judul = $_POST['judul'];
$harga = floatval($_POST['harga']);
$lokasi = $_POST['lokasi']; // bisa string / id kecamatan
$luas = floatval($_POST['luas']);
$kamar_tidur = intval($_POST['kamar_tidur']);
$sertifikasi = 0; // default, bisa nanti admin update atau kosong

$user_id = intval($_SESSION['user_id']);
$tanggal = date('Y-m-d H:i:s');

// 1. Simpan properti
$stmt = $conn->prepare("INSERT INTO properti (user_id, judul, harga, lokasi, luas, kamar_tidur, tanggal_dibuat) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isdsiis", $user_id, $judul, $harga, $lokasi, $luas, $kamar_tidur, $tanggal);
$stmt->execute();

$properti_id = $stmt->insert_id; // dapat ID properti baru

// 2. Ambil semua kriteria
$kriteria = [];
$qk = mysqli_query($conn, "SELECT * FROM kriteria");
while($row = mysqli_fetch_assoc($qk)) {
    $kriteria[] = $row;
}

// 3. Masukkan nilai_properti otomatis
foreach($kriteria as $kr) {
    $id_k = $kr['id_kriteria'];
    $nilai = 0;

    switch($kr['kode_kriteria']) {
        case 'c1': // harga
            $nilai = $harga;
            break;
        case 'c2': // lokasi (kalau rating lokasi ada, bisa dikonversi ke angka)
            $nilai = 0; // default kosong, admin atau sistem bisa update nanti
            break;
        case 'c3': // luas
            $nilai = $luas;
            break;
        case 'c4': // kamar tidur
            $nilai = $kamar_tidur;
            break;
        case 'c5': // sertifikasi
            $nilai = $sertifikasi;
            break;
    }

    $stmt2 = $conn->prepare("INSERT INTO nilai_properti (properti_id, id_kriteria, nilai) VALUES (?, ?, ?)");
    $stmt2->bind_param("iid", $properti_id, $id_k, $nilai);
    $stmt2->execute();
}

// 4. Redirect ke halaman properti atau pesan sukses
echo "<script>alert('Properti berhasil diupload dan nilai kriteria otomatis dibuat!'); window.location='list_properti.php';</script>";
?>
