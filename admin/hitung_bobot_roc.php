<?php
include '../includes/koneksi.php';

// Ambil semua data kriteria (urut dari ranking terkecil)
$qKriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY ranking ASC");
$jumlah = mysqli_num_rows($qKriteria);

if ($jumlah > 0) {
    $data_kriteria = [];
    $bobot_awal = [];
    $total_bobot_awal = 0;

    // Simpan data kriteria ke array
    while ($row = mysqli_fetch_assoc($qKriteria)) {
        $data_kriteria[] = $row;
    }

    // 1️⃣ Hitung bobot awal ROC
    foreach ($data_kriteria as $kriteria) {
        $i = $kriteria['ranking'];
        $n = $jumlah;
        $sum = 0;

        for ($j = $i; $j <= $n; $j++) {
            $sum += 1 / $j;
        }

        $bobot = $sum / $n;
        $bobot_awal[$kriteria['id_kriteria']] = $bobot;
        $total_bobot_awal += $bobot;
    }

    // 2️⃣ Normalisasi bobot supaya total = 1
    foreach ($bobot_awal as $id => $bobot) {
        $bobot_normal = $bobot / $total_bobot_awal;
        mysqli_query($conn, "UPDATE kriteria SET bobot = '$bobot_normal' WHERE id_kriteria = '$id'");
    }

    // 3️⃣ Tampilkan hasil
    echo "<h3>✅ Perhitungan bobot ROC selesai!</h3>";
    echo "<p>Total bobot awal (sebelum normalisasi): " . number_format($total_bobot_awal, 4) . "</p>";
    echo "<table border='1' cellpadding='6' cellspacing='0'>
            <tr><th>No</th><th>Nama Kriteria</th><th>Ranking</th><th>Bobot Normalisasi</th></tr>";

    $no = 1;
    $qHasil = mysqli_query($conn, "SELECT nama_kriteria, ranking, bobot FROM kriteria ORDER BY ranking ASC");
    while ($r = mysqli_fetch_assoc($qHasil)) {
        echo "<tr>
                <td>{$no}</td>
                <td>{$r['nama_kriteria']}</td>
                <td>{$r['ranking']}</td>
                <td>" . number_format($r['bobot'], 4) . "</td>
              </tr>";
        $no++;
    }
    echo "</table>";
} else {
    echo "⚠️ Data kriteria belum tersedia.";
}
?>
