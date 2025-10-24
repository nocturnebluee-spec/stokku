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

$currentPage = 'manajemen_user';

$user_list = [];
$result = mysqli_query($koneksi, "SELECT * FROM users ORDER BY user_id DESC");
if ($result) $user_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Fungsi untuk mengambil inisial username
function getInitial($name) {
    $words = explode(' ', strtoupper($name));
    $initial = '';
    foreach($words as $w) {
        if(!empty($w)) $initial .= $w[0];
    }
    return substr($initial,0,2); // max 2 huruf
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User - Stokku</title>

<!-- Font & Icon -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">

<!-- Bootstrap & DataTables CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">

<style>
:root { --primary-blue: #4361ee; --bg-light: #f7f8fc; --card-radius: 12px; }
body { font-family: 'Poppins', sans-serif; background: var(--bg-light); color: #343a40; margin:0; }
.main-wrapper { display:flex; min-height:100vh; }
.main-content { margin-left: 250px; padding: 28px; width: calc(100% - 250px); }
.card { border-radius: var(--card-radius); }
.btn-icon { padding:6px 9px; }
.table thead th { font-weight:600; }
.dataTables_wrapper .dataTables_filter input { width:220px; }

/* Avatar inisial */
.avatar-initial {
    width:35px;
    height:35px;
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

/* Badge role soft */
.badge-role { font-size:13px; font-weight:500; }

@media (max-width:991px){ 
    .main-content { margin-left:0; width:100%; padding:18px; } 
}
</style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="main-wrapper">
  <main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="mb-0">Manajemen User</h3>
      <div>
        <button class="btn btn-primary rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
          <i class="fa fa-plus me-1"></i> Tambah User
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
          <table id="user-table" class="display table table-striped table-hover nowrap" style="width:100%">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Tanggal Dibuat</th>
                <th style="width:140px">Aksi</th>
              </tr>
            </thead>
            <tbody>
  <?php if (empty($user_list)): ?>
    <tr><td colspan="6" class="text-center">Belum ada data user.</td></tr>
  <?php else: foreach ($user_list as $i => $u): ?>
    <?php
      $role_text = ($u['user_role']==1)?'Admin':(($u['user_role']==2)?'Kasir':'Owner');
      $status_badge = ($u['user_status']==1)?'<span class="badge bg-success">Aktif</span>':'<span class="badge bg-danger">Tidak Aktif</span>';
      $initial = getInitial($u['user_username']);
    ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td>
        <div class="d-flex align-items-center">
          <span class="avatar-initial"><?= $initial ?></span>
          <?= htmlspecialchars($u['user_username']) ?>
        </div>
      </td>
      <td>
        <span class="badge bg-secondary badge-role"><?= $role_text ?></span>
      </td>
      <td><?= $status_badge ?></td>
      <td><?= $u['created_at'] ? date('d M Y, H:i', strtotime($u['created_at'])) : '-' ?></td>
      <td>
        <div class="d-flex gap-2">
          <button class="btn btn-warning btn-sm btn-icon rounded-pill shadow-sm edit-btn"
                  data-bs-toggle="modal" data-bs-target="#editUserModal"
                  data-id="<?= $u['user_id'] ?>"
                  data-username="<?= htmlspecialchars($u['user_username']) ?>"
                  data-role="<?= $u['user_role'] ?>"
                  data-status="<?= $u['user_status'] ?>">
            <i class="fa fa-edit"></i>
          </button>
          <a href="koneksi/user_hapus.php?id=<?= $u['user_id'] ?>" 
             class="btn btn-danger btn-sm btn-icon rounded-pill shadow-sm"
             onclick="return confirm('Yakin ingin menghapus user ini?');">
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

<!-- Modal Tambah User -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="koneksi/user_simpan.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Tambah User Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" name="user_username" required></div>
          <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="user_pass" required></div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select class="form-select" name="user_role" required>
              <option value="" disabled selected>Pilih Role...</option>
              <option value="1">Admin</option>
              <option value="2">Kasir</option>
              <option value="3">Owner</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="user_status" required>
              <option value="1">Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary rounded-pill shadow-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-pill shadow-sm">Simpan</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="koneksi/user_edit.php" method="POST">
        <input type="hidden" name="user_id" id="editUserId">
        <div class="modal-header">
          <h5 class="modal-title">Edit User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" id="editUserName" name="user_username" required></div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select class="form-select" id="editUserRole" name="user_role" required>
              <option value="" disabled>Pilih Role...</option>
              <option value="1">Admin</option>
              <option value="2">Kasir</option>
              <option value="3">Owner</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select class="form-select" id="editUserStatus" name="user_status" required>
              <option value="1">Aktif</option>
              <option value="0">Tidak Aktif</option>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">Password Baru (Kosongkan jika tidak diubah)</label><input type="password" class="form-control" name="user_pass"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary rounded-pill shadow-sm" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-pill shadow-sm">Simpan Perubahan</button></div>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
  $('#user-table').DataTable({
    responsive:true,
    pageLength:10,
    lengthChange:false,
    columnDefs:[{orderable:false, targets:-1}]
  });

  $('#editUserModal').on('show.bs.modal', function(event){
    var btn = event.relatedTarget;
    $(this).find('#editUserId').val(btn.dataset.id);
    $(this).find('#editUserName').val(btn.dataset.username);
    $(this).find('#editUserRole').val(btn.dataset.role);
    $(this).find('#editUserStatus').val(btn.dataset.status);
});
});
</script>

</body> </html> 