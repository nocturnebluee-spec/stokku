<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['user_role'] !== 'admin') {
    die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
}

$currentPage = 'supplier';

$supplier_list = [];
$result = mysqli_query($koneksi, "SELECT * FROM supplier ORDER BY supplier_nama ASC");
if ($result) $supplier_list = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Supplier - Stokku</title>

<!-- Font & Icon -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

<!-- Bootstrap & DataTables CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

<style>
:root {
  --primary-blue: #4361ee;
  --bg-light: #f7f8fc;
  --card-radius: 12px;
}
body { font-family: 'Poppins', sans-serif; background: var(--bg-light); color: #343a40; margin:0; }
.main-wrapper { display:flex; min-height:100vh; }
.main-content { margin-left: 250px; padding: 28px; width: calc(100% - 250px); }
.card { border-radius: var(--card-radius); }
.btn-icon { padding:6px 9px; }
.table thead th { font-weight:600; }
.dataTables_wrapper .dataTables_filter input { width:220px; }
@media (max-width:991px){ .main-content { margin-left:0; width:100%; padding:18px; } }
</style>
</head>
<body>
    <?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="main-wrapper">
  <main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="mb-0">Manajemen Supplier</h3>
      <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
          <i class="fa fa-plus me-1"></i> Tambah Supplier
        </button>
      </div>
    </div>

    <!-- Pesan -->
    <?php
    if (isset($_SESSION['success'])) { 
        echo "<div class='alert alert-success alert-dismissible fade show'>{$_SESSION['success']}<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; 
        unset($_SESSION['success']); 
    }
    if (isset($_SESSION['error'])) { 
        echo "<div class='alert alert-danger alert-dismissible fade show'>{$_SESSION['error']}<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; 
        unset($_SESSION['error']); 
    }
    ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <table id="supplier-table" class="display table table-striped table-hover nowrap" style="width:100%">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Nama Supplier</th>
                <th>Telepon</th>
                <th>Alamat</th>
                <th>Status</th>
                <th style="width:140px">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($supplier_list)): ?>
                <tr><td colspan="6" class="text-center">Belum ada data supplier.</td></tr>
              <?php else: foreach ($supplier_list as $i => $s): ?>
                <tr>
                  <td><?= $i+1 ?></td>
                  <td><?= htmlspecialchars($s['supplier_nama']) ?></td>
                  <td><?= htmlspecialchars($s['supplier_telepon']) ?></td>
                  <td><?= htmlspecialchars($s['supplier_alamat']) ?></td>
                  <td>
                    <?php if($s['supplier_status'] == 1): ?>
                      <span class="badge bg-success">Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Tidak Aktif</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex gap-2">
                      <button class="btn btn-warning btn-sm btn-icon edit-btn"
                              data-bs-toggle="modal" data-bs-target="#editSupplierModal"
                              data-id="<?= $s['supplier_id'] ?>"
                              data-nama="<?= htmlspecialchars($s['supplier_nama']) ?>"
                              data-telepon="<?= htmlspecialchars($s['supplier_telepon']) ?>"
                              data-alamat="<?= htmlspecialchars($s['supplier_alamat']) ?>"
                              data-status="<?= $s['supplier_status'] ?>">
                        <i class="fa fa-edit"></i>
                      </button>
                      <a href="supplier_hapus.php?id=<?= $s['supplier_id'] ?>" 
                         class="btn btn-danger btn-sm btn-icon"
                         onclick="return confirm('Yakin ingin menghapus supplier ini?');">
                        <i class="fa fa-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="addSupplierModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="supplier_simpan.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Supplier Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Supplier</label><input type="text" class="form-control" name="nama" required></div>
          <div class="mb-3"><label class="form-label">No. Telepon</label><input type="text" class="form-control" name="telepon"></div>
          <div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat" rows="3"></textarea></div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
              <option value="1" selected>Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editSupplierModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="supplier_edit.php" method="POST">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Supplier</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Supplier</label><input type="text" class="form-control" name="nama" id="edit_nama" required></div>
          <div class="mb-3"><label class="form-label">No. Telepon</label><input type="text" class="form-control" name="telepon" id="edit_telepon"></div>
          <div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat" id="edit_alamat" rows="3"></textarea></div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" id="edit_status">
              <option value="1">Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Update Data</button></div>
      </form>
    </div>
  </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
  $('#supplier-table').DataTable({
    responsive:true,
    pageLength:10,
    lengthChange:false,
    columnDefs:[{orderable:false, targets:-1}]
  });

  $('#editSupplierModal').on('show.bs.modal', function(event){
    var btn = event.relatedTarget;
    $(this).find('#edit_id').val(btn.dataset.id);
    $(this).find('#edit_nama').val(btn.dataset.nama);
    $(this).find('#edit_telepon').val(btn.dataset.telepon);
    $(this).find('#edit_alamat').val(btn.dataset.alamat);
    $(this).find('#edit_status').val(btn.dataset.status);
  });
});
</script>

</body>
</html>
