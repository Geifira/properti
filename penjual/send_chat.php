<?php
include '../includes/koneksi.php';
header('Content-Type: application/json');
session_start();

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    echo json_encode(['status'=>'error', 'message'=>'Metode tidak valid']);
    exit;
}

$pengirim_id = intval($_POST['pengirim_id']);
$penerima_id = intval($_POST['penerima_id']);
$pesan = trim($_POST['pesan']);
$properti_id = isset($_POST['properti_id']) ? intval($_POST['properti_id']) : null;

if(!$pengirim_id || !$penerima_id || $pesan == ''){
    echo json_encode(['status'=>'error','message'=>'Data tidak lengkap']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO inquiry (properti_id, pengirim_id, penerima_id, pesan, tanggal_kirim)
                        VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("iiis", $properti_id, $pengirim_id, $penerima_id, $pesan);

if($stmt->execute()){
    echo json_encode(['status'=>'success']);
}else{
    echo json_encode(['status'=>'error','message'=>'Gagal menyimpan pesan']);
}
