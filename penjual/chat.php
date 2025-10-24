<?php
session_start();
include '../includes/koneksi.php';

// pastikan login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header("Location: ../login.php");
    exit;
}


$user_id = intval($_SESSION['user_id']); // penjual login
$role = 'penjual';

// Ambil daftar pembeli yang pernah chat
$qUsers = mysqli_query($conn, "
    SELECT DISTINCT u.user_id, u.username 
    FROM inquiry i
    JOIN user u ON (i.pengirim_id = u.user_id OR i.penerima_id = u.user_id)
    WHERE (i.pengirim_id = $user_id OR i.penerima_id = $user_id) AND u.role='pembeli'
    ORDER BY u.username ASC
");

// User yang dipilih
$selectedUser = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$selectedName = null;
if($selectedUser>0){
    $res = mysqli_query($conn, "SELECT username FROM user WHERE user_id=$selectedUser");
    if($res) $selectedName = mysqli_fetch_assoc($res);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Chat Penjual</title>
<link rel="stylesheet" href="/properties/penjual/chat.css">

<style>
.chat-container { display:flex; height:90vh; border:1px solid #ccc; }
.chat-sidebar { width:250px; border-right:1px solid #ccc; padding:10px; overflow-y:auto; }
.chat-room { flex:1; display:flex; flex-direction:column; }
.chat-messages { flex:1; padding:10px; overflow-y:auto; background:#f9f9f9; }
.chat-message { margin-bottom:10px; padding:5px 10px; border-radius:5px; max-width:70%; }
.from-me { background:#d1ffd1; align-self:flex-end; }
.from-them { background:#fff; align-self:flex-start; }
.chat-input { display:flex; border-top:1px solid #ccc; padding:5px; }
.chat-input input { flex:1; padding:5px; }
.chat-input button { padding:5px; }
.active { background:#eee; }
.properti-box { border:1px solid #ccc; padding:5px; margin-top:5px; display:flex; align-items:center; gap:5px; }
.properti-box img { width:60px; height:60px; object-fit:cover; margin-right:10px; }
</style>
</head>
<body>
<div class="chat-container">
    <div class="chat-sidebar">
        <h3>Daftar Pembeli</h3>
        <ul>
        <?php while($row=mysqli_fetch_assoc($qUsers)): ?>
            <li class="<?= $row['user_id']==$selectedUser?'active':'' ?>">
                <a href="?user_id=<?= $row['user_id'] ?>"><?= htmlspecialchars($row['username']) ?></a>
            </li>
        <?php endwhile; ?>
        </ul>
    </div>

    <div class="chat-room">
    <?php if($selectedUser && $selectedName): ?>
        <div class="chat-header"><h3>Chat dengan <?= htmlspecialchars($selectedName['username']) ?></h3></div>
        <div class="chat-messages" id="chat-box"></div>
        <div class="chat-input">
            <input type="text" id="textMessage" placeholder="Tulis pesan...">
            <button type="button" id="sendText">Kirim</button>
        </div>
    <?php else: ?>
        <div>Pilih pembeli untuk memulai percakapan.</div>
    <?php endif; ?>
    </div>
</div>

<script>
var userId = <?= $user_id ?>;
var selectedUserId = <?= $selectedUser ?>;
var chatBox = document.getElementById('chat-box');
var textInput = document.getElementById('textMessage');
var sendBtn = document.getElementById('sendText');

async function sendMessage(){
    var pesan = textInput.value.trim();
    if(!pesan) return;
    var formData = new FormData();
    formData.append('pengirim_id', userId);
    formData.append('penerima_id', selectedUserId);
    formData.append('pesan', pesan);

    try{
        var res = await fetch('send_chat.php', {method:'POST', body: formData});
        var result = await res.json();
        if(result.status==='success'){
            textInput.value='';
            loadChat();
        } else {
            alert(result.message);
        }
    }catch(e){
        console.error(e);
        alert('Gagal mengirim pesan');
    }
}

async function loadChat(){
    if(!selectedUserId) return;
    try{
        const res = await fetch('load_chat.php?user_id='+selectedUserId);
        const data = await res.json();
        console.log('Chat data:', data); // 🔍 debug: lihat di console
        chatBox.innerHTML = '';
        data.forEach(msg => {
            const div = document.createElement('div');
            div.className = 'chat-message ' + (msg.pengirim_id == userId ? 'from-me' : 'from-them');
            let html = `<p>${msg.pesan}</p>`;
           if (msg.properti_judul) {
    html += `
        <div class="properti-box">
            <img src="/properties/${msg.properti_gambar}" alt="Properti">
            <a href="/properties/detail_properti.php?id=${msg.properti_id}" target="_blank" style="font-weight:bold; color:#333; text-decoration:none;">
                ${msg.properti_judul}
            </a>
        </div>
    `;
}

            html += `<small>${msg.tanggal_kirim}</small>`;
            div.innerHTML = html;
            chatBox.appendChild(div);
        });
        chatBox.scrollTop = chatBox.scrollHeight;
    } catch (e) {
        console.error('Load chat error:', e);
    }
}


if(sendBtn) sendBtn.addEventListener('click', sendMessage);
if(selectedUserId) loadChat();
setInterval(()=>{ if(selectedUserId) loadChat(); },3000);
</script>
</body>
</html>
