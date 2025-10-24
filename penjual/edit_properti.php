<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: ../login.php");
  exit();
}

if (!isset($_GET['id'])) {
  die("❌ Properti tidak ditemukan");
}

$properti_id = intval($_GET['id']);
$user_id = intval($_SESSION['user_id']);

// Ambil data properti
$sql = "SELECT * FROM properti WHERE properti_id=$properti_id AND penjual_id=$user_id";
$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) === 0) {
  die("❌ Akses ditolak");
}
$properti = mysqli_fetch_assoc($result);

// Ambil foto properti
$gambar = mysqli_query($conn, "SELECT * FROM gambar_properti WHERE properti_id=$properti_id ORDER BY urutan ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Edit Properti</title>
<style>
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
.gallery-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:10px}
.gallery-item{position:relative;background:#fafafa;border:2px solid #ccc;border-radius:8px;overflow:hidden;cursor:grab}
.gallery-item img{width:100%;height:120px;object-fit:cover;display:block}
.gallery-item.utama{border:3px solid #4CAF50}
.delete-btn{
  position:absolute;top:5px;right:5px;
  background:rgba(255,0,0,0.8);border:none;
  color:#fff;padding:3px 7px;border-radius:5px;
  cursor:pointer;font-size:13px;
}
</style>
</head>
<body>
<div class="form-container">
  <h2>Edit Properti</h2>

  <?php if (isset($_SESSION['notif'])): ?>
    <div style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:15px;">
      <?= $_SESSION['notif']; unset($_SESSION['notif']); ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="update_properti.php" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="properti_id" value="<?= $properti['properti_id'] ?>">
    <input type="hidden" name="urutan_gambar" id="urutan_gambar">

    <div class="form-group"><label>Judul</label>
      <input type="text" name="judul" value="<?= htmlspecialchars($properti['judul']) ?>" required>
    </div>

    <div class="form-group"><label>Harga</label>
      <input type="text" id="harga" name="harga" value="Rp <?= number_format($properti['harga'],0,',','.') ?>" required>
    </div>

    <div class="form-group"><label>Alamat</label>
      <input type="text" name="alamat" value="<?= htmlspecialchars($properti['alamat']) ?>" required>
    </div>

    <!-- Dropdown wilayah -->
    <div class="form-group"><label>Provinsi</label><select id="provinsi" name="provinsi" required></select></div>
    <div class="form-group"><label>Kota/Kabupaten</label><select id="kota" name="kota" required></select></div>
    <div class="form-group"><label>Kecamatan</label><select id="kecamatan" name="kecamatan" required></select></div>

    <div class="form-group" style="grid-column:span 3"><label>Deskripsi</label>
      <textarea name="deskripsi"><?= htmlspecialchars($properti['deskripsi']) ?></textarea>
    </div>

    <div class="form-group"><label>Kamar Tidur</label><input type="number" name="kamar_tidur" value="<?= $properti['kamar_tidur'] ?>"></div>
    <div class="form-group"><label>Kamar Mandi</label><input type="number" name="kamar_mandi" value="<?= $properti['kamar_mandi'] ?>"></div>
    <div class="form-group"><label>Lantai</label><input type="number" name="lantai" value="<?= $properti['lantai'] ?>"></div>
    <div class="form-group"><label>Luas Bangunan</label><input type="text" name="luas_bangunan" value="<?= $properti['luas_bangunan'] ?>"></div>
    <div class="form-group"><label>Luas Tanah</label><input type="text" name="luas_tanah" value="<?= $properti['luas_tanah'] ?>"></div>

    <div class="form-group">
      <label>Sertifikasi</label>
      <select name="sertifikasi" required>
        <?php $sertifikat = ['SHM','HGB','AJB','Girik','PPJB'];
        foreach($sertifikat as $s){
          $sel = ($properti['sertifikasi']==$s) ? "selected" : "";
          echo "<option value='$s' $sel>$s</option>";
        } ?>
      </select>
    </div>

    <div class="form-group">
      <label>Tipe</label>
      <select name="tipe" required>
        <option value="Rumah Baru" <?= $properti['tipe']=="Rumah Baru"?"selected":"" ?>>Rumah Baru</option>
        <option value="Rumah Second" <?= $properti['tipe']=="Rumah Second"?"selected":"" ?>>Rumah Second</option>
      </select>
    </div>

    <!-- Galeri -->
    <div class="form-footer" style="grid-column:span 3">
      <h3>Foto Properti</h3>
      <div id="gallery" class="gallery-grid">
        <?php while($g = mysqli_fetch_assoc($gambar)): ?>
          <div class="gallery-item <?= $g['is_utama'] ? 'utama' : '' ?>" draggable="true" data-id="<?= $g['gambar_id'] ?>">
            <img src="../<?= htmlspecialchars($g['nama_file']) ?>" alt="Gambar Properti">
            <button type="button" class="delete-btn" onclick="hapusGambar(this, <?= $g['gambar_id'] ?>)">✕</button>
            <input type="hidden" name="gambar_ada[]" value="<?= $g['gambar_id'] ?>">
          </div>
        <?php endwhile; ?>
      </div>
      <input type="hidden" name="hapus_gambar" id="hapus_gambar">
    </div>

    <!-- Upload Baru -->
    <div class="form-group" style="grid-column:span 3">
      <label>Tambah Gambar Baru</label>
      <input type="file" name="gambar[]" id="gambar" multiple accept="image/*" onchange="previewBaru(event)">
      <div id="preview-container" class="gallery-grid"></div>
    </div>

    <div class="form-footer" style="grid-column:span 3">
      <button type="submit">Update Properti</button>
    </div>
  </form>
</div>

<script>
// Format harga
document.getElementById("harga").addEventListener("keyup", function(e){
  let val = this.value.replace(/[^,\d]/g,""),
      split = val.split(","), sisa = split[0].length % 3,
      rupiah = split[0].substr(0,sisa),
      ribuan = split[0].substr(sisa).match(/\d{3}/gi);
  if(ribuan){let sep=sisa?".":""; rupiah+=sep+ribuan.join(".")}
  this.value = rupiah ? "Rp "+rupiah : "";
});

// Data wilayah (bisa kamu ganti dari database)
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
const provSel=document.getElementById("provinsi"),
      kotaSel=document.getElementById("kota"),
      kecSel=document.getElementById("kecamatan");

for(let p in dataWilayah){
  provSel.innerHTML+=`<option value="${p}" ${p=="<?= $properti['provinsi'] ?>"?"selected":""}>${p}</option>`;
}
function loadKota(){
  kotaSel.innerHTML="<option value=''>-- Pilih --</option>";
  kecSel.innerHTML="<option value=''>-- Pilih --</option>";
  if(provSel.value){
    for(let k in dataWilayah[provSel.value]){
      kotaSel.innerHTML+=`<option value="${k}" ${k=="<?= $properti['kota'] ?>"?"selected":""}>${k}</option>`;
    }
  }
}
function loadKec(){
  kecSel.innerHTML="<option value=''>-- Pilih --</option>";
  if(provSel.value && kotaSel.value){
    dataWilayah[provSel.value][kotaSel.value].forEach(k=>{
      kecSel.innerHTML+=`<option value="${k}" ${k=="<?= $properti['kecamatan'] ?>"?"selected":""}>${k}</option>`;
    });
  }
}
provSel.onchange=loadKota;
kotaSel.onchange=loadKec;
loadKota();loadKec();

// Drag & drop galeri
let dragSrc=null;
const gallery=document.getElementById("gallery");
gallery.addEventListener("dragstart",e=>{
  if(e.target.classList.contains("gallery-item")){
    dragSrc=e.target;e.target.style.opacity="0.4";
  }
});
gallery.addEventListener("dragend",e=>{
  e.target.style.opacity="1";updateOrder();
});
gallery.addEventListener("dragover",e=>{
  e.preventDefault();
  const after=getDragAfterElement(gallery,e.clientY);
  if(after==null){gallery.appendChild(dragSrc);}else{gallery.insertBefore(dragSrc,after);}
});
function getDragAfterElement(container,y){
  const els=[...container.querySelectorAll(".gallery-item:not([style*='opacity: 0.4'])")];
  return els.reduce((closest,child)=>{
    const box=child.getBoundingClientRect(),offset=y-box.top-box.height/2;
    if(offset<0&&offset>closest.offset){return {offset:offset,element:child}}else{return closest}
  },{offset:Number.NEGATIVE_INFINITY}).element;
}
function updateOrder(){
  const ids=[];document.querySelectorAll(".gallery-item").forEach(it=>ids.push(it.dataset.id));
  document.getElementById("urutan_gambar").value=ids.join(",");
}

// hapus gambar lama
function hapusGambar(btn,id){
  btn.parentElement.remove();
  const field=document.getElementById("hapus_gambar");
  let val=field.value?field.value.split(","):[];
  val.push(id);
  field.value=val.join(",");
  updateOrder();
}

// Preview upload baru
function previewBaru(event){
  const container=document.getElementById("preview-container");
  container.innerHTML="";
  const files=Array.from(event.target.files);
  files.forEach(file=>{
    const reader=new FileReader();
    reader.onload=e=>{
      const div=document.createElement("div");
      div.className="gallery-item";
      div.innerHTML=`<img src="${e.target.result}" alt="">`;
      container.appendChild(div);
    };
    reader.readAsDataURL(file);
  });
}
</script>
</body>
</html>
