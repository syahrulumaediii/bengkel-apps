<?php
// session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
$auth = new Auth();
checkAuth();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add_transaksi_barang':
            if ($auth->getUserRole() == 'admin') {
                $error = "Admin tidak diperbolehkan menambah transaksi.";
                break;
            }
            try {
                $db->getConnection()->beginTransaction();

                // Insert transaksi
                $db->query(
                    "INSERT INTO transaksi (
                        kode_transaksi, tanggal_transaksi, customer_name, 
                        total_item, total_harga, total_barang, diskon, pajak, grand_total, 
                        bayar, kembalian, id_user, status, jenis_transaksi
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', 'barang')",
                    [
                        $_POST['kode_transaksi'],
                        $_POST['tanggal_transaksi'],
                        $_POST['customer_name'],
                        $_POST['total_item'],
                        $_POST['total_harga'],
                        $_POST['total_harga'], // total_barang sama dengan total_harga untuk transaksi barang
                        $_POST['diskon'],
                        $_POST['pajak'],
                        $_POST['grand_total'],
                        $_POST['bayar'],
                        $_POST['kembalian'],
                        $_SESSION['user']['id_user']
                    ]
                );

                $transaksi_id = $db->lastInsertId();

                // Insert detail transaksi dan update stok
                $barang_ids = $_POST['id_barang'];
                $quantities = $_POST['quantity'];
                $prices = $_POST['price'];

                for ($i = 0; $i < count($barang_ids); $i++) {
                    if (!empty($barang_ids[$i]) && $quantities[$i] > 0) {
                        // Ambil stok
                        $barang = $db->fetch("SELECT stok, nama_barang FROM barang WHERE id_barang = ?", [$barang_ids[$i]]);
                        if (!$barang || $barang['stok'] < $quantities[$i]) {
                            throw new Exception("Stok tidak cukup untuk " . $barang['nama_barang']);
                        }

                        $subtotal = $quantities[$i] * $prices[$i];

                        // Insert detail transaksi
                        $db->query(
                            "INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)",
                            [$transaksi_id, $barang_ids[$i], $quantities[$i], $prices[$i], $subtotal]
                        );

                        // Update stok
                        $db->query(
                            "UPDATE barang SET stok = stok - ? WHERE id_barang = ?",
                            [$quantities[$i], $barang_ids[$i]]
                        );
                    }
                }

                $db->getConnection()->commit();
                $message = "Transaksi penjualan barang berhasil disimpan!";
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
            break;

        case 'add_transaksi_service':
            if ($auth->getUserRole() == 'admin') {
                $error = "Admin tidak diperbolehkan menambah transaksi.";
                break;
            }
                try {
                    $db->getConnection()->beginTransaction();

                    /* =======================
                    HITUNG TOTAL
                    ======================= */
                    $total_service = $_POST['total_service'] ?? 0;
                    $total_barang  = $_POST['total_barang'] ?? 0;
                    $total_harga   = $total_service + $total_barang;

                    /* =======================
                    INSERT TRANSAKSI (FIX HY093)
                    ======================= */
                    $db->query(
                        "INSERT INTO transaksi (
                            kode_transaksi,
                            tanggal_transaksi,
                            customer_name,
                            total_item,
                            total_harga,
                            total_service,
                            total_barang,
                            diskon,
                            pajak,
                            grand_total,
                            bayar,
                            kembalian,
                            id_user,
                            status,
                            jenis_transaksi
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?)",
                        [
                            $_POST['kode_transaksi'],
                            $_POST['tanggal_transaksi'],
                            $_POST['customer_name'],
                            $_POST['total_item'],
                            $total_harga,
                            $total_service,
                            $total_barang,
                            $_POST['diskon'],
                            $_POST['pajak'],
                            $_POST['grand_total'],
                            $_POST['bayar'],
                            $_POST['kembalian'],
                            $_SESSION['user']['id_user'],
                            $total_barang > 0 ? 'mixed' : 'service'
                        ]
                    );

                    $transaksi_id = $db->lastInsertId();

                    /* =======================
                    DETAIL SERVICE (DENGAN ID_MEKANIK)
                    ======================= */
                    if (!empty($_POST['id_layanan'])) {
                        $layanan_ids    = $_POST['id_layanan'];
                        $layanan_names  = $_POST['layanan_name'];
                        $layanan_prices = $_POST['layanan_price'];
                        $id_mekaniks    = $_POST['id_mekanik'] ?? []; // Gunakan id_mekanik
                        $keterangans    = $_POST['keterangan_service'] ?? [];

                        for ($i = 0; $i < count($layanan_ids); $i++) {
                            if (!empty($layanan_ids[$i])) {

                                $harga = $layanan_prices[$i];
                                $id_mekanik = !empty($id_mekaniks[$i]) ? $id_mekaniks[$i] : null;

                                $db->query(
                                    "INSERT INTO detail_service_transaksi (
                                        id_transaksi,
                                        id_layanan,
                                        nama_layanan,
                                        jumlah,
                                        harga,
                                        subtotal,
                                        id_mekanik,
                                        keterangan
                                    ) VALUES (?, ?, ?, 1, ?, ?, ?, ?)",
                                    [
                                        $transaksi_id,
                                        $layanan_ids[$i],
                                        $layanan_names[$i],
                                        $harga,
                                        $harga,
                                        $id_mekanik,
                                        $keterangans[$i] ?? null
                                    ]
                                );
                            }
                        }
                    }


                // Insert detail barang (jika ada barang yang diganti/dipakai)
                if (isset($_POST['id_barang']) && is_array($_POST['id_barang'])) {
                    $barang_ids = $_POST['id_barang'];
                    $quantities = $_POST['quantity'];
                    $prices = $_POST['price'];

                    for ($i = 0; $i < count($barang_ids); $i++) {
                        if (!empty($barang_ids[$i]) && $quantities[$i] > 0) {
                            // Ambil stok
                            $barang = $db->fetch("SELECT stok, nama_barang FROM barang WHERE id_barang = ?", [$barang_ids[$i]]);
                            if (!$barang || $barang['stok'] < $quantities[$i]) {
                                throw new Exception("Stok tidak cukup untuk " . $barang['nama_barang']);
                            }

                            $subtotal = $quantities[$i] * $prices[$i];

                            // Insert detail transaksi
                            $db->query(
                                "INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, harga, subtotal) VALUES (?, ?, ?, ?, ?)",
                                [$transaksi_id, $barang_ids[$i], $quantities[$i], $prices[$i], $subtotal]
                            );

                            // Update stok
                            $db->query(
                                "UPDATE barang SET stok = stok - ? WHERE id_barang = ?",
                                [$quantities[$i], $barang_ids[$i]]
                            );
                        }
                    }
                }

                $db->getConnection()->commit();
                $jenis = $total_barang > 0 ? "service + barang" : "service";
                $message = "Transaksi {$jenis} berhasil disimpan!";
            } catch (Exception $e) {
                $db->getConnection()->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
            break;

        case 'delete_transaksi':
            if ($auth->getUserRole() == 'staff') {
                $error = "Staff tidak diperbolehkan menghapus transaksi.";
                break;
            }
            try {
                $db->getConnection()->beginTransaction();

                // Ambil detail barang
                $details = $db->fetchAll(
                    "SELECT id_barang, jumlah FROM detail_transaksi WHERE id_transaksi = ?",
                    [$_POST['id_transaksi']]
                );

                // Restore stok
                foreach ($details as $detail) {
                    $db->query(
                        "UPDATE barang SET stok = stok + ? WHERE id_barang = ?",
                        [$detail['jumlah'], $detail['id_barang']]
                    );
                }

                // Hapus detail service
                $db->query("DELETE FROM detail_service_transaksi WHERE id_transaksi = ?", [$_POST['id_transaksi']]);
                
                // Hapus detail barang dan transaksi
                $db->query("DELETE FROM detail_transaksi WHERE id_transaksi = ?", [$_POST['id_transaksi']]);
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

// Ambil data barang, layanan, dan MEKANIK
$barang_list = $db->fetchAll("SELECT id_barang, kode_barang, nama_barang, harga_jual, stok FROM barang WHERE stok > 0 AND status = 'aktif' ORDER BY nama_barang");
$layanan_list = $db->fetchAll("SELECT id_layanan, kode_layanan, nama_layanan, harga_layanan, kategori_layanan, durasi_estimasi FROM layanan_service WHERE status = 'aktif' ORDER BY nama_layanan");
$mekanik_list = $db->fetchAll("SELECT id_mekanik, kode_mekanik, nama_mekanik, status FROM mekanik WHERE status = 'aktif' ORDER BY nama_mekanik");

// Query transaksi dengan jenis transaksi
$transaksi_list = $db->fetchAll("
    SELECT t.id_transaksi, t.kode_transaksi, t.tanggal_transaksi, t.customer_name, 
           t.total_item, t.grand_total, t.status, t.jenis_transaksi, u.username
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC
    LIMIT 100
");

$detail_list = $db->fetchAll("
    SELECT 
        t.id_transaksi,
        t.kode_transaksi,
        t.tanggal_transaksi,
        t.customer_name,
        t.total_item,
        t.total_harga,
        t.total_service,
        t.total_barang,
        t.diskon,
        t.pajak,
        t.grand_total,
        t.bayar,
        t.kembalian,
        t.status,
        t.jenis_transaksi,
        t.created_at,
        t.updated_at,
        u.username AS nama_user,
        (SELECT COUNT(*) FROM detail_transaksi dt WHERE dt.id_transaksi = t.id_transaksi) AS JumlahBarang,
        (SELECT COUNT(*) FROM detail_service_transaksi dst WHERE dst.id_transaksi = t.id_transaksi) AS JumlahService
    FROM transaksi t
    LEFT JOIN users u ON t.id_user = u.id_user
    ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - Bengkel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        .transaction-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        .form-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .form-section-title {
            font-weight: 600;
            color: #495057;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dee2e6;
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .modal-content, .modal-content * {
                visibility: visible;
            }
            .modal-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
                border: none;
            }
            .modal-header, .modal-footer {
                display: none;
            }
        }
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
                                    <li class="breadcrumb-item active">Transaksi</li>
                                </ol>
                            </nav>

                            <div class="header-title">
                                <div class="icon-bg">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                Manajemen Transaksi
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
                                <div class="stat-item">
                                    <span class="stat-number"><?= count($mekanik_list) ?></span>
                                    <div class="stat-label">Mekanik Aktif</div>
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
            <?php if ($auth->getUserRole() != 'admin'): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="barang-tab" data-bs-toggle="tab" data-bs-target="#barang"
                    type="button" role="tab">
                    <i class="fas fa-shopping-cart me-2"></i> Penjualan Barang
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="service-tab" data-bs-toggle="tab" data-bs-target="#service"
                    type="button" role="tab">
                    <i class="fas fa-wrench me-2"></i> Transaksi Service
                </button>
            </li>
            <?php endif; ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php if ($auth->getUserRole() == 'admin') echo 'active'; ?>" id="list-tab" data-bs-toggle="tab" data-bs-target="#list" type="button"
                    role="tab">
                    <i class="fas fa-list me-2"></i> Daftar Transaksi
                </button>
            </li>
        </ul>

        <div class="tab-content" id="transaksiTabsContent">
            <?php if ($auth->getUserRole() != 'admin'): ?>
            <!-- TAB PENJUALAN BARANG -->
            <div class="tab-pane fade show active" id="barang" role="tabpanel">
                <div class="card supplier-card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-shopping-cart me-2"></i>Transaksi Penjualan Barang</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="transaksiBarangForm">
                            <input type="hidden" name="action" value="add_transaksi_barang">

                            <!-- Info Transaksi -->
                            <div class="form-section">
                                <h6 class="form-section-title"><i class="fas fa-info-circle me-2"></i>Informasi Transaksi</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kode Transaksi</label>
                                        <input type="text" class="form-control" name="kode_transaksi"
                                            value="<?= $kode_transaksi ?>" readonly>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tanggal Transaksi</label>
                                        <input type="date" class="form-control" name="tanggal_transaksi"
                                            value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nama Customer <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="customer_name"
                                            id="customer_name_barang" placeholder="Masukkan nama customer" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Daftar Barang -->
                            <div class="form-section">
                                <h6 class="form-section-title"><i class="fas fa-box me-2"></i>Daftar Barang</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="itemsTableBarang">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="40%">Barang</th>
                                                <th width="20%">Harga</th>
                                                <th width="15%">Qty</th>
                                                <th width="20%">Subtotal</th>
                                                <th width="5%">
                                                    <button type="button" class="btn btn-success btn-sm" onclick="addItemRowBarang()">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="itemsBodyBarang">
                                            <tr>
                                                <td>
                                                    <select class="form-control" name="id_barang[]" onchange="updateItemBarang(this)">
                                                        <option value="">-- Pilih Barang --</option>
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
                                                <td><input type="number" class="form-control harga-barang" name="price[]" readonly></td>
                                                <td><input type="number" class="form-control qty-barang" name="quantity[]" min="1" onchange="hitungSubtotalBarang(this)"></td>
                                                <td><input type="number" class="form-control subtotal-barang" readonly></td>
                                                <td>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeRowBarang(this)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Summary -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Ringkasan</h6>
                                            <table class="table table-sm">
                                                <tr>
                                                    <td>Total Item:</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="total_item" id="total_item_barang" readonly></td>
                                                </tr>
                                                <tr>
                                                    <td>Total Harga:</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="total_harga" id="total_harga_barang" readonly></td>
                                                </tr>
                                                <tr>
                                                    <td>Diskon (%):</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="diskon" id="diskon_barang" value="0" min="0" max="100" onchange="updateGrandTotalBarang()"></td>
                                                </tr>
                                                <tr>
                                                    <td>Pajak (%):</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="pajak" id="pajak_barang" value="0" min="0" max="100" onchange="updateGrandTotalBarang()"></td>
                                                </tr>
                                                <tr class="table-success">
                                                    <td><strong>Grand Total:</strong></td>
                                                    <td><input type="number" class="form-control form-control-sm fw-bold" name="grand_total" id="grand_total_barang" readonly></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Pembayaran</h6>
                                            <div class="mb-3">
                                                <label class="form-label">Bayar <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" name="bayar" id="bayar_barang" onchange="updateKembalianBarang()" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Kembalian</label>
                                                <input type="number" class="form-control" name="kembalian" id="kembalian_barang" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Simpan Transaksi
                                </button>
                                <button type="button" class="btn btn-secondary btn-lg" onclick="resetFormBarang()">
                                    <i class="fas fa-redo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($auth->getUserRole() != 'admin'): ?>
            <!-- TAB TRANSAKSI SERVICE -->
            <div class="tab-pane fade" id="service" role="tabpanel">
                <div class="card supplier-card">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-wrench me-2"></i>Transaksi Service</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="transaksiServiceForm">
                            <input type="hidden" name="action" value="add_transaksi_service">

                            <!-- Info Transaksi -->
                            <div class="form-section">
                                <h6 class="form-section-title"><i class="fas fa-info-circle me-2"></i>Informasi Transaksi</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kode Transaksi</label>
                                        <input type="text" class="form-control" name="kode_transaksi"
                                            value="<?= $kode_transaksi ?>" readonly>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tanggal Transaksi</label>
                                        <input type="date" class="form-control" name="tanggal_transaksi"
                                            value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nama Customer <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="customer_name"
                                            id="customer_name_service" placeholder="Masukkan nama customer" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Daftar Layanan Service -->
                            <div class="form-section">
                                <h6 class="form-section-title">
                                    <i class="fas fa-tools me-2"></i>Layanan Service
                                </h6>

                                <div class="table-responsive">
                                    <table class="table table-bordered" id="serviceTable">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="30%">Layanan</th>
                                                <th width="15%">Harga</th>
                                                <th width="20%">Mekanik</th>
                                                <th width="20%">Keterangan</th>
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
                                                        <option value="">-- Pilih Layanan --</option>
                                                        <?php foreach ($layanan_list as $layanan): ?>
                                                            <option value="<?= $layanan['id_layanan'] ?>"
                                                                data-nama="<?= $layanan['nama_layanan'] ?>"
                                                                data-harga="<?= $layanan['harga_layanan'] ?>">
                                                                <?= $layanan['kode_layanan'] . ' - ' . $layanan['nama_layanan'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="hidden" name="layanan_name[]" class="layanan-name">
                                                </td>

                                                <td>
                                                    <input type="number" class="form-control layanan-price" name="layanan_price[]" readonly>
                                                </td>

                                                <td>
                                                    <select class="form-control" name="id_mekanik[]">
                                                        <option value="">-- Pilih Mekanik --</option>
                                                        <?php foreach ($mekanik_list as $mekanik): ?>
                                                            <option value="<?= $mekanik['id_mekanik'] ?>">
                                                                <?= $mekanik['kode_mekanik'] . ' - ' . $mekanik['nama_mekanik'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </td>

                                                <td>
                                                    <input type="text" class="form-control" name="keterangan_service[]" placeholder="Keterangan">
                                                </td>

                                                <td>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>

                                    </table>
                                </div>
                            </div>


                            <!-- Barang yang Diganti/Dipakai -->
                            <div class="form-section">
                                <h6 class="form-section-title">
                                    <i class="fas fa-box-open me-2"></i>Barang yang Diganti/Dipakai 
                                    <small class="text-muted">(Opsional)</small>
                                </h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="itemsTableService">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="40%">Barang</th>
                                                <th width="20%">Harga</th>
                                                <th width="15%">Qty</th>
                                                <th width="20%">Subtotal</th>
                                                <th width="5%">
                                                    <button type="button" class="btn btn-success btn-sm" onclick="addItemRowService()">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="itemsBodyService">
                                            <tr>
                                                <td>
                                                    <select class="form-control" name="id_barang[]" onchange="updateItemService(this)">
                                                        <option value="">-- Pilih Barang --</option>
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
                                                <td><input type="number" class="form-control harga-service" name="price[]" readonly></td>
                                                <td><input type="number" class="form-control qty-service" name="quantity[]" min="1" onchange="hitungSubtotalItemService(this)"></td>
                                                <td><input type="number" class="form-control subtotal-service" readonly></td>
                                                <td>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeRowService(this)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Summary -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Ringkasan</h6>
                                            <table class="table table-sm">
                                                <tr>
                                                    <td>Total Item:</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="total_item" id="total_item_service" readonly></td>
                                                </tr>
                                                <tr>
                                                    <td>Total Service:</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="total_service" id="total_service" readonly></td>
                                                </tr>
                                                <tr>
                                                    <td>Total Barang:</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="total_barang" id="total_barang" readonly></td>
                                                </tr>
                                                <tr>
                                                    <td>Diskon (%):</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="diskon" id="diskon_service" value="0" min="0" max="100" onchange="updateGrandTotalService()"></td>
                                                </tr>
                                                <tr>
                                                    <td>Pajak (%):</td>
                                                    <td><input type="number" class="form-control form-control-sm" name="pajak" id="pajak_service" value="0" min="0" max="100" onchange="updateGrandTotalService()"></td>
                                                </tr>
                                                <tr class="table-success">
                                                    <td><strong>Grand Total:</strong></td>
                                                    <td><input type="number" class="form-control form-control-sm fw-bold" name="grand_total" id="grand_total_service" readonly></td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">Pembayaran</h6>
                                            <div class="mb-3">
                                                <label class="form-label">Bayar <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" name="bayar" id="bayar_service" onchange="updateKembalianService()" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Kembalian</label>
                                                <input type="number" class="form-control" name="kembalian" id="kembalian_service" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-save"></i> Simpan Transaksi
                                </button>
                                <button type="button" class="btn btn-secondary btn-lg" onclick="resetFormService()">
                                    <i class="fas fa-redo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- TAB DAFTAR TRANSAKSI -->
            <div class="tab-pane fade <?php if ($auth->getUserRole() == 'admin') echo 'show active'; ?>" id="list" role="tabpanel">
                <div class="card supplier-card">
                    <div class="card-header">
                        <h5><i class="fas fa-list me-2"></i>Daftar Transaksi (100 Terakhir)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Kode Transaksi</th>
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
                                            <td><?= $transaksi['kode_transaksi'] ?></td>
                                            <td><?= date('d/m/Y', strtotime($transaksi['tanggal_transaksi'])) ?></td>
                                            <td><?= $transaksi['customer_name'] ?></td>
                                            <td>
                                                <?php
                                                $badge_color = 'secondary';
                                                $icon = 'fa-shopping-cart';
                                                if ($transaksi['jenis_transaksi'] == 'service') {
                                                    $badge_color = 'success';
                                                    $icon = 'fa-wrench';
                                                } elseif ($transaksi['jenis_transaksi'] == 'mixed') {
                                                    $badge_color = 'info';
                                                    $icon = 'fa-layer-group';
                                                }
                                                ?>
                                                <span class="badge bg-<?= $badge_color ?> transaction-type-badge">
                                                    <i class="fas <?= $icon ?> me-1"></i><?= ucfirst($transaksi['jenis_transaksi']) ?>
                                                </span>
                                            </td>
                                            <td><?= $transaksi['total_item'] ?> item(s)</td>
                                            <td>Rp <?= number_format($transaksi['grand_total'], 0, ',', '.') ?></td>
                                            <td>
                                                <span class="badge bg-<?= $transaksi['status'] == 'completed' ? 'success' : ($transaksi['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                                    <?= ucfirst($transaksi['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= $transaksi['username'] ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-info" title="Detail Transaksi" 
                                                        data-bs-toggle="modal" data-bs-target="#detailtransaksi<?= $transaksi['id_transaksi'] ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($auth->getUserRole() != 'staff'): ?>
                                                    <form method="POST" style="display: inline;"
                                                        onsubmit="return confirm('Yakin hapus transaksi ini? Stok akan dikembalikan.')">
                                                        <input type="hidden" name="action" value="delete_transaksi">
                                                        <input type="hidden" name="id_transaksi" value="<?= $transaksi['id_transaksi'] ?>">
                                                        <button type="submit" class="btn btn-danger" title="Hapus Transaksi">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                    <?php endif; ?>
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

    <!-- Modal Detail Transaksi -->
    <?php foreach ($detail_list as $transaksi): ?>
        <div class="modal fade" id="detailtransaksi<?= $transaksi['id_transaksi'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">
                            Detail Transaksi - <?= $transaksi['kode_transaksi'] ?>
                            <span class="badge bg-light text-dark ms-2"><?= ucfirst($transaksi['jenis_transaksi']) ?></span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Informasi Transaksi -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <table class="table table-sm">
                                    <tr>
                                        <td width="40%"><strong>Kode Transaksi:</strong></td>
                                        <td><?= $transaksi['kode_transaksi'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal:</strong></td>
                                        <td><?= date('d/m/Y H:i', strtotime($transaksi['tanggal_transaksi'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer:</strong></td>
                                        <td><?= $transaksi['customer_name'] ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm">
                                    <tr>
                                        <td width="40%"><strong>Kasir:</strong></td>
                                        <td><?= $transaksi['nama_user'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?= $transaksi['status'] == 'completed' ? 'success' : ($transaksi['status'] == 'pending' ? 'warning' : 'danger') ?>">
                                                <?= ucfirst($transaksi['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Item:</strong></td>
                                        <td><?= $transaksi['total_item'] ?> item(s)</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <?php
                        // Query detail service dengan JOIN ke mekanik
                        $detail_service = $db->fetchAll(
                            "SELECT dst.*, l.kategori_layanan, l.durasi_estimasi, m.nama_mekanik, m.kode_mekanik
                            FROM detail_service_transaksi dst
                            JOIN layanan_service l ON dst.id_layanan = l.id_layanan 
                            LEFT JOIN mekanik m ON dst.id_mekanik = m.id_mekanik
                            WHERE dst.id_transaksi = ?",
                            [$transaksi['id_transaksi']]
                        );

                        // Query detail barang
                        $detail_barang = $db->fetchAll(
                            "SELECT dt.*, b.nama_barang, b.kode_barang
                            FROM detail_transaksi dt
                            JOIN barang b ON dt.id_barang = b.id_barang 
                            WHERE dt.id_transaksi = ?",
                            [$transaksi['id_transaksi']]
                        );
                        ?>

                        <!-- Detail Service (jika ada) -->
                        <?php if (count($detail_service) > 0): ?>
                            <hr>
                            <h6 class="text-success"><i class="fas fa-wrench me-2"></i>Detail Layanan Service:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nama Layanan</th>
                                            <th>Kategori</th>
                                            <th>Harga</th>
                                            <th>Mekanik</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($detail_service as $service): ?>
                                            <tr>
                                                <td><?= $service['nama_layanan'] ?></td>
                                                <td><?= $service['kategori_layanan'] ?></td>
                                                <td>Rp <?= number_format($service['harga'], 0, ',', '.') ?></td>
                                                <td>
                                                    <?php if ($service['nama_mekanik']): ?>
                                                        <span class="badge bg-info">
                                                            <?= $service['kode_mekanik'] . ' - ' . $service['nama_mekanik'] ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $service['keterangan'] ?? '-' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Detail Barang (jika ada) -->
                        <?php if (count($detail_barang) > 0): ?>
                            <hr>
                            <h6 class="text-primary"><i class="fas fa-box me-2"></i>Detail Barang:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Kode Barang</th>
                                            <th>Nama Barang</th>
                                            <th>Qty</th>
                                            <th>Harga</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($detail_barang as $barang): ?>
                                            <tr>
                                                <td><?= $barang['kode_barang'] ?></td>
                                                <td><?= $barang['nama_barang'] ?></td>
                                                <td><?= $barang['jumlah'] ?></td>
                                                <td>Rp <?= number_format($barang['harga'], 0, ',', '.') ?></td>
                                                <td>Rp <?= number_format($barang['subtotal'], 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Summary Pembayaran -->
                        <hr>
                        <div class="row">
                            <div class="col-md-6 offset-md-6">
                                <table class="table table-sm">
                                    <?php if ($transaksi['total_service'] > 0): ?>
                                        <tr>
                                            <td><strong>Total Service:</strong></td>
                                            <td class="text-end">Rp <?= number_format($transaksi['total_service'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php if ($transaksi['total_barang'] > 0): ?>
                                        <tr>
                                            <td><strong>Total Barang:</strong></td>
                                            <td class="text-end">Rp <?= number_format($transaksi['total_barang'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td><strong>Total Harga:</strong></td>
                                        <td class="text-end">Rp <?= number_format($transaksi['total_harga'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php if ($transaksi['diskon'] > 0): ?>
                                        <tr>
                                            <td><strong>Diskon:</strong></td>
                                            <td class="text-end">Rp <?= number_format($transaksi['diskon'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php if ($transaksi['pajak'] > 0): ?>
                                        <tr>
                                            <td><strong>Pajak:</strong></td>
                                            <td class="text-end">Rp <?= number_format($transaksi['pajak'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr class="table-success">
                                        <td><strong>Grand Total:</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($transaksi['grand_total'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Bayar:</strong></td>
                                        <td class="text-end">Rp <?= number_format($transaksi['bayar'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kembalian:</strong></td>
                                        <td class="text-end">Rp <?= number_format($transaksi['kembalian'], 0, ',', '.') ?></td>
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
        // Data barang, layanan, dan MEKANIK
        let barangOptions = `<option value="">-- Pilih Barang --</option><?php foreach ($barang_list as $barang): ?>
            <option value="<?= $barang['id_barang'] ?>" 
                    data-harga="<?= $barang['harga_jual'] ?>"
                    data-stok="<?= $barang['stok'] ?>">
                <?= $barang['kode_barang'] . ' - ' . $barang['nama_barang'] . ' (Stok: ' . $barang['stok'] . ')' ?>
            </option>
        <?php endforeach; ?>`;

        let layananOptions = `<option value="">-- Pilih Layanan --</option><?php foreach ($layanan_list as $layanan): ?>
            <option value="<?= $layanan['id_layanan'] ?>" 
                    data-nama="<?= $layanan['nama_layanan'] ?>"
                    data-harga="<?= $layanan['harga_layanan'] ?>"
                    data-kategori="<?= $layanan['kategori_layanan'] ?>">
                <?= $layanan['kode_layanan'] . ' - ' . $layanan['nama_layanan'] . ' (' . $layanan['kategori_layanan'] . ')' ?>
            </option>
        <?php endforeach; ?>`;

        let mekanikOptions = `<option value="">-- Pilih Mekanik --</option><?php foreach ($mekanik_list as $mekanik): ?>
            <option value="<?= $mekanik['id_mekanik'] ?>">
                <?= $mekanik['kode_mekanik'] . ' - ' . $mekanik['nama_mekanik'] ?>
            </option>
        <?php endforeach; ?>`;

        // ==================== TRANSAKSI BARANG ====================
        function addItemRowBarang() {
            const tbody = document.getElementById('itemsBodyBarang');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select class="form-control" name="id_barang[]" onchange="updateItemBarang(this)">
                        ${barangOptions}
                    </select>
                </td>
                <td><input type="number" class="form-control harga-barang" name="price[]" readonly></td>
                <td><input type="number" class="form-control qty-barang" name="quantity[]" min="1" onchange="hitungSubtotalBarang(this)"></td>
                <td><input type="number" class="form-control subtotal-barang" readonly></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRowBarang(this)"><i class="fas fa-trash"></i></button></td>
            `;
            tbody.appendChild(newRow);
        }

        function removeRowBarang(button) {
            const row = button.closest('tr');
            const tbody = document.getElementById('itemsBodyBarang');
            if (tbody.children.length > 1) {
                row.remove();
                updateGrandTotalBarang();
            } else {
                alert('Minimal harus ada 1 baris item!');
            }
        }

        function updateItemBarang(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const row = selectElement.closest('tr');
            const hargaInput = row.querySelector('.harga-barang');
            const qtyInput = row.querySelector('.qty-barang');
            const subtotalInput = row.querySelector('.subtotal-barang');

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
            updateGrandTotalBarang();
        }

        function hitungSubtotalBarang(qtyInput) {
            const row = qtyInput.closest('tr');
            const hargaInput = row.querySelector('.harga-barang');
            const subtotalInput = row.querySelector('.subtotal-barang');
            const barangSelect = row.querySelector('select[name="id_barang[]"]');

            const harga = parseFloat(hargaInput.value) || 0;
            const qty = parseInt(qtyInput.value) || 0;
            const maxStok = parseInt(qtyInput.max) || 0;

            if (qty > maxStok && maxStok > 0) {
                alert(`Quantity tidak boleh melebihi stok yang tersedia (${maxStok})`);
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
            updateGrandTotalBarang();
        }

        function updateGrandTotalBarang() {
            const subtotalInputs = document.querySelectorAll('.subtotal-barang');
            let totalHarga = 0;
            let totalItem = 0;

            subtotalInputs.forEach(input => {
                const row = input.closest('tr');
                const qty = parseInt(row.querySelector('.qty-barang').value) || 0;
                const subtotal = parseFloat(input.value) || 0;
                totalHarga += subtotal;
                totalItem += qty;
            });

            const diskonPersen = parseFloat(document.getElementById('diskon_barang').value) || 0;
            const pajakPersen = parseFloat(document.getElementById('pajak_barang').value) || 0;

            const nilaiDiskon = (diskonPersen / 100) * totalHarga;
            const setelahDiskon = totalHarga - nilaiDiskon;
            const nilaiPajak = (pajakPersen / 100) * setelahDiskon;
            const grandTotal = setelahDiskon + nilaiPajak;

            document.getElementById('total_item_barang').value = totalItem;
            document.getElementById('total_harga_barang').value = totalHarga.toFixed(2);
            document.getElementById('grand_total_barang').value = grandTotal.toFixed(2);
        }

        function updateKembalianBarang() {
            const grandTotal = parseFloat(document.getElementById('grand_total_barang').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar_barang').value) || 0;
            const kembalian = bayar - grandTotal;
            document.getElementById('kembalian_barang').value = kembalian >= 0 ? kembalian : 0;
        }

        function resetFormBarang() {
            document.getElementById('transaksiBarangForm').reset();
            const tbody = document.getElementById('itemsBodyBarang');
            tbody.innerHTML = `
                <tr>
                    <td>
                        <select class="form-control" name="id_barang[]" onchange="updateItemBarang(this)">
                            ${barangOptions}
                        </select>
                    </td>
                    <td><input type="number" class="form-control harga-barang" name="price[]" readonly></td>
                    <td><input type="number" class="form-control qty-barang" name="quantity[]" min="1" onchange="hitungSubtotalBarang(this)"></td>
                    <td><input type="number" class="form-control subtotal-barang" readonly></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRowBarang(this)"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;
            updateGrandTotalBarang();
            document.getElementById('customer_name_barang').focus();
        }

        // ==================== TRANSAKSI SERVICE ====================
        function addServiceRow() {
            const tbody = document.getElementById('serviceBody');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select class="form-control" name="id_layanan[]" onchange="updateService(this)">
                        ${layananOptions}
                    </select>
                    <input type="hidden" name="layanan_name[]" class="layanan-name">
                </td>
                <td>
                    <input type="number" class="form-control layanan-price" name="layanan_price[]" readonly>
                </td>
                <td>
                    <select class="form-control" name="id_mekanik[]">
                        ${mekanikOptions}
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control" name="keterangan_service[]" placeholder="Keterangan">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(newRow);
        }


        function removeServiceRow(button) {
            const row = button.closest('tr');
            const tbody = document.getElementById('serviceBody');
            if (tbody.children.length > 1) {
                row.remove();
                updateGrandTotalService();
            } else {
                alert('Minimal harus ada 1 baris layanan!');
            }
        }

        function updateService(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const row = selectElement.closest('tr');
            const priceInput = row.querySelector('.layanan-price');
            const nameInput = row.querySelector('.layanan-name');

            if (selectedOption.value) {
                priceInput.value = selectedOption.getAttribute('data-harga');
                nameInput.value  = selectedOption.getAttribute('data-nama');
            } else {
                priceInput.value = '';
                nameInput.value  = '';
            }

            updateGrandTotalService();
        }


        function hitungSubtotalService(qtyInput) {
            const row = qtyInput.closest('tr');
            const priceInput = row.querySelector('.layanan-price');
            const subtotalInput = row.querySelector('.layanan-subtotal');
            const layananSelect = row.querySelector('select[name="id_layanan[]"]');

            const price = parseFloat(priceInput.value) || 0;
            const qty = parseInt(qtyInput.value) || 0;

            if (!layananSelect.value && qty > 0) {
                alert('Pilih layanan terlebih dahulu!');
                qtyInput.value = '';
                return;
            }

            const subtotal = price * qty;
            subtotalInput.value = subtotal;
            updateGrandTotalService();
        }

        function addItemRowService() {
            const tbody = document.getElementById('itemsBodyService');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select class="form-control" name="id_barang[]" onchange="updateItemService(this)">
                        ${barangOptions}
                    </select>
                </td>
                <td><input type="number" class="form-control harga-service" name="price[]" readonly></td>
                <td><input type="number" class="form-control qty-service" name="quantity[]" min="1" onchange="hitungSubtotalItemService(this)"></td>
                <td><input type="number" class="form-control subtotal-service" readonly></td>
                <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRowService(this)"><i class="fas fa-trash"></i></button></td>
            `;
            tbody.appendChild(newRow);
        }

        function removeRowService(button) {
            const row = button.closest('tr');
            row.remove();
            updateGrandTotalService();
        }

        function updateItemService(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const row = selectElement.closest('tr');
            const hargaInput = row.querySelector('.harga-service');

            if (selectedOption.value) {
                const harga = selectedOption.getAttribute('data-harga');
                hargaInput.value = harga;
            } else {
                hargaInput.value = '';
            }
            updateGrandTotalService();
        }

        function hitungSubtotalItemService(qtyInput) {
            const row = qtyInput.closest('tr');
            const hargaInput = row.querySelector('.harga-service');
            const subtotalInput = row.querySelector('.subtotal-service');
            const barangSelect = row.querySelector('select[name="id_barang[]"]');

            const harga = parseFloat(hargaInput.value) || 0;
            const qty = parseInt(qtyInput.value) || 0;
            const maxStok = parseInt(qtyInput.max) || 0;

            if (qty > maxStok && maxStok > 0) {
                alert(`Quantity tidak boleh melebihi stok yang tersedia (${maxStok})`);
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
            updateGrandTotalService();
        }

        function updateGrandTotalService() {
            // Hitung total service
            const servicePrices = document.querySelectorAll('.layanan-price');
            let totalService = 0;
            let totalItemService = 0;

            servicePrices.forEach(input => {
                const harga = parseFloat(input.value) || 0;
                if (harga > 0) {
                    totalService += harga;
                    totalItemService += 1;
                }
            });


            // Hitung total barang
            const barangSubtotals = document.querySelectorAll('.subtotal-service');
            let totalBarang = 0;
            let totalItemBarang = 0;

            barangSubtotals.forEach(input => {
                const row = input.closest('tr');
                const qty = parseInt(row.querySelector('.qty-service').value) || 0;
                const subtotal = parseFloat(input.value) || 0;
                totalBarang += subtotal;
                totalItemBarang += qty;
            });

            const totalHarga = totalService + totalBarang;
            const totalItem = totalItemService + totalItemBarang;

            const diskonPersen = parseFloat(document.getElementById('diskon_service').value) || 0;
            const pajakPersen = parseFloat(document.getElementById('pajak_service').value) || 0;

            const nilaiDiskon = (diskonPersen / 100) * totalHarga;
            const setelahDiskon = totalHarga - nilaiDiskon;
            const nilaiPajak = (pajakPersen / 100) * setelahDiskon;
            const grandTotal = setelahDiskon + nilaiPajak;

            document.getElementById('total_item_service').value = totalItem;
            document.getElementById('total_service').value = totalService.toFixed(2);
            document.getElementById('total_barang').value = totalBarang.toFixed(2);
            document.getElementById('grand_total_service').value = grandTotal.toFixed(2);
        }

        function updateKembalianService() {
            const grandTotal = parseFloat(document.getElementById('grand_total_service').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar_service').value) || 0;
            const kembalian = bayar - grandTotal;
            document.getElementById('kembalian_service').value = kembalian >= 0 ? kembalian : 0;
        }

        function resetFormService() {
            document.getElementById('transaksiServiceForm').reset();
            
            const serviceBody = document.getElementById('serviceBody');
            serviceBody.innerHTML = `
                <tr>
                    <td>
                        <select class="form-control" name="id_layanan[]" onchange="updateService(this)">
                            ${layananOptions}
                        </select>
                        <input type="hidden" name="layanan_name[]" class="layanan-name">
                    </td>
                    <td><input type="number" class="form-control layanan-price" name="layanan_price[]" readonly></td>
                    <td>
                        <select class="form-control" name="id_mekanik[]">
                            ${mekanikOptions}
                        </select>
                    </td>
                    <td><input type="text" class="form-control" name="keterangan_service[]" placeholder="Keterangan"></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeServiceRow(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;


            const itemsBody = document.getElementById('itemsBodyService');
            itemsBody.innerHTML = `
                <tr>
                    <td>
                        <select class="form-control" name="id_barang[]" onchange="updateItemService(this)">
                            ${barangOptions}
                        </select>
                    </td>
                    <td><input type="number" class="form-control harga-service" name="price[]" readonly></td>
                    <td><input type="number" class="form-control qty-service" name="quantity[]" min="1" onchange="hitungSubtotalItemService(this)"></td>
                    <td><input type="number" class="form-control subtotal-service" readonly></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRowService(this)"><i class="fas fa-trash"></i></button></td>
                </tr>
            `;

            updateGrandTotalService();
            document.getElementById('customer_name_service').focus();
        }

        // Validasi form
        document.getElementById('transaksiBarangForm').addEventListener('submit', function(e) {
            const customerName = document.getElementById('customer_name_barang').value.trim();
            const grandTotal = parseFloat(document.getElementById('grand_total_barang').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar_barang').value) || 0;

            if (!customerName) {
                alert('Nama customer harus diisi!');
                e.preventDefault();
                return;
            }

            if (grandTotal <= 0) {
                alert('Grand total transaksi harus lebih dari 0!');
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

        document.getElementById('transaksiServiceForm').addEventListener('submit', function(e) {
            const customerName = document.getElementById('customer_name_service').value.trim();
            const grandTotal = parseFloat(document.getElementById('grand_total_service').value) || 0;
            const bayar = parseFloat(document.getElementById('bayar_service').value) || 0;

            if (!customerName) {
                alert('Nama customer harus diisi!');
                e.preventDefault();
                return;
            }

            if (grandTotal <= 0) {
                alert('Grand total transaksi harus lebih dari 0!');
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
    </script>
</body>

</html>