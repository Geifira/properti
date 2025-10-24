<?php
session_start();
include 'includes/koneksi.php';

// ambil semua properti
$result = $conn->query("SELECT * FROM properti ORDER BY tanggal_dibuat DESC");

// cek login pembeli
$logged_in = isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'pembeli';

function safe($v, $default = '-') {
    if (!isset($v) || $v === null || $v === '') return $default;
    return htmlspecialchars($v, ENT_QUOTES);
}

$result = $conn->query("
    SELECT p.*, k.nama_kategori 
    FROM properti p
    LEFT JOIN kategori_properti k ON p.kategori_id = k.kategori_id
    ORDER BY tanggal_dibuat DESC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Properti</title>
<link rel="stylesheet" href="css/daftar_properti.css">

</head>
<body>
<div class="container">
    <h1>Daftar Properti</h1>
    <div class="property-grid">
        <?php while ($row = $result->fetch_assoc()):
            // kompatibilitas tanpa operator ??
            if (isset($row['properti_id'])) $id = $row['properti_id'];
            elseif (isset($row['id'])) $id = $row['id'];
            else $id = '';

            if (isset($row['judul'])) $judul = safe($row['judul']);
            elseif (isset($row['nama'])) $judul = safe($row['nama']);
            else $judul = '-';

            // alamat / lokasi / kota / provinsi
            if (isset($row['alamat'])) $alamat_raw = $row['alamat'];
            elseif (isset($row['lokasi'])) $alamat_raw = $row['lokasi'];
            else $alamat_raw = '';

            if (isset($row['kota'])) $kota = $row['kota'];
            elseif (isset($row['kecamatan'])) $kota = $row['kecamatan'];
            else $kota = '';

            if (isset($row['provinsi'])) $prov = $row['provinsi'];
            elseif (isset($row['province'])) $prov = $row['province'];
            else $prov = '';

            // buat alamat lengkap
            $parts = array();
            if ($alamat_raw !== '') $parts[] = $alamat_raw;
            if ($kota !== '') $parts[] = $kota;
            if ($prov !== '') $parts[] = $prov;
            if (count($parts) > 0) $alamat = safe(implode(', ', $parts));
            else $alamat = '-';

            if (isset($row['tipe'])) $tipe = safe($row['tipe']);
            elseif (isset($row['jenis'])) $tipe = safe($row['jenis']);
            else $tipe = 'RUMAH BARU';

            $harga = 0;
            if (isset($row['harga'])) $harga = (float)$row['harga'];

            if (isset($row['kamar_tidur'])) $kamar_tidur = (int)$row['kamar_tidur'];
            elseif (isset($row['kt'])) $kamar_tidur = (int)$row['kt'];
            else $kamar_tidur = 0;

            if (isset($row['kamar_mandi'])) $kamar_mandi = (int)$row['kamar_mandi'];
            elseif (isset($row['km'])) $kamar_mandi = (int)$row['km'];
            else $kamar_mandi = 0;

            if (isset($row['luas'])) $luas = $row['luas'];
            elseif (isset($row['luas_tanah'])) $luas = $row['luas_tanah'];
            else $luas = 0;

            if (isset($row['status'])) $status_raw = $row['status'];
            elseif (isset($row['ketersediaan'])) $status_raw = $row['ketersediaan'];
            else $status_raw = 'tersedia';

            $status = strtolower(trim($status_raw));

            // Ambil gambar utama
            $gambar = "assets/img/default.jpg";
            if ($id !== '') {
                $id_int = (int)$id;
                $resImg = $conn->query("SELECT nama_file FROM gambar_properti WHERE properti_id=$id_int AND is_utama=1 LIMIT 1");
                if ($resImg && $resImg->num_rows > 0) {
                    $r = $resImg->fetch_assoc();
                    if (!empty($r['nama_file'])) $gambar = $r['nama_file'];
                }
            }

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
        <div class="property-card <?php echo ($status == 'terjual' || $status == 'sold') ? 'sold' : ''; ?>">
            <div class="card-img">
                <img src="<?php echo $gambar; ?>" alt="<?php echo $judul; ?>" onerror="this.src='assets/img/default.jpg'">
                <span class="badge status <?php echo ($status == 'terjual' || $status == 'sold') ? 'terjual' : 'tersedia'; ?>">
                    <?php echo ($status == 'terjual' || $status == 'sold') ? 'Terjual' : 'Tersedia'; ?>
                </span>

                <?php if ($logged_in): ?>
                    <button type="button" class="badge wishlist" onclick="toggleWishlist('<?php echo htmlspecialchars($id); ?>', this)">❤</button>
                <?php else: ?>
                    <button type="button" class="badge wishlist" data-requires-login="true">❤</button>
                <?php endif; ?>

                <span class="badge new">
                <?= !empty($row['nama_kategori']) ? htmlspecialchars($row['nama_kategori']) : 'Tidak Diketahui'; ?>
                </span>

            </div>

            <div class="property-info">
                <h3><?php echo $judul; ?></h3>
                <p class="rating"><?php echo $ratingStars; ?></p>
                <p class="lokasi"><?php echo $kota.' - '.$prov; ?></p>
                <p class="harga">Rp <?php echo number_format($harga,0,',','.'); ?></p>
                <p class="detail"><?php echo $luas; ?> m² · <?php echo $kamar_tidur; ?> KT · <?php echo $kamar_mandi; ?> KM</p>
            </div>

            <div class="actions">
                <?php if ($status == 'tersedia' || $status == 'available'): ?>
                    <a href="detail_properti.php?id=<?= $id ?>" class="btn-detail">Detail</a>
                    <a href="hubungi.php?id=<?= $id ?>" class="btn-contact">Hubungi</a>
                <?php else: ?>
                    <a href="#" class="btn-detail" style="pointer-events:none; opacity:0.6;">Sudah Terjual</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
function toggleWishlist(propertiId, el) {
  <?php if(!isset($_SESSION['user_id'])): ?>
      window.location.href = "login.php?redirect=index.php";
      return;
  <?php endif; ?>
  
  var xhr = new XMLHttpRequest();
  xhr.open("POST", "pembeli/aksi_wishlist.php", true);
  xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
  xhr.onload = function() {
      var res = this.responseText.trim();
      el.classList.toggle("active");
      el.innerHTML = el.classList.contains("active") ? "❤" : "♡";
      console.log("Wishlist respon:", res);
  };
  xhr.send("properti_id=" + encodeURIComponent(propertiId));
}
</script>

</body>
</html>
