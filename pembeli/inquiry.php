<?php
session_start();
include '../includes/koneksi.php';

// Pastikan pembeli login
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli'){
    header("Location: ../login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);
$penjual_id = isset($_GET['penjual_id']) ? intval($_GET['penjual_id']) : 0;
$properti_id = isset($_GET['properti_id']) ? intval($_GET['properti_id']) : 0;

if(!$penjual_id || !$properti_id){
    echo "Data tidak lengkap untuk memulai chat.";
    exit;
}

// Ambil data penjual
$qPenjual = mysqli_query($conn, "SELECT username, nama_lengkap FROM user WHERE user_id=$penjual_id");
$penjual = mysqli_fetch_assoc($qPenjual);

// Ambil data properti
// Ambil data properti + gambar utama
$qProperti = mysqli_query($conn, "
    SELECT p.judul,
           COALESCE(
               (SELECT g.nama_file FROM gambar_properti g 
                WHERE g.properti_id = p.properti_id AND g.is_utama = 1 LIMIT 1),
               (SELECT g2.nama_file FROM gambar_properti g2 
                WHERE g2.properti_id = p.properti_id ORDER BY g2.urutan ASC LIMIT 1)
           ) AS gambar
    FROM properti p 
    WHERE p.properti_id = $properti_id
");

$properti = mysqli_fetch_assoc($qProperti);

// Cek atau buat thread chat (inquiry)
//$qCek = mysqli_query($conn, "SELECT inquiry_id FROM inquiry 
   // WHERE properti_id=$properti_id 
    //AND ((pengirim_id=$user_id AND penerima_id=$penjual_id) 
    //OR (pengirim_id=$penjual_id AND penerima_id=$user_id)) LIMIT 1");
//if(mysqli_num_rows($qCek) == 0){
    // belum ada chat, buat pesan pembuka otomatis
    //mysqli_query($conn, "INSERT INTO inquiry (properti_id, pengirim_id, penerima_id, pesan, tanggal_kirim)
                         //VALUES ($properti_id, $user_id, $penjual_id, 'Halo, saya tertarik dengan properti ini.', NOW())");
//}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Chat Penjual - <?= htmlspecialchars($penjual['username']) ?></title>
<link rel="stylesheet" href="pesan.css">
<style>
.chat-container { display:flex; flex-direction:column; height:90vh; border:1px solid #ccc; width:80%; margin:auto; background:white; }
.chat-header { padding:10px; border-bottom:1px solid #ddd; display:flex; align-items:center; gap:10px; background:#f8f8f8; }
.chat-header img { width:50px; height:50px; object-fit:cover; border-radius:8px; }
.chat-messages { flex:1; overflow-y:auto; padding:10px; background:#fafafa; }
.chat-message { padding:8px 12px; border-radius:10px; margin:5px 0; max-width:70%; }
.from-me { background:#d1ffd1; margin-left:auto; }
.from-them { background:white; border:1px solid #eee; }
.chat-input { display:flex; border-top:1px solid #ddd; padding:10px; gap:10px; background:white; }
.chat-input input { flex:1; padding:8px; border-radius:6px; border:1px solid #ccc; }
.chat-input button { background:#3b82f6; color:white; border:none; padding:8px 15px; border-radius:6px; cursor:pointer; }
.chat-input button:hover { background:#2563eb; }
</style>
</head>
<body>
<div class="chat-container">
    <div class="chat-header">
        <img src="../<?= !empty($properti['gambar']) ? htmlspecialchars($properti['gambar']) : 'assets/img/default.jpg' ?>" 
     alt="<?= htmlspecialchars($properti['judul']) ?>">
        <div>
            <strong><?= htmlspecialchars($penjual['nama_lengkap']) ?></strong><br>
            <small><?= htmlspecialchars($properti['judul']) ?></small>
        </div>
    </div>

    <div class="chat-messages" id="chat-box"></div>

    <div class="chat-input">
        <input type="text" id="textMessage" value="Halo, saya tertarik dengan properti ini." placeholder="Tulis pesan...">
        <button type="button" id="sendText">Kirim</button>
    </div>
</div>

<script>
var userId = <?= $user_id ?>;
var penjualId = <?= $penjual_id ?>;
var propertiId = <?= $properti_id ?>;
var chatBox = document.getElementById('chat-box');
var textInput = document.getElementById('textMessage');
var sendBtn = document.getElementById('sendText');

async function loadChat(){
    try {
        const res = await fetch(`load_pesan.php?user_id=${penjualId}`);
        const data = await res.json();
        chatBox.innerHTML = '';
        data.forEach(msg => {
            const div = document.createElement('div');
            div.className = 'chat-message ' + (msg.pengirim_id == userId ? 'from-me' : 'from-them');
            div.innerHTML = `<p>${msg.pesan}</p><small>${msg.tanggal_kirim}</small>`;
            chatBox.appendChild(div);
        });
        chatBox.scrollTop = chatBox.scrollHeight;
    } catch(e){ console.error(e); }
}

async function sendMessage(){
    const pesan = textInput.value.trim();
    if(!pesan) return;
    const formData = new FormData();
    formData.append('pengirim_id', userId);
    formData.append('penerima_id', penjualId);
    formData.append('pesan', pesan);
    formData.append('properti_id', propertiId);

    const res = await fetch('send_pesan.php',{method:'POST', body:formData});
    const result = await res.json();
    if(result.status === 'success'){
        textInput.value = '';
        loadChat();
    } else {
        alert(result.message);
    }
}

sendBtn.addEventListener('click', sendMessage);
setInterval(loadChat, 3000);
loadChat();
</script>
</body>
</html>
