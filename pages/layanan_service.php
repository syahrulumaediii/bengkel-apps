<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth = new Auth();
checkAuth();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            $stmt = $db->query(
                "INSERT INTO layanan_service (
                    kode_layanan, nama_layanan, kategori_layanan, 
                    deskripsi, harga_layanan, durasi_estimasi, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $_POST['kode_layanan'],
                    $_POST['nama_layanan'],
                    $_POST['kategori_layanan'],
                    $_POST['deskripsi'],
                    $_POST['harga_layanan'],
                    $_POST['durasi_estimasi'],
                    $_POST['status']
                ]
            );
            
            if ($stmt) {
                $message = "Layanan service berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan layanan service.";
            }
            break;

        case 'edit':
            $stmt = $db->query(
                "UPDATE layanan_service SET 
                    nama_layanan = ?, kategori_layanan = ?, 
                    deskripsi = ?, harga_layanan = ?, 
                    durasi_estimasi = ?, status = ?
                WHERE id_layanan = ?",
                [
                    $_POST['nama_layanan'],
                    $_POST['kategori_layanan'],
                    $_POST['deskripsi'],
                    $_POST['harga_layanan'],
                    $_POST['durasi_estimasi'],
                    $_POST['status'],
                    $_POST['id_layanan']
                ]
            );
            $message = "Layanan service berhasil diupdate!";
            break;

        case 'delete':
            $stmt = $db->query("DELETE FROM layanan_service WHERE id_layanan = ?", [$_POST['id_layanan']]);
            $message = "Layanan service berhasil dihapus!";
            break;
    }
}

// Ambil data layanan
$layanan_list = $db->fetchAll("SELECT * FROM layanan_service ORDER BY kategori_layanan, nama_layanan");

$total_layanan = count($layanan_list);
$layanan_aktif = count(array_filter($layanan_list, function($item) {
    return $item['status'] == 'aktif';
}));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Layanan Service - Bengkel</title>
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
                                    <li class="breadcrumb-item active">Layanan Service</li>
                                </ol>
                            </nav>

                            <div class="header-title">
                                <div class="icon-bg">
                                    <i class="fas fa-tools"></i>
                                </div>
                                Manajemen Layanan Service
                            </div>

                            <p class="header-subtitle">
                                Kelola layanan service bengkel
                            </p>

                            <div class="header-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?= $total_layanan ?></span>
                                    <div class="stat-label">Total Layanan</div>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= $layanan_aktif ?></span>
                                    <div class="stat-label">Layanan Aktif</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 text-lg-end text-center mt-3 mt-lg-0">
                            <button class="btn btn-add-supplier" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="fas fa-plus me-2"></i>Tambah Layanan Baru
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm">
                <i class="fas fa-check-circle me-2"></i><?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Daftar Layanan -->
        <div class="card supplier-card">
            <div class="card-header">
                <h5>Daftar Layanan Service</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama Layanan</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Durasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($layanan_list as $index => $layanan): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><code><?= $layanan['kode_layanan'] ?></code></td>
                                    <td>
                                        <strong><?= $layanan['nama_layanan'] ?></strong>
                                        <?php if (!empty($layanan['deskripsi'])): ?>
                                            <br><small class="text-muted"><?= substr($layanan['deskripsi'], 0, 50) ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-info"><?= $layanan['kategori_layanan'] ?></span></td>
                                    <td><strong>Rp <?= number_format($layanan['harga_layanan'], 0, ',', '.') ?></strong></td>
                                    <td><?= $layanan['durasi_estimasi'] ?> menit</td>
                                    <td>
                                        <span class="badge bg-<?= $layanan['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                            <?= ucfirst($layanan['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-warning" title="Edit"
                                                data-bs-toggle="modal" data-bs-target="#editModal<?= $layanan['id_layanan'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                onsubmit="return confirm('Yakin hapus layanan ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id_layanan" value="<?= $layanan['id_layanan'] ?>">
                                                <button type="submit" class="btn btn-danger" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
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

    <!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-plus me-2"></i>Tambah Layanan Service
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">Kode Layanan</label>
                            <input type="text" class="form-control" name="kode_layanan" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Layanan</label>
                            <input type="text" class="form-control" name="nama_layanan" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-control" name="kategori_layanan" required>
                                <option value="">Pilih Kategori</option>
                                <option value="Servis Ringan">Servis Ringan</option>
                                <option value="Servis Berat">Servis Berat</option>
                                <option value="Cuci">Cuci</option>
                                <option value="Ganti Oli">Ganti Oli</option>
                                <option value="Tune Up">Tune Up</option>
                                <option value="Perbaikan">Perbaikan</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Harga Layanan</label>
                            <input type="number" step="0.01" class="form-control" name="harga_layanan" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Durasi Estimasi (menit)</label>
                            <input type="number" class="form-control" name="durasi_estimasi" value="30">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status" required>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal untuk setiap layanan -->
    <?php foreach ($layanan_list as $layanan): ?>
    <div class="modal fade" id="editModal<?= $layanan['id_layanan'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-edit me-2"></i>Edit Layanan: <?= $layanan['nama_layanan'] ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id_layanan" value="<?= $layanan['id_layanan'] ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Kode Layanan</label>
                            <input type="text" class="form-control" value="<?= $layanan['kode_layanan'] ?>" disabled>
                            <small class="text-muted">Kode tidak dapat diubah</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Layanan</label>
                            <input type="text" class="form-control" name="nama_layanan" value="<?= $layanan['nama_layanan'] ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-control" name="kategori_layanan" required>
                                <option value="Servis Ringan" <?= $layanan['kategori_layanan'] == 'Servis Ringan' ? 'selected' : '' ?>>Servis Ringan</option>
                                <option value="Servis Berat" <?= $layanan['kategori_layanan'] == 'Servis Berat' ? 'selected' : '' ?>>Servis Berat</option>
                                <option value="Cuci" <?= $layanan['kategori_layanan'] == 'Cuci' ? 'selected' : '' ?>>Cuci</option>
                                <option value="Ganti Oli" <?= $layanan['kategori_layanan'] == 'Ganti Oli' ? 'selected' : '' ?>>Ganti Oli</option>
                                <option value="Tune Up" <?= $layanan['kategori_layanan'] == 'Tune Up' ? 'selected' : '' ?>>Tune Up</option>
                                <option value="Perbaikan" <?= $layanan['kategori_layanan'] == 'Perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                                <option value="Lainnya" <?= $layanan['kategori_layanan'] == 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Harga Layanan</label>
                            <input type="number" step="0.01" class="form-control" name="harga_layanan" value="<?= $layanan['harga_layanan'] ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Durasi Estimasi (menit)</label>
                            <input type="number" class="form-control" name="durasi_estimasi" value="<?= $layanan['durasi_estimasi'] ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status" required>
                                <option value="aktif" <?= $layanan['status'] == 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $layanan['status'] == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" rows="3"><?= $layanan['deskripsi'] ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>