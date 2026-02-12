<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
$auth->requireAdmin(); // Hanya admin yang bisa akses

$message = '';
$error = '';

// Handle form submission
if ($_POST) {
    $action = $_POST['action'];

    if ($action == 'add') {
        $kode_mekanik = trim($_POST['kode_mekanik']);
        $nama_mekanik = trim($_POST['nama_mekanik']);
        $no_telp = trim($_POST['no_telp']);
        $alamat = trim($_POST['alamat']);
        $email = trim($_POST['email']);
        $status = trim($_POST['status']);
        $tanggal_bergabung = trim($_POST['tanggal_bergabung']);

        if (empty($kode_mekanik) || empty($nama_mekanik) || empty($status)) {
            $error = "Kode Mekanik, Nama Mekanik, dan Status harus diisi";
        } else {
            // Cek apakah kode_mekanik sudah digunakan
            $check = $db->fetch("SELECT id_mekanik FROM mekanik WHERE kode_mekanik = ?", [$kode_mekanik]);
            if ($check) {
                $error = "Kode Mekanik sudah digunakan";
            } else {
                $sql = "INSERT INTO mekanik (kode_mekanik, nama_mekanik, no_telp, alamat, email, status, tanggal_bergabung) VALUES (?, ?, ?, ?, ?, ?, ?)";
                if ($db->query($sql, [$kode_mekanik, $nama_mekanik, $no_telp, $alamat, $email, $status, $tanggal_bergabung])) {
                    $message = "Mekanik berhasil ditambahkan";
                } else {
                    $error = "Gagal menambahkan mekanik";
                }
            }
        }
    }

    if ($action == 'edit') {
        $id_mekanik = $_POST['id_mekanik'];
        $kode_mekanik = trim($_POST['kode_mekanik']);
        $nama_mekanik = trim($_POST['nama_mekanik']);
        $no_telp = trim($_POST['no_telp']);
        $alamat = trim($_POST['alamat']);
        $email = trim($_POST['email']);
        $status = trim($_POST['status']);
        $tanggal_bergabung = trim($_POST['tanggal_bergabung']);

        if (empty($kode_mekanik) || empty($nama_mekanik) || empty($status)) {
            $error = "Kode Mekanik, Nama Mekanik, dan Status harus diisi";
        } else {
            // Cek apakah kode_mekanik digunakan oleh mekanik lain
            $check = $db->fetch("SELECT id_mekanik FROM mekanik WHERE kode_mekanik = ? AND id_mekanik != ?", [$kode_mekanik, $id_mekanik]);
            if ($check) {
                $error = "Kode Mekanik sudah digunakan oleh mekanik lain";
            } else {
                $sql = "UPDATE mekanik SET kode_mekanik = ?, nama_mekanik = ?, no_telp = ?, alamat = ?, email = ?, status = ?, tanggal_bergabung = ?, updated_at = NOW() WHERE id_mekanik = ?";
                $params = [$kode_mekanik, $nama_mekanik, $no_telp, $alamat, $email, $status, $tanggal_bergabung, $id_mekanik];

                if ($db->query($sql, $params)) {
                    $message = "Mekanik berhasil diupdate";
                } else {
                    $error = "Gagal mengupdate mekanik";
                }
            }
        }
    }

    if ($action == 'delete') {
        $id_mekanik = $_POST['id_mekanik'];
        $sql = "DELETE FROM mekanik WHERE id_mekanik = ?";
        if ($db->query($sql, [$id_mekanik])) {
            $message = "Mekanik berhasil dihapus";
        } else {
            $error = "Gagal menghapus mekanik";
        }
    }
}

// Ambil semua mekanik
$mekanik = $db->fetchAll("SELECT * FROM mekanik ORDER BY nama_mekanik");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mekanik Management - Bengkel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container-fluid py-4">
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-content">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb breadcrumb-custom mb-0">
                                    <li class="breadcrumb-item">
                                        <a href="../dashboard.php">
                                            <i class="fas fa-home me-1"></i>Dashboard
                                        </a>
                                    </li>
                                    <li class="breadcrumb-item active">Mekanik Management</li>
                                </ol>
                            </nav>

                            <div class="header-title">
                                <div class="icon-bg">
                                    <i class="fas fa-wrench"></i>
                                </div>
                                Mekanik Management
                            </div>

                            <p class="header-subtitle">
                                Kelola data mekanik bengkel dengan mudah dan aman
                            </p>

                            <div class="header-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?= count($mekanik) ?></span>
                                    <div class="stat-label">Total Mekanik</div>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= count(array_filter($mekanik, function ($m) {
                                                                    return $m['status'] == 'aktif';
                                                                })) ?></span>
                                    <div class="stat-label">Aktif</div>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= count(array_filter($mekanik, function ($m) {
                                                                    return $m['status'] == 'nonaktif';
                                                                })) ?></span>
                                    <div class="stat-label">Nonaktif</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 text-lg-end text-center mt-3 mt-lg-0">
                            <button class="btn btn-add-user" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="fas fa-plus me-2"></i>Tambah Mekanik Baru
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm">
                <i class="fas fa-check-circle me-2"></i><?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Mekanik Table -->
        <div class="card shadow-sm border-0" style="border-radius: 15px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="border-0">No</th>
                                <th class="border-0">Kode Mekanik</th>
                                <th class="border-0">Nama Mekanik</th>
                                <th class="border-0">No Telp</th>
                                <th class="border-0">Email</th>
                                <th class="border-0">Status</th>
                                <th class="border-0">Tanggal Bergabung</th>
                                <th class="border-0">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mekanik as $index => $m): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center"
                                                style="width: 35px; height: 35px;">
                                                <?= strtoupper(substr($m['nama_mekanik'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($m['kode_mekanik']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($m['nama_mekanik']) ?></td>
                                    <td><?= htmlspecialchars($m['no_telp'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($m['email'] ?? '-') ?></td>
                                    <td>
                                        <span
                                            class="badge bg-<?= $m['status'] == 'aktif' ? 'success' : ($m['status'] == 'nonaktif' ? 'danger' : 'warning') ?> px-3 py-2"
                                            style="border-radius: 20px;">
                                            <i class="fas fa-<?= $m['status'] == 'aktif' ? 'check' : ($m['status'] == 'nonaktif' ? 'times' : 'pause') ?> me-1"></i>
                                            <?= ucfirst($m['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= $m['tanggal_bergabung'] ? date('d/m/Y', strtotime($m['tanggal_bergabung'])) : '-' ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-warning btn-sm"
                                                onclick='editMekanik(<?php echo json_encode($m); ?>)'
                                                data-bs-toggle="tooltip" title="Edit Mekanik">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm"
                                                onclick="deleteMekanik(<?= $m['id_mekanik'] ?>, '<?= htmlspecialchars($m['nama_mekanik']) ?>')"
                                                data-bs-toggle="tooltip" title="Hapus Mekanik">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Mekanik Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-plus me-2"></i>Tambah Mekanik
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-id-card me-1"></i>Kode Mekanik
                            </label>
                            <input type="text" class="form-control" name="kode_mekanik" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user me-1"></i>Nama Mekanik
                            </label>
                            <input type="text" class="form-control" name="nama_mekanik" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-phone me-1"></i>No Telp
                            </label>
                            <input type="text" class="form-control" name="no_telp">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt me-1"></i>Alamat
                            </label>
                            <textarea class="form-control" name="alamat" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-envelope me-1"></i>Email
                            </label>
                            <input type="email" class="form-control" name="email">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-toggle-on me-1"></i>Status
                            </label>
                            <select class="form-select" name="status" required>
                                <option value="">Pilih Status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                                <option value="cuti">Cuti</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-calendar me-1"></i>Tanggal Bergabung
                            </label>
                            <input type="date" class="form-control" name="tanggal_bergabung">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Mekanik Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-edit me-2"></i>Edit Mekanik
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id_mekanik" id="edit_id">

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-id-card me-1"></i>Kode Mekanik
                            </label>
                            <input type="text" class="form-control" name="kode_mekanik" id="edit_kode_mekanik" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user me-1"></i>Nama Mekanik
                            </label>
                            <input type="text" class="form-control" name="nama_mekanik" id="edit_nama_mekanik" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-phone me-1"></i>No Telp
                            </label>
                            <input type="text" class="form-control" name="no_telp" id="edit_no_telp">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt me-1"></i>Alamat
                            </label>
                            <textarea class="form-control" name="alamat" id="edit_alamat" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-envelope me-1"></i>Email
                            </label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-toggle-on me-1"></i>Status
                            </label>
                            <select class="form-select" name="status" id="edit_status" required>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                                <option value="cuti">Cuti</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-calendar me-1"></i>Tanggal Bergabung
                            </label>
                            <input type="date" class="form-control" name="tanggal_bergabung" id="edit_tanggal_bergabung">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Form -->
    <form method="POST" id="deleteForm" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id_mekanik" id="delete_id">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })

        function editMekanik(mekanik) {
            document.getElementById('edit_id').value = mekanik.id_mekanik;
            document.getElementById('edit_kode_mekanik').value = mekanik.kode_mekanik;
            document.getElementById('edit_nama_mekanik').value = mekanik.nama_mekanik;
            document.getElementById('edit_no_telp').value = mekanik.no_telp || '';
            document.getElementById('edit_alamat').value = mekanik.alamat || '';
            document.getElementById('edit_email').value = mekanik.email || '';
            document.getElementById('edit_status').value = mekanik.status;
            document.getElementById('edit_tanggal_bergabung').value = mekanik.tanggal_bergabung || '';

            new bootstrap.Modal(document.getElementById('editModal')).show();
        }

        function deleteMekanik(id, nama) {
            if (confirm('Yakin ingin menghapus mekanik "' + nama + '"?')) {
                document.getElementById('delete_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>

</html>