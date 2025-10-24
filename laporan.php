<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'koneksi.php';

/*
  === FEATURES ===
  - API 1: Get receipt data via ?action=get_receipt&invoice=xxxx
  - API 2: Get summary penjualan via ?action=get_summary&period=hari|minggu|bulan|tahun
  - Default periode = bulan
*/

/* ==============================================
   === 1️⃣ API: STRUK PENJUALAN (GET_RECEIPT) ===
================================================= */
if (isset($_GET['action']) && $_GET['action'] === 'get_receipt') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Terjadi kesalahan.'];

    try {
        if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
            throw new Exception('Sesi tidak valid.');
        }

        $invoice_id = $_GET['invoice'] ?? null;
        if (!$invoice_id) {
            throw new Exception('ID Invoice tidak disediakan.');
        }

        $sql_main = "SELECT p.jual_tanggal, p.total_bayar, u.user_username AS kasir 
                     FROM penjualan p 
                     LEFT JOIN users u ON p.jual_user = u.user_id 
                     WHERE p.jual_invoice = ? LIMIT 1";
        $stmt_main = mysqli_prepare($koneksi, $sql_main);
        mysqli_stmt_bind_param($stmt_main, "s", $invoice_id);
        mysqli_stmt_execute($stmt_main);
        $main_result = mysqli_stmt_get_result($stmt_main)->fetch_assoc();
        if (!$main_result) {
            throw new Exception('Data transaksi tidak ditemukan.');
        }

        $sql_items = "SELECT p.jual_qty, (p.jual_harga_total / p.jual_qty) AS harga_satuan, 
                             p.jual_harga_total, b.barang_nama 
                      FROM penjualan p 
                      JOIN barang b ON p.jual_barang = b.barang_id 
                      WHERE p.jual_invoice = ?";
        $stmt_items = mysqli_prepare($koneksi, $sql_items);
        mysqli_stmt_bind_param($stmt_items, "s", $invoice_id);
        mysqli_stmt_execute($stmt_items);
        $items_result = mysqli_stmt_get_result($stmt_items);
        $items_for_receipt = [];
        while ($item = $items_result->fetch_assoc()) {
            $items_for_receipt[] = $item;
        }

        $receipt_data = [
            'invoice' => $invoice_id,
            'nama_toko' => 'Stokku',
            'alamat_toko' => 'Temanggung',
            'tanggal' => date("d/m/Y H:i", strtotime($main_result['jual_tanggal'])),
            'kasir' => $main_result['kasir'],
            'items' => $items_for_receipt,
            'total_bayar' => (float) $main_result['total_bayar'],
            'uang_bayar' => (float) $main_result['total_bayar'],
            'uang_kembali' => 0
        ];

        $response = ['success' => true, 'data' => $receipt_data];
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }

    echo json_encode($response);
    exit();
}

/* ==============================================
   === 2️⃣ API: SUMMARY PENJUALAN (GET_SUMMARY) ===
================================================= */
if (isset($_GET['action']) && $_GET['action'] === 'get_summary') {
    header('Content-Type: application/json');

    $periode = isset($_GET['periode']) ? $_GET['periode'] : 'bulan';

    switch ($periode) {
        case 'hari':
            $whereClause = "DATE(tanggal) = CURDATE()";
            break;
        case 'minggu':
            $whereClause = "YEARWEEK(tanggal, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'bulan':
            $whereClause = "MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())";
            break;
        case 'tahun':
            $whereClause = "YEAR(tanggal) = YEAR(CURDATE())";
            break;
        default:
            $whereClause = "1"; // semua data
    }

    $sql = "SELECT SUM(total) AS total_penjualan, COUNT(*) AS total_transaksi 
            FROM transaksi 
            WHERE $whereClause";
    $result = $koneksi->query($sql);
    $data = $result ? $result->fetch_assoc() : ['total_penjualan' => 0, 'total_transaksi' => 0];

    echo json_encode([
        'success' => true,
        'periode' => $periode,
        'data' => $data
    ]);
    exit();
}


/* ========== Security checks ========== */
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) { header("Location: login.php"); exit; }
if (!in_array($_SESSION['user_role'], ['admin', 'owner', 'kasir'])) { /* allow kasir too */ die("AKSES DITOLAK."); }

/* ========== Page variables & filters ========== */
$currentPage = 'laporan_analitik';
$periode = $_GET['periode'] ?? 'hari_ini';
$where_clause_penjualan = '';
$stok_condition = '';
$judul_laporan = '';

switch ($periode) {
    case 'minggu_ini':
        $where_clause_penjualan = "WHERE YEARWEEK(p.jual_tanggal, 1) = YEARWEEK(CURDATE(), 1)";
        $stok_condition = "AND YEARWEEK(s.stok_transaksi_terakhir, 1) = YEARWEEK(CURDATE(), 1)";
        $judul_laporan = "Laporan Minggu Ini";
        break;
    case 'bulan_ini':
        $where_clause_penjualan = "WHERE MONTH(p.jual_tanggal) = MONTH(CURDATE()) AND YEAR(p.jual_tanggal) = YEAR(CURDATE())";
        $stok_condition = "AND MONTH(s.stok_transaksi_terakhir) = MONTH(CURDATE()) AND YEAR(s.stok_transaksi_terakhir) = YEAR(CURDATE())";
        $judul_laporan = "Laporan Bulan Ini";
        break;
    default:
        $where_clause_penjualan = "WHERE DATE(p.jual_tanggal) = CURDATE()";
        $stok_condition = "AND DATE(s.stok_transaksi_terakhir) = CURDATE()";
        $judul_laporan = "Laporan Hari Ini";
        break;
}

/* ========== Aggregates (Laba Rugi, stok) ========== */
$laba_rugi = ['total_pendapatan' => 0, 'total_modal' => 0, 'total_keuntungan' => 0];
$sql_laba_rugi = "SELECT SUM(p.jual_harga_total) AS total_pendapatan, SUM(b.barang_harga_beli * p.jual_qty) AS total_modal
                  FROM penjualan p JOIN barang b ON p.jual_barang = b.barang_id {$where_clause_penjualan}";
$result_laba_rugi = mysqli_query($koneksi, $sql_laba_rugi);
if ($result_laba_rugi) {
    $data_lr = mysqli_fetch_assoc($result_laba_rugi);
    $laba_rugi['total_pendapatan'] = $data_lr['total_pendapatan'] ?? 0;
    $laba_rugi['total_modal']     = $data_lr['total_modal'] ?? 0;
    $laba_rugi['total_keuntungan']= $laba_rugi['total_pendapatan'] - $laba_rugi['total_modal'];
}

$total_barang_masuk = 0;
$sql_barang_masuk = "SELECT SUM(s.stok_qty) as total FROM stok s WHERE s.stok_status = 1 {$stok_condition}";
$result_barang_masuk = mysqli_query($koneksi, $sql_barang_masuk);
if ($result_barang_masuk) { $data_masuk = mysqli_fetch_assoc($result_barang_masuk); $total_barang_masuk = $data_masuk['total'] ?? 0; }

$total_barang_keluar = 0;
$sql_barang_keluar = "SELECT SUM(s.stok_qty) as total FROM stok s WHERE s.stok_status = 2 {$stok_condition}";
$result_barang_keluar = mysqli_query($koneksi, $sql_barang_keluar);
if ($result_barang_keluar) { $data_keluar = mysqli_fetch_assoc($result_barang_keluar); $total_barang_keluar = $data_keluar['total'] ?? 0; }

/* ========== Pagination & listing (Penjualan) ========== */
$limit_penjualan = 8;
$limit_masuk = 6;
$limit_keluar = 6;

$page_penjualan = isset($_GET['page_penjualan']) ? (int)$_GET['page_penjualan'] : 1;
$offset_penjualan = ($page_penjualan - 1) * $limit_penjualan;
$sql_total_penjualan = "SELECT COUNT(DISTINCT jual_invoice) as total FROM penjualan p {$where_clause_penjualan}";
$total_penjualan = (int) mysqli_fetch_assoc(mysqli_query($koneksi, $sql_total_penjualan))['total'];
$total_pages_penjualan = max(1, ceil($total_penjualan / $limit_penjualan));

$sql_detail = "SELECT p.jual_invoice, MAX(p.jual_tanggal) as jual_tanggal, MAX(u.user_username) as kasir, SUM(p.jual_qty) as total_item, MAX(p.total_bayar) as total_bayar
               FROM penjualan p LEFT JOIN users u ON p.jual_user = u.user_id
               {$where_clause_penjualan}
               GROUP BY p.jual_invoice
               ORDER BY MAX(p.jual_tanggal) DESC
               LIMIT {$limit_penjualan} OFFSET {$offset_penjualan}";
$result_detail = mysqli_query($koneksi, $sql_detail);
$laporan_penjualan = [];
if ($result_detail) {
    while ($row = mysqli_fetch_assoc($result_detail)) { $laporan_penjualan[] = $row; }
}

/* Barang masuk / keluar listing */
$page_masuk = isset($_GET['page_masuk']) ? (int)$_GET['page_masuk'] : 1;
$offset_masuk = ($page_masuk - 1) * $limit_masuk;
$sql_masuk_detail = "SELECT s.stok_transaksi_terakhir, b.barang_nama, sup.supplier_nama, s.stok_qty
                     FROM stok s
                     LEFT JOIN barang b ON s.stok_barang = b.barang_id
                     LEFT JOIN supplier sup ON s.supplier_id = sup.supplier_id
                     WHERE s.stok_status = 1 {$stok_condition}
                     ORDER BY s.stok_transaksi_terakhir DESC
                     LIMIT {$limit_masuk} OFFSET {$offset_masuk}";
$result_masuk_detail = mysqli_query($koneksi, $sql_masuk_detail);
$laporan_barang_masuk = [];
if ($result_masuk_detail) while ($row = mysqli_fetch_assoc($result_masuk_detail)) $laporan_barang_masuk[] = $row;

$page_keluar = isset($_GET['page_keluar']) ? (int)$_GET['page_keluar'] : 1;
$offset_keluar = ($page_keluar - 1) * $limit_keluar;
$sql_keluar_detail = "SELECT s.stok_transaksi_terakhir, b.barang_nama, s.stok_qty
                      FROM stok s
                      LEFT JOIN barang b ON s.stok_barang = b.barang_id
                      WHERE s.stok_status = 2 {$stok_condition}
                      ORDER BY s.stok_transaksi_terakhir DESC
                      LIMIT {$limit_keluar} OFFSET {$offset_keluar}";
$result_keluar_detail = mysqli_query($koneksi, $sql_keluar_detail);
$laporan_barang_keluar = [];
if ($result_keluar_detail) while ($row = mysqli_fetch_assoc($result_keluar_detail)) $laporan_barang_keluar[] = $row;

/* ========== Categories: safe detection ==========
   We'll try to determine categories dynamically:
   - If column kategori_id exists in barang and kategori table exists -> join kategori
   - Else if column barang_kategori exists -> use distinct values
   - Else single category "Uncategorized"
*/
$categories = []; // each element: ['id'=>..., 'name'=>...]
$has_kategori_table = false;
$has_kategori_column = false;
$has_barang_kategori_col = false;

/* check if kategori table exists */
$check_kategori = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");
if ($check_kategori && mysqli_num_rows($check_kategori) > 0) $has_kategori_table = true;

/* check for kategori_id column */
$chk = mysqli_query($koneksi, "SHOW COLUMNS FROM barang LIKE 'kategori_id'");
if ($chk && mysqli_num_rows($chk) > 0) $has_kategori_column = true;

/* check for barang_kategori column (string label) */
$chk2 = mysqli_query($koneksi, "SHOW COLUMNS FROM barang LIKE 'barang_kategori'");
if ($chk2 && mysqli_num_rows($chk2) > 0) $has_barang_kategori_col = true;

if ($has_kategori_table && $has_kategori_column) {
    $q = "SELECT k.kategori_id AS id, k.kategori_nama AS name, COUNT(b.barang_id) as total_items
          FROM kategori k
          LEFT JOIN barang b ON b.kategori_id = k.kategori_id
          GROUP BY k.kategori_id ORDER BY k.kategori_nama";
    $res = mysqli_query($koneksi, $q);
    if ($res) while ($r = mysqli_fetch_assoc($res)) $categories[] = ['id'=>$r['id'],'name'=>$r['name']];
} elseif ($has_barang_kategori_col) {
    $q = "SELECT DISTINCT COALESCE(NULLIF(barang_kategori,''),'Uncategorized') as name FROM barang ORDER BY name";
    $res = mysqli_query($koneksi, $q);
    if ($res) while ($r = mysqli_fetch_assoc($res)) $categories[] = ['id'=>null,'name'=>$r['name']];
} else {
    // fallback: create single category and group by barang.barang_id? we simply create "All Products"
    $categories[] = ['id'=>null,'name'=>'Semua Kategori'];
}

/* prepare per-category product lists (safe queries) */
$category_tables = []; // ['name'=>..., 'rows'=>[...] ]
foreach ($categories as $cat) {
    if ($cat['id'] !== null) {
        // kategori by id
        $stmt = mysqli_prepare($koneksi, "SELECT barang_id, barang_nama, barang_stok, barang_harga_jual FROM barang WHERE kategori_id = ? LIMIT 200");
        mysqli_stmt_bind_param($stmt, "i", $cat['id']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
    } elseif ($has_barang_kategori_col) {
        $stmt = mysqli_prepare($koneksi, "SELECT barang_id, barang_nama, barang_stok, barang_harga_jual FROM barang WHERE COALESCE(NULLIF(barang_kategori,''),'Uncategorized') = ? LIMIT 200");
        mysqli_stmt_bind_param($stmt, "s", $cat['name']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
    } else {
        $res = mysqli_query($koneksi, "SELECT barang_id, barang_nama, barang_stok, barang_harga_jual FROM barang LIMIT 500");
    }
    $rows = [];
    if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    $category_tables[] = ['name'=>$cat['name'],'rows'=>$rows];
}

/* ========== Chart data (last 7 days) ==========
   We'll aggregate omzet (sum jual_harga_total) and profit (sum jual_harga_total - cost)
*/
$chart_labels = [];
$chart_omzet = [];
$chart_profit = [];

for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[] = date('d M', strtotime($day));
    $sql_day = "SELECT SUM(p.jual_harga_total) AS omzet, SUM(p.jual_harga_total - (b.barang_harga_beli * p.jual_qty)) AS profit
                FROM penjualan p JOIN barang b ON p.jual_barang = b.barang_id
                WHERE DATE(p.jual_tanggal) = '{$day}'";
    $res = mysqli_query($koneksi, $sql_day);
    $row = mysqli_fetch_assoc($res);
    $chart_omzet[] = (float) ($row['omzet'] ?? 0);
    $chart_profit[] = (float) ($row['profit'] ?? 0);
}

/* helper functions */
function format_rupiah($angka) { return "Rp " . number_format($angka ?? 0, 0, ',', '.'); }
function generate_pagination($total_pages, $current_page, $param_name) {
    if ($total_pages <= 1) return '';
    $params = $_GET;
    $html = '<nav><ul class="pagination justify-content-end mt-3">';
    $prev = max(1, $current_page - 1);
    $params[$param_name] = $prev;
    $html .= '<li class="page-item ' . ($current_page <= 1 ? 'disabled' : '') . '"><a class="page-link" href="?' . http_build_query($params) . '">Sebelumnya</a></li>';
    for ($i = 1; $i <= $total_pages; $i++) {
        $params[$param_name] = $i;
        $html .= '<li class="page-item ' . ($i == $current_page ? 'active' : '') . '"><a class="page-link" href="?' . http_build_query($params) . '">' . $i . '</a></li>';
    }
    $next = min($total_pages, $current_page + 1);
    $params[$param_name] = $next;
    $html .= '<li class="page-item ' . ($current_page >= $total_pages ? 'disabled' : '') . '"><a class="page-link" href="?' . http_build_query($params) . '">Berikutnya</a></li>';
    $html .= '</ul></nav>';
    return $html;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>stokku — Laporan Analitik</title>

    <!-- Fonts & icons -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" rel="stylesheet">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <style>
        :root{
            --bg: #f5f6f8;
            --panel: rgba(255,255,255,0.85);
            --glass-border: rgba(200,205,210,0.35);
            --muted: #8b8f98;
            --text: #1f2933;
            --accent: #9aa0a6; /* soft gray accent */
            --shadow: 0 10px 30px rgba(23,25,30,0.06);
            --glass-blur: 8px;
            --radius: 14px;
        }
        *{box-sizing:border-box}
        html,body{height:100%}
        body{
            font-family:'Poppins',sans-serif;
            background: linear-gradient(180deg, #f6f7f9 0%, #eef1f4 100%);
            color:var(--text);
            margin:0;
            -webkit-font-smoothing:antialiased;
            -moz-osx-font-smoothing:grayscale;
            font-size:14px;
        }

        /* Layout */
        .main-wrapper{display:flex;min-height:100vh}
        /* Content area */
        .content-wrap{flex:1;margin-left:300px;padding:28px 36px;}
        .page-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
        .page-title{font-size:20px;font-weight:700}
        .subtitle{color:var(--muted);font-size:13px}

        /* Tabs */
        .nav-tabs .nav-link{
            border-radius:10px !important;
            color:var(--muted);
            padding:8px 14px;
            margin-right:8px;
            border:1px solid transparent;
        }
        .nav-tabs .nav-link.active{
            color:var(--text);
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(250,250,252,0.9));
            border:1px solid var(--glass-border);
            box-shadow:var(--shadow);
        }

        /* KPI cards */
        .kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:18px}
        .kpi-card{
            background:var(--panel);
            border:1px solid var(--glass-border);
            border-radius:12px;padding:14px;
            backdrop-filter: blur(6px);
            box-shadow:none;
            transition:all .14s ease;
        }
        .kpi-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
        .kpi-card .muted{color:var(--muted);font-size:13px}
        .kpi-card h4{margin:6px 0 0;font-weight:700}

        /* Card table style (glass) */
        .card-glass{
            background:var(--panel);
            border-radius:12px;
            border:1px solid var(--glass-border);
            padding:14px;
            box-shadow:none;
            transition:all .12s ease;
            backdrop-filter: blur(var(--glass-blur));
        }
        .card-glass:hover{transform:translateY(-6px);box-shadow:var(--shadow)}

        .table-compact thead th{
            background:transparent;border:0;color:var(--muted);font-weight:700;font-size:12px;text-transform:uppercase;padding:10px 12px;
        }
        .table-compact tbody tr{background:transparent}
        .table-compact tbody td{
            background:rgba(255,255,255,0.9);
            border-radius:10px;padding:11px 12px;border:1px solid var(--glass-border);
            vertical-align:middle;
            transition:all .12s ease;
        }
        .table-compact tbody tr:hover td{transform:translateY(-4px);box-shadow:var(--shadow)}

        /* per-category grid */
        .category-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}

        /* chart container */
        .chart-wrap{height:320px;padding:12px;background:linear-gradient(180deg, rgba(255,255,255,0.9), rgba(250,250,252,0.85));border-radius:12px;border:1px solid var(--glass-border);}

        /* small helpers */
        .text-muted-2{color:var(--muted)}
        .btn-ghost{background:transparent;border:1px solid var(--glass-border);border-radius:10px;padding:6px 12px;color:var(--muted)}
        .no-data{padding:28px;text-align:center;color:var(--muted)}

        @media (max-width: 1200px){
            .kpi-grid{grid-template-columns:repeat(2,1fr)}
            .sidebar{left:12px;right:auto}
            .content-wrap{margin-left:280px;padding:20px}
        }
        @media (max-width: 768px){
            .kpi-grid{grid-template-columns:1fr}
            .content-wrap{margin-left:20px;padding:16px}
            .sidebar{position:relative;width:auto;left:0;top:0;bottom:auto;margin:12px}
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>
    <div class="main-wrapper">
        <!-- left sidebar -->

        <main class="content-wrap">
           <div class="page-header d-flex justify-content-between align-items-center flex-wrap mb-4">
    <div>
        <div class="page-title fw-bold fs-4">Laporan Analitik</div>
        <div class="subtitle text-muted">Detail lengkap</div>
    </div>

    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
        <!-- Tombol filter periode -->
        <a href="?periode=hari" class="btn btn-sm period-btn <?= (strtolower($periode)=='hari') ? 'active-btn btn-danger' : ''; ?>">Hari</a>
        <a href="?periode=minggu" class="btn btn-sm period-btn <?= (strtolower($periode)=='minggu') ? 'active-btn btn-primary' : ''; ?>">Minggu</a>
        <a href="?periode=bulan" class="btn btn-sm period-btn <?= (strtolower($periode)=='bulan') ? 'active-btn btn-success' : ''; ?>">Bulan</a>
        <a href="?periode=tahun" class="btn btn-sm period-btn <?= (strtolower($periode)=='tahun') ? 'active-btn btn-warning' : ''; ?>">Tahun</a>

        <!-- Tombol refresh -->
        <button class="btn btn-sm period-btn" onclick="location.reload();">
            <i class="fas fa-sync"></i> Refresh
        </button>
    </div>
</div>



            <!-- tabs -->
            <ul class="nav nav-tabs mb-3" id="analyticTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">Overview</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="penjualan-tab" data-bs-toggle="tab" data-bs-target="#penjualan" type="button" role="tab">Penjualan</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="masuk-tab" data-bs-toggle="tab" data-bs-target="#masuk" type="button" role="tab">Barang Masuk</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="keluar-tab" data-bs-toggle="tab" data-bs-target="#keluar" type="button" role="tab">Barang Keluar</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="kategori-tab" data-bs-toggle="tab" data-bs-target="#kategori" type="button" role="tab">Per Kategori</button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Overview -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="kpi-grid mb-3">
                        <div class="kpi-card card-glass">
                            <div class="muted">Total Pendapatan</div>
                            <h4><?= format_rupiah($laba_rugi['total_pendapatan']) ?></h4>
                        </div>
                        <div class="kpi-card card-glass">
                            <div class="muted">Total Keuntungan</div>
                            <h4 class="<?= ($laba_rugi['total_keuntungan'] >= 0) ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($laba_rugi['total_keuntungan']) ?></h4>
                        </div>
                        <div class="kpi-card card-glass">
                            <div class="muted">Barang Masuk</div>
                            <h4><?= number_format($total_barang_masuk) ?></h4>
                        </div>
                        <div class="kpi-card card-glass">
                            <div class="muted">Barang Keluar</div>
                            <h4><?= number_format($total_barang_keluar) ?></h4>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-lg-8">
                            <div class="card-glass">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 style="margin:0">Omzet & Keuntungan (7 hari terakhir)</h5>
                                    <div class="text-muted-2 small">Gabungan Bar + Line</div>
                                </div>
                                <div class="chart-wrap">
                                    <canvas id="comboChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
  <div class="card-glass">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 style="margin:0">Ringkasan</h5>
    </div>

    <!-- Tombol Export (kecil) -->
    <div class="mb-2 d-flex gap-1 flex-wrap">
      <button class="btn btn-success btn-sm py-1 px-2" onclick="exportExcel('tabelRingkasan', 'Ringkasan')">
        <i class="fas fa-file-excel"></i>
      </button>
      <button class="btn btn-danger btn-sm py-1 px-2" onclick="exportPDF('tabelRingkasan', 'Ringkasan')">
        <i class="fas fa-file-pdf"></i>
      </button>
      <button class="btn btn-primary btn-sm py-1 px-2" onclick="printTable('tabelRingkasan')">
        <i class="fas fa-print"></i>
      </button>
    </div>

    <!-- Tabel Ringkasan -->
    <table id="tabelRingkasan" class="table table-compact" style="width:100%">
      <tbody>
        <tr>
          <td class="text-muted-2">Total Pendapatan</td>
          <td class="text-end">
            <strong><?= format_rupiah($laba_rugi['total_pendapatan']) ?></strong>
          </td>
        </tr>
        <tr>
          <td class="text-muted-2">Total Modal</td>
          <td class="text-end text-danger">
            <strong><?= format_rupiah($laba_rugi['total_modal']) ?></strong>
          </td>
        </tr>
        <tr>
          <td class="text-muted-2">Keuntungan Bersih</td>
          <td class="text-end">
            <strong class="<?= ($laba_rugi['total_keuntungan'] >= 0) ? 'text-success' : 'text-danger' ?>">
              <?= format_rupiah($laba_rugi['total_keuntungan']) ?>
                    </tbody> 
              </table> 
          </div> 
        </div> 
    </div> 
</div>

           <!-- Penjualan -->
<div class="tab-pane fade" id="penjualan" role="tabpanel">
    <div class="card-glass mb-3">
        <div class="d-flex justify-content-between table-head align-items-center">
            <h5 style="margin:0">Detail Penjualan</h5>
            <div class="text-muted-2 small">Invoice terbaru</div>
        </div>

        <!-- Tombol Export -->
        <div class="mb-2 d-flex gap-2">
            <button class="btn btn-success btn-sm" onclick="exportExcel('tabelPenjualan', 'Penjualan')">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button class="btn btn-danger btn-sm" onclick="exportPDF('tabelPenjualan', 'Penjualan')">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button class="btn btn-primary btn-sm" onclick="printTable('tabelPenjualan')">
                <i class="fas fa-print"></i> Print
            </button>
        </div>

        <div style="padding:14px">
            <table id="tabelPenjualan" class="table table-compact">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th class="text-center">Item</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporan_penjualan)): ?>
                        <tr><td colspan="7" class="no-data">Belum ada data penjualan.</td></tr>
                    <?php else: foreach ($laporan_penjualan as $idx => $laporan): ?>
                        <tr>
                            <td><?= $offset_penjualan + $idx + 1 ?></td>
                            <td><strong><?= htmlspecialchars($laporan['jual_invoice'] ?? '') ?></strong></td>
                            <td><?= date('d M Y, H:i', strtotime($laporan['jual_tanggal'])) ?></td>
                            <td><?= htmlspecialchars($laporan['kasir'] ?? 'N/A') ?></td>
                            <td class="text-center"><?= $laporan['total_item'] ?></td>
                            <td class="text-end"><strong><?= format_rupiah($laporan['total_bayar']) ?></strong></td>
                            <td class="text-center">
                                <button class="btn btn-ghost action-print" data-invoice="<?= htmlspecialchars($laporan['jual_invoice'] ?? '') ?>">
                                    <i class="fas fa-receipt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>

            <?= generate_pagination($total_pages_penjualan, $page_penjualan, 'page_penjualan') ?>
        </div>
    </div>
</div>

               <!-- Barang Masuk -->
<div class="tab-pane fade" id="masuk" role="tabpanel">
    <div class="card-glass mb-3">
        <div class="table-head d-flex justify-content-between align-items-center">
            <h5 style="margin:0">Detail Barang Masuk</h5>
            <div class="text-muted-2 small">Supplier & waktu</div>
        </div>

        <!-- Tombol Export -->
        <div class="mb-2 d-flex gap-2">
            <button class="btn btn-success btn-sm" onclick="exportExcel('tabelBarangMasuk', 'Barang Masuk')">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button class="btn btn-danger btn-sm" onclick="exportPDF('tabelBarangMasuk', 'Barang Masuk')">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button class="btn btn-primary btn-sm" onclick="printTable('tabelBarangMasuk')">
                <i class="fas fa-print"></i> Print
            </button>
        </div>

        <div style="padding:14px">
            <table id="tabelBarangMasuk" class="table table-compact">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Supplier</th>
                        <th class="text-center">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporan_barang_masuk)): ?>
                        <tr><td colspan="5" class="no-data">Belum ada barang masuk.</td></tr>
                    <?php else: foreach ($laporan_barang_masuk as $i => $it): ?>
                        <tr>
                            <td><?= $offset_masuk + $i + 1 ?></td>
                            <td class="text-nowrap"><?= date('d M Y, H:i', strtotime($it['stok_transaksi_terakhir'])) ?></td>
                            <td><?= htmlspecialchars($it['barang_nama'] ?? 'Produk Dihapus') ?></td>
                            <td><?= htmlspecialchars($it['supplier_nama'] ?? '-') ?></td>
                            <td class="text-center"><strong><?= number_format($it['stok_qty']) ?></strong></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?= generate_pagination(max(1, ceil((int)($total_barang_masuk)/$limit_masuk)), $page_masuk, 'page_masuk') ?>
        </div>
    </div>
</div>


              <!-- Barang Keluar -->
<div class="tab-pane fade" id="keluar" role="tabpanel">
    <div class="card-glass mb-3">
        <div class="table-head d-flex justify-content-between align-items-center">
            <h5 style="margin:0">Detail Barang Keluar</h5>
            <div class="text-muted-2 small">Pengeluaran stok</div>
        </div>

        <!-- Tombol Export -->
        <div class="mb-2 d-flex gap-2">
            <button class="btn btn-success btn-sm" onclick="exportExcel('tabelBarangKeluar', 'Barang Keluar')">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button class="btn btn-danger btn-sm" onclick="exportPDF('tabelBarangKeluar', 'Barang Keluar')">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button class="btn btn-primary btn-sm" onclick="printTable('tabelBarangKeluar')">
                <i class="fas fa-print"></i> Print
            </button>
        </div>

        <div style="padding:14px">
            <table id="tabelBarangKeluar" class="table table-compact">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th class="text-center">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporan_barang_keluar)): ?>
                        <tr><td colspan="4" class="no-data">Belum ada barang keluar.</td></tr>
                    <?php else: foreach ($laporan_barang_keluar as $i => $it): ?>
                        <tr>
                            <td><?= $offset_keluar + $i + 1 ?></td>
                            <td class="text-nowrap"><?= date('d M Y, H:i', strtotime($it['stok_transaksi_terakhir'])) ?></td>
                            <td><?= htmlspecialchars($it['barang_nama'] ?? 'Produk Dihapus') ?></td>
                            <td class="text-center"><strong><?= number_format($it['stok_qty']) ?></strong></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?= generate_pagination(max(1, ceil((int)($total_barang_keluar)/$limit_keluar)), $page_keluar, 'page_keluar') ?>
        </div>
    </div>
</div>

<!-- Per Kategori -->
<div class="tab-pane fade" id="kategori" role="tabpanel">
  <div class="card-glass mb-3">
    <div class="table-head d-flex justify-content-between align-items-center">
      <h5 style="margin:0">Produk per Kategori</h5>
      <div class="text-muted-2 small">Dipisah per kategori</div>
    </div>

    <!-- Tombol Export -->
    <div class="mb-2 d-flex gap-2">
      <button class="btn btn-success btn-sm" onclick="exportExcel('tabelKategori', 'Produk per Kategori')">
        <i class="fas fa-file-excel"></i> Export Excel
      </button>
      <button class="btn btn-danger btn-sm" onclick="exportPDF('tabelKategori', 'Produk per Kategori')">
        <i class="fas fa-file-pdf"></i> Export PDF
      </button>
      <button class="btn btn-primary btn-sm" onclick="printTable('tabelKategori')">
        <i class="fas fa-print"></i> Print
      </button>
    </div>

    <div style="padding:14px">
      <div class="category-grid" id="tabelKategori">
        <?php foreach ($category_tables as $cat): ?>
          <div class="card-glass">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 style="margin:0"><?= htmlspecialchars($cat['name']) ?></h6>
              <div class="text-muted-2 small"><?= count($cat['rows']) ?> produk</div>
            </div>
            <?php if (empty($cat['rows'])): ?>
              <div class="no-data">Belum ada produk di kategori ini.</div>
            <?php else: ?>
              <table class="table table-compact">
                <thead>
                  <tr>
                    <th style="width:36px">#</th>
                    <th>Nama Produk</th>
                    <th class="text-center">Stok</th>
                    <th class="text-end">Harga</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($cat['rows'] as $i => $p): ?>
                    <tr>
                      <td><?= $i+1 ?></td>
                      <td><?= htmlspecialchars($p['barang_nama']) ?></td>
                      <td class="text-center"><?= (int)$p['barang_stok'] ?></td>
                      <td class="text-end"><?= format_rupiah($p['barang_harga_jual']) ?></td>
                    </tr>
                  <?php endforeach;?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>


            <!-- Receipt Modal -->
            <div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Detail Struk</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div id="receipt-content" style="font-family: 'Courier New', monospace; font-size:13px"></div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-ghost" data-bs-dismiss="modal">Tutup</button>
                            <button class="btn btn-primary" onclick="window.print();"><i class="fas fa-print"></i> Cetak Struk</button>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

   <!-- Library Export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-style@0.8.13/dist/xlsx-style.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // ==============================
  // 📅 Filter Periode (Hari/Minggu/Bulan/Tahun)
  // ==============================
  const periodButtons = document.querySelectorAll('.btn-period');
  periodButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      periodButtons.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      const periode = this.dataset.period;
      window.location.href = '?periode=' + periode;
    });
  });

  // ==============================
  // 🧾 Modal Struk (AJAX)
  // ==============================
  const receiptModalEl = document.getElementById('receiptModal');
  if(receiptModalEl){
    const receiptModal = new bootstrap.Modal(receiptModalEl);
    const receiptContent = document.getElementById('receipt-content');
    document.querySelectorAll('.action-print').forEach(btn => {
      btn.addEventListener('click', function(){
        const invoice = this.dataset.invoice;
        receiptContent.innerHTML = '<div class="text-muted-2">Memuat data struk...</div>';
        receiptModal.show();
        fetch(`<?php echo basename(__FILE__); ?>?action=get_receipt&invoice=${encodeURIComponent(invoice)}`)
          .then(r => r.json())
          .then(res => {
            if (res.success && res.data) {
              const d = res.data;
              let rows = '';
              d.items.forEach(i => {
                rows += `<div style="display:flex;justify-content:space-between;margin-bottom:6px">
                          <div style="max-width:60%">${i.barang_nama} <br> 
                          <small style="color:#666">${i.jual_qty} x ${new Intl.NumberFormat('id-ID').format(i.harga_satuan)}</small></div>
                          <div style="text-align:right">${new Intl.NumberFormat('id-ID').format(i.jual_harga_total)}</div></div>`;
              });
              receiptContent.innerHTML = `<div style="text-align:center;font-weight:700">${d.nama_toko}</div>
                <div style="text-align:center;font-size:12px;color:#666">${d.alamat_toko}</div>
                <hr>
                <div style="font-size:13px"><div>No. Invoice: ${d.invoice}</div><div>Tanggal: ${d.tanggal}</div><div>Kasir: ${d.kasir}</div></div>
                <hr>
                ${rows}
                <hr>
                <div style="display:flex;justify-content:space-between;font-weight:700"><div>Total</div><div>${new Intl.NumberFormat('id-ID').format(d.total_bayar)}</div></div>
                <div style="display:flex;justify-content:space-between"><div>Tunai</div><div>${new Intl.NumberFormat('id-ID').format(d.uang_bayar)}</div></div>
                <div style="display:flex;justify-content:space-between"><div>Kembali</div><div>${new Intl.NumberFormat('id-ID').format(d.uang_kembali)}</div></div>
                <hr>
                <div style="text-align:center;color:#666;font-size:12px">Terima Kasih Telah Berbelanja!</div>`;
            } else {
              receiptContent.innerHTML = `<div style="color:#c00">${res.message || 'Gagal memuat data.'}</div>`;
            }
          })
          .catch(err => {
            receiptContent.innerHTML = `<div style="color:#c00">Gagal terhubung ke server.</div>`;
            console.error(err);
          });
      });
    });
  }

  // ==============================
  // 🔍 Search Filter
  // ==============================
  const searchInput = document.getElementById('tableSearchInput');
  if(searchInput){
    const reportSections = document.querySelectorAll('.tab-pane');
    const noResultsMessage = document.getElementById('noResultsMessage');
    searchInput.addEventListener('input', function(){
      const q = this.value.trim().toLowerCase();
      if (!q) {
        reportSections.forEach(s=>s.style.display='block'); 
        if(noResultsMessage) noResultsMessage.style.display='none';
        return;
      }
      let visible = 0;
      reportSections.forEach(sec=>{
        const txt = sec.innerText.toLowerCase();
        if(txt.includes(q)){ sec.style.display='block'; visible++; } else { sec.style.display='none'; }
      });
      if(visible===0 && noResultsMessage) noResultsMessage.style.display='block'; 
      else if(noResultsMessage) noResultsMessage.style.display='none';
    });
  }

}); // DOMContentLoaded

// ==============================
// 📊 Chart
// ==============================
const chartLabels = <?= json_encode($chart_labels) ?>;
const chartOmzet = <?= json_encode($chart_omzet) ?>;
const chartProfit = <?= json_encode($chart_profit) ?>;

const ctx = document.getElementById('comboChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: chartLabels,
    datasets: [{
      type: 'bar',
      label: 'Omzet (Rp)',
      data: chartOmzet,
      backgroundColor: 'rgba(107,114,128,0.85)',
      borderRadius: 8,
      maxBarThickness: 36
    },{
      type: 'line',
      label: 'Keuntungan (Rp)',
      data: chartProfit,
      borderColor: '#3b82f6',
      tension: 0.3,
      pointRadius: 4,
      pointBackgroundColor: '#fff',
      pointBorderWidth: 2,
      borderWidth: 2,
      yAxisID: 'y'
    }]
  },
  options: {
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { position: 'top' } },
    scales: {
      x: { grid: { display: false } },
      y: { 
        grid: { color: 'rgba(0,0,0,0.04)' }, 
        ticks: { callback: val => new Intl.NumberFormat('id-ID').format(val) } 
      }
    },
    maintainAspectRatio: false,
  }
});

// ==============================
// 📥 Export Excel (XLSX-Style)
function exportExcel(id, name) {
  const table = document.getElementById(id);
  if(!table){ alert("Tabel tidak ditemukan: "+id); return; }

  const wb = XLSX.utils.book_new();
  const rows = table.querySelectorAll("tr");
  const data = [];

  const header = [];
  rows[0].querySelectorAll("th").forEach(th=>{
    const text = th.textContent.trim();
    if(!/aksi/i.test(text)) header.push(text);
  });
  data.push(header);

  rows.forEach((row, idx)=>{
    if(idx===0) return;
    const rowData = [];
    row.querySelectorAll("td").forEach((td,i)=>{
      if(!/aksi/i.test(header[i]||"")) rowData.push(td.textContent.trim());
    });
    if(rowData.length) data.push(rowData);
  });

  const ws = XLSX.utils.aoa_to_sheet([]);
  const title = name.toUpperCase();
  XLSX.utils.sheet_add_aoa(ws, [[title]], { origin:"A1" });
  XLSX.utils.sheet_add_aoa(ws, data, { origin:"A3" });

  const totalCols = data[0].length;
  ws['!merges'] = [{ s:{r:0,c:0}, e:{r:0,c:totalCols-1} }];

  // Styling judul
  ws['A1'].s = { font:{bold:true,sz:16}, alignment:{horizontal:"center",vertical:"center"} };

  // Styling header
  for(let c=0;c<totalCols;c++){
    const cellAddr = XLSX.utils.encode_cell({r:2,c});
    if(ws[cellAddr]){
      ws[cellAddr].s = {
        font:{bold:true,sz:12},
        alignment:{horizontal:"center",vertical:"center"},
        border:{
          top:{style:"thin",color:{rgb:"C0C0C0"}},
          bottom:{style:"thin",color:{rgb:"C0C0C0"}},
          left:{style:"thin",color:{rgb:"E0E0E0"}},
          right:{style:"thin",color:{rgb:"E0E0E0"}}
        }
      };
    }
  }

  // Styling isi tabel
  for(let r=3;r<data.length+2;r++){
    for(let c=0;c<totalCols;c++){
      const cellAddr = XLSX.utils.encode_cell({r,c});
      if(ws[cellAddr]){
        ws[cellAddr].s = {
          alignment:{horizontal:c===0?"center":c===totalCols-1?"right":"left",vertical:"center"},
          border:{
            top:{style:"thin",color:{rgb:"E0E0E0"}},
            bottom:{style:"thin",color:{rgb:"E0E0E0"}},
            left:{style:"thin",color:{rgb:"E0E0E0"}},
            right:{style:"thin",color:{rgb:"E0E0E0"}}
          }
        };
      }
    }
  }

  // Auto width
  ws['!cols'] = data[0].map((col,i)=>{
    let max = col.length;
    for(let r=1;r<data.length;r++){
      if(data[r][i] && data[r][i].length>max) max=data[r][i].length;
    }
    return {wch:max+2};
  });

  XLSX.writeFile(wb,name.toUpperCase()+".xlsx");
}

// ==============================
// 📥 Export PDF
// ==============================
function exportPDF(id,title){
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('p','pt','a4');
  doc.setFontSize(14);
  doc.text(title,40,40);
  doc.autoTable({
    html:'#'+id,
    startY:60,
    headStyles:{fillColor:[55,71,79],halign:'center',fontStyle:'bold'},
    styles:{fontSize:10,cellPadding:4},
    alternateRowStyles:{fillColor:[240,240,240]},
    margin:{left:40,right:40},
  });
  doc.save(title+'.pdf');
}

// ==============================
// 🖨 Print Table
// ==============================
function printTable(id){
  const html = document.getElementById(id).outerHTML;
  const w = window.open('','','width=900,height=600');
  w.document.write('<html><head><title>Print</title>');
  w.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
  w.document.write('<style>body{font-family:Arial;font-size:12px;padding:20px}table{border-collapse:collapse;width:100%}table th{background-color:#37474f;color:white;text-align:center;font-weight:bold;padding:8px}table td{padding:6px;border:1px solid #ccc}tr:nth-child(even){background-color:#f5f5f5}h2{text-align:center;margin-bottom:20px;font-size:18px}</style>');
  w.document.write('</head><body>');
  w.document.write('<h2>Detail Penjualan (Bulan Ini)</h2>');
  w.document.write(html);
  w.document.write('</body></html>');
  w.document.close();
  w.print();
}
</script>
</body>
</html>

