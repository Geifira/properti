<?php
session_start();
include 'includes/koneksi.php';

// cek login
$logged_in = isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'pembeli';

// Ambil daftar kota unik dari tabel properti untuk dropdown
$kotaList = array();
$resKota = mysqli_query($conn, "SELECT DISTINCT kota FROM properti WHERE kota IS NOT NULL AND kota != '' ORDER BY kota ASC");
if ($resKota) {
    while ($r = mysqli_fetch_assoc($resKota)) {
        $kotaList[] = $r['kota'];
    }
}

// Query properti
$query = "
  SELECT p.*, g.nama_file AS gambar
  FROM properti p
  LEFT JOIN gambar_properti g 
    ON p.properti_id = g.properti_id AND g.is_utama = 1
  WHERE 1=1
";

// Filter Kota
if (!empty($_GET['kota'])) {
    $kota = mysqli_real_escape_string($conn, $_GET['kota']);
    $query .= " AND p.kota = '$kota'";
}

// Filter Tipe
if (!empty($_GET['tipe'])) {
    $tipe = mysqli_real_escape_string($conn, $_GET['tipe']);
    $query .= " AND p.tipe = '$tipe'";
}

// Filter Kamar Tidur
if (!empty($_GET['kamar_tidur'])) {
    $kamar = (int)$_GET['kamar_tidur'];
    $query .= " AND p.kamar_tidur >= $kamar";
}

// Filter Harga
if (!empty($_GET['harga'])) {
    if ($_GET['harga'] == '<500') {
        $query .= " AND p.harga < 500000000";
    } elseif ($_GET['harga'] == '500-1000') {
        $query .= " AND p.harga BETWEEN 500000000 AND 1000000000";
    } elseif ($_GET['harga'] == '>1000') {
        $query .= " AND p.harga > 1000000000";
    }
}

$result = mysqli_query($conn, $query);

// Fungsi aman untuk teks
function safe($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pencarian Canggih</title>
<link rel="stylesheet" href="css/pencarian_canggih.css">
</head>
<body>

<div class="container">
    <h1>Daftar Properti</h1>

    <!-- Form Filter -->
    <form method="GET">
        <select name="kota">
            <option value="">Pilih Kota</option>
            <?php foreach ($kotaList as $k): ?>
                <option value="<?php echo safe($k); ?>" <?php echo (isset($_GET['kota']) && $_GET['kota'] == $k) ? 'selected' : ''; ?>>
                    <?php echo safe($k); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="tipe">
            <option value="">Tipe Properti</option>
            <option value="Rumah Baru" <?php echo (isset($_GET['tipe']) && $_GET['tipe']=='Rumah Baru') ? 'selected' : ''; ?>>Rumah Baru</option>
            <option value="Rumah Second" <?php echo (isset($_GET['tipe']) && $_GET['tipe']=='Rumah Second') ? 'selected' : ''; ?>>Rumah Second</option>
        </select>

        <select name="kamar_tidur">
            <option value="">Jumlah Kamar Tidur</option>
            <option value="1" <?php echo (isset($_GET['kamar_tidur']) && $_GET['kamar_tidur']=='1')?'selected':''; ?>>1+</option>
            <option value="2" <?php echo (isset($_GET['kamar_tidur']) && $_GET['kamar_tidur']=='2')?'selected':''; ?>>2+</option>
            <option value="3" <?php echo (isset($_GET['kamar_tidur']) && $_GET['kamar_tidur']=='3')?'selected':''; ?>>3+</option>
        </select>

        <select name="harga">
            <option value="">Range Harga</option>
            <option value="<500" <?php echo (isset($_GET['harga']) && $_GET['harga']=='<500')?'selected':''; ?>>Di bawah 500jt</option>
            <option value="500-1000" <?php echo (isset($_GET['harga']) && $_GET['harga']=='500-1000')?'selected':''; ?>>500jt - 1M</option>
            <option value=">1000" <?php echo (isset($_GET['harga']) && $_GET['harga']=='>1000')?'selected':''; ?>>Di atas 1M</option>
        </select>

        <button type="submit">Cari Sekarang</button>
    </form>

    <!-- Properti Grid -->
    <div class="property-grid">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)):
                // ambil id safe (kompatibilitas)
                if (isset($row['properti_id'])) $id = $row['properti_id'];
                elseif (isset($row['id'])) $id = $row['id'];
                else $id = '';

                // judul
                if (isset($row['judul'])) $judul = safe($row['judul']);
                elseif (isset($row['nama'])) $judul = safe($row['nama']);
                else $judul = '-';

                // kota / provinsi
                if (isset($row['kota'])) $kota = safe($row['kota']);
                else $kota = (isset($row['kecamatan']) ? safe($row['kecamatan']) : '-');

                if (isset($row['provinsi'])) $prov = safe($row['provinsi']);
                else $prov = (isset($row['province']) ? safe($row['province']) : '-');

                // tipe/harga/kamar/luas/status
                $tipe = isset($row['tipe']) ? safe($row['tipe']) : 'Rumah Baru';
                $harga = isset($row['harga']) ? (float)$row['harga'] : 0;
                $kamar_tidur = isset($row['kamar_tidur']) ? (int)$row['kamar_tidur'] : 0;
                $kamar_mandi = isset($row['kamar_mandi']) ? (int)$row['kamar_mandi'] : 0;
                $luas = isset($row['luas']) ? $row['luas'] : 60;
                $status = isset($row['status']) ? safe($row['status']) : 'Tersedia';

                // gambar utama
                $gambar = 'assets/img/default.jpg';
                if ($id !== '') {
                    $resImg = $conn->query("SELECT nama_file FROM gambar_properti WHERE properti_id=".(int)$id." AND is_utama=1 LIMIT 1");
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
            <div class="property-card">
                <div class="card-img">
                    <img src="<?php echo $gambar; ?>" alt="<?php echo $judul; ?>" onerror="this.src='assets/img/default.jpg'">
                    <span class="badge status"><?php echo $status; ?></span>

                    <?php if ($logged_in): ?>
                    <button type="button" class="badge wishlist" onclick="toggleWishlist('<?php echo htmlspecialchars($id); ?>', this)">❤</button>
                    <?php else: ?>
                        <button type="button" class="badge wishlist" data-requires-login="true">❤</button>
                    <?php endif; ?>

                    <span class="badge new"><?php echo $tipe; ?></span>
                </div>

                <div class="property-info">
                    <h3><?php echo $judul; ?></h3>
                    <p class="rating"><?php echo $ratingStars; ?></p>
                    <p class="lokasi"><?php echo $kota . ' - ' . $prov; ?></p>
                    <p class="harga">Rp <?php echo number_format($harga,0,',','.'); ?></p>
                    <p class="detail"><?php echo $luas; ?> m² · <?php echo $kamar_tidur; ?> KT · <?php echo $kamar_mandi; ?> KM</p>
                </div>

                <div class="actions">
                    <a href="detail_properti.php?id=<?php echo urlencode($id); ?>" class="btn-detail">Detail</a>
                    <a href="hubungi.php?id=<?php echo urlencode($id); ?>" class="btn-hubungi">Hubungi</a>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center">Tidak ada properti ditemukan.</p>
        <?php endif; ?>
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
      el.classList.toggle("active");
      el.innerHTML = el.classList.contains("active") ? "❤" : "♡";
  };
  xhr.send("properti_id=" + encodeURIComponent(propertiId));
}
</script>

</body>
</html>
