<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
$auth = new Auth();
checkAuth();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add_transaksi':
            try {
                $db->getConnection()->beginTransaction();

                // Hitung total barang dan service
                $total_barang = 0;
                $total_service = 0;
                $total_item = 0;

                // Hitung total barang
                if (isset($_POST['id_barang'])) {
                    $barang_ids = $_POST['id_barang'];
                    $qty_barang = $_POST['quantity'];
                    $prices_barang = $_POST['price'];
                    
                    for ($i = 0; $i < count($barang_ids); $i++) {
                        if (!empty($barang_ids[$i]) && $qty_barang[$i] > 0) {
                            $subtotal = $qty_barang[$i] * $prices_barang[$i];
                            $total_barang += $subtotal;
                            $total_item += $qty_barang[$i];
                        }
                    }
                }

                // Hitung total service
                if (isset($_POST['id_layanan'])) {
                    $layanan_ids = $_POST['id_layanan'];
                    $qty_layanan = $_POST['quantity_layanan'];
                    $prices_layanan = $_POST['price_layanan'];
                    
                    for ($i = 0; $i < count($layanan_ids); $i++) {
                        if (!empty($layanan_ids[$i]) && $qty_layanan[$i] > 0) {
                            $subtotal = $qty_layanan[$i] * $prices_layanan[$i];
                            $total_service += $subtotal;
                            $total_item += $qty_layanan[$i];
                        }
                    }
                }

                $total_harga = $total_barang + $total_service;
                
                // Tentukan jenis transaksi
                $jenis_transaksi = 'barang';
                if ($total_barang > 0 && $total_service > 0) {
                    $jenis_transaksi = 'mixed';
                } elseif ($total_service > 0 && $total_barang == 0) {
                    $jenis_transaksi = 'service';
                }

                // Insert transaksi
                $db->query(
                    "INSERT INTO transaksi (
                        kode_transaksi, tanggal_transaksi, customer_name, 
                        total_item, total_barang, total_service, total_harga, 
                        diskon, pajak, grand_total, bayar, kembalian, 
                        id_user, status, jenis_transaksi
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?)",
                    [
                        $_POST['kode_transaksi'],
                        $_POST['tanggal_transaksi'],
                        $_POST['customer_name'],
                        $total_item,
                        $total_barang,
                        $total_service,
                        $total_harga,
                        $_POST['diskon'],
                        $_POST['pajak'],
                        $_POST['grand_total'],
                        $_POST['bayar'],
                        $_POST['kembalian'],
                        $_SESSION['user']['id_user'],
                        $jenis_transaksi
                    ]
                );

                $transaksi_id = $db->lastInsertId();

                // Insert detail transaksi barang
                if (isset($_POST['id_barang'])) {
                    for ($i = 0; $i < count($barang_ids); $i++) {
                        if (!empty($barang_ids[$i]) && $qty_barang[$i] > 0) {
                            // Validasi stok
                            $barang = $db->fetch("SELECT stok, nama_barang FROM barang WHERE id_barang = ?", [$barang_ids[$i]]);
                            if (!$barang || $barang['stok'] < $qty_barang[$i]) {
                                throw new Exception("Stok tidak cukup untuk " . $barang['nama_barang']);
                            }

                            $subtotal = $qty_barang[$i] * $prices_barang[$i];

                            // Insert detail transaksi
                            $db->query(
                                "INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, harga, subtotal) 
                                VALUES (?, ?, ?, ?, ?)",
                                [$transaksi_id, $barang_ids[$i], $qty_barang[$i], $prices_barang[$i], $subtotal]
                            );

                            // Update stok
                            $db->query(
                                "UPDATE barang SET stok = stok - ? WHERE id_barang = ?",
                                [$qty_barang[$i], $barang_ids[$i]]
                            );
                        }
                    }
                }

                // Insert detail service
                if (isset($_POST['id_layanan'])) {
                    for ($i = 0; $i < count($layanan_ids); $i++) {
                        if (!empty($layanan_ids[$i]) && $qty_layanan[$i] > 0) {
                            // Get layanan info
                            $layanan = $db->fetch("SELECT nama_layanan FROM layanan_service WHERE id_layanan = ?", [$layanan_ids[$i]]);
                            
                            $subtotal = $qty_layanan[$i] * $prices_layanan[$i];
                            $mekanik = isset($_POST['mekanik'][$i]) ? $_POST['mekanik'][$i] : '';

                            $db->query(
                                "INSERT INTO detail_service_transaksi 
                                (id_transaksi, id_layanan, nama_layanan, jumlah, harga, subtotal, mekanik, keterangan) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                                [
                                    $transaksi_id, 
                                    $layanan_ids[$i], 
                                    $layanan['nama_layanan'],
                                    $qty_layanan[$i], 
                                    $prices_layanan[$i], 
                                    $subtotal,
                                    $mekanik,
                                    isset($_POST['keterangan_service'][$i]) ? $_POST['keterangan_service'][$i] : ''
                                ]
                            );
                        }
                    }
                }

                $db->getConnection()->commit();
                $message = "Transaksi berhasil disimpan!";
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
            break;

        case 'delete_transaksi':
            try {
                $db->getConnection()->beginTransaction();

                // Restore stok barang
                $details = $db->fetchAll(
                    "SELECT id_barang, jumlah FROM detail_transaksi WHERE id_transaksi = ?",
                    [$_POST['id_transaksi']]
                );

                foreach ($details as $detail) {
                    $db->query(
                        "UPDATE barang SET stok = stok + ? WHERE id_barang = ?",
                        [$detail['jumlah'], $detail['id_barang']]
                    );
                }

                // Hapus detail service
                $db->query("DELETE FROM detail_service_transaksi WHERE id_transaksi = ?", [$_POST['id_transaksi']]);
                
                // Hapus detail barang
                $db->query("DELETE FROM detail_transaksi WHERE id_transaksi = ?", [$_POST['id_transaksi']]);
                
                // Hapus transaksi
                $db->query("DELETE FROM transaksi WHERE id_transaksi = ?", [$_POST['id_transaksi']]);

                $db->getConnection()->commit();
                $message = "Transaksi berhasil dihapus dan stok dikembalikan.";
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
            break;
    }
}

// Kode transaksi otomatis
$today = date('Ymd');
$last = $db->fetch("SELECT kode_transaksi FROM transaksi WHERE kode_transaksi LIKE 'TRX{$today}%' ORDER BY id_transaksi DESC LIMIT 1");
$next_number = 1;
if ($last) {
    $last_number = intval(substr($last['kode_transaksi'], -3));
    $next_number = $last_number + 1;
}
$kode_transaksi = 'TRX' . $today . str_pad($next_number, 3, '0', STR_PAD_LEFT);

// Ambil barang dan layanan
$barang_list = $db->fetchAll("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok FROM barang WHERE stok > 0 ORDER BY nama_barang");
$layanan_list = $db->fetchAll("SELECT id_layanan, kode_layanan, nama_layanan, kategori_layanan, harga_layanan FROM layanan_service WHERE status = 'aktif' ORDER BY kategori_layanan, nama_layanan");

// Query transaksi
$transaksi_list = $db->fetchAll("
    SELECT t.id_transaksi, t.kode_transaksi, t.tanggal_transaksi, t.customer_name, 
           t.total_item, t.jenis_transaksi, t.grand_total, t.status, u.username
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC
    LIMIT 50
");

$detail_list = $transaksi_list;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Penjualan & Service - Bengkel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        .service-section { border-top: 2px dashed #dee2e6; padding-top: 20px; margin-top: 20px; }
        .section-title { background: #f8f9fa; padding: 10px; border-left: 4px solid #007bff; margin-bottom: 15px; }
    </style>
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
                                    <li class="breadcrumb-item active">Transaksi Penjualan & Service</li>
                                </ol>
                            </nav>

                            <div class="header-title">
                                <div class="icon-bg">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                Transaksi Penjualan & Service
                            </div>

                            <p class="header-subtitle">
                                Kelola transaksi penjualan barang dan layanan service bengkel
                            </p>

                            <div class="header-stats">
                                <div class="stat-item">
                                    <span class="stat-number"><?= count($transaksi_list) ?></span>
                                    <div class="stat-label">Total Transaksi</div>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= count($barang_list) ?></span>
                                    <div class="stat-label">Barang Tersedia</div>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-number"><?= count($layanan_list) ?></span>
                                    <div class="stat-label">Layanan Service</div>
                                </div>
                            </div>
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

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" id="transaksiTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="new-tab" data-bs-toggle="tab" data-bs-target="#new"
                    type="button" role="tab">
                    <i class="fas fa-plus me-2"></i> Transaksi Baru
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="list-tab" data-bs-toggle="tab" data-bs-target="#list" type="button"
                    role="tab">
                    <i class="fas fa-list me-2"></i> Daftar Transaksi
                </button>
            </li>
        </ul>

        <div class="tab-content" id="transaksiTabsContent">
            <!-- TAB TRANSAKSI BARU -->
            <div class="tab-pane fade show active" id="new" role="tabpanel">
                <div class="card supplier-card">
                    <div class="card-header">
                        <h5><i class="fas fa-plus me-2"></i>Transaksi Baru</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="transaksiForm">
                            <input type="hidden" name="action" value="add_transaksi">

                            <!-- INFO TRANSAKSI -->
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label>Kode Transaksi</label>
                                    <input type="text" class="form-control" name="kode_transaksi"
                                        value="<?= $kode_transaksi ?>" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label>Tanggal Transaksi</label>
                                    <input type="date" class="form-control" name="tanggal_transaksi"
                                        value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label>Nama Customer</label>
                                    <input type="text" class="form-control" name="customer_name"
                                        id="customer_name" required>
                                </div>
                            </div>

                            <!-- SECTION BARANG -->
                            <div class="section-title">
                                <h6 class="mb-0"><i class="fas fa-box me-2"></i>Barang Dibeli</h6>
                            </div>
                            <table class="table table-bordered" id="itemsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Barang</th>
                                        <th width="15%">Harga</th>
                                        <th width="10%">Qty</th>
                                        <th width="15%">Subtotal</th>
                                        <th width="5%">
                                            <button type="button" class="btn btn-success btn-sm" onclick="addItemRow()">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    <tr>
                                        <td>
                                            <select class="form-control" name="id_barang[]" onchange="updateItem(this)">
                                                <option value="">Pilih Barang</option>
                                                <?php foreach ($barang_list as $barang): ?>
                                                    <option value="<?= $barang['id_barang'] ?>"
                                                        data-harga="<?= $barang['harga_jual'] ?>"
                                                        data-stok="<?= $barang['stok'] ?>">
                                                        <?= $barang['kode_barang'] . ' - ' . $barang['nama_barang'] ?>
                                                        (Stok: <?= $barang['stok'] ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="number" class="form-control harga" name="price[]" readonly></td>
                                        <td><input type="number" class="form-control qty" name="quantity[]" min="1" onchange="hitungSubtotal(this)"></td>
                                        <td><input type="number" class="form-control subtotal" readonly></td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- SECTION SERVICE -->
                            <div class="service-section">
                                <div class="section-title">
                                    <h6 class="mb-0"><i class="fas fa-tools me-2"></i>Layanan Service</h6>
                                </div>
                                <table class="table table-bordered" id="serviceTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Layanan</th>
                                            <th width="15%">Harga</th>
                                            <th width="10%">Qty</th>
                                            <th width="15%">Subtotal</th>
                                            <th width="15%">Mekanik</th>
                                            <th width="5%">
                                                <button type="button" class="btn btn-success btn-sm" onclick="addServiceRow()">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody id="serviceBody">
                                        <tr>
                                            <td>
                                                <select class="form-control" name="id_layanan[]" onchange="updateService(this)">
                                                    <option value="">Pilih Layanan</option>
                                                    <?php 
                                                    $current_kategori = '';
                                                    foreach ($layanan_list as $layanan): 
                                                        if ($current_kategori != $layanan['kategori_layanan']) {
                                                            if ($current_kategori != '') echo '</optgroup>';
                                                            echo '<optgroup label="' . $layanan['kategori_layanan'] . '">';
                                                            $current_kategori = $layanan['kategori_layanan'];
                                                        }
                                                    ?>
                                                        <option value="<?= $layanan['id_layanan'] ?>"
                                                            data-harga="<?= $layanan['harga_layanan'] ?>">
                                                            <?= $layanan['kode_layanan'] . ' - ' . $layanan['nama_layanan'] ?>
                                                        </option>
                                                    <?php 
                                                    endforeach; 
                                                    if ($current_kategori != '') echo '</optgroup>';
                                                    ?>
                                                </select>
                                            </td>
                                            <td><input type="number" class="form-control harga-service" name="price_layanan[]" readonly></td>
                                            <td><input type="number" class="form-control qty-service" name="quantity_layanan[]" min="1" value="1" onchange="hitungSubtotalService(this)"></td>
                                            <td><input type="number" class="form-control subtotal-service" readonly></td>
                                            <td><input type="text" class="form-control" name="mekanik[]" placeholder="Nama mekanik"></td>
                                            <td>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- TOTAL & PEMBAYARAN -->
                            <div class="row mt-4">
                                <div class="col-md-3">
                                    <label>Total Item</label>
                                    <input type="number" class="form-control" name="total_item" id="total_item" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label>Total Harga</label>
                                    <input type="number" class="form-control" name="total_harga" id="total_harga" readonly>
                                </div>
                                <div class="col-md-2">
                                    <label>Diskon (%)</label>
                                    <input type="number" class="form-control" name="diskon" id="diskon" value="0" onchange="updateGrandTotal()">
                                </div>
                                <div class="col-md-2">
                                    <label>Pajak (%)</label>
                                    <input type="number" class="form-control" name="pajak" id="pajak" value="0" onchange="updateGrandTotal()">
                                </div>
                                <div class="col-md-2">
                                    <label>Grand Total</label>
                                    <input type="number" class="form-control" name="grand_total" id="grand_total" readonly>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label>Bayar</label>
                                    <input type="number" class="form-control" name="bayar" id="bayar" onchange="updateKembalian()">
                                </div>
                                <div class="col-md-6">
                                    <label>Kembalian</label>
                                    <input type="number" class="form-control" name="kembalian" id="kembalian" readonly>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Simpan Transaksi
                                </button>
                                <button type="button" class="btn btn-secondary btn-lg" onclick="resetForm()">
                                    <i class="fas fa-refresh"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TAB DAFTAR TRANSAKSI -->
            <div class="tab-pane fade" id="list" role="tabpanel">
                <div class="card supplier-card">
                    <div class="card-header">
                        <h5><i class="fas fa-list me-2"></i>Daftar Transaksi (50 Terakhir)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Tanggal</th>
                                        <th>Customer</th>
                                        <th>Jenis</th>
                                        <th>Items</th>
                                        <th>Grand Total</th>
                                        <th>Status</th>
                                        <th>User</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transaksi_list as $transaksi): ?>
                                        <tr>
                                            <td><code><?= $transaksi['kode_transaksi'] ?></code></td>
                                            <td><?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?></td>
                                            <td><?= $transaksi['customer_name'] ?></td>
                                            <td>
                                                <?php
                                                $badge_class = 'secondary';
                                                $icon = 'fa-box';
                                                if ($transaksi['jenis_transaksi'] == 'service') {
                                                    $badge_class = 'info';
                                                    $icon = 'fa-tools';
                                                } elseif ($transaksi['jenis_transaksi'] == 'mixed') {
                                                    $badge_class = 'primary';
                                                    $icon = 'fa-layer-group';
                                                }
                                                ?>
                                                <span class="badge bg-<?= $badge_class ?>">
                                                    <i class="fas <?= $icon ?>"></i> <?= ucfirst($transaksi['jenis_transaksi']) ?>
                                                </span>
                                            </td>
                                            <td><?= $transaksi['total_item'] ?> item(s)</td>
                                            <td><strong>Rp <?= number_format($transaksi['grand_total'], 0, ',', '.') ?></strong></td>
                                            <td>
                                                <span class="badge bg-<?= $transaksi['status'] == 'completed' ? 'success' : ($transaksi['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                                    <?= ucfirst($transaksi['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= $transaksi['username'] ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-info" title="Detail"
                                                        data-bs-toggle="modal" data-bs-target="#detailtransaksi<?= $transaksi['id_transaksi'] ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <form method="POST" style="display: inline;"
                                                        onsubmit="return confirm('Yakin hapus transaksi ini?')">
                                                        <input type="hidden" name="action" value="delete_transaksi">
                                                        <input type="hidden" name="id_transaksi" value="<?= $transaksi['id_transaksi'] ?>">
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
        </div>
    </div>

    <!-- MODAL DETAIL TRANSAKSI -->
    <?php foreach ($detail_list as $transaksi): ?>
    <div class="modal fade" id="detailtransaksi<?= $transaksi['id_transaksi'] ?>" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-file-invoice me-2"></i>Detail Transaksi - <?= $transaksi['kode_transaksi'] ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php
                    // Get full transaction details
                    $trans_detail = $db->fetch("
                        SELECT t.*, u.username 
                        FROM transaksi t
                        LEFT JOIN users u ON t.id_user = u.id_user
                        WHERE t.id_transaksi = ?
                    ", [$transaksi['id_transaksi']]);
                    ?>
                    
                    <!-- Info Transaksi -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <strong>Kode Transaksi:</strong><br>
                            <code><?= $trans_detail['kode_transaksi'] ?></code>
                        </div>
                        <div class="col-md-3">
                            <strong>Tanggal:</strong><br>
                            <?= date('d/m/Y H:i', strtotime($trans_detail['tanggal_transaksi'])) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Customer:</strong><br>
                            <?= $trans_detail['customer_name'] ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Kasir:</strong><br>
                            <?= $trans_detail['username'] ?>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <strong>Jenis Transaksi:</strong><br>
                            <?php
                            $badge_class = 'secondary';
                            if ($trans_detail['jenis_transaksi'] == 'service') $badge_class = 'info';
                            elseif ($trans_detail['jenis_transaksi'] == 'mixed') $badge_class = 'primary';
                            ?>
                            <span class="badge bg-<?= $badge_class ?>">
                                <?= ucfirst($trans_detail['jenis_transaksi']) ?>
                            </span>
                        </div>
                        <div class="col-md-4">
                            <strong>Status:</strong><br>
                            <span class="badge bg-<?= $trans_detail['status'] == 'completed' ? 'success' : 'warning' ?>">
                                <?= ucfirst($trans_detail['status']) ?>
                            </span>
                        </div>
                        <div class="col-md-4">
                            <strong>Total Item:</strong><br>
                            <?= $trans_detail['total_item'] ?> item(s)
                        </div>
                    </div>

                    <!-- Detail Barang -->
                    <?php
                    $detail_barang = $db->fetchAll("
                        SELECT dt.*, b.nama_barang, b.kode_barang
                        FROM detail_transaksi dt
                        JOIN barang b ON dt.id_barang = b.id_barang 
                        WHERE dt.id_transaksi = ?
                    ", [$transaksi['id_transaksi']]);
                    
                    if (count($detail_barang) > 0):
                    ?>
                    <hr>
                    <h6><i class="fas fa-box me-2"></i>Detail Barang:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th>Qty</th>
                                    <th>Harga</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detail_barang as $detail): ?>
                                <tr>
                                    <td><code><?= $detail['kode_barang'] ?></code></td>
                                    <td><?= $detail['nama_barang'] ?></td>
                                    <td><?= $detail['jumlah'] ?></td>
                                    <td>Rp <?= number_format($detail['harga'], 0, ',', '.') ?></td>
                                    <td>Rp <?= number_format($detail['subtotal'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-light">
                                    <td colspan="4" class="text-end"><strong>Total Barang:</strong></td>
                                    <td><strong>Rp <?= number_format($trans_detail['total_barang'], 0, ',', '.') ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <!-- Detail Service -->
                    <?php
                    $detail_service = $db->fetchAll("
                        SELECT ds.*, l.kode_layanan, l.kategori_layanan
                        FROM detail_service_transaksi ds
                        LEFT JOIN layanan_service l ON ds.id_layanan = l.id_layanan
                        WHERE ds.id_transaksi = ?
                    ", [$transaksi['id_transaksi']]);
                    
                    if (count($detail_service) > 0):
                    ?>
                    <hr>
                    <h6><i class="fas fa-tools me-2"></i>Detail Layanan Service:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Layanan</th>
                                    <th>Kategori</th>
                                    <th>Qty</th>
                                    <th>Harga</th>
                                    <th>Subtotal</th>
                                    <th>Mekanik</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detail_service as $detail): ?>
                                <tr>
                                    <td><code><?= $detail['kode_layanan'] ?></code></td>
                                    <td><?= $detail['nama_layanan'] ?></td>
                                    <td><span class="badge bg-info"><?= $detail['kategori_layanan'] ?></span></td>
                                    <td><?= $detail['jumlah'] ?></td>
                                    <td>Rp <?= number_format($detail['harga'], 0, ',', '.') ?></td>
                                    <td>Rp <?= number_format($detail['subtotal'], 0, ',', '.') ?></td>
                                    <td><?= $detail['mekanik'] ?: '-' ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="table-light">
                                    <td colspan="5" class="text-end"><strong>Total Service:</strong></td>
                                    <td colspan="2"><strong>Rp <?= number_format($trans_detail['total_service'], 0, ',', '.') ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <!-- Summary -->
                    <hr>
                    <div class="row">
                        <div class="col-md-6 offset-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Total Harga:</strong></td>
                                    <td class="text-end">Rp <?= number_format($trans_detail['total_harga'], 0, ',', '.') ?></td>
                                </tr>
                                <?php if ($trans_detail['diskon'] > 0): ?>
                                <tr>
                                    <td><strong>Diskon:</strong></td>
                                    <td class="text-end">- Rp <?= number_format($trans_detail['diskon'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($trans_detail['pajak'] > 0): ?>
                                <tr>
                                    <td><strong>Pajak:</strong></td>
                                    <td class="text-end">+ Rp <?= number_format($trans_detail['pajak'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr class="table-success">
                                    <td><strong>Grand Total:</strong></td>
                                    <td class="text-end"><strong>Rp <?= number_format($trans_detail['grand_total'], 0, ',', '.') ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Bayar:</strong></td>
                                    <td class="text-end">Rp <?= number_format($trans_detail['bayar'], 0, ',', '.') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Kembalian:</strong></td>
                                    <td class="text-end">Rp <?= number_format($trans_detail['kembalian'], 0, ',', '.') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="window.print();">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Options untuk barang
        let barangOptions = `<option value="">Pilih Barang</option><?php foreach ($barang_list as $barang): ?>
            <option value="<?= $barang['id_barang'] ?>" 
                    data-harga="<?= $barang['harga_jual'] ?>"
                    data-stok="<?= $barang['stok'] ?>">
                <?= $barang['kode_barang'] . ' - ' . $barang['nama_barang'] ?> (Stok: <?= $barang['stok'] ?>)
            </option>
        <?php endforeach; ?>`;

        // Options untuk layanan
        let layananOptions = `<option value="">Pilih Layanan</option><?php 
        $current_kategori = '';
        foreach ($layanan_list as $layanan): 
            if ($current_kategori != $layanan['kategori_layanan']) {
                if ($current_kategori != '') echo '</optgroup>';
                echo '<optgroup label="' . $layanan['kategori_layanan'] . '">';
                $current_kategori = $layanan['kategori_layanan'];
            }
        ?>
            <option value="<?= $layanan['id_layanan'] ?>"
                    data-harga="<?= $layanan['harga_layanan'] ?>">
                <?= $layanan['kode_layanan'] . ' - ' . $layanan['nama_layanan'] ?>
            </option>
        <?php 
        endforeach; 
        if ($current_kategori != '') echo '</optgroup>';
        ?>`;

        // ADD BARANG ROW
        function addItemRow() {
            const tbody = document.getElementById('itemsBody');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select class="form-control" name="id_barang[]" onchange="updateItem(this)">
                        ${barangOptions}
                    </select>
                </td>
                <td><input type="number" class="form-control harga" name="price[]" readonly></td>
                <td><input type="number" class="form-control qty" name="quantity[]" min="1" onchange="hitungSubtotal(this)"></td>
                <td><input type="number" class="form-control subtotal" readonly></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)"><i class="fas fa-trash"></i></button></td>
            `;
            tbody.appendChild(newRow);
        }

        // ADD SERVICE ROW
        function addServiceRow() {
            const tbody = document.getElementById('serviceBody');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select class="form-control" name="id_layanan[]" onchange="updateService(this)">
                        ${layananOptions}
                    </select>
                </td>
                <td><input type="number" class="form-control harga-service" name="price_layanan[]" readonly></td>
                <td><input type="number" class="form-control qty-service" name="quantity_layanan[]" min="1" value="1" onchange="hitungSubtotalService(this)"></td>
                <td><input type="number" class="form-control subtotal-service" readonly></td>
                <td><input type="text" class="form-control" name="mekanik[]" placeholder="Nama mekanik"></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)"><i class="fas fa-trash"></i></button></td>
            `;
            tbody.appendChild(newRow);
        }

        // REMOVE ROW
        function removeRow(button) {
            const row = button.closest('tr');
            const tbody = document.getElementById('itemsBody');
            if (tbody.children.length > 1) {
                row.remove();
                updateGrandTotal();
            }
        }

        function removeServiceRow(button) {
            const row = button.closest('tr');
            const tbody = document.getElementById('serviceBody');
            if (tbody.children.length > 1) {
                row.remove();
                updateGrandTotal();
            }
        }

        // UPDATE ITEM (BARANG)
        function updateItem(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const row = selectElement.closest('tr');
            const hargaInput = row.querySelector('.harga');
            const qtyInput = row.querySelector('.qty');
            const subtotalInput = row.querySelector('.subtotal');

            if (selectedOption.value) {
                const harga = selectedOption.getAttribute('data-harga');
                const stok = selectedOption.getAttribute('data-stok');
                hargaInput.value = harga;
                qtyInput.max = stok;
                qtyInput.value = '';
                subtotalInput.value = '';
                qtyInput.placeholder = `Max: ${stok}`;
            } else {
                hargaInput.value = '';
                qtyInput.value = '';
                qtyInput.max = '';
                qtyInput.placeholder = '';
                subtotalInput.value = '';
            }
            updateGrandTotal();
        }

        // UPDATE SERVICE
        function updateService(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const row = selectElement.closest('tr');
            const hargaInput = row.querySelector('.harga-service');
            const qtyInput = row.querySelector('.qty-service');
            const subtotalInput = row.querySelector('.subtotal-service');

            if (selectedOption.value) {
                const harga = selectedOption.getAttribute('data-harga');
                hargaInput.value = harga;
                const subtotal = harga * (qtyInput.value || 1);
                subtotalInput.value = subtotal;
            } else {
                hargaInput.value = '';
                qtyInput.value = '1';
                subtotalInput.value = '';
            }
            updateGrandTotal();
        }

        // HITUNG SUBTOTAL BARANG
        function hitungSubtotal(qtyInput) {
            const row = qtyInput.closest('tr');
            const hargaInput = row.querySelector('.harga');
            const subtotalInput = row.querySelector('.subtotal');
            const barangSelect = row.querySelector('select[name="id_barang[]"]');

            const harga = parseFloat(hargaInput.value) || 0;
            const qty = parseInt(qtyInput.value) || 0;
            const maxStok = parseInt(qtyInput.max) || 0;

            if (qty > maxStok && maxStok > 0) {
                alert(`Quantity tidak boleh melebihi stok (${maxStok})`);
                qtyInput.value = maxStok;
                return;
            }

            if (!barangSelect.value && qty > 0) {
                alert('Pilih barang terlebih dahulu!');
                qtyInput.value = '';
                return;
            }

            const subtotal = harga * qty;
            subtotalInput.value = subtotal;
            updateGrandTotal();
        }

        // HITUNG SUBTOTAL SERVICE
        function hitungSubtotalService(qtyInput) {
            const row = qtyInput.closest('tr');
            const hargaInput = row.querySelector('.harga-service');
            const subtotalInput = row.querySelector('.subtotal-service');

            const harga = parseFloat(hargaInput.value) || 0;
            const qty = parseInt(qtyInput.value) || 0;
            const subtotal = harga * qty;
            subtotalInput.value = subtotal;
            updateGrandTotal();
        }

        // UPDATE GRAND TOTAL
        function updateGrandTotal() {
            // Hitung total barang
            const subtotalInputs = document.querySelectorAll('.subtotal');
            let totalBarang = 0;
            let totalItemBarang = 0;

            subtotalInputs.forEach(input => {
                const row = input.closest('tr');
                const qty = parseInt(row.querySelector('.qty').value) || 0;
                const subtotal = parseFloat(input.value) || 0;
                totalBarang += subtotal;
                totalItemBarang += qty;
            });

            // Hitung total service
            const subtotalServiceInputs = document.querySelectorAll('.subtotal-service');
            let totalService = 0;
            let totalItemService = 0;

            subtotalServiceInputs.forEach(input => {
                const row = input.closest('tr');
                const qty = parseInt(row.querySelector('.qty-service').value) || 0;
                const subtotal = parseFloat(input.value) || 0;
                totalService += subtotal;
                totalItemService += qty;
            });

            const totalHarga = totalBarang + totalService;
            const totalItem = totalItemBarang + totalItemService;

            const diskonPersen = parseFloat(document.getElementById('diskon').value) || 0;
            const pajakPersen = parseFloat(document.getElementById('pajak').value) || 0;

            const nilaiDiskon = (diskonPersen / 100) * totalHarga;
            const setelahDiskon = totalHarga - nilaiDiskon;
            const nilaiPajak = (pajakPersen / 100) * setelahDiskon;
            const grandTotal = setelahDiskon + nilaiPajak;

            document.getElementById('total_item').value = totalItem;
            document.getElementById('total_harga').value = totalHarga.toFixed(2);
            document.getElementById('grand_total').value = grandTotal.toFixed(2);
            
            updateKembalian();
        }

        // UPDATE KEMBALIAN
        function updateKembalian() {
            const grandTotal = parseFloat(document.getElementById('grand_total').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar').value) || 0;
            const kembalian = bayar - grandTotal;
            document.getElementById('kembalian').value = kembalian >= 0 ? kembalian.toFixed(2) : 0;
        }

        // RESET FORM
        function resetForm() {
            if (!confirm('Yakin ingin reset form?')) return;
            
            document.getElementById('transaksiForm').reset();

            // Reset barang rows
            const itemsBody = document.getElementById('itemsBody');
            itemsBody.innerHTML = `
                <tr>
                    <td>
                        <select class="form-control" name="id_barang[]" onchange="updateItem(this)">
                            ${barangOptions}
                        </select>
                    </td>
                    <td><input type="number" class="form-control harga" name="price[]" readonly></td>
                    <td><input type="number" class="form-control qty" name="quantity[]" min="1" onchange="hitungSubtotal(this)"></td>
                    <td><input type="number" class="form-control subtotal" readonly></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;

            // Reset service rows
            const serviceBody = document.getElementById('serviceBody');
            serviceBody.innerHTML = `
                <tr>
                    <td>
                        <select class="form-control" name="id_layanan[]" onchange="updateService(this)">
                            ${layananOptions}
                        </select>
                    </td>
                    <td><input type="number" class="form-control harga-service" name="price_layanan[]" readonly></td>
                    <td><input type="number" class="form-control qty-service" name="quantity_layanan[]" min="1" value="1" onchange="hitungSubtotalService(this)"></td>
                    <td><input type="number" class="form-control subtotal-service" readonly></td>
                    <td><input type="text" class="form-control" name="mekanik[]" placeholder="Nama mekanik"></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;

            updateGrandTotal();
            document.getElementById('customer_name').focus();
        }

        // FORM VALIDATION
        document.getElementById('transaksiForm').addEventListener('submit', function(e) {
            const customerName = document.getElementById('customer_name').value.trim();
            const grandTotal = parseFloat(document.getElementById('grand_total').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar').value) || 0;

            if (!customerName) {
                alert('Nama customer harus diisi!');
                e.preventDefault();
                return;
            }

            // Check if at least one item (barang or service) exists
            const barangSelects = document.querySelectorAll('select[name="id_barang[]"]');
            const layananSelects = document.querySelectorAll('select[name="id_layanan[]"]');
            let hasValidItem = false;

            barangSelects.forEach((select, i) => {
                const qty = parseInt(document.querySelectorAll('.qty')[i].value) || 0;
                if (select.value && qty > 0) hasValidItem = true;
            });

            layananSelects.forEach((select, i) => {
                const qty = parseInt(document.querySelectorAll('.qty-service')[i].value) || 0;
                if (select.value && qty > 0) hasValidItem = true;
            });

            if (!hasValidItem) {
                alert('Minimal harus ada 1 item (barang atau service)!');
                e.preventDefault();
                return;
            }

            if (grandTotal <= 0) {
                alert('Grand total harus lebih dari 0!');
                e.preventDefault();
                return;
            }

            if (bayar < grandTotal) {
                alert('Jumlah bayar tidak boleh kurang dari grand total!');
                e.preventDefault();
                return;
            }

            if (!confirm('Yakin ingin menyimpan transaksi ini?')) {
                e.preventDefault();
                return;
            }
        });

        // Auto-focus
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('customer_name').focus();
        });
    </script>
</body>
</html>