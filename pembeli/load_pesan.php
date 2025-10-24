<?php
include '../includes/koneksi.php';
header('Content-Type: application/json');

if(!isset($_GET['user_id'])){
    echo json_encode([]);
    exit;
}

session_start();
$user_id = intval($_SESSION['user_id']);
$partner_id = intval($_GET['user_id']); // penjual / lawan bicara

// Ambil semua pesan antara pembeli dan penjual
$q = mysqli_query($conn, "
    SELECT i.*, 
           p.judul, 
           COALESCE(
               (SELECT g.nama_file FROM gambar_properti g WHERE g.properti_id = i.properti_id AND g.is_utama=1 LIMIT 1),
               (SELECT g2.nama_file FROM gambar_properti g2 WHERE g2.properti_id = i.properti_id ORDER BY g2.urutan ASC LIMIT 1)
           ) AS gambar
    FROM inquiry i
    LEFT JOIN properti p ON i.properti_id = p.properti_id
    WHERE (i.pengirim_id=$user_id AND i.penerima_id=$partner_id)
       OR (i.pengirim_id=$partner_id AND i.penerima_id=$user_id)
    ORDER BY i.tanggal_kirim ASC
");

// Ubah status pesan yang belum dibaca menjadi 'read' untuk pesan dari lawan bicara
mysqli_query($conn, "
    UPDATE inquiry 
    SET status='dibaca' 
    WHERE penerima_id=$user_id 
      AND pengirim_id=$partner_id 
      AND status='baru'
");
// Tandai pesan dari lawan bicara sebagai 'dibaca'
mysqli_query($conn, "
    UPDATE inquiry 
    SET status='dibaca' 
    WHERE penerima_id=$user_id 
      AND pengirim_id=$partner_id 
      AND status='baru'
");
$data = [];
while($row = mysqli_fetch_assoc($q)){
    $gambar = $row['gambar'];

    // Bersihkan path lokal Windows jika ada
    if ($gambar) {
        $gambar = str_replace('\\', '/', $gambar);
        $gambar = str_replace('C:/xampp/htdocs/properties/', '', $gambar);
        $gambar = str_replace('C:\\xampp\\htdocs\\properties\\', '', $gambar);
    } else {
        $gambar = 'assets/img/default.jpg';
    }

    $data[] = [
        'pengirim_id' => $row['pengirim_id'],
        'penerima_id' => $row['penerima_id'],
        'pesan' => $row['pesan'],
        'tanggal_kirim' => $row['tanggal_kirim'],
        'properti_id' => $row['properti_id'],
        'properti_judul' => $row['judul'],
        'properti_gambar' => $gambar
    ];
}

echo json_encode($data);
?>
