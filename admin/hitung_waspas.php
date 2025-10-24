<?php
include '../includes/koneksi.php';

// Pastikan hanya dijalankan jika tombol ditekan
if (isset($_POST['hitung_waspas'])) {

    // 1️⃣ Ambil data kriteria
    $kriteria = [];
    $qKriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
    while ($row = mysqli_fetch_assoc($qKriteria)) {
        $kriteria[$row['id_kriteria']] = [
            'atribut' => strtolower($row['atribut']),
            'bobot' => $row['bobot']
        ];
    }

    // 2️⃣ Ambil semua nilai properti
    $nilai = [];
    $qNilai = mysqli_query($conn, "SELECT * FROM nilai_properti ORDER BY properti_id, id_kriteria ASC");
    while ($row = mysqli_fetch_assoc($qNilai)) {
        $nilai[$row['properti_id']][$row['id_kriteria']] = $row['nilai'];
    }

    /// 3️⃣ Normalisasi nilai
$normal = [];
foreach ($kriteria as $idk => $krit) {
    $max = 0; 
    $min = PHP_INT_MAX;

    // cari max & min tiap kriteria
    foreach ($nilai as $alt => $n) {
        if (!isset($n[$idk]) || $n[$idk] == 0) continue;
        $v = $n[$idk];
        if ($v > $max) $max = $v;
        if ($v < $min) $min = $v;
    }

    // normalisasi
    foreach ($nilai as $alt => $n) {
        $val = isset($n[$idk]) ? $n[$idk] : 0;

        if ($val == 0) {
            $normal[$alt][$idk] = 0; // kalau kosong, kasih 0
        } else {
            if ($krit['atribut'] == 'benefit') {
                $normal[$alt][$idk] = $max != 0 ? $val / $max : 0;
            } else { // cost
                $normal[$alt][$idk] = $val != 0 ? $min / $val : 0;
            }
        }
    }
}

    // 4️⃣ Hitung WSM dan WPM
    $hasil = [];
    foreach ($nilai as $alt => $n) {
        $WSM = 0;
        $WPM = 1;
        foreach ($kriteria as $idk => $krit) {
            $bobot = $krit['bobot'];
            $WSM += $normal[$alt][$idk] * $bobot;
            $WPM *= pow($normal[$alt][$idk], $bobot);
        }
        $Qi = 0.5 * $WSM + 0.5 * $WPM; // λ = 0.5
        $hasil[$alt] = $Qi;
    }

    // 5️⃣ Hapus hasil lama dan simpan hasil baru
    mysqli_query($conn, "TRUNCATE TABLE hasil_waspas");
    arsort($hasil);
    $rank = 1;
    $tanggal = date('Y-m-d H:i:s');
    foreach ($hasil as $alt => $qi) {
        mysqli_query($conn, "INSERT INTO hasil_waspas (properti_id, nilai_akhir, peringkat, tanggal_hitung)
                             VALUES ('$alt', '$qi', '$rank', '$tanggal')");
        $rank++;
    }

    // 6️⃣ Redirect balik ke halaman ranking dengan notifikasi sukses
    header("Location: ranking.php?status=success");
    exit();
} else {
    header("Location: hasil_waspas.php");
    exit();
}
?>
