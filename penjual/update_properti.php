<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Pastikan request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_penjual.php");
    exit();
}

$properti_id = isset($_POST['properti_id']) ? intval($_POST['properti_id']) : 0;
$user_id     = intval($_SESSION['user_id']);

// Cek kepemilikan properti
$cek_sql = "SELECT * FROM properti WHERE properti_id = $properti_id AND penjual_id = $user_id";
$cek = mysqli_query($conn, $cek_sql);
if (!$cek || mysqli_num_rows($cek) === 0) {
    $_SESSION['notif'] = "❌ Akses ditolak atau properti tidak ditemukan.";
    header("Location: dashboard_penjual.php");
    exit();
}
$properti = mysqli_fetch_assoc($cek);

// ---------------------
// 1) Update data properti
// ---------------------
$judul        = mysqli_real_escape_string($conn, isset($_POST['judul']) ? $_POST['judul'] : '');
$harga        = isset($_POST['harga']) ? intval(preg_replace("/[^0-9]/", "", $_POST['harga'])) : 0;
$alamat       = mysqli_real_escape_string($conn, isset($_POST['alamat']) ? $_POST['alamat'] : '');
$provinsi     = mysqli_real_escape_string($conn, isset($_POST['provinsi']) ? $_POST['provinsi'] : '');
$kota         = mysqli_real_escape_string($conn, isset($_POST['kota']) ? $_POST['kota'] : '');
$kecamatan    = mysqli_real_escape_string($conn, isset($_POST['kecamatan']) ? $_POST['kecamatan'] : '');
$deskripsi    = mysqli_real_escape_string($conn, isset($_POST['deskripsi']) ? $_POST['deskripsi'] : '');
$kamar_tidur  = isset($_POST['kamar_tidur']) ? intval($_POST['kamar_tidur']) : 0;
$kamar_mandi  = isset($_POST['kamar_mandi']) ? intval($_POST['kamar_mandi']) : 0;
$lantai       = isset($_POST['lantai']) ? intval($_POST['lantai']) : 0;
$luas_bangunan= mysqli_real_escape_string($conn, isset($_POST['luas_bangunan']) ? $_POST['luas_bangunan'] : '');
$luas_tanah   = mysqli_real_escape_string($conn, isset($_POST['luas_tanah']) ? $_POST['luas_tanah'] : '');
$sertifikasi  = mysqli_real_escape_string($conn, isset($_POST['sertifikasi']) ? $_POST['sertifikasi'] : '');
$tipe         = mysqli_real_escape_string($conn, isset($_POST['tipe']) ? $_POST['tipe'] : '');

$sql = "UPDATE properti SET
    judul = '$judul',
    harga = $harga,
    alamat = '$alamat',
    provinsi = '$provinsi',
    kota = '$kota',
    kecamatan = '$kecamatan',
    deskripsi = '$deskripsi',
    kamar_tidur = $kamar_tidur,
    kamar_mandi = $kamar_mandi,
    lantai = $lantai,
    luas_bangunan = '$luas_bangunan',
    luas_tanah = '$luas_tanah',
    sertifikasi = '$sertifikasi',
    tipe = '$tipe'
    WHERE properti_id = $properti_id";

if (!mysqli_query($conn, $sql)) {
    $_SESSION['notif'] = "❌ Gagal update properti: " . mysqli_error($conn);
    header("Location: edit_properti.php?id=$properti_id");
    exit();
}

// ---------------------
// 2) Hapus gambar (checkbox name="hapus_gambar[]")
// ---------------------
if (isset($_POST['hapus_gambar']) && is_array($_POST['hapus_gambar'])) {
    foreach ($_POST['hapus_gambar'] as $gid) {
        $gid = intval($gid);
        $q = mysqli_query($conn, "SELECT nama_file FROM gambar_properti WHERE gambar_id=$gid AND properti_id=$properti_id");
        if ($q && $row = mysqli_fetch_assoc($q)) {
            $file_path = __DIR__ . "/../" . $row['nama_file']; // path fisik
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }
        mysqli_query($conn, "DELETE FROM gambar_properti WHERE gambar_id=$gid AND properti_id=$properti_id");
    }
}

// ---------------------
// 3) Update urutan (field hidden urutan_gambar => "id1,id2,id3")
// ---------------------
if (isset($_POST['urutan_gambar']) && trim($_POST['urutan_gambar']) !== '') {
    $order = explode(",", $_POST['urutan_gambar']);
    $pos = 1;
    foreach ($order as $gid) {
        $gid = intval($gid);
        mysqli_query($conn, "UPDATE gambar_properti SET urutan=$pos WHERE gambar_id=$gid AND properti_id=$properti_id");
        $pos++;
    }
}

// ---------------------
// 4) Upload foto baru (input name="gambar[]")
// ---------------------
if (isset($_FILES['gambar']) && isset($_FILES['gambar']['name']) && is_array($_FILES['gambar']['name'])) {
    $base_dir = __DIR__ . "/../images/";
    $folder_properti = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($judul));
    $folder_tipe     = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($tipe));
    $target_dir = $base_dir . $folder_properti . "/" . $folder_tipe . "/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $total = count($_FILES['gambar']['name']);
    for ($i = 0; $i < $total; $i++) {
        if (!isset($_FILES['gambar']['name'][$i]) || $_FILES['gambar']['name'][$i] === '') continue;
        $filename = time() . "_" . basename($_FILES['gambar']['name'][$i]);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'][$i], $target_file)) {
            $relative = "images/$folder_properti/$folder_tipe/$filename";
            mysqli_query($conn, "INSERT INTO gambar_properti (properti_id, nama_file, urutan, is_utama) VALUES ($properti_id, '$relative', 999, 0)");
        }
    }
}

// ---------------------
// 5) Set foto utama = gambar dengan urutan terkecil
// ---------------------
mysqli_query($conn, "UPDATE gambar_properti SET is_utama=0 WHERE properti_id=$properti_id");
$q_first = mysqli_query($conn, "SELECT gambar_id FROM gambar_properti WHERE properti_id=$properti_id ORDER BY urutan ASC LIMIT 1");
if ($q_first && $r_first = mysqli_fetch_assoc($q_first)) {
    $first_gid = intval($r_first['gambar_id']);
    mysqli_query($conn, "UPDATE gambar_properti SET is_utama=1 WHERE gambar_id=$first_gid AND properti_id=$properti_id");
}

// ---------------------
// 6) Notifikasi + redirect
// ---------------------
$_SESSION['notif'] = "✅ Properti berhasil diupdate!";
header("Location: dashboard_penjual.php?id=$properti_id");
exit();
?>
