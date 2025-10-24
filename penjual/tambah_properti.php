<?php
session_start();
include '../includes/koneksi.php';

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$penjual_id = $_SESSION['user_id'];
$notif = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ambil data form
    $judul       = mysqli_real_escape_string($conn, $_POST['judul']);
    $alamat      = mysqli_real_escape_string($conn, $_POST['alamat']);
    $provinsi    = mysqli_real_escape_string($conn, $_POST['provinsi']);
    $kota        = mysqli_real_escape_string($conn, $_POST['kota']);
    $kecamatan   = mysqli_real_escape_string($conn, $_POST['kecamatan']);
    $tipe        = mysqli_real_escape_string($conn, $_POST['tipe']);
    $harga       = (int) preg_replace("/[^0-9]/", "", $_POST['harga']);
    $deskripsi   = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $kategori_id = isset($_POST['kategori_id']) ? (int) $_POST['kategori_id'] : 0;

    $kamar_tidur   = isset($_POST['kamar_tidur']) ? (int) $_POST['kamar_tidur'] : 0;
    $kamar_mandi   = isset($_POST['kamar_mandi']) ? (int) $_POST['kamar_mandi'] : 0;
    $lantai        = isset($_POST['lantai']) ? (int) $_POST['lantai'] : 0;
    $sertifikasi   = mysqli_real_escape_string($conn, $_POST['sertifikasi']);
    $luas_bangunan = isset($_POST['luas_bangunan']) ? (int) $_POST['luas_bangunan'] : 0;
    $luas_tanah    = isset($_POST['luas_tanah']) ? (int) $_POST['luas_tanah'] : 0;

    // insert ke properti
    $query = "INSERT INTO properti 
          (kategori_id, penjual_id, judul, harga, alamat, provinsi, kota, kecamatan, deskripsi, 
           kamar_tidur, kamar_mandi, lantai, sertifikasi, luas_bangunan, luas_tanah, tipe, status, view)
          VALUES 
          ($kategori_id, $penjual_id, '$judul', $harga, '$alamat', '$provinsi', '$kota', '$kecamatan', '$deskripsi',
           $kamar_tidur, $kamar_mandi, $lantai, '$sertifikasi', $luas_bangunan, $luas_tanah, '$tipe', 'tersedia', 0)";


    if (mysqli_query($conn, $query)) {
        $properti_id = mysqli_insert_id($conn);

        // === upload gambar ===
        $base_dir = __DIR__ . "/../images/";  
        $folder_properti = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($judul));
        $folder_tipe     = preg_replace('/[^a-zA-Z0-9-_]/', '_', strtolower($tipe));
        $target_dir      = $base_dir . $folder_properti . "/" . $folder_tipe . "/";

        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        if (!empty($_FILES['gambar']['name'][0])) {
            $total_files = count($_FILES['gambar']['name']);
            $foto_utama_index = isset($_POST['foto_utama']) ? intval($_POST['foto_utama']) : 0;
            $order = isset($_POST['urutan_gambar']) ? explode(",", $_POST['urutan_gambar']) : range(0, $total_files - 1);

            foreach ($order as $urutan => $file_index) {
                if (!isset($_FILES['gambar']['name'][$file_index])) continue;
                $nama_file = time() . "_" . basename($_FILES['gambar']['name'][$file_index]);
                $target_file = $target_dir . $nama_file;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'][$file_index], $target_file)) {
                    $is_utama = ($file_index == $foto_utama_index) ? 1 : 0;
                    $relative_path = "images/$folder_properti/$folder_tipe/$nama_file";
                    $sql_gambar = "INSERT INTO gambar_properti (properti_id, nama_file, urutan, is_utama) 
                                   VALUES ($properti_id, '$relative_path', " . ($urutan+1) . ", $is_utama)";
                    mysqli_query($conn, $sql_gambar);
                }
            }
        }

// === KONVERSI NILAI PROPERTI KE SKALA OTOMATIS ===

// 1️⃣ Harga (C1 - cost): gunakan nilai asli (tanpa dikonversi), 
// karena pembalikan nilai akan dilakukan saat normalisasi
$nilai_harga = $harga;


// 2️⃣ Lokasi (C2 - benefit): semakin strategis semakin tinggi
$lokasi_skor = 2; // default
if (stripos($kecamatan, "Cimahi") !== false || stripos($kota, "Bandung") !== false) {
    $lokasi_skor = 5;
} elseif (stripos($kota, "Padalarang") !== false || stripos($kota, "Lembang") !== false) {
    $lokasi_skor = 4;
} elseif (stripos($kota, "Cililin") !== false) {
    $lokasi_skor = 3;
} else {
    $lokasi_skor = 2; // jauh
}
$nilai_lokasi = $lokasi_skor;

// 3️⃣ Luas bangunan (C3 - benefit): semakin besar semakin tinggi
if ($luas_bangunan >= 120) {
    $nilai_luas = 5;
} elseif ($luas_bangunan >= 100) {
    $nilai_luas = 4;
} elseif ($luas_bangunan >= 80) {
    $nilai_luas = 3;
} elseif ($luas_bangunan >= 60) {
    $nilai_luas = 2;
} else {
    $nilai_luas = 1;
}

// 4️⃣ Kamar tidur (C4 - benefit)
if ($kamar_tidur >= 4) {
    $nilai_kamar = 5;
} elseif ($kamar_tidur == 3) {
    $nilai_kamar = 4;
} elseif ($kamar_tidur == 2) {
    $nilai_kamar = 3;
} elseif ($kamar_tidur == 1) {
    $nilai_kamar = 2;
} else {
    $nilai_kamar = 1;
}

// 5️⃣ Sertifikat (C5 - benefit)
switch (strtoupper($sertifikasi)) {
    case 'SHM': $nilai_sertifikasi = 5; break;
    case 'HGB': $nilai_sertifikasi = 4; break;
    case 'AJB': $nilai_sertifikasi = 3; break;
    case 'GIRIK': $nilai_sertifikasi = 2; break;
    case 'PPJB': $nilai_sertifikasi = 1; break;
    default: $nilai_sertifikasi = 1;
}

// Insert ke tabel nilai_properti
$insert_nilai = "INSERT INTO nilai_properti (properti_id, id_kriteria, nilai) VALUES
                 ($properti_id, 1, $nilai_harga),
                 ($properti_id, 2, $nilai_lokasi),
                 ($properti_id, 3, $nilai_luas),
                 ($properti_id, 4, $nilai_kamar),
                 ($properti_id, 5, $nilai_sertifikasi)";
mysqli_query($conn, $insert_nilai);

        $_SESSION['notif'] = "✅ Properti berhasil ditambahkan!";
header("Location: dashboard_penjual.php");
exit();
    } else {
        $notif = "❌ Gagal menambahkan properti: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tambah Properti</title>
<style>
/* Styling ringkas */
body {font-family: Arial, sans-serif; background:#f8f9fa; padding:30px; display:flex; justify-content:center;}
.form-container {background:#fff; padding:25px; border-radius:10px; box-shadow:0 3px 10px rgba(0,0,0,.1); width:900px;}
h2{text-align:center;margin-bottom:20px}
.form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:15px}
.form-group{display:flex;flex-direction:column}
input,select,textarea{padding:10px;border:1px solid #ccc;border-radius:6px}
textarea{resize:vertical;min-height:80px}
.form-footer{grid-column:span 3;text-align:center}
button{padding:12px 25px;border:none;border-radius:8px;background:#4CAF50;color:#fff;font-size:16px;cursor:pointer}
button:hover{background:#45a049}
.preview-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:10px}
.preview-item img{width:100%;height:120px;object-fit:cover;border-radius:8px;border:2px solid #ccc}
.preview-item:first-child img{border:3px solid #4CAF50}
</style>
</head>
<body>
<div class="form-container">
  <h2>Tambah Properti</h2>
  <?php if (!empty($notif)): ?>
    <div><?php echo $notif; ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <div class="form-group"><label>Judul</label><input type="text" name="judul" required></div>
    <div class="form-group"><label>Harga</label><input type="text" name="harga" id="harga" placeholder="Rp 0" required></div>
    <div class="form-group"><label>Alamat</label><input type="text" name="alamat" required></div>

    <!-- dependent dropdown -->
    <div class="form-group"><label>Provinsi</label><select id="provinsi" name="provinsi" required></select></div>
    <div class="form-group"><label>Kota/Kabupaten</label><select id="kota" name="kota" required disabled></select></div>
    <div class="form-group"><label>Kecamatan</label><select id="kecamatan" name="kecamatan" required disabled></select></div>

    <div class="form-group" style="grid-column:span 3"><label>Deskripsi</label><textarea name="deskripsi" required></textarea></div>

    <div class="form-group"><label>Kamar Tidur</label><input type="number" name="kamar_tidur" min="0"></div>
    <div class="form-group"><label>Kamar Mandi</label><input type="number" name="kamar_mandi" min="0"></div>
    <div class="form-group"><label>Lantai</label><input type="number" name="lantai" min="0"></div>

    <div class="form-group"><label>Luas Bangunan</label><input type="text" name="luas_bangunan"></div>
    <div class="form-group"><label>Luas Tanah</label><input type="text" name="luas_tanah"></div>
    <div class="form-group">
      <label>Sertifikasi</label>
      <select name="sertifikasi" required>
        <option value="SHM">SHM</option><option value="HGB">HGB</option>
        <option value="AJB">AJB</option><option value="Girik">Girik</option>
        <option value="PPJB">PPJB</option>
      </select>
    </div>

   <div class="form-group">
    <label>Kategori</label>
    <select name="kategori_id" required>
      <option value="">-- Pilih Kategori --</option>
      <?php
      $resKat = $conn->query("SELECT * FROM kategori_properti");
      while($kat = $resKat->fetch_assoc()){
          echo '<option value="'.$kat['kategori_id'].'">'.htmlspecialchars($kat['nama_kategori']).'</option>';
      }
      ?>
    </select>
  </div>

    <div class="form-group" style="grid-column:span 3">
      <label>Upload Gambar</label>
      <input type="file" name="gambar[]" id="gambar" multiple accept="image/*" onchange="previewImages(event)">
      <div id="preview-container" class="preview-grid"></div>
      <input type="hidden" name="foto_utama" id="foto_utama" value="0">
    </div>
 
<div class="form-footer"><button type="submit">Simpan</button></div>
</form>
</div>

<script>
// ========================= FORMAT RUPIAH =========================
document.getElementById("harga").addEventListener("keyup", function(e){
  let val = this.value.replace(/[^,\d]/g,""),
      split = val.split(","), sisa = split[0].length % 3,
      rupiah = split[0].substr(0, sisa),
      ribuan = split[0].substr(sisa).match(/\d{3}/gi);
  if(ribuan){
    let sep = sisa ? "." : "";
    rupiah += sep + ribuan.join(".");
  }
  this.value = rupiah ? "Rp " + rupiah : "";
});

// ========================= DATA WILAYAH =========================
const dataWilayah = {
  "Jawa Barat": {
    "Bandung": ["Andir","Antapani","Arcamanik","Astana Anyar","Babakan Ciparay","Bandung Kidul","Bandung Kulon",
    "Bandung Wetan","Batununggal","Bojongloa Kaler","Bojongloa Kidul","Buahbatu","Cibeunying Kaler","Cibeunying Kidul",
    "Cibiru","Cicendo","Cidadap","Cinambo","Coblong","Gedebage","Kiara Condong","Lengkong","Mandalajati","Panyileukan",
    "Rancasari","Regol","Sukajadi","Sukasari","Sumur Bandung","Ujungberung"],
    "Ka.Bandung": ["Arjasari","Baleendah","Banjaran","Bojongsoang","Cangkuang","Cicalengka","Cikancung","Cilengkrang",
    "Cileunyi","Ciparay","Ciwidey","Dayeuhkolot","Ibun","Kertasari","Kutawaringin","Majalaya","Margaasih","Margahayu",
    "Nagreg","Pacet","Paseh","Pasirjambu","Pameungpeuk","Pangalengan","Pamengpeuk","Rancaekek","Rancabali","Solokanjeruk",
    "Soreang (Ibu kota kabupaten)","Ciparay","Katapang"],
    "Kab.Bandung Barat": ["Batujajar","Cihampelas","Cikalongwetan","Cililin","Cipatat","Cipongkor","Cisarua","Gununghalu","Lembang","Ngamprah", "Padalarang", "Parongpong"],
    "Cimahi": ["Cimahi Utara","Cimahi Tengah","Cimahi Selatan"]
  }
};

const provinsiSelect = document.getElementById("provinsi");
const kotaSelect = document.getElementById("kota");
const kecamatanSelect = document.getElementById("kecamatan");

// isi dropdown provinsi dulu
function loadProvinsi() {
  provinsiSelect.innerHTML = "<option value=''>-- Pilih Provinsi --</option>";
  for (const prov in dataWilayah) {
    provinsiSelect.innerHTML += `<option value="${prov}">${prov}</option>`;
  }
}
loadProvinsi();

// saat user pilih provinsi
provinsiSelect.addEventListener("change", function () {
  const provinsi = this.value;
  kotaSelect.innerHTML = "<option value=''>-- Pilih Kota/Kabupaten --</option>";
  kecamatanSelect.innerHTML = "<option value=''>-- Pilih Kecamatan --</option>";
  kecamatanSelect.disabled = true;

  if (provinsi && dataWilayah[provinsi]) {
    for (const kota in dataWilayah[provinsi]) {
      kotaSelect.innerHTML += `<option value="${kota}">${kota}</option>`;
    }
    kotaSelect.disabled = false;
  } else {
    kotaSelect.disabled = true;
  }
});

// saat user pilih kota
kotaSelect.addEventListener("change", function () {
  const provinsi = provinsiSelect.value;
  const kota = this.value;
  kecamatanSelect.innerHTML = "<option value=''>-- Pilih Kecamatan --</option>";

  if (provinsi && kota && dataWilayah[provinsi][kota]) {
    dataWilayah[provinsi][kota].forEach(kec => {
      kecamatanSelect.innerHTML += `<option value="${kec}">${kec}</option>`;
    });
    kecamatanSelect.disabled = false;
  } else {
    kecamatanSelect.disabled = true;
  }
});

// ========================= PREVIEW + DRAG + HAPUS =========================
let selectedFiles = [];
const container = document.getElementById("preview-container");
const urutanInput = document.getElementById("urutan_gambar");
const fileInput = document.getElementById("gambar");

fileInput.addEventListener("change", e => {
  const files = Array.from(e.target.files);
  selectedFiles = [...selectedFiles, ...files];
  renderPreview();
});

function renderPreview(){
  container.innerHTML = "";
  selectedFiles.forEach((file, index) => {
    const reader = new FileReader();
    reader.onload = ev => {
      const item = document.createElement("div");
      item.className = "preview-item";
      item.draggable = true;
      item.dataset.index = index;

      const img = document.createElement("img");
      img.src = ev.target.result;
      item.appendChild(img);

      // Tombol hapus
      const del = document.createElement("button");
      del.className = "delete-btn";
      del.innerHTML = "✕";
      del.onclick = (e) => {
        e.stopPropagation();
        selectedFiles.splice(index, 1);
        renderPreview();
      };
      item.appendChild(del);

      container.appendChild(item);
    };
    reader.readAsDataURL(file);
  });

  setTimeout(() => {
    enableDragDrop();
    highlightMain();
    updateOrder();
  }, 200);
}

function enableDragDrop(){
  let draggedItem = null;

  container.querySelectorAll(".preview-item").forEach(item => {
    item.addEventListener("dragstart", e => {
      draggedItem = item;
      item.classList.add("dragging");
      e.dataTransfer.effectAllowed = "move";
    });

    item.addEventListener("dragend", e => {
      item.classList.remove("dragging");
      draggedItem = null;
      updateSelectedFilesFromDOM();
    });
  });

  container.addEventListener("dragover", e => {
    e.preventDefault();
    const afterElement = getDragAfterElement(container, e.clientY);
    const dragging = container.querySelector(".dragging");
    if (!dragging) return;
    if (afterElement == null) {
      container.appendChild(dragging);
    } else {
      container.insertBefore(dragging, afterElement);
    }
  });

  container.addEventListener("drop", e => {
    e.preventDefault();
    const dragging = container.querySelector(".dragging");
    if (dragging) dragging.classList.remove("dragging");
    updateSelectedFilesFromDOM();
  });
}

function getDragAfterElement(container, y){
  const draggableElements = [...container.querySelectorAll(".preview-item:not(.dragging)")];
  return draggableElements.reduce((closest, child) => {
    const box = child.getBoundingClientRect();
    const offset = y - box.top - box.height / 2;
    if (offset < 0 && offset > closest.offset){
      return { offset: offset, element: child };
    } else {
      return closest;
    }
  }, { offset: Number.NEGATIVE_INFINITY }).element;
}

function updateSelectedFilesFromDOM(){
  const newFiles = [];
  const items = container.querySelectorAll(".preview-item");
  items.forEach(it => {
    const idx = parseInt(it.dataset.index);
    newFiles.push(selectedFiles[idx]);
  });
  selectedFiles = newFiles;
  updateOrder();
  highlightMain();
}

function updateOrder(){
  const order = [];
  container.querySelectorAll(".preview-item").forEach((it, i) => {
    it.dataset.index = i;
    order.push(i);
  });
  urutanInput.value = order.join(",");
}

function highlightMain(){
  container.querySelectorAll("img").forEach(img => img.style.border = "2px solid #ccc");
  const first = container.querySelector("img");
  if (first) first.style.border = "3px solid #4CAF50";
}
</script>

</body>
</html> 