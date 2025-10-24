<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: index.html");
    exit;
}
$currentPage = 'dashboard';

function formatUang($number, $symbol = 'Rp ') {
    return $symbol . number_format($number, 0, ',', '.');
}

// ================== DATA GRAFIK ==================
$periode = $_GET['periode'] ?? 'Bulan';
$where_clause = '';
switch (strtolower($periode)) {
    case 'hari': $where_clause = "WHERE DATE(jual_tanggal) = CURDATE()"; break;
    case 'minggu': $where_clause = "WHERE YEARWEEK(jual_tanggal, 1) = YEARWEEK(CURDATE(), 1)"; break;
    case 'tahun': $where_clause = "WHERE YEAR(jual_tanggal) = YEAR(CURDATE())"; break;
    case 'bulan':
    default: $where_clause = "WHERE MONTH(jual_tanggal) = MONTH(CURDATE()) AND YEAR(jual_tanggal) = YEAR(CURDATE())"; break;
}

$total_pendapatan_grafik = 0;
$sql_pendapatan_filter = "SELECT SUM(jual_harga_total) as total FROM penjualan {$where_clause}";
$result_pendapatan_filter = mysqli_query($koneksi, $sql_pendapatan_filter);
if ($result_pendapatan_filter) {
    $data = mysqli_fetch_assoc($result_pendapatan_filter);
    $total_pendapatan_grafik = $data['total'] ?? 0;
}

$sales_chart_data = ['labels' => [], 'subscribers' => [], 'new_visitors' => [], 'active_users' => []];

$sql_sales_chart = "SELECT DATE_FORMAT(jual_tanggal, '%b') as bulan, 
                           SUM(jual_harga_total) as total
                    FROM penjualan {$where_clause}
                    GROUP BY MONTH(jual_tanggal), bulan 
                    ORDER BY MONTH(jual_tanggal)";
$result_sales_chart = mysqli_query($koneksi, $sql_sales_chart);
if ($result_sales_chart) {
    while($row = mysqli_fetch_assoc($result_sales_chart)) {
        $sales_chart_data['labels'][] = $row['bulan'];
        // pecah total jadi 3 dataset dummy
        $sales_chart_data['subscribers'][] = (float)$row['total'] * 0.4;
        $sales_chart_data['new_visitors'][] = (float)$row['total'] * 0.3;
        $sales_chart_data['active_users'][] = (float)$row['total'] * 0.6;
    }
}

// ================== WIDGET ==================
$jumlah_transaksi_hari_ini = 0;
$sql_transaksi_today = "SELECT COUNT(DISTINCT jual_invoice) as total FROM penjualan WHERE DATE(jual_tanggal) = CURDATE()";
$result_transaksi_today = mysqli_query($koneksi, $sql_transaksi_today);
if ($result_transaksi_today) {
    $data = mysqli_fetch_assoc($result_transaksi_today);
    $jumlah_transaksi_hari_ini = $data['total'] ?? 0;
}

$total_penjualan_semua = 0;
$sql_penjualan_semua = "SELECT SUM(jual_harga_total) as total FROM penjualan";
$result_penjualan_semua = mysqli_query($koneksi, $sql_penjualan_semua);
if ($result_penjualan_semua) {
    $data = mysqli_fetch_assoc($result_penjualan_semua);
    $total_penjualan_semua = $data['total'] ?? 0;
}

// ================== TOP PRODUCTS ==================
$top_products_data = ['labels' => [], 'values' => []];
$total_penjualan_bulan_ini = 0;

$sql_all_products_month = "
    SELECT
        b.barang_nama,
        SUM(p.jual_harga_total) as total_penjualan
    FROM penjualan p
    JOIN barang b ON p.jual_barang = b.barang_id
    WHERE MONTH(p.jual_tanggal) = MONTH(CURDATE()) AND YEAR(p.jual_tanggal) = YEAR(CURDATE())
    GROUP BY p.jual_barang
    ORDER BY total_penjualan DESC";

$result_all_products = mysqli_query($koneksi, $sql_all_products_month);
$all_products = [];
if ($result_all_products) {
    while($row = mysqli_fetch_assoc($result_all_products)) {
        $all_products[] = $row;
        $total_penjualan_bulan_ini += $row['total_penjualan'];
    }
}

$top_3_products = array_slice($all_products, 0, 3);
$other_products = array_slice($all_products, 3);
$other_total = 0;
foreach($other_products as $product) {
    $other_total += $product['total_penjualan'];
}

foreach($top_3_products as $product) {
    $top_products_data['labels'][] = $product['barang_nama'];
    $top_products_data['values'][] = (float)$product['total_penjualan'];
}

if ($other_total > 0) {
    $top_products_data['labels'][] = 'Lainnya';
    $top_products_data['values'][] = (float)$other_total;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Stokku - Dashboard</title>

<!-- Fonts & icons -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<style>
:root{
    --bg: #f9fafb;
    --panel: #ffffff;
    --muted: #6b7280;
    --text: #1f2937;
    --soft-border: #e5e7eb;
    --card-shadow: 0 6px 20px rgba(31,41,51,0.06);
    --btn-shadow-hover: 0 8px 22px rgba(31,41,51,0.12);
    --radius: 12px;

    /* Warna utama */
    --red: #4d50fcff;
    --blue: #4d50fcff;
    --pink: #4d50fcff;
    --yellow: #4d50fcff;
    --green: #4d50fcff;
}
/* Reset & base */
*{box-sizing:border-box}
body{
    font-family: 'Poppins', sans-serif;
    background: var(--bg);
    color: var(--text);
    margin:0;
    font-size:14px;
}

/* Layout */
.main-wrapper{display:flex; min-height:100vh;}

/* main content */
.main-content{margin-left:250px;padding:28px 32px;width:100%}
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
.page-title{font-size:20px;font-weight:700}

/* Widgets */
.widget-row{display:flex;gap:18px;flex-wrap:wrap;margin-bottom:18px}
.widget-card{
    border-radius:12px;padding:18px;min-width:180px;
    color:#fff;font-weight:600;box-shadow:var(--card-shadow);
}
.widget-card h5{font-size:13px;margin:0;opacity:0.9}
.widget-card .value{font-size:22px;font-weight:700;margin-top:6px}
.widget-card.red{background:var(--red);}
.widget-card.blue{background:var(--blue);}
.widget-card.pink{background:var(--pink);}
.widget-card.yellow{background:var(--yellow);}
.widget-card.green{background:var(--green);}

/* Chart container */
.chart-card{
    background:var(--panel);
    border-radius:12px;
    border:1px solid var(--soft-border);
    padding:14px;
    box-shadow:var(--card-shadow);
}
.chart-wrap{height:300px;}

/* Table */
.card-table{
    background:var(--panel);
    border-radius:12px;
    border:1px solid var(--soft-border);
    box-shadow:var(--card-shadow);
}
.card-table .card-header{border-bottom:1px solid var(--soft-border);padding:12px 16px}
.table-hover tbody tr:hover{background:#fef9c3;} /* kuning soft hover */
</style>
</head>
<body>

<?php include 'navbar.php'; ?>
<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
       <!-- HEADER DASHBOARD -->
<div class="page-header d-flex justify-content-between align-items-center flex-wrap mb-4"
     style="border-bottom: 1px solid rgba(200,200,200,0.2); padding-bottom: 10px;">

    <!-- KIRI: Judul -->
    <div class="mb-2 mb-md-0">
        <div class="page-title fw-semibold fs-4">Dashboard</div>
        <div class="subtitle text-muted small">Ringkasan & Statistik</div>
    </div>

    <!-- KANAN: Tombol Periode + Refresh -->
    <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
        <a href="?periode=hari" class="btn btn-sm period-btn <?= (strtolower($periode)=='hari')?'active-btn btn-danger':''; ?>">Hari</a>
        <a href="?periode=minggu" class="btn btn-sm period-btn <?= (strtolower($periode)=='minggu')?'active-btn btn-primary':''; ?>">Minggu</a>
        <a href="?periode=bulan" class="btn btn-sm period-btn <?= (strtolower($periode)=='bulan')?'active-btn btn-success':''; ?>">Bulan</a>
        <a href="?periode=tahun" class="btn btn-sm period-btn <?= (strtolower($periode)=='tahun')?'active-btn btn-warning':''; ?>">Tahun</a>

        <button class="btn btn-sm period-btn" onclick="location.reload();">
            <i class="fas fa-sync"></i> Refresh
        </button>
    </div>
</div>


        <!-- Widgets -->
        <div class="widget-row">
            <div class="widget-card red">
                <h5>Penjualan (periode)</h5>
                <div class="value"><?= formatUang($total_pendapatan_grafik) ?></div>
                <div style="font-size:13px;margin-top:8px">Jumlah transaksi hari ini: <?= (int)$jumlah_transaksi_hari_ini ?></div>
            </div>
            <div class="widget-card blue">
                <h5>Total Transaksi Hari Ini</h5>
                <div class="value"><?= (int)$jumlah_transaksi_hari_ini ?></div>
                <div style="font-size:13px;margin-top:8px">Ringkasan transaksi</div>
            </div>
            <div class="widget-card green">
                <h5>Total Penjualan Semua Waktu</h5>
                <div class="value"><?= formatUang($total_penjualan_semua) ?></div>
                <div style="font-size:13px;margin-top:8px">Akun & laporan</div>
            </div>
        </div>

        <!-- Chart -->
        <div class="chart-card mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div style="font-weight:600">Grafik Penjualan</div>
                <div style="color:var(--muted);font-size:13px">Visualisasi berwarna</div>
            </div>
            <div class="chart-wrap">
                <?php if (empty($sales_chart_data['labels'])): ?>
                    <div class="text-center text-muted" style="padding-top:80px">Belum ada data penjualan</div>
                <?php else: ?>
                    <canvas id="salesChart" style="height:100%"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top products -->
        <div class="card-table mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div style="font-weight:600">Top Produk Bulan Ini</div>
                <div style="color:var(--muted);font-size:13px">Pembagian penjualan</div>
            </div>
            <div style="padding:16px">
                <?php if (empty($top_products_data['values'])): ?>
                    <div class="text-center text-muted">Belum ada data produk</div>
                <?php else: ?>
                    <div class="row align-items-center">
                        <div class="col-md-8" style="min-height:160px">
                            <canvas id="topProductsChart"></canvas>
                        </div>
                        <div class="col-md-4 doughnut-legend">
                            <ul>
                                <?php
                                $colors = ['#ff8f8fff','#87b1f5ff','#f581bbff','#ffcd78ff','#6be799ff','rgba(160, 126, 239, 1)'];
                                foreach ($top_products_data['labels'] as $i => $label) {
                                    $col = $colors[$i % count($colors)];
                                    echo '<li><span style="display:inline-block;width:12px;height:12px;background:'.$col.';border-radius:3px;margin-right:8px"></span>' . htmlspecialchars($label) . '</li>';
                                }
                                ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Chart data from PHP
const salesLabels = <?= json_encode($sales_chart_data['labels']) ?>;
const salesA = <?= json_encode($sales_chart_data['subscribers']) ?>;
const salesB = <?= json_encode($sales_chart_data['new_visitors']) ?>;
const salesC = <?= json_encode($sales_chart_data['active_users']) ?>;

// SALES CHART (warna cerah)
if (document.getElementById('salesChart')) {
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: salesLabels,
            datasets: [
                {
                    label: 'Dataset A',
                    data: salesA,
                    borderColor: '#fc8585ff',
                    backgroundColor: 'rgba(239,68,68,0.15)',
                    fill: true, tension: 0.5, pointRadius: 3
                },
                {
                    label: 'Dataset B',
                    data: salesB,
                    borderColor: '#81b1feff',
                    backgroundColor: 'rgba(59,130,246,0.15)',
                    fill: true, tension: 0.5, pointRadius: 3
                },
                {
                    label: 'Dataset C',
                    data: salesC,
                    borderColor: '#81f0aaff',
                    backgroundColor: 'rgba(34,197,94,0.15)',
                    fill: true, tension: 0.5, pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        color: '#374151',
                        boxWidth: 12,
                        boxHeight: 6,
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const n = context.raw || 0;
                            return new Intl.NumberFormat('id-ID').format(n);
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#374151' } },
                y: {
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: {
                        color: '#374151',
                        callback: function(val) { return new Intl.NumberFormat('id-ID').format(val); }
                    }
                }
            }
        }
    });
}

// TOP PRODUCTS DOUGHNUT
if (document.getElementById('topProductsChart')) {
    const ctx2 = document.getElementById('topProductsChart').getContext('2d');
    const topLabels = <?= json_encode($top_products_data['labels']) ?>;
    const topData = <?= json_encode($top_products_data['values']) ?>;
    const colorfulColors = ['#f89090ff','#96b7edff','#f88dc3ff','#f9d089ff','#97f1b8ff','#b69cf3ff'];
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: topLabels,
            datasets: [{
                data: topData,
                backgroundColor: colorfulColors,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: { legend: { display: false } }
        }
    });
}
</script>
</body>
</html>
