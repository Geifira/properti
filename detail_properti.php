<?php
session_start();
include 'includes/koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID properti tidak ditemukan.");
}

$properti_id = intval($_GET['id']);

// ambil data properti
$sql_properti = "SELECT * FROM properti WHERE properti_id = $properti_id";
$result_properti = mysqli_query($conn, $sql_properti);

if (!$result_properti || mysqli_num_rows($result_properti) === 0) {
    die("Properti tidak ditemukan.");
}

$properti = mysqli_fetch_assoc($result_properti);

// ambil data penjual
$penjual = null;
if (isset($properti['penjual_id'])) {
    $penjual_id = intval($properti['penjual_id']);
    $sql_penjual = "SELECT nama, email, no_hp FROM user WHERE id = $penjual_id";
    $result_penjual = mysqli_query($conn, $sql_penjual);
    if ($result_penjual && mysqli_num_rows($result_penjual) > 0) {
        $penjual = mysqli_fetch_assoc($result_penjual);
    }
}

// ambil semua gambar properti
$sql_gambar = "SELECT * FROM gambar_properti WHERE properti_id = $properti_id";
$result_gambar = mysqli_query($conn, $sql_gambar);
$gambar_list = [];
if ($result_gambar && mysqli_num_rows($result_gambar) > 0) {
    while ($row = mysqli_fetch_assoc($result_gambar)) {
        $gambar_list[] = $row['nama_file'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Properti</title>
    <style>
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .detail-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }

        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .gallery img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .gallery img:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        /* === Modal Foto === */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1000;
            background: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            max-width: 80vw;
            max-height: 85vh;
            object-fit: contain;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(255,255,255,0.3);
        }

        .close {
            position: absolute;
            top: 25px;
            right: 35px;
            color: white;
            font-size: 35px;
            font-weight: bold;
            cursor: pointer;
            z-index: 1100;
        }

        .prev, .next {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-size: 45px;
            font-weight: bold;
            cursor: pointer;
            user-select: none;
            padding: 10px 18px;
            z-index: 1100;
        }

        .prev:hover, .next:hover { color: #ccc; }
        .prev { left: 25px; }
        .next { right: 25px; }

        .btn-group {
            margin-top: 25px;
        }

        .btn-group a {
            display: inline-block;
            margin-right: 12px;
            margin-bottom: 10px;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #fff;
        }

        .btn-group a.inquiry-btn {
            background: linear-gradient(135deg, #007bff, #0056b3);
        }

        .btn-group a.booking-btn {
            background: linear-gradient(135deg, #28a745, #1e7e34);
        }

        .btn-group a.wa-btn {
            background: #25D366;
        }
    </style>
</head>
<body>

<div class="detail-container">
    <h2><?php echo htmlspecialchars($properti['judul']); ?></h2>

    <!-- Gallery Foto -->
    <?php if (!empty($gambar_list)): ?>
        <div class="gallery">
            <?php foreach ($gambar_list as $index => $gambar): ?>
                <img src="<?php echo htmlspecialchars($gambar); ?>" 
                     alt="Foto Properti"
                     onclick="openModal(<?php echo $index; ?>)">
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p><em>Tidak ada foto untuk properti ini.</em></p>
    <?php endif; ?>

    <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($properti['alamat']); ?></p>
    <p><strong>Harga:</strong> Rp<?php echo number_format($properti['harga'], 0, ',', '.'); ?></p>
    <p><strong>Luas Tanah:</strong> <?php echo htmlspecialchars($properti['luas_tanah']); ?> m²</p>
    <p><strong>Luas Bangunan:</strong> <?php echo htmlspecialchars($properti['luas_bangunan']); ?> m²</p>
    <p><strong>Kamar Tidur:</strong> <?php echo htmlspecialchars($properti['kamar_tidur']); ?></p>
    <p><strong>Kamar Mandi:</strong> <?php echo htmlspecialchars($properti['kamar_mandi']); ?></p>
    <p><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($properti['deskripsi'])); ?></p>

    <h3>Informasi Penjual</h3>
    <?php if ($penjual): ?>
        <p><strong>Nama:</strong> <?php echo htmlspecialchars($penjual['nama']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($penjual['email']); ?></p>
        <?php if (!empty($penjual['no_hp'])): ?>
            <p><strong>No HP:</strong> <?php echo htmlspecialchars($penjual['no_hp']); ?></p>
        <?php endif; ?>
    <?php else: ?>
        <p>Data penjual tidak tersedia.</p>
    <?php endif; ?>

    <div class="btn-group">
    <a href="<?php echo isset($_SESSION['user_id']) 
        ? 'inquiry.php?properti_id='.$properti_id.'&penerima_id='.$properti['penjual_id'] 
        : 'login.php'; ?>" class="inquiry-btn">
        Hubungi Penjual
    </a>

    <a href="<?php echo isset($_SESSION['user_id']) 
        ? 'form_booking.php?properti_id='.$properti_id 
        : 'login.php'; ?>" class="booking-btn">
        Booking Kunjungan
    </a>

    <?php if (!empty($penjual['no_hp'])): ?>
        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $penjual['no_hp']); ?>?text=Halo%20saya%20tertarik%20dengan%20properti%20<?php echo urlencode($properti['judul']); ?>" 
           target="_blank" class="wa-btn">
           Hubungi via WhatsApp
        </a>
    <?php endif; ?>
    </div>
</div>

<!-- Modal -->
<div id="modal" class="modal">
    <span class="close" onclick="closeModal()">&times;</span>
    <span class="prev" onclick="changeSlide(-1)">&#10094;</span>
    <img class="modal-content" id="modalImage">
    <span class="next" onclick="changeSlide(1)">&#10095;</span>
</div>

<script>
    const images = <?php echo json_encode($gambar_list); ?>;
    let currentIndex = 0;

    function openModal(index) {
        const modal = document.getElementById("modal");
        const modalImage = document.getElementById("modalImage");
        currentIndex = index;
        modalImage.src = images[index];
        modal.style.display = "flex";
    }

    function closeModal() {
        document.getElementById("modal").style.display = "none";
    }

    function changeSlide(n) {
        currentIndex += n;
        if (currentIndex < 0) currentIndex = images.length - 1;
        if (currentIndex >= images.length) currentIndex = 0;
        document.getElementById("modalImage").src = images[currentIndex];
    }
</script>

</body>
</html>
