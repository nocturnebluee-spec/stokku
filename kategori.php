<?php
session_start();
require_once 'koneksi.php'; 

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

$currentPage = 'kategori'; 

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_kategori'])) {
        $nama = mysqli_real_escape_string($koneksi, $_POST['kategori_name']);
        $status = (int)$_POST['kategori_status'];

        if (!empty($nama)) {
            $sql = "INSERT INTO kategori (kategori_name, kategori_status) VALUES ('$nama', '$status')";
            if (mysqli_query($koneksi, $sql)) {
                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil ditambahkan.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menambahkan kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
             $pesan = "<div class='alert alert-warning alert-dismissible fade show'>Nama kategori tidak boleh kosong.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }

    if (isset($_POST['edit_kategori'])) {
        $id = (int)$_POST['kategori_id'];
        $nama = mysqli_real_escape_string($koneksi, $_POST['kategori_name']);
        $status = (int)$_POST['kategori_status'];

        if (!empty($nama) && $id > 0) {
            $sql = "UPDATE kategori SET kategori_name = '$nama', kategori_status = '$status' WHERE kategori_id = $id";
            if (mysqli_query($koneksi, $sql)) {
                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil diperbarui.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal memperbarui kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
             $pesan = "<div class='alert alert-warning alert-dismissible fade show'>Data tidak lengkap untuk pembaruan.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id > 0) {
        $sql = "DELETE FROM kategori WHERE kategori_id = $id";
         if (mysqli_query($koneksi, $sql)) {
            header("Location: kategori.php?status=deleted");
            exit;
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menghapus kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

if(isset($_GET['status']) && $_GET['status'] == 'deleted'){
    $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
}

$daftar_kategori = [];
$sql = "SELECT kategori_id, kategori_name, kategori_status FROM kategori ORDER BY kategori_id DESC";
$result = mysqli_query($koneksi, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $daftar_kategori[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Stokku - Manajemen Kategori</title>

<!-- Font & Icon -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<!-- Bootstrap & DataTables CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

<style>
:root{
  --primary-blue: #4361ee;
  --bg-light: #f7f8fc;
  --card-radius: 12px;
}
body { font-family: 'Poppins', sans-serif; background: var(--bg-light); color: #343a40; margin:0; }
.main-wrapper { display:flex; min-height:100vh; }
.main-content { margin-left: 250px; padding: 28px; width: calc(100% - 250px); }
.card { border-radius: var(--card-radius); }
.table thead th { font-weight:600; }
.btn-icon { padding:6px 9px; }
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
      <h3 class="mb-0">Manajemen Kategori</h3>
      <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
          <i class="fa fa-plus me-1"></i> Tambah Kategori
        </button>
      </div>
    </div>

    <?php echo $pesan; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <table id="add-row" class="display table table-striped table-hover nowrap" style="width:100%">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Nama Kategori</th>
                <th>Status</th>
                <th style="width:120px">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftar_kategori)): ?>
                <tr><td colspan="4" class="text-center">Belum ada data kategori.</td></tr>
              <?php else: foreach ($daftar_kategori as $index => $kategori): ?>
                <tr>
                  <td><?php echo $index + 1; ?></td>
                  <td><?php echo htmlspecialchars($kategori['kategori_name']); ?></td>
                  <td>
                    <?php if ($kategori['kategori_status'] == 1): ?>
                      <span class="badge bg-success">Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Tidak Aktif</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex gap-2">
                      <button class="btn btn-warning btn-sm btn-icon edit-btn"
                              data-bs-toggle="modal" data-bs-target="#editModal"
                              data-id="<?php echo $kategori['kategori_id']; ?>"
                              data-name="<?php echo htmlspecialchars($kategori['kategori_name']); ?>"
                              data-status="<?php echo $kategori['kategori_status']; ?>">
                        <i class="fa fa-edit"></i>
                      </button>
                      <a href="kategori.php?action=delete&id=<?php echo $kategori['kategori_id']; ?>" 
                         class="btn btn-danger btn-sm btn-icon"
                         onclick="return confirm('Yakin ingin menghapus kategori ini secara permanen?');">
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
<div class="modal fade" id="tambahModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="kategori.php">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Kategori Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="kategori_name" class="form-label">Nama Kategori</label>
            <input type="text" class="form-control" id="kategori_name" name="kategori_name" required>
          </div>
          <div class="mb-3">
            <label for="kategori_status" class="form-label">Status</label>
            <select class="form-select" id="kategori_status" name="kategori_status">
              <option value="1" selected>Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="tambah_kategori" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="kategori.php">
        <input type="hidden" name="kategori_id" id="edit_kategori_id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="edit_kategori_name" class="form-label">Nama Kategori</label>
            <input type="text" class="form-control" id="edit_kategori_name" name="kategori_name" required>
          </div>
          <div class="mb-3">
            <label for="edit_kategori_status" class="form-label">Status</label>
            <select class="form-select" id="edit_kategori_status" name="kategori_status">
              <option value="1">Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="edit_kategori" class="btn btn-primary">Simpan Perubahan</button>
        </div>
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
  $('#add-row').DataTable({
    responsive:true,
    pageLength:10,
    lengthChange:false,
    columnDefs:[{orderable:false, targets:-1}]
  });

  $('#editModal').on('show.bs.modal', function(event){
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    var name = button.getAttribute('data-name');
    var status = button.getAttribute('data-status');
    $(this).find('#edit_kategori_id').val(id);
    $(this).find('#edit_kategori_name').val(name);
    $(this).find('#edit_kategori_status').val(status);
  });
});
</script>

</body>
</html>
