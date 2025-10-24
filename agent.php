<?php
include 'includes/koneksi.php';

// Ambil data agen (penjual) + jumlah properti yang dijual
$sql = "
SELECT 
    u.user_id,
    u.nama_lengkap AS nama,
    u.alamat AS kota,
    u.no_hp AS wa,
    u.foto_profil AS foto,
    u.deskripsi,
    COUNT(p.properti_id) AS total_properti,
    COALESCE(SUM(CASE 
        WHEN LOWER(p.tipe) = 'rumah baru' THEN 1 
        ELSE 0 END), 0) AS rumah_baru,
    COALESCE(SUM(CASE 
        WHEN LOWER(p.tipe) = 'rumah second' THEN 1 
        ELSE 0 END), 0) AS rumah_second
FROM user u
LEFT JOIN properti p ON p.penjual_id = u.user_id
WHERE u.role = 'penjual' AND u.status = 'aktif'
GROUP BY u.user_id
ORDER BY u.tanggal_dibuat DESC
";


$result = $conn->query($sql);
$agen_list = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $agen_list[] = [
            'nama' => $row['nama'] ?: '-',
            'jabatan' => 'Agen Properti',
            'kota' => $row['kota'] ?: '-',
            'rumah_baru' => $row['rumah_baru'],
            'rumah_second' => $row['rumah_second'],
            'foto' => $row['foto'] ?: 'profil_default.jpg', // hanya nama file-nya
            'wa' => $row['wa'] ?: '',
            'deskripsi' => $row['deskripsi'] ?: ''
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Agen</title>
    <link rel="stylesheet" href="css/agent.css">
</head>
<body>
<div class="header-top">
    <!-- Kiri -->
    <div class="header-left">
        <img src="images/agent.jpg" alt="Icon Agen">
        <div class="header-text">
            <h1>Cari Agen</h1>
            <p>Temukan agen properti terpercaya sesuai kebutuhanmu.</p>
        </div>
    </div>

    <!-- Search bar (lebih dekat ke kiri) -->
    <div class="search-bar">
        <span class="icon">🔍</span>
        <input type="text" id="searchInput" placeholder="Tulis Nama Agen Yang Anda Cari...">
        <select id="filterKota">
        <option value="">Semua Kota</option>
        <option value="Bandung">Bandung</option>
        <option value="Bandung Barat">Bandung Barat</option>
        <option value="Cimahi">Cimahi</option>
    </select>
        </select>
        <button onclick="searchAgen()">Cari</button>
    </div>
</div>

    <!-- 🔹 Cards Agen -->
    <div class="cards" id="cardsContainer">
        <?php if(!empty($agen_list)): ?>
            <?php foreach($agen_list as $agen): ?>
            <div class="card">
                <div class="card-header">
                    <img src="images/profil/<?= htmlspecialchars($agen['foto']); ?>" 
                    alt="<?= htmlspecialchars($agen['nama']); ?>" 
                    onerror="this.src='images/default.jpg';">

                    <div class="info">
                        <h3><?= $agen['nama'] ?> <span class="verified">&#10004;</span></h3>
                        <p><?= $agen['jabatan'] ?></p>
                        <small><?= $agen['kota'] ?></small>
                    </div>
                </div>
                <div class="card-body">
                    <div class="properti">
                        <div>
                            <h2><?= $agen['rumah_baru'] ?></h2>
                            <p>Rumah Baru</p>
                        </div>
                        <div>
                            <h2><?= $agen['rumah_second'] ?></h2>
                            <p>Rumah Second</p>
                        </div>
                    </div>
                    <a class="wa-button" href="https://wa.me/<?= $agen['wa'] ?>" target="_blank">WhatsApp</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Tidak ada agen ditemukan.</p>
        <?php endif; ?>
    </div>
</div>
   
<script>
  // normalisasi string: lowercase, hapus karakter non-alfanumerik, collapse spasi
  function normalize(s) {
    if (!s) return '';
    return s.toString()
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, '') // hapus punctuation
            .replace(/\s+/g, ' ')       // collapse multiple spaces
            .trim();
  }

  function searchAgen() {
    const inputNamaRaw = document.getElementById('searchInput').value;
    const filterKotaRaw = document.getElementById('filterKota').value;
    const inputNama = normalize(inputNamaRaw);
    const filterKota = normalize(filterKotaRaw);

    const cards = document.querySelectorAll('.card');

    cards.forEach(card => {
      // ambil nama & kota dari card, lalu normalisasi
      const namaElem = card.querySelector('h3');
      const kotaElem = card.querySelector('small');

      const namaText = namaElem ? normalize(namaElem.innerText) : '';
      const kotaText = kotaElem ? normalize(kotaElem.innerText) : '';

      // cek kecocokan
      const cocokNama = inputNama === '' || namaText.indexOf(inputNama) !== -1;
      const cocokKota = filterKota === '' || kotaText.indexOf(filterKota) !== -1;

      // tampilkan/hide
      if (cocokNama && cocokKota) {
        card.style.display = ''; // biarkan CSS default (flex)
      } else {
        card.style.display = 'none';
      }
    });
  }

  // event: klik tombol, juga auto saat ketik/change
  document.getElementById('btnSearch').addEventListener('click', searchAgen);
  document.getElementById('searchInput').addEventListener('input', searchAgen);
  document.getElementById('filterKota').addEventListener('change', searchAgen);

  // OPTIONAL debug helper: jika tetap bermasalah, buka console untuk melihat data
  // function debugList() {
  //   document.querySelectorAll('.card').forEach((c,i) => {
  //     console.log(i, c.querySelector('h3')?.innerText, '=>', c.querySelector('small')?.innerText);
  //   });
  // }
  // debugList();
</script>
</body>
</html>

