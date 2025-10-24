<?php
session_start();
include '../includes/koneksi.php';

// kalau belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']); // id penjual yang login

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $properti_id = intval($_POST['properti_id']);
    $user_id = intval($_SESSION['user_id']);

    // Update status + tanggal terjual
    $sql = "UPDATE properti 
            SET status='terjual', tanggal_terjual=CURDATE() 
            WHERE properti_id=$properti_id AND penjual_id=$user_id";

    if (mysqli_query($conn, $sql)) {
        header("Location: dashboard_penjual.php?msg=terjual");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
// --- Statistik ---
$q_listingan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM properti WHERE penjual_id=$user_id");
$total_listingan = mysqli_fetch_assoc($q_listingan)['total'];

$q_terjual = mysqli_query($conn, "SELECT COUNT(*) AS total FROM properti WHERE penjual_id=$user_id AND status='terjual'");
$total_terjual = mysqli_fetch_assoc($q_terjual)['total'];

$q_booking = mysqli_query($conn, "
  SELECT COUNT(*) AS total
  FROM booking b
  JOIN properti p ON b.properti_id = p.properti_id
  WHERE p.penjual_id = $user_id
");
$total_booking = mysqli_fetch_assoc($q_booking)['total'];

// --- ambil daftar properti + gambar utama ---
$sql = "
  SELECT p.properti_id, p.judul, p.harga, p.alamat, p.status, p.view,
         COALESCE(
           (SELECT g1.nama_file 
            FROM gambar_properti g1 
            WHERE g1.properti_id = p.properti_id AND g1.is_utama = 1 
            LIMIT 1),
           (SELECT g2.nama_file 
            FROM gambar_properti g2 
            WHERE g2.properti_id = p.properti_id 
            ORDER BY g2.urutan ASC LIMIT 1)
         ) AS nama_file
  FROM properti p
  WHERE p.penjual_id = $user_id
  ORDER BY p.properti_id DESC
";
$result = mysqli_query($conn, $sql);

//* --- default --- */
$fotoProfil  = '../assets/img/avatar.png';
$user_email  = '';

/* ambil email */
$qUser = mysqli_query($conn, "SELECT email FROM user WHERE user_id = {$user_id} LIMIT 1");
if ($qUser && ($userRow = mysqli_fetch_assoc($qUser))) {
    $user_email = (isset($userRow['email']) && $userRow['email'] !== '') ? $userRow['email'] : '';
}

/* ambil profil */
$qProfil = mysqli_query($conn, "SELECT  foto_profil FROM user WHERE user_id = {$user_id} LIMIT 1");
if ($qProfil && ($profilRow = mysqli_fetch_assoc($qProfil))) {
    if (isset($profilRow['nama_lengkap']) && $profilRow['nama_lengkap'] !== '') {
        $namaLengkap = $profilRow['nama_lengkap'];
    }
    if (isset($profilRow['foto_profil']) && $profilRow['foto_profil'] !== '') {
        $candidate = '../images/profil/' . $profilRow['foto_profil'];
        $fotoProfil = file_exists($candidate) ? $candidate : '../assets/img/avatar.png';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Penjual - BeliRuma.Id</title>
  <link rel="stylesheet" href="penjual.css">
  <style>
    a { text-decoration: none; color: inherit; }
    a:hover { color: green; }
    .property-card {
      display:flex; gap:15px; align-items:center;
      background:#fff; padding:12px; border-radius:8px;
      margin-bottom:12px; box-shadow:0 2px 6px rgba(0,0,0,.06)
    }
    .property-card img {
      width:150px; height:100px; object-fit:cover; border-radius:6px
    }
    .property-info { flex:1 }
    .buttons button { margin-right:6px }
  </style>
</head>
<?php
if (isset($_SESSION['notif'])) {
    echo '<div style="
        background-color:#d4edda;
        color:#155724;
        padding:12px 16px;
        border-radius:8px;
        border:1px solid #c3e6cb;
        margin-bottom:20px;
        font-weight:500;">
        ' . $_SESSION['notif'] . '
    </div>';
    unset($_SESSION['notif']); // hapus notif setelah tampil
}
?>
<script>
function toggleDropdown() {
    document.getElementById("profileDropdown").classList.toggle("show");
}

// Klik di luar dropdown → close
document.addEventListener("click", function(e) {
    const profile = document.querySelector(".profile");
    const dropdown = document.getElementById("profileDropdown");
    if (!profile.contains(e.target)) {
        dropdown.classList.remove("show");
    }
});
</script>
<body>
  <div class="container">
    <aside class="sidebar">
        <h2>BeliRuma.Id</h2>
      <nav>
        <ul>
          <li><a href="dashboard_penjual.php"><span>🏠</span> Dashboard</a></li>
          <li><a href="tambah_properti.php"><span>➕</span> Tambah Properti</a></li>
          <li><a href="booking.php"><span>🗓️</span> Booking Kunjungan</a></li>
        </ul>
      </nav>
      <div class="messages">
      <a href="chat.php" style="position:relative; display:inline-block;">
        <span class="notif">💬</span>
        <?php
        $q_inquiry = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM inquiry 
    WHERE penerima_id=$user_id 
      AND status='baru'
");
$row_inquiry = mysqli_fetch_assoc($q_inquiry);
$total_inquiry = $row_inquiry['total'];

        ?>
        <span class="badge"><?= $total_inquiry ?></span>
      </a>
    </div>
    </aside>

    <main class="main">
      <div class="topbar">
        <div class="stats">
          <div class="card"><h4>📋 Listingan Saya</h4><p><?= $total_listingan ?></p></div>
          <div class="card"><h4>🏷️ Terjual</h4><p><?= $total_terjual ?></p></div>
          <div class="card"><h4>🗖 Booking</h4><p><?= $total_booking ?></p></div>
        </div>

        <div class="profile" onclick="toggleDropdown()">
            <img src="<?php echo htmlspecialchars($fotoProfil); ?>" alt="Profil" class="avatar"
                onerror="this.src='../assets/images/profil/avatar.png'">
        
            <!-- Dropdown -->
            <div class="dropdown" id="profileDropdown">
                <a href="akun.php">⚙ Akun Saya</a>
                <a href="../logout.php">🚪 Logout</a>
            </div>
        </div>
      </div>

      <div class="section">
        <div class="section-header">
          <h2>Daftar Properti Saya</h2>
          <a href="tambah_properti.php" class="btn-green">+ Tambah Properti</a>
        </div>

        <?php if (mysqli_num_rows($result) === 0): ?>
          <p>Tidak ada listing properti.</p>
        <?php else: ?>
          <?php while ($row = mysqli_fetch_assoc($result)) : ?>
            <?php
              $gambar_src = !empty($row['nama_file'])
              ? "/properties/" . htmlspecialchars($row['nama_file'])
              : "https://via.placeholder.com/300x200?text=No+Image";
            ?>
            <div class="property-card">
              <img src="<?php echo htmlspecialchars($gambar_src); ?>" alt="Foto Properti">
              <div class="property-info">
                <h3><?php echo htmlspecialchars($row['judul']); ?></h3>
                <p><?php echo htmlspecialchars($row['alamat']); ?></p>
                <p class="price">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></p>
                <p>👁️ Dilihat: <?= intval($row['view']); ?> kali</p>
              </div>
              <div class="buttons">
              <a href="edit_properti.php?id=<?= $row['properti_id'] ?>"><button>Edit</button></a>

              <form method="POST" action="hapus_properti.php" style="display:inline;" 
                    onsubmit="return confirm('Yakin ingin menghapus properti ini? Semua gambar juga akan dihapus.');">
                <input type="hidden" name="properti_id" value="<?= $row['properti_id'] ?>">
                <button type="submit">Hapus</button>
              </form>

              <?php if ($row['status'] !== 'terjual'): ?>
                <form method="POST" action="tandai_terjual.php" style="display:inline;" 
                      onsubmit="return confirm('Tandai properti ini sebagai TERJUAL?');">
                  <input type="hidden" name="properti_id" value="<?= $row['properti_id'] ?>">
                  <button type="submit">Tandai Terjual</button>
                </form>
              <?php else: ?>
                <span style="color:green; font-weight:bold;">✔ Terjual</span>
              <?php endif; ?>
            </div>

            </div>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
  <script>
function toggleDropdown() {
    const profile = document.querySelector('.profile');
    profile.classList.toggle('show');
}

// Tutup dropdown saat klik di luar
window.addEventListener('click', function(e){
    const profile = document.querySelector('.profile');
    if(!profile.contains(e.target)){
        profile.classList.remove('show');
    }
});
</script>
<script>
setTimeout(() => {
  const notif = document.querySelector('div[style*="background-color:#d4edda"]');
  if (notif) {
    notif.style.transition = "opacity 0.8s ease";
    notif.style.opacity = 0;
    setTimeout(() => notif.remove(), 800);
  }
}, 3000);
</script>
</body>
</html>

