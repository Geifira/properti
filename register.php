<?php
include 'includes/koneksi.php';
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register</title>
  <link rel="stylesheet" href="css/login.css">
</head>

<body>

  <div class="background-container">
    <div class="overlay"></div>
    
    <div class="form-section">
      <h2>Register</h2>
      <form action="proses_registrasi.php" method="POST">
        
        <label for="nama_lengkap">Nama Lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" required>  
      
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <!-- Password -->
        <label for="password">Password</label>
        <div class="password-container">
          <input type="password" id="password" name="password" required>
          <span class="toggle-password" onclick="togglePassword('password', this)">👁️</span>
        </div>

        <!-- Konfirmasi Password -->
        <label for="confirm_password">Konfirmasi Password</label>
        <div class="password-container">
          <input type="password" id="confirm_password" name="confirm_password" required>
          <span class="toggle-password" onclick="togglePassword('confirm_password', this)">👁️</span>
        </div>
        
        <!-- Role -->
        <label for="role">Registrasi Sebagai</label>
        <select name="role" required>
          <option value="pembeli">Pembeli</option>
          <option value="penjual">Penjual</option>
        </select>

        <button type="submit">Register</button>
      </form>

      <p>Sudah punya akun? <a href="login.php">Login disini</a></p>
    </div>
  </div>

  <!-- JavaScript untuk Toggle Mata -->
  <script>
    function togglePassword(id, el) {
      const input = document.getElementById(id);
      if (input.type === "password") {
        input.type = "text";
        el.textContent = "🙈";
      } else {
        input.type = "password";
        el.textContent = "👁️";
      }
    }
  </script>

</body>
</html>
