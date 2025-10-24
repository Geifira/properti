<?php
session_start();
include '../includes/koneksi.php';

// tampilkan error (hapus di production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// ambil data user
$qUser = mysqli_query($conn, "SELECT email, foto_profil FROM user WHERE user_id = $user_id LIMIT 1");
$fotoProfil = '../assets/img/avatar.png';
$user_email = '';
if ($qUser && mysqli_num_rows($qUser) > 0) {
    $u = mysqli_fetch_assoc($qUser);
    $user_email = isset($u['email']) ? $u['email'] : '';
    if (!empty($u['foto_profil']) && file_exists("../images/profil/" . $u['foto_profil'])) {
        $fotoProfil = "../images/profil/" . $u['foto_profil'];
    }
}

// hitung wishlist
$qWishlist = mysqli_query($conn, "SELECT COUNT(*) AS total FROM wishlist WHERE user_id=$user_id");
$wishlist = ($qWishlist && $r = mysqli_fetch_assoc($qWishlist)) ? (int)$r['total'] : 0;

// hitung booking
// hitung booking
$qBook = mysqli_query($conn, "SELECT COUNT(*) AS total FROM booking WHERE user_id=$user_id");
$booking = ($qBook && $b = mysqli_fetch_assoc($qBook)) ? (int)$b['total'] : 0;


// ambil properti
// === SISTEM REKOMENDASI ===

// ambil preferensi user dari wishlist
$sqlPref = "
SELECT 
    DISTINCT p.kategori_id, p.kota,
    (AVG(p.harga) * 0.8) AS min_harga,
    (AVG(p.harga) * 1.2) AS max_harga
FROM wishlist w
JOIN properti p ON w.properti_id = p.properti_id
WHERE w.user_id = $user_id
";
$prefRes = mysqli_query($conn, $sqlPref);
$pref = mysqli_fetch_assoc($prefRes);

if ($pref && !empty($pref['kategori_id'])) {
    // jika user punya wishlist, tampilkan properti serupa
    $kategori = (int)$pref['kategori_id'];
    $kota = mysqli_real_escape_string($conn, $pref['kota']);
    $minHarga = (float)$pref['min_harga'];
    $maxHarga = (float)$pref['max_harga'];

    $qProperti = mysqli_query($conn, "
        SELECT p.*, g.nama_file, 
               (SELECT COUNT(*) FROM wishlist w WHERE w.user_id=$user_id AND w.properti_id=p.properti_id) AS is_wishlist
        FROM properti p
        LEFT JOIN gambar_properti g ON p.properti_id = g.properti_id AND g.is_utama=1
        WHERE p.status='tersedia'
          AND p.kategori_id = $kategori
          AND p.kota = '$kota'
          AND p.harga BETWEEN $minHarga AND $maxHarga
        ORDER BY p.tanggal_dibuat DESC
        LIMIT 6
    ");
} else {
    // fallback → tampilkan properti dengan nilai WASPAS tertinggi
    $qProperti = mysqli_query($conn, "
        SELECT p.*, g.nama_file, h.nilai_akhir,
               (SELECT COUNT(*) FROM wishlist w WHERE w.user_id=$user_id AND w.properti_id=p.properti_id) AS is_wishlist
        FROM properti p
        LEFT JOIN gambar_properti g ON p.properti_id = g.properti_id AND g.is_utama=1
        LEFT JOIN hasil_waspas h ON p.properti_id = h.properti_id
        WHERE p.status='tersedia' AND h.nilai_akhir IS NOT NULL
        ORDER BY h.nilai_akhir DESC
        LIMIT 6
    ");
}

// hitung properti unggulan (3 besar berdasarkan nilai_akhir)
// hitung jumlah properti unggulan (top 3 tapi semua yang nilainya sama ikut)
$qUnggulan = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM hasil_waspas
    WHERE nilai_akhir >= (
        SELECT nilai_akhir
        FROM hasil_waspas
        ORDER BY nilai_akhir DESC
        LIMIT 1 OFFSET 2
    )
");
$unggulan = ($qUnggulan && $u = mysqli_fetch_assoc($qUnggulan)) ? (int)$u['total'] : 0;


?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Pembeli</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="sidebar">
    <h2>BeliRuma.Id</h2>
    <ul>
        <li><a href="#" class="active">🏠 Dashboard</a></li>
        <li><a href="properti.php">📋 Property</a></li>
        <li><a href="wishlist.php">❤️ Wishlist</a></li>
        <li><a href="booking.php">📅 Riwayat Booking</a></li>
    </ul>
    <div class="messages">
        <a href="pesan.php" style="position:relative;display:inline-block;">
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
</div>

<div class="main-content">
    <div class="topbar">
        <div class="cards">
            <div class="card">❤️ Wishlist <h3 id="wishlistCount"><?= $wishlist ?></h3></div>
            <div class="card">📅 Booking <h3><?= $booking ?></h3></div>
            <a href="unggulan.php" style="text-decoration:none; color:inherit;">
              <div class="card clickable">
                ⭐ Unggulan 
                <h3><?= $unggulan ?></h3>
              </div>
            </a>
        </div>
        <div class="profile" onclick="toggleDropdown()">
            <img src="<?= htmlspecialchars($fotoProfil) ?>" class="avatar" alt="Profil"
                 onerror="this.src='../assets/img/avatar.png'">
            <div class="dropdown" id="profileDropdown">
                <a href="akun.php">⚙ Akun Saya</a>
                <a href="../logout.php">🚪 Logout</a>
            </div>
        </div>
    </div>

    <h2>Rekomendasi Properti</h2>
    <div class="property-grid">
        <?php
if(mysqli_num_rows($qProperti) > 0):
    while($p = mysqli_fetch_assoc($qProperti)):
        $id = (int)$p['properti_id'];
        $judul = htmlspecialchars($p['judul']);
        $img = !empty($p['nama_file']) ? '../' . $p['nama_file'] : '../assets/img/default.jpg';
        $kota = htmlspecialchars($p['kota']);
        $prov = htmlspecialchars($p['provinsi']);
        $harga = number_format($p['harga'], 0, ',', '.');
        $luas = (int)$p['luas_bangunan'];
        $kamar = (int)$p['kamar_tidur'];
        $status = ucfirst($p['status']);
        $isWish = $p['is_wishlist'] > 0;

// Ambil semua nilai WASPAS untuk mencari min & max
$resAll = $conn->query("SELECT MIN(nilai_akhir) AS min_val, MAX(nilai_akhir) AS max_val FROM hasil_waspas");
$rowRange = $resAll->fetch_assoc();
$minVal = (float)$rowRange['min_val'];
$maxVal = (float)$rowRange['max_val'];

// Ambil nilai WASPAS untuk properti ini
$skor = 0;
$resWaspas = $conn->query("SELECT nilai_akhir FROM hasil_waspas WHERE properti_id=".(int)$id." LIMIT 1");
if ($resWaspas && $resWaspas->num_rows > 0) {
    $dataW = $resWaspas->fetch_assoc();
    $skor = (float)$dataW['nilai_akhir'];
}

// 🔹 Normalisasi ke skala 3–5 dengan smoothing
if ($skor <= 0 || $maxVal == $minVal) {
    $bintang = 0; // Belum dinilai atau semua nilainya sama
} else {
    // Gunakan pow untuk smoothing agar perbedaan kecil tidak terlalu ekstrim
    $normalized = pow(($skor - $minVal) / ($maxVal - $minVal), 0.5); 
    $bintang = 3 + 2 * $normalized; // skala 3–5
    $bintang = round($bintang, 1);
}

// 🔹 Buat tampilan bintang
$ratingStars = '';
if ($bintang == 0) {
    $ratingStars = "Belum dinilai";
} else {
    $fullStars = floor($bintang);
    $halfStar = ($bintang - $fullStars) >= 0.5 ? 1 : 0;

    for ($i = 1; $i <= $fullStars; $i++) $ratingStars .= "★";
    if ($halfStar) $ratingStars .= "☆"; // bisa diganti "½" jika mau setengah bintang
    for ($i = $fullStars + $halfStar + 1; $i <= 5; $i++) $ratingStars .= "☆";

    $ratingStars .= " (" . number_format($bintang, 1) . ")";
}

?>
<div class="property-card">
    <div class="property-image">
        <img src="<?= $img ?>" alt="<?= $judul ?>">
        <span class="badge status"><?= $status ?></span>
        <button type="button" class="wishlist-btn <?= $isWish ? 'active' : ''; ?>" data-id="<?= $id ?>">❤</button>
        <span class="badge new"><?= $p['kategori_id'] == 1 ? 'Rumah Baru' : 'Rumah Second'; ?></span>
    </div>
    <div class="property-info">
        <h3><?= $judul ?></h3>
        <p class="rating"><?= $ratingStars ?></p>
        <p class="lokasi"><?= "$kota - $prov" ?></p>
        <p class="harga">Rp. <?= $harga ?></p>
        <p><?= $luas ?> m² · <?= $kamar ?> Kamar Tidur</p>
    </div>
    <div class="btn-group">
        <a href="detail_properti.php?id=<?= $id ?>" class="btn-detail">Detail</a>
        <a href="hubungi.php?id=<?= $id ?>" class="btn-contact">Hubungi</a>
    </div>
</div>
<?php
    endwhile;
else:
?>
<p>Tidak ada properti tersedia.</p>
<?php endif; ?>
    </div>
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
document.addEventListener("DOMContentLoaded", function() {
  console.log("✅ Dashboard wishlist script aktif");

  // Pasang event listener ke setiap tombol wishlist
  var buttons = document.querySelectorAll(".wishlist-btn");

  for (var i = 0; i < buttons.length; i++) {
    (function(btn) {
      btn.addEventListener("click", function() {
        var propertyId = btn.getAttribute("data-id");
        console.log("🟡 Klik pada properti ID:", propertyId);

        if (!propertyId || btn.classList.contains("loading")) return;
        btn.classList.add("loading");

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "wishlist_toggle.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

        xhr.onreadystatechange = function() {
          if (xhr.readyState === 4) {
            console.log("📡 AJAX Status:", xhr.status);
            console.log("📩 Response Text:", xhr.responseText);

            if (xhr.status === 200) {
              try {
                var data = JSON.parse(xhr.responseText);
                console.log("✅ JSON:", data);

                if (data.status === "added") {
                  btn.classList.add("active");
                } else if (data.status === "removed") {
                  btn.classList.remove("active");
                }

                if (typeof data.total !== "undefined") {
                  var countEl = document.getElementById("wishlistCount");
                  if (countEl) countEl.textContent = data.total;
                  console.log("❤️ Total wishlist sekarang:", data.total);
                }

              } catch (err) {
                console.error("❌ JSON Error:", err, xhr.responseText);
              }
            } else {
              console.error("❌ Gagal koneksi:", xhr.status);
            }

            btn.classList.remove("loading");
          }
        };

        xhr.onerror = function() {
          console.error("🚨 Koneksi ke wishlist_toggle.php gagal");
          btn.classList.remove("loading");
        };

        xhr.send("id=" + encodeURIComponent(propertyId));
      });
    })(buttons[i]);
  }
});
</script>

</body>
</html>

