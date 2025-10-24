<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$properti_id = intval($_POST['properti_id']);
$user_id = intval($_SESSION['user_id']);

// pastikan properti milik user
$cek = mysqli_query($conn, "SELECT * FROM properti WHERE properti_id=$properti_id AND penjual_id=$user_id");
if (mysqli_num_rows($cek) === 0) {
    die("❌ Akses ditolak");
}

// ambil data properti untuk folder
$properti = mysqli_fetch_assoc($cek);
$judul = $properti['judul'];
$tipe  = $properti['tipe'];

// buat folder jika belum ada
$base_dir = __DIR__ . "/../images/";
$folder_properti = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($judul));
$folder_tipe     = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($tipe));
$target_dir      = $base_dir . $folder_properti . "/" . $folder_tipe . "/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// proses upload
if (!empty($_FILES['gambar']['name'][0])) {
    $total_files = count($_FILES['gambar']['name']);

    for ($i=0; $i < $total_files; $i++) {
        $nama_file   = time() . "_" . basename($_FILES['gambar']['name'][$i]);
        $target_file = $target_dir . $nama_file;

        if (move_uploaded_file($_FILES['gambar']['tmp_name'][$i], $target_file)) {
            $relative_path = "images/$folder_properti/$folder_tipe/$nama_file";

            $sql_gambar = "INSERT INTO gambar_properti (properti_id, nama_file, urutan, is_utama) 
                           VALUES ($properti_id, '$relative_path', 0, 0)";
            mysqli_query($conn, $sql_gambar);
        }
    }
}

header("Location: edit_properti.php?id=$properti_id");
exit();
?>
