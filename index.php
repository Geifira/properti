<?php
session_start();
include 'includes/koneksi.php';

if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// ===== QUERY PROPERTI TERPOPULER TANPA DUPLIKAT =====
$sql = "
SELECT p.*, 
       COALESCE(
           (SELECT g.nama_file 
            FROM gambar_properti g 
            WHERE g.properti_id = p.properti_id 
            AND g.is_utama = 1 
            LIMIT 1),
           (SELECT g2.nama_file 
            FROM gambar_properti g2 
            WHERE g2.properti_id = p.properti_id 
            LIMIT 1)
       ) AS nama_file,
       h.nilai_akhir
FROM properti p
LEFT JOIN hasil_waspas h ON p.properti_id = h.properti_id
WHERE h.nilai_akhir IS NOT NULL
GROUP BY p.properti_id
ORDER BY h.nilai_akhir DESC
LIMIT 10
";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Query gagal: " . mysqli_error($conn));
}

// Ambil range skor
$res = mysqli_query($conn, "SELECT MIN(nilai_akhir) AS minSkor, MAX(nilai_akhir) AS maxSkor FROM hasil_waspas");
$row = mysqli_fetch_assoc($res);
$minSkor = (float)$row['minSkor'];
$maxSkor = (float)$row['maxSkor'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Marketplace</title>
<link rel="stylesheet" href="css/style.css" />
<style>
.modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); }
.modal-content { background:#fff; margin:10% auto; padding:20px; width:90%; max-width:400px; position:relative; border-radius:5px; }
.close { position:absolute; top:10px; right:15px; font-size:24px; cursor:pointer; }
.alert { margin-top:10px; padding:10px; border-radius:5px; }
.alert.success { background:#d4edda; color:#155724; }
.alert.error { background:#f8d7da; color:#721c24; }
</style>
</head>
<body>

<header>
<nav>
    <div class="logo">
        <img src="images/logo1.png" alt="Logo" height="30" />
    </div>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="daftar_properti.php">Properties</a></li>
        <li><a href="pembeli/wishlist.php">Wishlist</a></li>
        <li><a href="agent.php">Agent</a></li>
    </ul>
</nav>
<div class="nav-action">
    <div class="profile-icon-wrapper">
        <div class="profile-icon">👤</div>
        <div class="profile-dropdown">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profil.php">Profil</a>
                <form method="POST" style="margin:0;">
                    <button type="submit" name="logout">Logout</button>
                </form>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</header>

<section class="hero">
    <h1>Temukan Properti Impian Anda</h1>
    <p>Marketplace properti terpercaya dengan fitur pencarian canggih dan booking kunjungan langsung.</p>
</section>

<section class="features">
<h2>Fitur Unggulan</h2>
<div class="feature-items">
    <div class="feature"><a href="pencarian_canggih.php">🔍 Pencarian Canggih</a></div>
    <div class="feature"><a href="pembeli/booking.php" onclick="return checkBookingLogin()">📅 Booking Kunjungan</a></div>
    <div class="feature"><a href="#" onclick="openInquiryModal()">💬 Inquiry Langsung</a></div>
</div>
</section>

<!-- Modal Inquiry -->
<div id="inquiryModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeInquiryModal()">&times;</span>
    <h2>Inquiry Langsung</h2>
    <form method="POST" action="inquiry.php">
      <textarea name="pesan" placeholder="Tulis pertanyaan atau kebutuhan properti Anda..." required></textarea>
      <button type="submit">Kirim</button>
    </form>
    <?php if (isset($_GET['inquiry']) && $_GET['inquiry'] == 'success'): ?>
        <div class="alert success">✅ Inquiry berhasil dikirim!</div>
    <?php elseif (isset($_GET['inquiry']) && $_GET['inquiry'] == 'forbidden'): ?>
        <div class="alert error">⚠️ Fitur Inquiry hanya bisa digunakan oleh pembeli.</div>
    <?php endif; ?>
  </div>
</div>

<section class="listings">
  <h2>Properti Terpopuler</h2>

  <div class="property-scroll-wrapper">
    <button class="scroll-btn left" onclick="scrollProperties(-300)">&#10094;</button>
    <div class="properti" id="propertyScroll">
      <?php if ($result && mysqli_num_rows($result) > 0): ?>
          <div class="property-grid">
          <?php while ($p = mysqli_fetch_assoc($result)):
                $id    = isset($p['properti_id']) ? (int)$p['properti_id'] : 0;
                $judul = isset($p['judul']) ? htmlspecialchars($p['judul']) : 'No title';
                $imgPath = isset($p['nama_file']) ? trim($p['nama_file']) : '';
                $img = !empty($imgPath) ? ((strpos($imgPath,'images/')===0)?$imgPath:'images/'.$imgPath) : 'assets/img/default.jpg';
                $kota  = isset($p['kota']) ? htmlspecialchars($p['kota']) : '';
                $prov  = isset($p['provinsi']) ? htmlspecialchars($p['provinsi']) : '';
                $harga = isset($p['harga']) ? number_format($p['harga'],0,',','.') : '0';
                $luas  = isset($p['luas_bangunan']) ? (int)$p['luas_bangunan'] : 0;
                $kamar = isset($p['kamar_tidur']) ? (int)$p['kamar_tidur'] : 0;
                $status= !empty($p['status']) ? ucfirst($p['status']) : 'Tersedia';
                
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
                    <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($judul); ?>" onerror="this.src='assets/img/default.jpg';">
                    <button class="badge wishlist <?php echo $isWish ? 'active' : ''; ?>" onclick="toggleWishlist(<?php echo $id; ?>, this)">❤</button>
                    <span class="badge status"><?php echo $status; ?></span>
                    <span class="badge new"><?= $p['kategori_id'] == 1 ? 'Rumah Baru' : 'Rumah Second'; ?></span>
                </div>
                <div class="property-info">
                    <h3><?php echo $judul; ?></h3>
                    <p class="rating"><?php echo $ratingStars; ?></p>
                    <p class="lokasi"><?php echo $kota . ($prov ? ' - '.$prov:''); ?></p>
                    <p class="harga">Rp. <?php echo $harga; ?></p>
                    <p><?php echo $luas; ?> m² · <?php echo $kamar; ?> Kamar Tidur</p>
                </div>
                <div class="btn-group">
                    <a href="detail_properti.php?id=<?php echo $id; ?>" class="btn-detail">Detail</a>
                    <a href="hubungi.php?id=<?php echo $id; ?>" class="btn-contact">Hubungi</a>
                </div>
            </div>
          <?php endwhile; ?>
          </div>
      <?php else: ?>
          <p style="padding:20px; color:#666;">Tidak ada properti tersedia.</p>
      <?php endif; ?>
    </div>
    <button class="scroll-btn right" onclick="scrollProperties(300)">&#10095;</button>
  </div>
</section>

<footer>
<p>&copy; 2025. All rights reserved.</p>
</footer>


<script>
function scrollProperties(val) {
  document.getElementById('propertyScroll').scrollBy({
    left: val,
    behavior: 'smooth'
  });
}

function toggleWishlist(propertiId, el) {
  <?php if(!isset($_SESSION['user_id'])): ?>
      window.location.href = "login.php?redirect=index.php";
      return;
  <?php endif; ?>

  var xhr = new XMLHttpRequest();
  xhr.open("POST", "pembeli/aksi_wishlist.php", true);
  xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
  xhr.send("properti_id=" + propertiId);

  xhr.onload = function() {
    el.classList.toggle("active");
    el.innerHTML = el.classList.contains("active") ? "❤" : "♡";
  }
}

// Cek login sebelum booking
function checkBookingLogin() {
    <?php if(!isset($_SESSION['user_id'])): ?>
        alert('Silakan login terlebih dahulu!');
        window.location.href = 'login.php?redirect=pembeli/booking.php';
        return false;
    <?php else: ?>
        return true;
    <?php endif; ?>
}

// Modal Inquiry
function openInquiryModal() {
    <?php if(!isset($_SESSION['user_id'])): ?>
        alert('Silakan login terlebih dahulu untuk menggunakan fitur Inquiry!');
        window.location.href = 'login.php?redirect=index.php';
    <?php else: ?>
        document.getElementById("inquiryModal").style.display = "block";
    <?php endif; ?>
}
function closeInquiryModal() {
    document.getElementById("inquiryModal").style.display = "none";
}

// Dropdown profil
document.addEventListener("DOMContentLoaded", function() {
  const wrapper = document.querySelector(".profile-icon-wrapper");
  const icon = wrapper.querySelector(".profile-icon");

  icon.addEventListener("click", function() {
    wrapper.classList.toggle("active");
  });

  document.addEventListener("click", function(e) {
    if (!wrapper.contains(e.target)) {
      wrapper.classList.remove("active");
    }
  });
});
// Efek animasi saat properti terlihat di layar
document.addEventListener("DOMContentLoaded", () => {
  const cards = document.querySelectorAll(".property-card");

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.animationPlayState = "running";
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.25 });

  cards.forEach(card => {
    observer.observe(card);
  });
});
</script>

</body>
</html>
