<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($currentPage)) {
    $currentPage = '';
}

$user_role = $_SESSION['user_role'] ?? 'tamu'; 
?>
<!-- Fonts & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
body {
    font-family: 'Inter', sans-serif;
    background: #f8f9fa;
}

/* Sidebar Container */
.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #ffffff; /* PUTIH */
    display: flex;
    flex-direction: column;
    box-shadow: 2px 0 8px rgba(0,0,0,0.05);
    padding: 16px 0;
}

/* Logo */
.sidebar-header {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    padding: 0 10px 10px 10px;
}
.sidebar-logo {
    width: 100px;
    height: auto;
    object-fit: contain; /* gambar tetap proporsional */
}


/* Scroll Menu */
.sidebar-menu-scrollable {
    flex: 1;
    overflow-y: auto;
    padding: 0 12px;
}
.sidebar-menu-title {
    font-size: 12px;
    font-weight: 600;
    color: #a3a3a3;
    margin: 16px 8px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

/* Nav Items */
.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}
.sidebar-nav li {
    margin-bottom: 10px;
}
.sidebar-nav .nav-link {
    display: flex;
    align-items: center;
    padding: 12px 16px;
    color: #555;
    text-decoration: none;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    background: #ffffff; /* Putih polos */
    border: 1px solid rgba(0,0,0,0.05);
    transition: all 0.25s ease;
}
.sidebar-nav .nav-link i {
    margin-right: 10px;
    font-size: 16px;
    color: #4e73df; /* Ikon biru */
}
.sidebar-nav .nav-link:hover {
    background: rgba(78,115,223,0.08); /* Soft hover biru */
    color: #4e73df;
}
.sidebar-nav .nav-link:hover i {
    color: #4e73df;
}
.sidebar-nav .nav-link.active {
    background: #4e73df; /* BIRU SOLID */
    color: #fff;
    font-weight: 600;
    border: 1px solid #4e73df;
}
.sidebar-nav .nav-link.active i {
    color: #fff;
}

/* Footer */
.sidebar-footer {
    border-top: 1px solid rgba(0,0,0,0.05);
    padding: 12px 16px;
}
.sidebar-footer .nav-link {
    background: transparent;
    border: none;
    padding: 10px;
    color: #000000ff;
}
.sidebar-footer .nav-link:hover {
    background: rgba(220,53,69,0.1);
}
</style>


<aside class="sidebar">
    <!-- Header -->
    <div class="sidebar-header">
        <img src="stokku.png" alt="Logo Stokku" class="sidebar-logo">
    </div>

    <!-- Menu -->
    <div class="sidebar-menu-scrollable">
        <h6 class="sidebar-menu-title">Menu</h6>
        <ul class="sidebar-nav">
            <?php if ($user_role == 'admin'): ?>
                <li><a href="index.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>"><i class="bi bi-house-door"></i> Dashboard</a></li>
                <li><a href="produk.php" class="nav-link <?= ($currentPage == 'produk') ? 'active' : '' ?>"><i class="bi bi-box-seam"></i> Produk</a></li>
                <li><a href="kategori.php" class="nav-link <?= ($currentPage == 'kategori') ? 'active' : '' ?>"><i class="bi bi-tags"></i> Kategori</a></li>
                <li><a href="supplier.php" class="nav-link <?= ($currentPage == 'supplier') ? 'active' : '' ?>"><i class="bi bi-truck"></i> Supplier</a></li>
                <li><a href="inventory.php" class="nav-link <?= ($currentPage == 'inventory') ? 'active' : '' ?>"><i class="bi bi-archive"></i> Inventory</a></li>
                <li><a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>"><i class="bi bi-cash-stack"></i> POS</a></li>
                <li><a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan') ? 'active' : '' ?>"><i class="bi bi-bar-chart-line"></i> Laporan</a></li>
                <li><a href="manajemen.php" class="nav-link <?= ($currentPage == 'user') ? 'active' : '' ?>"><i class="bi bi-people"></i> User</a></li>
            <?php elseif ($user_role == 'kasir'): ?>
                <li><a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>"><i class="bi bi-cash-stack"></i> POS</a></li>
            <?php elseif ($user_role == 'owner'): ?>
                <li><a href="dashboard.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>"><i class="bi bi-house-door"></i> Dashboard</a></li>
                <li><a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan') ? 'active' : '' ?>"><i class="bi bi-bar-chart-line"></i> Laporan</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Footer -->
    <div class="sidebar-footer">
        <ul class="sidebar-nav">
            <li><a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>
</aside>
