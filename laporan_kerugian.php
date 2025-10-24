<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$currentPage = 'laporan_kerugian';

$sql = "
    SELECT 
        b.barang_nama,
        SUM(s.stok_qty * b.barang_harga_beli) AS total_kerugian
    FROM stok AS s
    JOIN barang AS b ON s.stok_barang = b.barang_id
    WHERE s.stok_keterangan LIKE '%Stock Opname%' AND s.stok_status = 2
    GROUP BY b.barang_nama
    ORDER BY total_kerugian DESC
";
$result = mysqli_query($koneksi, $sql);
$chart_labels = [];
$chart_data = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $chart_labels[] = $row['barang_nama'];
        $chart_data[] = (int)$row['total_kerugian'];
    }
} else {
    die("Query gagal: " . mysqli_error($koneksi));
}

// Ambil data tabel lengkap untuk tabel
$sql_table = "
    SELECT 
        s.stok_transaksi_terakhir,
        b.barang_nama,
        b.barang_kode,
        b.barang_harga_beli,
        s.stok_qty
    FROM stok AS s
    JOIN barang AS b ON s.stok_barang = b.barang_id
    WHERE s.stok_keterangan LIKE '%Stock Opname%' AND s.stok_status = 2
    ORDER BY s.stok_transaksi_terakhir DESC
";
$result_table = mysqli_query($koneksi, $sql_table);
$laporan_data = [];
$total_kerugian = 0;
if ($result_table) {
    $laporan_data = mysqli_fetch_all($result_table, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stokku - Laporan Kerugian Opname</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    :root {
        --primary-blue: #3b82f6;
        --light-grey-bg: #f5f7fa;
        --white: #ffffff;
        --dark-text: #1f2937;
        --light-text: #6b7280;
        --border-color: #e5e7eb;
        --danger-red: #ef4444;
    }

    body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); margin: 0; }
    .main-wrapper { display: flex; }
    .sidebar { width: 250px; background-color: var(--white); padding: 25px; height: 100vh; position: fixed; top: 0; left: 0; border-right: 1px solid var(--border-color); }
    .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
    .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }

    .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 30px; }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .page-header h2 { font-size: 24px; font-weight: 600; }

    .card { border-radius: 16px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); margin-bottom: 30px; }
    .table thead th { position: sticky; top: 0; background-color: var(--white); }
    .table-hover tbody tr:hover { background-color: #f1f5f9; }
    .text-danger { color: var(--danger-red) !important; }
    .total-row { font-size: 1.1rem; font-weight: 600; background-color: #f3f4f6; }
    .badge-total { background-color: var(--danger-red); color: #fff; padding: 0.4rem 0.8rem; border-radius: 8px; font-weight: 600; }
    @media(max-width:768px) { .main-content { margin-left: 0; width: 100%; padding: 15px; } }
</style>
</head>
<body>
<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h2>Laporan Kerugian Stok Opname</h2>
        </div>

        <!-- Grafik Kerugian per Barang -->
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="mb-3">Kerugian per Barang</h5>
                <canvas id="kerugianChart" height="100"></canvas>
            </div>
        </div>

        <!-- Tabel Detail Kerugian -->
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th class="text-center">Jml Hilang/Rusak</th>
                                <th class="text-end">Harga Beli</th>
                                <th class="text-end">Total Kerugian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($laporan_data)): ?>
                                <tr><td colspan="6" class="text-center py-4">Tidak ada data kerugian dari stock opname.</td></tr>
                            <?php else: foreach($laporan_data as $item):
                                $kerugian_item = (int)$item['stok_qty'] * (float)$item['barang_harga_beli'];
                                $total_kerugian += $kerugian_item;
                            ?>
                                <tr>
                                    <td><?= !empty($item['stok_transaksi_terakhir']) ? (new DateTime($item['stok_transaksi_terakhir']))->format('d M Y, H:i') : '-' ?></td>
                                    <td><?= htmlspecialchars($item['barang_kode']) ?></td>
                                    <td><?= htmlspecialchars($item['barang_nama']) ?></td>
                                    <td class="text-center text-danger fw-bold">-<?= (int)$item['stok_qty'] ?></td>
                                    <td class="text-end">Rp <?= number_format($item['barang_harga_beli'], 0, ',', '.') ?></td>
                                    <td class="text-end">Rp <?= number_format($kerugian_item, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="5" class="text-end">TOTAL ESTIMASI KERUGIAN</td>
                                <td class="text-end"><span class="badge-total">Rp <?= number_format($total_kerugian, 0, ',', '.') ?></span></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
const ctx = document.getElementById('kerugianChart').getContext('2d');
const kerugianChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Total Kerugian (Rp)',
            data: <?= json_encode($chart_data) ?>,
            backgroundColor: 'rgba(59,130,246,0.7)',
            borderColor: 'rgba(59,130,246,1)',
            borderWidth: 1,
            borderRadius: 6,
            maxBarThickness: 50
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
        scales: {
            x: { ticks: { autoSkip: false }, grid: { display: false } },
            y: { beginAtZero: true, ticks: { callback: function(value){ return 'Rp ' + value.toLocaleString('id-ID'); } } }
        }
    }
});
</script>
</body>
</html>
