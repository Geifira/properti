<?php
session_start();
include 'includes/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login / Register</title>
  <link rel="stylesheet" href="css/login.css">
</head>
<body>
  <div class="background-container">
    <div class="form-section">
      <h2>Login</h2>
      <form action="proses_login.php" method="POST">
        <label for="email">Email / Username</label>
        <input type="text" id="email" name="email" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Login</button>
        <p>Belum punya akun? <a href="register.php">Register di sini</a></p>
      </form>
    </div>
  </div>
</body>
</html>
