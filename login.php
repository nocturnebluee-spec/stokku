<?php
session_start();

// Kalau sudah login, langsung redirect ke index.php
if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Stokku</title>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8faff;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      font-family: 'Poppins', sans-serif;
    }

    .login-card {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
      padding: 40px;
      max-width: 400px;
      width: 100%;
      transition: transform 0.3s ease;
      text-align: center;
    }

    .login-card:hover {
      transform: translateY(-4px);
    }

    .login-title {
      font-weight: 600;
      color: #f89721ff;
      margin-bottom: 30px;
      font-size: 1.6rem;
    }

    .form-control:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
    }

    .btn-login {
      background-color: #3b82f6;
      color: #fff;
      font-weight: 500;
    }

    .btn-login:hover {
      background-color: #2563eb;
    }

    .text-link {
      color: #3b82f6;
      text-decoration: none;
      font-size: 0.9rem;
    }

    .text-link:hover {
      text-decoration: underline;
    }

    .alert {
      padding: 10px 15px;
      margin-bottom: 20px;
      border-radius: 8px;
      font-size: 0.9rem;
    }

    .alert-danger {
      background-color: #ffe5e5;
      color: #d32f2f;
    }

    .alert-success {
      background-color: #e5f4ff;
      color: #0277bd;
    }
  </style>
</head>
<body>

  <div class="login-card">
    <h2 class="login-title">Masuk ke Stokku</h2>

    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-danger">Username atau password salah.</div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] == 'logout_sukses'): ?>
      <div class="alert alert-success">Anda telah berhasil logout.</div>
    <?php endif; ?>

    <form action="proses_login.php" method="POST">
      <div class="mb-3 text-start">
        <label class="form-label">Username</label>
        <input type="text" class="form-control" name="username" required>
      </div>
      <div class="mb-3 text-start">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required>
      </div>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="remember" name="remember">
          <label class="form-check-label" for="remember">Ingat saya</label>
        </div>
        <a href="#" class="text-link">Lupa password?</a>
      </div>
      <button type="submit" class="btn btn-login w-100">Masuk</button>
    </form>

    <p class="mt-3" style="font-size:0.9rem;">
      Belum punya akun? <a href="#" class="text-link">Daftar sekarang</a>
    </p>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
