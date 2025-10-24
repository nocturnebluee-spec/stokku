<?php
session_start();

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user_role'] !== 'admin') {
    die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
}

require_once 'koneksi.php'; // sesuai konfirmasi

$currentPage = 'produk';

// jika ada permintaan edit via query (opsional)
$edit_request_id = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_request_id = (int)$_GET['id'];
}

// ambil kategori dari DB
$kategori_options = [];
$query_kategori = "SELECT kategori_id, kategori_name FROM kategori WHERE kategori_status = 1 ORDER BY kategori_name ASC";
$result_kategori = mysqli_query($koneksi, $query_kategori);
if ($result_kategori) {
    $kategori_options = mysqli_fetch_all($result_kategori, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Produk - Stokku</title>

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
/* Sidebar assumed provided by sidebar.php, but ensure main-content offset */
.main-content { margin-left: 250px; padding: 28px; width: calc(100% - 250px); }

/* Card & Table tweaks */
.card { border-radius: var(--card-radius); }
.table thead th { font-weight:600; }
.product-image { width:60px; height:60px; object-fit:cover; border-radius:8px; }
.no-image-icon { width:60px; height:60px; display:flex; align-items:center; justify-content:center; background:#f8f9fa; border-radius:8px; color:#bfc6d3; }

/* Modal modern */
.modal-content { border-radius: 12px; }
.modal-header { border-bottom: 0; padding-top: 1rem; padding-bottom: 0.75rem; }
.modal-footer { border-top: 0; padding-top: 0.75rem; padding-bottom: 1rem; }
.form-label { font-size: 13px; font-weight: 500; }

/* Small helpers */
.btn-icon { padding: 6px 9px; }
.dataTables_wrapper .dataTables_filter input { width: 220px; }


/* Responsive adjustments */
@media (max-width: 991px) {
  .main-content { margin-left: 0; width: 100%; padding: 18px; }
}
</style>
</head>
<body>

<?php include 'navbar.php'; ?>
<div class="main-wrapper">
  <?php include 'sidebar.php'; ?>

  <main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="mb-0">Manajemen Produk</h3>
      <div>
         <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scrapeProductModal">
          <i class="fa fa-search me-1"></i> Scraping Data
        </button>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProductModal">
          <i class="fa fa-plus me-1"></i> Tambah Produk
        </button>
      </div>
    </div>

    <?php
      if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show">' . $_SESSION['success'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['success']);
      }
      if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show">' . $_SESSION['error'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['error']);
      }
    ?>

    <!-- ================== DataTable Card ================== -->
    <div class="card shadow-sm border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Daftar Produk</h5>
        <small class="text-muted">Kelola produk, edit, atau hapus.</small>
      </div>

      <div class="card-body">
        <div class="table-responsive">
          <table id="add-row" class="display table table-striped table-hover nowrap" style="width:100%">
            <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Gambar</th>
              <th>Kode</th>
              <th>Nama Produk</th>
              <th>Kategori</th>
              <th>Harga</th>
              <th>Stok</th>
              <th style="width:120px">Aksi</th>
            </tr>
          </thead>
            <tbody>
              <?php
              // Query barang dengan join kategori
              $sql = "SELECT b.*, k.kategori_name FROM barang b LEFT JOIN kategori k ON b.barang_kategori = k.kategori_id ORDER BY b.barang_id DESC";
              $result_barang = mysqli_query($koneksi, $sql);
              if ($result_barang && mysqli_num_rows($result_barang) > 0) {
                  $no = 1;
                  while ($row = mysqli_fetch_assoc($result_barang)) {
                      // support fields: barang_harga OR barang_harga_jual
                      $harga = 0;
                      if (isset($row['barang_harga']) && $row['barang_harga'] !== null) $harga = $row['barang_harga'];
                      elseif (isset($row['barang_harga_jual']) && $row['barang_harga_jual'] !== null) $harga = $row['barang_harga_jual'];
                      elseif (isset($row['barang_harga_beli']) && $row['barang_harga_beli'] !== null) $harga = $row['barang_harga_beli'];

                      // gambar jika ada
                      $gambar = (!empty($row['barang_gambar']) && file_exists('uploads/' . $row['barang_gambar'])) ? 'uploads/' . htmlspecialchars($row['barang_gambar']) : '';
                      ?>
                      <tr>
    <td><?php echo $no++; ?></td>
    <td>
        <?php if ($gambar): ?>
            <img src="<?php echo $gambar; ?>" class="product-image" alt="Gambar Produk" style="width:50px; height:50px; object-fit:cover; border-radius:5px;">
        <?php else: ?>
            <div class="no-image-icon" style="width:50px; height:50px; display:flex; align-items:center; justify-content:center; background:#f0f0f0; border-radius:5px;">
                <i class="fa fa-image" style="color:#888;"></i>
            </div>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['barang_kode']); ?></td>
                <td><?php echo htmlspecialchars($row['barang_nama']); ?></td>
                <td><?php echo htmlspecialchars($row['kategori_name'] ?? 'Tanpa Kategori'); ?></td>
                <td><?php echo 'Rp ' . number_format((float)$harga, 0, ',', '.'); ?></td>
                <td><?php echo htmlspecialchars($row['barang_stok'] ?? 0); ?></td>
                <td>
                          <div class="d-flex gap-2">
                            <button type="button"
                                    class="btn btn-primary btn-sm btn-icon edit-btn"
                                    data-bs-toggle="modal" data-bs-target="#editProductModal"
                                    data-id="<?php echo $row['barang_id']; ?>"
                                    data-kode="<?php echo htmlspecialchars($row['barang_kode']); ?>"
                                    data-nama="<?php echo htmlspecialchars($row['barang_nama']); ?>"
                                    data-kategori="<?php echo htmlspecialchars($row['barang_kategori']); ?>"
                                    data-harga_beli="<?php echo $row['barang_harga_beli'] ?? 0; ?>"
                                    data-harga_jual="<?php echo $row['barang_harga_jual'] ?? ($row['barang_harga'] ?? 0); ?>"
                                    data-stok="<?php echo $row['barang_stok'] ?? 0; ?>"
                                    data-stok_minimum="<?php echo $row['barang_stok_minimum'] ?? 0; ?>"
                                    data-status="<?php echo $row['barang_status'] ?? 1; ?>"
                                    data-gambar="<?php echo htmlspecialchars($row['barang_gambar'] ?? ''); ?>"
                                    title="Edit">
                              <i class="fa fa-edit"></i>
                            </button>

                            <a href="produk_hapus.php?id=<?php echo $row['barang_id']; ?>" class="btn btn-danger btn-sm btn-icon"
                               onclick="return confirm('Anda yakin ingin menghapus produk ini?');" title="Hapus">
                              <i class="fa fa-trash"></i>
                            </a>
                          </div>
                        </td>
                      </tr>
                      <?php
                  }
              } else {
                  echo '<tr><td colspan="7" class="text-center">Belum ada produk.</td></tr>';
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <!-- ================== END DataTable Card ================== -->

  </main>
</div>

<!-- ================== Modal Scraping ================== -->
<div class="modal fade" id="scrapeProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form id="scrapeForm">
        <div class="modal-header">
          <h5 class="modal-title">Scraping Data Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <p class="small text-muted mb-3">Masukkan URL produk (misal dari marketplace), sistem akan otomatis mengambil nama, harga, deskripsi dan gambar produk.</p>

          <div class="mb-3">
            <label class="form-label">Link Produk / Halaman</label>
            <input type="url" name="url" id="scrape_url" class="form-control" placeholder="https://www.tokopedia.com/..." required>
          </div>

          <div class="mb-3">
            <label class="form-label">Kategori Tujuan</label>
            <select name="kategori" id="scrape_kategori" class="form-select" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($kategori_options as $kat): ?>
                <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div id="scrape_preview" class="d-none">
            <hr>
            <h6>Hasil Preview:</h6>
            <div class="d-flex gap-3 align-items-start">
              <img id="scrape_preview_img" src="" class="product-image border" alt="Preview">
              <div>
                <p><strong>Nama Produk:</strong> <span id="scrape_preview_name"></span></p>
                <p><strong>Harga:</strong> <span id="scrape_preview_price"></span></p>
                <p><strong>Deskripsi:</strong></p>
                <div id="scrape_preview_desc" style="max-height:120px;overflow:auto;font-size:14px;"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success"><i class="fa fa-cloud-download me-1"></i> Mulai Scraping</button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- ================== Modal Tambah (Modern) ================== -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form action="produk_simpan.php" method="POST" enctype="multipart/form-data" id="formAddProduct">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <p class="small text-muted">Isi data produk dengan lengkap.</p>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode Produk</label>
              <input type="text" name="barang_kode" class="form-control" required>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Produk</label>
              <input type="text" name="barang_nama" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="barang_kategori" class="form-select" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori_options as $kat): ?>
                  <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Harga Beli (Rp)</label>
              <input type="number" name="barang_harga_beli" class="form-control" min="0" step="1">
            </div>
            <div class="col-md-3">
              <label class="form-label">Harga Jual (Rp)</label>
              <input type="number" name="barang_harga_jual" class="form-control" min="0" step="1" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Stok Awal</label>
              <input type="number" name="barang_stok" class="form-control" value="0" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stok Minimum</label>
              <input type="number" name="barang_stok_minimum" class="form-control" value="5" required>
            </div>

            <div class="col-12">
              <label class="form-label">Deskripsi</label>
              <textarea name="barang_deskripsi" rows="5" class="form-control" placeholder="Deskripsi produk (opsional)"></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label">Gambar Produk (opsional)</label>
              <input type="file" name="barang_gambar" class="form-control" accept="image/*">
              <small class="text-muted">Kosongkan jika tidak ada gambar.</small>
            </div>

            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="barang_status" class="form-select">
                <option value="1" selected>Aktif</option>
                <option value="0">Tidak Aktif</option>
              </select>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success"><i class="fa fa-save me-1"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================== Modal Edit (Modern) ================== -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form action="produk_edit.php" method="POST" enctype="multipart/form-data" id="formEditProduct">
        <input type="hidden" name="barang_id" id="edit_barang_id">
        <input type="hidden" name="gambar_lama" id="edit_gambar_lama">
        <div class="modal-header">
          <h5 class="modal-title">Edit Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <p class="small text-muted">Ubah data produk sesuai kebutuhan.</p>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Kode Produk</label>
              <input type="text" name="barang_kode" id="edit_barang_kode" class="form-control" required>
            </div>
            <div class="col-md-8">
              <label class="form-label">Nama Produk</label>
              <input type="text" name="barang_nama" id="edit_barang_nama" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Kategori</label>
              <select name="barang_kategori" id="edit_barang_kategori" class="form-select" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori_options as $kat): ?>
                  <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Harga Beli (Rp)</label>
              <input type="number" name="barang_harga_beli" id="edit_harga_beli" class="form-control" min="0" step="1">
            </div>
            <div class="col-md-3">
              <label class="form-label">Harga Jual (Rp)</label>
              <input type="number" name="barang_harga_jual" id="edit_harga_jual" class="form-control" min="0" step="1" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Stok</label>
              <input type="number" name="barang_stok" id="edit_barang_stok" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Stok Minimum</label>
              <input type="number" name="barang_stok_minimum" id="edit_barang_stok_minimum" class="form-control" required>
            </div>

            <div class="col-12">
              <label class="form-label">Deskripsi</label>
              <textarea name="barang_deskripsi" id="edit_barang_deskripsi" rows="5" class="form-control"></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label">Gambar Saat Ini</label>
              <div class="d-flex align-items-center gap-3">
                <img src="" id="edit_gambar_preview" class="product-image" style="display:none;">
                <div class="no-image-icon" id="edit_no_image" style="display:block;"><i class="fa fa-image"></i></div>
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Ganti Gambar (opsional)</label>
              <input type="file" name="barang_gambar" id="edit_input_gambar" class="form-control" accept="image/*">
            </div>

            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select name="barang_status" id="edit_barang_status" class="form-select">
                <option value="1">Aktif</option>
                <option value="0">Tidak Aktif</option>
              </select>
            </div>

          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- ================== JS Dependencies ================== -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {

  // ==================== DataTable Init ====================
  var table = $('#add-row').DataTable({
    responsive: true,
    pageLength: 10,
    lengthChange: false,
    columnDefs: [{ orderable: false, targets: -1 }]
  });

  // ==================== Modal Reset & Edit ====================
  const addModal = document.getElementById('addProductModal');
  if (addModal) {
    addModal.addEventListener('show.bs.modal', () => {
      addModal.querySelector('form').reset();
    });
  }

  const editModal = document.getElementById('editProductModal');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (event) => {
      const btn = event.relatedTarget;
      if (!btn) return;

      const data = ['id', 'kode', 'nama', 'kategori', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'status', 'gambar', 'deskripsi'];
      data.forEach(key => {
        const input = editModal.querySelector(`#edit_barang_${key}`);
        if (input) input.value = btn.getAttribute(`data-${key}`) || '';
      });

      const imgPreview = editModal.querySelector('#edit_gambar_preview');
      const noImg = editModal.querySelector('#edit_no_image');
      const gambar = btn.getAttribute('data-gambar');
      if (gambar) {
        imgPreview.src = 'uploads/' + gambar;
        imgPreview.style.display = 'block';
        noImg.style.display = 'none';
      } else {
        imgPreview.src = '';
        imgPreview.style.display = 'none';
        noImg.style.display = 'block';
      }
    });
  }

  // ==================== Preview Gambar Edit ====================
  $('#edit_input_gambar').on('change', function(e){
    const file = this.files?.[0];
    const img = document.getElementById('edit_gambar_preview');
    const noImg = document.getElementById('edit_no_image');

    if (file) {
      const reader = new FileReader();
      reader.onload = (ev) => {
        img.src = ev.target.result;
        img.style.display = 'block';
        noImg.style.display = 'none';
      };
      reader.readAsDataURL(file);
    } else {
      img.src = '';
      img.style.display = 'none';
      noImg.style.display = 'block';
    }
  });

  // ==================== Auto Edit Trigger ====================
  const editRequestId = <?php echo json_encode($edit_request_id ?? null); ?>;
  if (editRequestId) {
    const btn = document.querySelector(`.edit-btn[data-id="${editRequestId}"]`);
    if (btn) btn.click();
  }

  // ==================== Scraping Form (SweetAlert2 + Spinner) ====================
  $('#scrapeForm').on('submit', async function(e){
    e.preventDefault();

    const url = $('#scrape_url').val().trim();
    const kategori = $('#scrape_kategori').val();

    if (!url || !kategori) {
      Swal.fire({
        icon: 'warning',
        title: 'Data Belum Lengkap',
        text: 'Silakan isi URL dan pilih kategori produk.'
      });
      return;
    }

    const $btn = $(this).find('button[type="submit"]');
    const originalText = $btn.html();
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Sedang scraping...');

    try {
      const res = await fetch('produk_scrape_temp.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ url, kategori })
      });
      const data = await res.json();

      if (data.success) {
        // Tampilkan preview
        $('#scrape_preview').removeClass('d-none');
        $('#scrape_preview_name').text(data.nama || '-');
        $('#scrape_preview_price').text('Rp ' + new Intl.NumberFormat('id-ID').format(data.harga || 0));
        $('#scrape_preview_desc').html(data.deskripsi || '-');
        $('#scrape_preview_img').attr('src', 'uploads/' + (data.gambar || 'default.jpg'));

        let countdown = 4;
        Swal.fire({
          icon: 'success',
          title: 'Scraping Berhasil!',
          html: `Produk berhasil ditambahkan.<br>Halaman akan dimuat ulang dalam <b><span id="count">${countdown}</span></b> detik.`,
          timer: countdown * 1000,
          timerProgressBar: true,
          didOpen: () => {
            const countEl = Swal.getHtmlContainer().querySelector('#count');
            const timer = setInterval(() => {
              countdown--;
              countEl.textContent = countdown;
              if (countdown <= 0) clearInterval(timer);
            }, 1000);
          },
          willClose: () => location.reload()
        });

      } else {
        Swal.fire({
          icon: 'error',
          title: 'Gagal Scraping',
          text: data.message || 'Tidak dapat mengambil data dari URL.'
        });
      }

    } catch (err) {
      console.error('Error scraping:', err);
      Swal.fire({
        icon: 'error',
        title: 'Kesalahan Server',
        text: 'Terjadi kesalahan saat menghubungi server.'
      });
    } finally {
      $btn.prop('disabled', false).html(originalText);
    }
  });

});

</script>
</body>
</html>
