<?php
session_start();
include '../includes/koneksi.php';

// Pastikan login
if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);
$role = 'pembeli';

// Daftar penjual
$qUsers = mysqli_query($conn, "SELECT user_id, username FROM user WHERE role='penjual' ORDER BY username ASC");

// Penjual yang dipilih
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
<title>Chat Pembeli</title>
<link rel="stylesheet" href="pesan.css">
<style>
.chat-container { display:flex; height:90vh; border:1px solid #ccc; }
.chat-sidebar { width:250px; border-right:1px solid #ccc; padding:10px; overflow-y:auto; }
.chat-room { flex:1; display:flex; flex-direction:column; }
.chat-messages { flex:1; padding:10px; overflow-y:auto; background:#f9f9f9; }
.chat-message { margin-bottom:10px; padding:5px 10px; border-radius:5px; max-width:70%; }
.from-me { background:#d1ffd1; align-self:flex-end; }
.from-them { background:#fff; align-self:flex-start; }
.chat-property { border:1px solid #ccc; display:flex; align-items:center; margin-top:5px; padding:5px; border-radius:5px; background:#f5f5f5; }
.chat-property img { width:60px; height:60px; object-fit:cover; margin-right:10px; }
.chat-property span { font-weight:bold; }
.chat-input { display:flex; border-top:1px solid #ccc; padding:5px; }
.chat-input input { flex:1; padding:5px; }
.chat-input button { padding:5px; }
.active { background:#eee; }
</style>
</head>
<body>
<div class="chat-container">
    <div class="chat-sidebar">
        <h3>Daftar Penjual</h3>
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
        <div>Pilih penjual untuk memulai percakapan.</div>
    <?php endif; ?>
    </div>
</div>

<script>
let userId = <?= $user_id ?>;
let selectedUserId = <?= $selectedUser ?>;
let chatBox = document.getElementById('chat-box');
let textInput = document.getElementById('textMessage');
let sendBtn = document.getElementById('sendText');

async function loadChat() {
    if (!selectedUserId) return;
    try {
        const res = await fetch(`load_pesan.php?user_id=${selectedUserId}`);
        const data = await res.json();
        chatBox.innerHTML = '';

        data.forEach(msg => {
    const div = document.createElement('div');
    div.className = 'chat-message ' + (msg.pengirim_id == userId ? 'from-me' : 'from-them');

    let html = '';

    // Kalau pesan punya properti (biasanya hanya di pesan pertama)
    if (msg.properti_id) {
        html += `
            <div class="chat-property">
                <a href="../detail_properti.php?id=${msg.properti_id}" target="_blank">
                    <img src="../${msg.properti_gambar}" alt="${msg.properti_judul}">
                    <span>${msg.properti_judul}</span>
                </a>
            </div>
        `;
    }

    // Tampilkan pesan utama
    html += `<p>${msg.pesan}</p>`;
    html += `<small>${msg.tanggal_kirim}</small>`;

    div.innerHTML = html;
    chatBox.appendChild(div);
});


        chatBox.scrollTop = chatBox.scrollHeight;
    } catch (e) {
        console.error('Load chat error:', e);
    }
}

async function sendMessage(){
    const pesan = textInput.value.trim();
    if(!pesan) return;
    const formData = new FormData();
    formData.append('pengirim_id', userId);
    formData.append('penerima_id', selectedUserId);
    formData.append('pesan', pesan);

    try{
        const res = await fetch('send_pesan.php',{method:'POST',body:formData});
        const result = await res.json();
        if(result.status==='success'){
            textInput.value='';
            loadChat();
        }else{
            alert(result.message);
        }
    }catch(e){ console.error(e); alert('Gagal mengirim pesan'); }
}


if(sendBtn) sendBtn.addEventListener('click', sendMessage);
if(selectedUserId) loadChat();
setInterval(()=>{ if(selectedUserId) loadChat(); },3000);
</script>
</body>
</html>
