<?php
include '../includes/koneksi.php';

// Ambil hasil WASPAS terbaru
$query = "SELECT h.*, p.judul 
          FROM hasil_waspas h
          JOIN properti p ON h.properti_id = p.properti_id
          ORDER BY h.nilai_akhir DESC";

$result = mysqli_query($conn, $query);

if(!$result){
    die("Query gagal: " . mysqli_error($conn));
}

$total = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Hasil WASPAS Properti</title>
<style>
body {font-family: Arial, sans-serif; background-color: #f9f9f9; margin: 20px;}
h2 {text-align:center; margin-bottom: 20px;}
table {
    border-collapse: collapse;
    width: 80%;
    margin: auto;
    background-color: #fff;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: center;
}
th {
    background-color: #4CAF50;
    color: white;
}
tr:nth-child(even){background-color: #f2f2f2;}
tr:hover {background-color: #e6f7ff;}
</style>
</head>
<body>
<h2>Hasil Pemeringkatan Properti (WASPAS)</h2>

<?php if($total > 0): ?>
<table>
<tr>
    <th>Peringkat</th>
    <th>Judul Properti</th>
    <th>Skor WASPAS</th>
    <th>Tanggal Hitung</th>
</tr>

<?php
$no = 1;
while($row = mysqli_fetch_assoc($result)) {
    echo "<tr>
            <td>".$no."</td>
            <td>".$row['judul']."</td>
            <td>".number_format($row['nilai_akhir'], 4)."</td>
            <td>".$row['tanggal_hitung']."</td>
          </tr>";
    $no++;
}
?>
</table>
<?php else: ?>
<p style="text-align:center; color:red;">Belum ada hasil WASPAS yang dihitung.</p>
<?php endif; ?>

</body>
</html>
