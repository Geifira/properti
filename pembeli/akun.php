<?php
session_start();
include '../includes/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$user_id = intval($_SESSION['user_id']);

// ambil data user
$q = mysqli_query($conn, "SELECT * FROM user WHERE user_id=$user_id LIMIT 1");
$user = mysqli_fetch_assoc($q);

// proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = mysqli_real_escape_string($conn, $_POST['username']);
    $email     = mysqli_real_escape_string($conn, $_POST['email']);
    $nama      = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $alamat    = mysqli_real_escape_string($conn, $_POST['alamat']);
    $no_hp     = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $role      = ($_POST['role'] === 'penjual') ? 'penjual' : 'pembeli';

    // validasi username unik
    $qCheckUsername = mysqli_query($conn, "SELECT user_id FROM user WHERE username='$username' AND user_id != $user_id");
    if (mysqli_num_rows($qCheckUsername) > 0) $error = "Username sudah digunakan!";

    // validasi email unik
    $qCheckEmail = mysqli_query($conn, "SELECT user_id FROM user WHERE email='$email' AND user_id != $user_id");
    if (mysqli_num_rows($qCheckEmail) > 0) $error = "Email sudah digunakan!";

    // foto
    $foto = $user['foto_profil'];
    if (!isset($error) && !empty($_FILES['foto_profil']['name'])) {
        $target_dir = "../images/profil/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);
        $newName = "profil_" . $user_id . "." . strtolower($ext);
        $target_file = $target_dir . $newName;

        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
            $foto = $newName;
        }
    }

    // password
    $passwordUpdate = "";
    if (!isset($error) && !empty($_POST['password']) && !empty($_POST['password_confirm'])) {
        if ($_POST['password'] === $_POST['password_confirm']) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $passwordUpdate = ", password='$password_hash'";
        } else {
            $error = "Password tidak sama!";
        }
    }

    // update user
    if (!isset($error)) {
        mysqli_query($conn, "UPDATE user SET 
            username='$username',
            email='$email',
            nama_lengkap='$nama',
            alamat='$alamat',
            no_hp='$no_hp',
            deskripsi='$deskripsi',
            role='$role',
            foto_profil='$foto'
            $passwordUpdate
            WHERE user_id=$user_id
        ");
        header("Location: akun.php?success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Akun Saya</title>
    <link rel="stylesheet" href="akun.css">
</head>
<body>
<div class="akun-container">
    <h1>Akun Saya</h1>

    <?php if (isset($_GET['success'])): ?>
        <p class="alert success">✅ Perubahan berhasil disimpan</p>
    <?php elseif (isset($error)): ?>
        <p class="alert error">❌ <?php echo $error; ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="akun-form">
        <div class="akun-left">
            <div class="foto-profil">
                <img id="previewFoto" 
                     src="<?php echo !empty($user['foto_profil']) ? '../images/profil/'.$user['foto_profil'] : '../assets/img/avatar.png'; ?>" 
                     alt="Foto Profil">
                <input type="file" name="foto_profil" id="fotoInput" accept="image/*" hidden>
                <label for="fotoInput" class="edit-foto">✎</label>
            </div>

            <script>
                document.getElementById('fotoInput').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        document.getElementById('previewFoto').src = URL.createObjectURL(file);
                    }
                });
            </script>

            <p>Kamu mendaftar sebagai:</p>
            <label><input type="radio" name="role" value="pembeli" <?php echo ($user['role']=='pembeli'?'checked':''); ?>> Pembeli</label>
            <label><input type="radio" name="role" value="penjual" <?php echo ($user['role']=='penjual'?'checked':''); ?>> Penjual</label>
        </div>

        <div class="akun-right">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>">
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <input type="text" name="alamat" value="<?php echo htmlspecialchars($user['alamat']); ?>">
            </div>
            <div class="form-group">
                <label>No. Telepon</label>
                <input type="text" name="no_hp" value="<?php echo htmlspecialchars($user['no_hp']); ?>">
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi"><?php echo htmlspecialchars($user['deskripsi']); ?></textarea>
            </div>
            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="password">
            </div>
            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="password_confirm">
            </div>
            <div class="form-actions">
                <a href="dasboard.php" class="btn-cancel">Batal</a>
                <button type="submit" class="btn-save">Simpan Perubahan</button>
            </div>
        </div>
    </form>
</div>
</body>
</html>
