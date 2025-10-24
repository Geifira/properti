<?php
session_start();
include '../includes/koneksi.php';

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$user_id = intval($_SESSION['user_id']);

// ambil wishlist user
$sql = "SELECT p.*, g.nama_file, w.created_at
        FROM wishlist w
        JOIN properti p ON w.properti_id = p.properti_id
        LEFT JOIN gambar_properti g ON p.properti_id = g.properti_id AND g.is_utama = 1
        WHERE w.user_id = ".$user_id."
        ORDER BY w.created_at DESC";
$qWishlist = mysqli_query($conn, $sql);

// ambil min & max skor WASPAS untuk normalisasi
$resMinMax = mysqli_query($conn, "SELECT MIN(nilai_akhir) AS minSkor, MAX(nilai_akhir) AS maxSkor FROM hasil_waspas");
$rowMM = mysqli_fetch_assoc($resMinMax);
$minSkor = (float)$rowMM['minSkor'];
$maxSkor = (float)$rowMM['maxSkor'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Wishlist Saya</title>
  <link rel="stylesheet" href="properti.css">
</head>
<body>
<div class="container">
    <h1>❤️ Wishlist Saya</h1>
    <?php if ($qWishlist && mysqli_num_rows($qWishlist) > 0): ?>
        <div class="property-grid">
        <?php while($p = mysqli_fetch_assoc($qWishlist)): ?>
            <?php
                $idProperti = (int)$p['properti_id'];
                $judul = htmlspecialchars($p['judul']);
                $img = !empty($p['nama_file']) ? '../'.$p['nama_file'] : '../assets/img/default.jpg';
                $kota = htmlspecialchars($p['kota']);
                $prov = htmlspecialchars($p['provinsi']);
                $harga = number_format($p['harga'],0,',','.');
                $luas = (int)$p['luas_bangunan'];
                $kamar = (int)$p['kamar_tidur'];

            // Ambil semua nilai WASPAS untuk mencari min & max
            $resAll = $conn->query("SELECT MIN(nilai_akhir) AS min_val, MAX(nilai_akhir) AS max_val FROM hasil_waspas");
            $rowRange = $resAll->fetch_assoc();
            $minVal = (float)$rowRange['min_val'];
            $maxVal = (float)$rowRange['max_val'];

            // Ambil nilai WASPAS untuk properti ini
            $skor = 0;
            $resWaspas = $conn->query("SELECT nilai_akhir FROM hasil_waspas WHERE properti_id=".(int)$idProperti." LIMIT 1");
            if ($resWaspas && $resWaspas->num_rows > 0) {
                $dataW = $resWaspas->fetch_assoc();
                $skor = (float)$dataW['nilai_akhir'];
            }

            // 🔹 Normalisasi ke skala 1–5 secara dinamis
            if ($skor <= 0 || $maxVal == $minVal) {
                $bintang = 0; // Belum dinilai atau semua nilainya sama
            } else {
                $bintang = 1 + 4 * (($skor - $minVal) / ($maxVal - $minVal));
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
                if ($halfStar) $ratingStars .= "☆";
                for ($i = $fullStars + $halfStar + 1; $i <= 5; $i++) $ratingStars .= "☆";

                $ratingStars .= " (" . number_format($bintang, 1) . ")";
            }
            ?>
            <div class="property-card">
                <div class="property-image">
                    <img src="<?php echo $img; ?>" alt="<?php echo $judul; ?>">
                    <span class="badge status">Tersedia</span>
                    <button type="button" class="badge wishlist active"
                        onclick="toggleWishlist(<?php echo $idProperti; ?>, this)">
                        ❤
                    </button>
                    <span class="badge new"><?= $p['kategori_id'] == 1 ? 'Rumah Baru' : 'Rumah Second'; ?></span>
                </div>
                <div class="property-info">
                    <h3><?php echo $judul; ?></h3>
                    <p class="rating"><?php echo $ratingStars; ?></p>
                    <p class="lokasi"><?php echo $kota.' - '.$prov; ?></p>
                    <p class="harga">Rp. <?php echo $harga; ?></p>
                    <p><?php echo $luas; ?> m² · <?php echo $kamar; ?> Kamar Tidur</p>
                </div>
                <div class="btn-group">
                    <a href="detail_properti.php?id=<?php echo $idProperti; ?>" class="btn-detail">Detail</a>
                    <a href="hubungi.php?id=<?php echo $idProperti; ?>" class="btn-contact">Hubungi</a>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>Belum ada properti di wishlist Anda.</p>
    <?php endif; ?>
</div>
<script>
function toggleWishlist(propertiId, btn){
    if(!propertiId) return;
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "wishlist_toggle.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onreadystatechange = function(){
        if(xhr.readyState===4 && xhr.status===200){
            try{
                var data = JSON.parse(xhr.responseText);
                if(data.status === 'added') btn.classList.add("active");
                else if(data.status === 'removed') btn.classList.remove("active");
            } catch(e){ console.error(e, xhr.responseText); }
        }
    };
    xhr.send("id=" + encodeURIComponent(propertiId));
}
</script>
</body>
</html>
