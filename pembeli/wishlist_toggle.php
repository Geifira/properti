<?php
session_start();
include '../includes/koneksi.php';

header('Content-Type: application/json');

// cek login
if(!isset($_SESSION['user_id'])){
    echo json_encode(['status'=>'not_logged_in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$properti_id = isset($_POST['id']) ? intval($_POST['id']) : 0;

// validasi properti_id
if($properti_id <= 0){
    echo json_encode(['status'=>'error','message'=>'ID properti tidak valid']);
    exit;
}

// cek apakah wishlist sudah ada
$qCheck = mysqli_query($conn, "SELECT id FROM wishlist WHERE user_id=$user_id AND properti_id=$properti_id");
if(!$qCheck){
    echo json_encode(['status'=>'error','message'=>mysqli_error($conn)]);
    exit;
}

if(mysqli_num_rows($qCheck) > 0){
    // hapus wishlist
    $qDel = mysqli_query($conn, "DELETE FROM wishlist WHERE user_id=$user_id AND properti_id=$properti_id");
    if(!$qDel){
        echo json_encode(['status'=>'error','message'=>mysqli_error($conn)]);
        exit;
    }
    $status = 'removed';
} else {
    // tambah wishlist
    $qIns = mysqli_query($conn, "INSERT INTO wishlist (user_id, properti_id, created_at) VALUES ($user_id, $properti_id, NOW())");
    if(!$qIns){
        echo json_encode(['status'=>'error','message'=>mysqli_error($conn)]);
        exit;
    }
    $status = 'added';
}

// hitung total wishlist
$qTotal = mysqli_query($conn, "SELECT COUNT(*) as total FROM wishlist WHERE user_id=$user_id");
$total = mysqli_fetch_assoc($qTotal)['total'];

echo json_encode(['status'=>$status, 'total'=>$total]);
exit;
