<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Ambil filter dari GET
$keyword = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$kota    = isset($_GET['kota']) ? mysqli_real_escape_string($conn, $_GET['kota']) : '';
$harga_min = isset($_GET['harga_min']) ? intval($_GET['harga_min']) : 0;
$harga_max = isset($_GET['harga_max']) ? intval($_GET['harga_max']) : 0;
$kamar_min = isset($_GET['kamar_min']) ? intval($_GET['kamar_min']) : 0;
$luas_min  = isset($_GET['luas_min']) ? intval($_GET['luas_min']) : 0;
$filter    = isset($_GET['sort']) ? $_GET['sort'] : '';

// Ambil daftar kota unik dari database
$kotaList = [];
$qKota = mysqli_query($conn, "SELECT DISTINCT kota FROM properti WHERE status='tersedia' ORDER BY kota ASC");
while($row = mysqli_fetch_assoc($qKota)) $kotaList[] = $row['kota'];

// Tentukan ORDER BY
$orderBy = "p.tanggal_dibuat DESC";
switch($filter){
    case "harga_asc":  $orderBy = "p.harga ASC"; break;
    case "harga_desc": $orderBy = "p.harga DESC"; break;
    case "kamar":      $orderBy = "p.kamar_tidur DESC"; break;
    case "luas":       $orderBy = "p.luas_bangunan DESC"; break;
}

// Build query
$sql = "SELECT 
            p.*, 
            (SELECT nama_file 
             FROM gambar_properti 
             WHERE properti_id = p.properti_id AND is_utama = 1 
             LIMIT 1) AS nama_file
        FROM properti p
        WHERE p.status='tersedia'";

// Filter keyword
if($keyword !== '') $sql .= " AND (p.judul LIKE '%$keyword%' OR p.kota LIKE '%$keyword%' OR p.provinsi LIKE '%$keyword%')";
// Filter kota
if($kota !== '') $sql .= " AND p.kota='$kota'";
// Filter harga
if($harga_min > 0) $sql .= " AND p.harga >= $harga_min";
if($harga_max > 0) $sql .= " AND p.harga <= $harga_max";
// Filter kamar
if($kamar_min > 0) $sql .= " AND p.kamar_tidur >= $kamar_min";
// Filter luas
if($luas_min > 0) $sql .= " AND p.luas_bangunan >= $luas_min";

$sql .= " AND p.judul IS NOT NULL AND p.judul != '' AND p.harga > 0";
$sql .= " ORDER BY $orderBy";
$qProperti = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Properti</title>
<link rel="stylesheet" href="properti.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* Minimal styling filter */
.search-bar { display: flex; flex-wrap: wrap; gap:10px; margin-bottom:20px; }
.search-bar input, .search-bar select { padding:8px; border-radius:5px; border:1px solid #ccc; }
.search-bar button { padding:8px 15px; background:#4CAF50; color:white; border:none; border-radius:5px; cursor:pointer; }
.search-bar button:hover { background:#45a049; }
</style>
</head>
<body>
<div class="container">
<h1>Daftar Properti</h1>

<!-- Filter Form -->
<form method="get" class="search-bar">
  <input type="text" name="q" placeholder="Cari Properti..." 
         value="<?php echo htmlspecialchars($keyword); ?>">

  <select name="kota">
    <option value="">Semua Kota</option>
    <?php foreach($kotaList as $k): ?>
      <option value="<?php echo htmlspecialchars($k); ?>" 
        <?php if($k==$kota) echo "selected"; ?>>
        <?php echo htmlspecialchars($k); ?>
      </option>
    <?php endforeach; ?>
  </select>

  <div class="input-group">
  <span class="prefix">Rp</span>
  <input type="text" name="harga_min" id="harga_min" class="prefix-space"
         placeholder="Harga Min"
         value="<?php echo $harga_min>0?number_format($harga_min,0,',','.'):''; ?>"
         oninput="formatRupiah(this)">
</div>

<div class="input-group">
  <span class="prefix">Rp</span>
  <input type="text" name="harga_max" id="harga_max" class="prefix-space"
         placeholder="Harga Max"
         value="<?php echo $harga_max>0?number_format($harga_max,0,',','.'):''; ?>"
         oninput="formatRupiah(this)">
</div>

  <input type="number" name="kamar_min" placeholder="Kamar ≥" 
         value="<?php echo $kamar_min>0?$kamar_min:''; ?>">

  <div class="input-group">
    <input type="number" name="luas_min" class="suffix-space"
           placeholder="Luas ≥" 
           value="<?php echo $luas_min>0?$luas_min:''; ?>">
    <span class="suffix">m²</span>
  </div>

  <select name="sort">
    <option value="">Urutkan</option>
    <option value="harga_asc"  <?php if($filter=="harga_asc") echo "selected"; ?>>Harga Termurah</option>
    <option value="harga_desc" <?php if($filter=="harga_desc") echo "selected"; ?>>Harga Termahal</option>
    <option value="kamar"      <?php if($filter=="kamar") echo "selected"; ?>>Kamar Terbanyak</option>
    <option value="luas"       <?php if($filter=="luas") echo "selected"; ?>>Luas Terbesar</option>
  </select>

  <button type="submit"><i class="fa fa-search"></i> Cari</button>
</form>

<!-- Grid Properti -->
<div class="property-grid">
<?php if($qProperti && mysqli_num_rows($qProperti)>0): ?>
    <?php while($p = mysqli_fetch_assoc($qProperti)):
        $id    = (int)$p['properti_id'];
        $judul = htmlspecialchars($p['judul']);
        $img   = !empty($p['nama_file']) ? '../'.$p['nama_file'] : '../assets/img/default.jpg';
        $kota  = htmlspecialchars($p['kota']);
        $prov  = htmlspecialchars($p['provinsi']);
        $harga = number_format($p['harga'],0,',','.');
        $luas  = (int)$p['luas_bangunan'];
        $kamar = (int)$p['kamar_tidur'];
        $status= ucfirst($p['status']);

        $isWish=false;
        $cekW=mysqli_query($conn,"SELECT 1 FROM wishlist WHERE user_id=$user_id AND properti_id=$id LIMIT 1");
        if($cekW && mysqli_num_rows($cekW)>0) $isWish=true;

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
            <img src="<?php echo $img; ?>" alt="<?php echo $judul; ?>">
            <span class="badge status"><?php echo $status; ?></span>
            <button class="badge wishlist <?php echo $isWish?'active':''; ?>" onclick="toggleWishlist(<?php echo $id; ?>, this)">❤</button>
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
            <a href="detail_properti.php?id=<?php echo $id; ?>" class="btn-detail">Detail</a>
            <a href="hubungi.php?id=<?php echo $id; ?>" class="btn-contact">Hubungi</a>
        </div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>Tidak ada properti tersedia.</p>
<?php endif; ?>
</div>
</div>

<script>
function toggleWishlist(propertiId, btn) {
    var xhr=new XMLHttpRequest();
    xhr.open("POST","wishlist_toggle.php",true);
    xhr.setRequestHeader("Content-Type","application/x-www-form-urlencoded");
    xhr.onreadystatechange=function(){
        if(xhr.readyState===4 && xhr.status===200){
            try{
                var data=JSON.parse(xhr.responseText);
                if(data.status==='added') btn.classList.add("active");
                else if(data.status==='removed') btn.classList.remove("active");
                else if(data.status==='not_logged_in') alert("Silakan login terlebih dahulu.");
            }catch(e){ console.error(e); }
        }
    };
    xhr.send("id="+encodeURIComponent(propertiId));
}
</script>
<script>
// Fungsi untuk menambahkan titik pemisah ribuan saat mengetik
function formatRupiah(input) {
  // Hapus semua karakter selain angka
  let value = input.value.replace(/\D/g, '');
  if (value === '') {
    input.value = '';
    return;
  }
  // Format angka jadi ribuan dengan titik
  input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Saat submit form, ubah kembali ke angka murni
document.querySelector('form').addEventListener('submit', function() {
  let min = document.getElementById('harga_min');
  let max = document.getElementById('harga_max');
  min.value = min.value.replace(/\./g, '');
  max.value = max.value.replace(/\./g, '');
});
</script>

</body>
</html>
