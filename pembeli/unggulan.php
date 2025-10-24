<?php
session_start();
include '../includes/koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$user_id = intval($_SESSION['user_id']);

// Ambil nilai ke-3 tertinggi sebagai threshold
$qThreshold = mysqli_query($conn, "
    SELECT nilai_akhir 
    FROM hasil_waspas 
    ORDER BY nilai_akhir DESC 
    LIMIT 1 OFFSET 2
");
$threshold = ($qThreshold && $row = mysqli_fetch_assoc($qThreshold)) ? (float)$row['nilai_akhir'] : 0;

// Ambil semua properti unggulan sesuai threshold
$qTopWaspas = mysqli_query($conn, "
    SELECT 
        p.*, 
        g.nama_file, 
        h.nilai_akhir,
        IF(w.user_id IS NULL, 0, 1) AS is_wishlist
    FROM hasil_waspas h
    JOIN properti p ON h.properti_id = p.properti_id
    LEFT JOIN gambar_properti g ON p.properti_id = g.properti_id AND g.is_utama=1
    LEFT JOIN wishlist w ON w.properti_id = p.properti_id AND w.user_id = $user_id
    WHERE h.nilai_akhir >= $threshold
    ORDER BY h.nilai_akhir DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Properti Unggulan</title>
<link rel="stylesheet" href="unggulan.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<h2>🏆 Properti Unggulan</h2>

<div class="property-grid">
<?php
if(mysqli_num_rows($qTopWaspas) > 0):
    while($p = mysqli_fetch_assoc($qTopWaspas)):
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
        <button type="button" class="wishlist-btn <?= $isWish ? 'active' : ''; ?>" data-id="<?= $id ?>">❤</button>
        <span class="badge status"><?= $status ?></span>
        <span class="badge new"><?= $p['kategori_id'] == 1 ? 'Rumah Baru' : 'Rumah Second'; ?></span>
    </div>
    <div class="property-info">
        <h3><?= $judul ?></h3>
        <p class="rating"><?= $ratingStars ?></p>
        <p class="lokasi"><?= "$kota - $prov" ?></p>
        <p class="harga">Rp <?= $harga ?></p>
        <p><?= $luas ?> m² · <?= $kamar ?> Kamar Tidur</p>
    </div>
    <div class="btn-group">
        <a href="detail_properti.php?id=<?= $id ?>" class="btn-detail">Detail</a>
        <a href="hubungi.php?id=<?= $id ?>" class="btn-contact">Hubungi</a>
    </div>
</div>
<?php endwhile; else: ?>
<p>Tidak ada properti tersedia.</p>
<?php endif; ?>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  var buttons = document.querySelectorAll(".wishlist-btn");
  buttons.forEach(function(btn) {
    btn.addEventListener("click", function() {
        var propertyId = btn.getAttribute("data-id");
        if (!propertyId || btn.classList.contains("loading")) return;
        btn.classList.add("loading");

        var xhr = new XMLHttpRequest();
        xhr.open("POST", "wishlist_toggle.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                btn.classList.remove("loading");
                if (xhr.status === 200) {
                    try {
                        var data = JSON.parse(xhr.responseText);
                        if (data.status === "added") btn.classList.add("active");
                        else if (data.status === "removed") btn.classList.remove("active");
                    } catch(e){ console.error(e); }
                }
            }
        };
        xhr.send("id=" + encodeURIComponent(propertyId));
    });
  });
});
</script>

</body>
</html>
