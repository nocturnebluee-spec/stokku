<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Navbar Modern</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  <style>
    body {
      background: #f5f6f8;
      margin: 0;
      padding: 0;
    }

    /* Simulasi Sidebar 240px */
    .sidebar {
      width: 240px;
      height: 100vh;
      background: #ffffff;
      position: fixed;
      top: 0;
      left: 0;
    }

    /* Navbar */
    .navbar-modern {
      background: #ffffff;
      border-bottom: 1px solid #e5e5e5;
      height: 56px;
      padding: 0 16px;
      margin-left: 240px; /* Biar ga nutup sidebar */
      width: calc(100% - 240px);
      display: flex;
      align-items: center;
    }

    .search-box {
      background: #f0f2f5;
      border-radius: 8px;
      padding: 6px 12px;
      border: none;
      outline: none;
      width: 200px;
      font-size: 14px;
    }

    .dropdown-menu {
      border-radius: 12px;
      padding: 8px 0;
    }

    .dropdown-item {
      padding: 8px 16px;
      font-size: 14px;
    }

    /* Avatar inisial */
    .avatar-initial {
      width:30px;
      height:30px;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      border-radius:50%;
      background-color:#6c757d;
      color:#fff;
      font-weight:600;
      text-transform: uppercase;
      font-size:14px;
      margin-right:8px;
    }
  </style>
</head>
<body>

<div class="sidebar"></div> <!-- Simulasi Sidebar -->

<nav class="navbar navbar-modern shadow-sm">
  <i class="fa-solid fa-cart-arrow-down me-2" style="color: #FF6F61;"></i> <!-- ORANGE -->
  <span class="fw-bold" style="color: #FF6F61;">Stokku</span> <!-- ORANGE -->



  <div class="ms-auto d-flex align-items-center">

    <!-- Profile -->
    <div class="dropdown">
      <a href="#" class="d-flex align-items-center text-dark text-decoration-none" data-bs-toggle="dropdown">
        <span class="avatar-initial" id="navbar-initial">N</span> <!-- Inisial -->
        <span class="d-none d-sm-inline" id="navbar-username">nanda</span>
      </a>
      <ul class="dropdown-menu dropdown-menu-end shadow">
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-user me-2"></i>Profile</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-gear me-2"></i>Settings</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-bell me-2"></i>Notifications</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="#"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
      </ul>
    </div>

  </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Jika ingin dinamis, bisa ambil dari session PHP misal:
  // const username = "nanda";
  // const initials = username.split(' ').map(n=>n[0]).join('').substring(0,2).toUpperCase();
  // document.getElementById('navbar-initial').textContent = initials;
  // document.getElementById('navbar-username').textContent = username;
</script>
</body>
</html>
