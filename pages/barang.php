<?php
    require_once '../config/database.php';
    require_once '../includes/auth.php';


    $auth = new Auth();
    checkAuth();

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Cek duplikasi kode_barang
                $cek = $db->fetch("SELECT id_barang FROM barang WHERE kode_barang = ?", [$_POST['kode_barang']]);
                if ($cek) {
                    $error = "Kode barang sudah digunakan!";
                    break;
                }

                // Handle file upload
                $gambar_name = null;
                if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['gambar']['name'];
                    $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                    
                    if (in_array(strtolower($filetype), $allowed)) {
                        // Generate unique filename
                        $gambar_name = 'barang_' . time() . '_' . uniqid() . '.' . $filetype;
                        $upload_path = '../uploads/barang/' . $gambar_name;
                        
                        // Create directory if not exists
                        if (!file_exists('../uploads/barang/')) {
                            mkdir('../uploads/barang/', 0777, true);
                        }
                        
                        if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                            $error = "Gagal upload gambar!";
                            break;
                        }
                    } else {
                        $error = "Format file tidak diizinkan! Hanya JPG, JPEG, PNG, dan GIF.";
                        break;
                    }
                }

                // QUERY ADD BARANG KE DATABASE
                $stmt = $db->query(
                    "INSERT INTO barang (
                kode_barang, nama_barang, id_kategori, id_lokbarang, 
                satuan, harga_beli, harga_jual, stok, deskripsi, gambar
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $_POST['kode_barang'],
                        $_POST['nama_barang'],
                        $_POST['id_kategori'],
                        $_POST['id_lokbarang'],
                        $_POST['satuan'],
                        $_POST['harga_beli'],
                        $_POST['harga_jual'],
                        $_POST['stok'],
                        $_POST['deskripsi'],
                        $gambar_name
                    ]
                );

                if ($stmt) {
                    $barang_id = $db->lastInsertId();
                    $db->query(
                        "INSERT INTO stok_history (id_barang, jenis_transaksi, jumlah, keterangan, id_user) 
                        VALUES (?, 'masuk', ?, 'Stok awal barang baru', ?)",
                        [$barang_id, $_POST['stok'], $_SESSION['user']['id_user']]
                    );

                    $message = "Barang berhasil ditambahkan!";
                } else {
                    $error = "Gagal menambahkan barang.";
                }

                break;

            case 'edit':
                // STOK SAAT INI UNTUNK RIWAYAT STOK
                $current_barang = $db->fetch("SELECT stok, gambar FROM barang WHERE id_barang = ?", [$_POST['id_barang']]);
                $old_stock = $current_barang['stok'];
                $new_stock = $_POST['stok'];
                $old_gambar = $current_barang['gambar'];

                // Handle file upload for edit
                $gambar_name = $old_gambar; // Keep old image by default
                if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['gambar']['name'];
                    $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                    
                    if (in_array(strtolower($filetype), $allowed)) {
                        // Generate unique filename
                        $gambar_name = 'barang_' . time() . '_' . uniqid() . '.' . $filetype;
                        $upload_path = '../uploads/barang/' . $gambar_name;
                        
                        // Create directory if not exists
                        if (!file_exists('../uploads/barang/')) {
                            mkdir('../uploads/barang/', 0777, true);
                        }
                        
                        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                            // Delete old image if exists
                            if ($old_gambar && file_exists('../uploads/barang/' . $old_gambar)) {
                                unlink('../uploads/barang/' . $old_gambar);
                            }
                        } else {
                            $gambar_name = $old_gambar; // Revert to old image if upload fails
                        }
                    }
                }

                // QUERY UPDATE BARANG
                $stmt = $db->query(
                    "UPDATE barang SET 
                        nama_barang = ?, id_kategori = ?, id_lokbarang = ?, 
                        satuan = ?, harga_beli = ?, harga_jual = ?, 
                        stok = ?, deskripsi = ?, gambar = ? 
                    WHERE id_barang = ?",
                    [
                        $_POST['nama_barang'],
                        $_POST['id_kategori'],
                        $_POST['id_lokbarang'],
                        $_POST['satuan'],
                        $_POST['harga_beli'],
                        $_POST['harga_jual'],
                        $_POST['stok'],
                        $_POST['deskripsi'],
                        $gambar_name,
                        $_POST['id_barang']
                    ]
                );

                // Insert stock adjustment history if stock changed
                if ($old_stock != $new_stock) {
                    $adjustment_type = ($new_stock > $old_stock) ? 'adjustment_plus' : 'adjustment_minus';
                    $adjustment_qty = abs($new_stock - $old_stock);

                    $db->query(
                        "INSERT INTO stok_history (id_barang, jenis_transaksi, jumlah, keterangan, id_user) 
                        VALUES (?, ?, ?, 'Adjustment stok manual', ?)",
                        [$_POST['id_barang'], $adjustment_type, $adjustment_qty, $_SESSION['user']['id_user']]
                    );
                }

                $message = "Barang berhasil diupdate!";
                break;

            case 'delete':
                // Get image name before deleting
                $barang_to_delete = $db->fetch("SELECT gambar FROM barang WHERE id_barang = ?", [$_POST['id_barang']]);
                
                // Hapus data terkait
                $db->query("DELETE FROM stok_history WHERE id_barang = ?", [$_POST['id_barang']]);
                $db->query("DELETE FROM detail_barang_masuk WHERE id_barang = ?", [$_POST['id_barang']]);
                $db->query("DELETE FROM detail_barang_keluar WHERE id_barang = ?", [$_POST['id_barang']]);
                $db->query("DELETE FROM detail_transaksi WHERE id_barang = ?", [$_POST['id_barang']]);

                // Baru hapus barang
                $stmt = $db->query("DELETE FROM barang WHERE id_barang = ?", [$_POST['id_barang']]);
                
                // Delete image file if exists
                if ($barang_to_delete['gambar'] && file_exists('../uploads/barang/' . $barang_to_delete['gambar'])) {
                    unlink('../uploads/barang/' . $barang_to_delete['gambar']);
                }
                
                $message = "Barang dan data terkait berhasil dihapus!";
                break;
        }
    }


    // Build filter conditions
    $kondisi = [];
    $params = [];

    // Search by nama dan kode barang
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $kondisi[] = "(b.nama_barang LIKE ? OR b.kode_barang LIKE ?)";
        $params[] = $search;
        $params[] = $search;
    }

    // Filter by kategori barang
    if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
        $kondisi[] = "b.id_kategori = ?";
        $params[] = $_GET['kategori'];
    }

    // Filter by lokasi penyimpanan barang
    if (isset($_GET['lokasi']) && !empty($_GET['lokasi'])) {
        $kondisi[] = "b.id_lokbarang = ?";
        $params[] = $_GET['lokasi'];
    }

    // Filter by stock status barang
    if (isset($_GET['stok_status']) && !empty($_GET['stok_status'])) {
        switch ($_GET['stok_status']) {
            case 'rendah':
                $kondisi[] = "b.stok <= 10";
                break;
            case 'kosong':
                $kondisi[] = "b.stok = 0";
                break;
            case 'tersedia':
                $kondisi[] = "b.stok > 10";
                break;
        }
    }

    // Filter by rentang harga barang
    if (isset($_GET['harga_min']) && !empty($_GET['harga_min'])) {
        $kondisi[] = "b.harga_jual >= ?";
        $params[] = $_GET['harga_min'];
    }

    if (isset($_GET['harga_max']) && !empty($_GET['harga_max'])) {
        $kondisi[] = "b.harga_jual <= ?";
        $params[] = $_GET['harga_max'];
    }

    // QUERY UNTUK MENAMPILKAN DATA BARANG
    $query = "
        SELECT b.*, 
            k.nama_kategori, 
            l.nama_lokasi
        FROM barang b
        LEFT JOIN kategori_barang k ON b.id_kategori = k.id_kategoribarang
        LEFT JOIN lokasi_barang l ON b.id_lokbarang = l.id_lokbarang
    ";

    if (!empty($kondisi)) {
        $query .= " WHERE " . implode(" AND ", $kondisi);
    }

    // Order by
    $order_by = isset($_GET['sort']) ? $_GET['sort'] : 'nama_barang';
    $order_dir = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';

    switch ($order_by) {
        case 'kode':
            $query .= " ORDER BY b.kode_barang " . $order_dir;
            break;
        case 'kategori':
            $query .= " ORDER BY k.nama_kategori " . $order_dir;
            break;
        case 'lokasi':
            $query .= " ORDER BY l.nama_lokasi " . $order_dir;
            break;
        case 'stok':
            $query .= " ORDER BY b.stok " . $order_dir;
            break;
        case 'harga_beli':
            $query .= " ORDER BY b.harga_beli " . $order_dir;
            break;
        case 'harga_jual':
            $query .= " ORDER BY b.harga_jual " . $order_dir;
            break;
        default:
            $query .= " ORDER BY b.nama_barang " . $order_dir;
    }


    $barang_list = $db->fetchAll($query, $params);

    // Dropdown kategori dan lokasi
    $kategori_list = $db->fetchAll("SELECT id_kategoribarang, nama_kategori FROM kategori_barang ORDER BY nama_kategori");
    $lokasi_list = $db->fetchAll("SELECT id_lokbarang, nama_lokasi FROM lokasi_barang ORDER BY nama_lokasi");
    $supplier_list = $db->fetchAll("SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier");

    // Ambil data barang untuk diedit
    $edit_barang = null;
    if (isset($_GET['edit'])) {
        $edit_barang = $db->fetch("SELECT * FROM barang WHERE id_barang = ?", [$_GET['edit']]);
    }

    // Hitung statistik
    $total_barang = count($barang_list);
    $total_stok = array_sum(array_column($barang_list, 'stok'));
    $stok_rendah = count(array_filter($barang_list, function ($item) {
        return $item['stok'] <= 5;
    }));
    ?>

    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Manajemen Barang - Bengkel</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
        <link href="../css/style.css" rel="stylesheet">
        <style>
            .image-preview {
                width: 150px;
                height: 150px;
                border: 2px dashed #ddd;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 10px 0;
                border-radius: 8px;
                overflow: hidden;
                background: #f8f9fa;
            }
            .image-preview img {
                max-width: 100%;
                max-height: 100%;
                object-fit: cover;
            }
            .image-preview-text {
                color: #999;
                text-align: center;
                padding: 10px;
            }
            .barang-thumbnail {
                width: 50px;
                height: 50px;
                object-fit: cover;
                border-radius: 4px;
                border: 1px solid #ddd;
            }
            .detail-image {
                max-width: 100%;
                height: auto;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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
                                        <li class="breadcrumb-item active">Manajemen Barang</li>
                                    </ol>
                                </nav>

                                <div class="header-title">
                                    <div class="icon-bg">
                                        <i class="fas fa-boxes"></i>
                                    </div>
                                    Manajemen Barang
                                </div>

                                <p class="header-subtitle">
                                    Kelola data barang dan inventaris bengkel dengan sistem terintegrasi
                                </p>

                                <div class="header-stats">
                                    <div class="stat-item">
                                        <span class="stat-number"><?= $total_barang ?></span>
                                        <div class="stat-label">Total Barang</div>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?= $total_stok ?></span>
                                        <div class="stat-label">Total Stok</div>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?= $stok_rendah ?></span>
                                        <div class="stat-label">Stok Rendah</div>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?= count($kategori_list) ?></span>
                                        <div class="stat-label">Kategori</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 text-lg-end text-center mt-3 mt-lg-0">
                                <button class="btn btn-add-supplier" data-bs-toggle="modal" data-bs-target="#addModal">
                                    <i class="fas fa-plus me-2"></i>Tambah Barang Baru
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

            <!-- Filter dan Search -->
            <div class="card mt-4">
                        <div class="card-header">
                            <h5><i class="fas fa-filter"></i> Filter & Pencarian Barang</h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label for="search" class="form-label">Cari Nama/Kode</label>
                                    <input type="text" class="form-control" id="search" name="search"
                                        placeholder="Nama atau kode barang..."
                                        value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                </div>

                                <div class="col-md-2">
                                    <label for="kategori" class="form-label">Kategori</label>
                                    <select class="form-control" id="kategori" name="kategori">
                                        <option value="">Semua Kategori</option>
                                        <?php foreach ($kategori_list as $kategori): ?>
                                            <option value="<?= $kategori['id_kategoribarang']; ?>"
                                                <?= (isset($_GET['kategori']) && $_GET['kategori'] == $kategori['id_kategoribarang']) ? 'selected' : ''; ?>>
                                                <?= $kategori['nama_kategori']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label for="lokasi" class="form-label">Lokasi</label>
                                    <select class="form-control" id="lokasi" name="lokasi">
                                        <option value="">Semua Lokasi</option>
                                        <?php foreach ($lokasi_list as $lokasi): ?>
                                            <option value="<?= $lokasi['id_lokbarang']; ?>"
                                                <?= (isset($_GET['lokasi']) && $_GET['lokasi'] == $lokasi['id_lokbarang']) ? 'selected' : ''; ?>>
                                                <?= $lokasi['nama_lokasi']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label for="stok_status" class="form-label">Status Stok</label>
                                    <select class="form-control" id="stok_status" name="stok_status">
                                        <option value="">Semua Status</option>
                                        <option value="kosong"
                                            <?= (isset($_GET['stok_status']) && $_GET['stok_status'] == 'kosong') ? 'selected' : ''; ?>>
                                            Kosong (0)</option>
                                        <option value="rendah"
                                            <?= (isset($_GET['stok_status']) && $_GET['stok_status'] == 'rendah') ? 'selected' : ''; ?>>
                                            Rendah (< 5)</option>
                                        <option value="tersedia"
                                            <?= (isset($_GET['stok_status']) && $_GET['stok_status'] == 'tersedia') ? 'selected' : ''; ?>>
                                            Tersedia (>10)</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Range Harga Jual</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" name="harga_min" placeholder="Min"
                                            value="<?php echo isset($_GET['harga_min']) ? $_GET['harga_min'] : ''; ?>">
                                        <span class="input-group-text">-</span>
                                        <input type="number" class="form-control" name="harga_max" placeholder="Max"
                                            value="<?php echo isset($_GET['harga_max']) ? $_GET['harga_max'] : ''; ?>">
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Cari
                                        </button>
                                        <a href="barang.php" class="btn btn-secondary">
                                            <i class="fas fa-refresh"></i> Reset
                                        </a>
                                        <div class="ms-auto">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                    data-bs-toggle="dropdown">
                                                    <i class="fas fa-sort"></i> Urutkan
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'nama_barang', 'order' => 'asc'])); ?>">Nama
                                                            A-Z</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'nama_barang', 'order' => 'desc'])); ?>">Nama
                                                            Z-A</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'kode', 'order' => 'asc'])); ?>">Kode
                                                            A-Z</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'kategori', 'order' => 'asc'])); ?>">Kategori</a>
                                                    </li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'stok', 'order' => 'asc'])); ?>">Stok
                                                            Terendah</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'stok', 'order' => 'desc'])); ?>">Stok
                                                            Tertinggi</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'harga_jual', 'order' => 'asc'])); ?>">Harga
                                                            Termurah</a></li>
                                                    <li><a class="dropdown-item"
                                                            href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'harga_jual', 'order' => 'desc'])); ?>">Harga
                                                            Termahal</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4 mt-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5>Total Barang</h5>
                                            <h3><?php echo $total_barang; ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-boxes fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5>Total Stok</h5>
                                            <h3><?php echo $total_stok; ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-warehouse fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5>Stok Rendah</h5>
                                            <h3><?php echo $stok_rendah; ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5>Kategori</h5>
                                            <h3><?php echo count($kategori_list); ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-tags fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Barang -->
                    <div class="card supplier-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5>Daftar Barang</h5>
                            <div>
                                <small class="text-muted">
                                    Menampilkan <?php echo count($barang_list); ?> barang
                                    <?php if (!empty($kondisi)): ?>
                                        dari hasil pencarian
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($barang_list)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Tidak ada barang ditemukan</h5>
                                    <p class="text-muted">Coba ubah kriteria pencarian atau filter Anda</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>No</th>
                                                <th>Gambar</th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'kode', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'kode' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Kode
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'kode'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'nama_barang', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'nama_barang' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Nama Barang
                                                        <?php if (!isset($_GET['sort']) || $_GET['sort'] == 'nama_barang'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo (isset($_GET['order']) && $_GET['order'] == 'desc') ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'kategori', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'kategori' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Kategori
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'kategori'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'lokasi', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'lokasi' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Lokasi
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'lokasi'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>Satuan</th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'harga_beli', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'harga_beli' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Harga Beli
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'harga_beli'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'harga_jual', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'harga_jual' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Harga Jual
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'harga_jual'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>
                                                    <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'stok', 'order' => (isset($_GET['sort']) && $_GET['sort'] == 'stok' && $_GET['order'] == 'asc') ? 'desc' : 'asc'])); ?>"
                                                        class="text-white text-decoration-none">
                                                        Stok
                                                        <?php if (isset($_GET['sort']) && $_GET['sort'] == 'stok'): ?>
                                                            <i
                                                                class="fas fa-sort-<?php echo $_GET['order'] == 'desc' ? 'down' : 'up'; ?>"></i>
                                                        <?php endif; ?>
                                                    </a>
                                                </th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($barang_list as $index => $barang): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td>
                                                        <?php if ($barang['gambar'] && file_exists('../uploads/barang/' . $barang['gambar'])): ?>
                                                            <img src="../uploads/barang/<?php echo $barang['gambar']; ?>" 
                                                                 alt="<?php echo $barang['nama_barang']; ?>" 
                                                                 class="barang-thumbnail">
                                                        <?php else: ?>
                                                            <div class="barang-thumbnail d-flex align-items-center justify-content-center bg-light">
                                                                <i class="fas fa-image text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <code><?php echo $barang['kode_barang']; ?></code>
                                                    </td>
                                                    <td>
                                                        <strong><?php echo $barang['nama_barang']; ?></strong>
                                                        <?php if (!empty($barang['deskripsi'])): ?>
                                                            <br><small
                                                                class="text-muted"><?php echo substr($barang['deskripsi'], 0, 50) . (strlen($barang['deskripsi']) > 50 ? '...' : ''); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-secondary"><?php echo $barang['nama_kategori'] ?: 'N/A'; ?></span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-info"><?php echo $barang['nama_lokasi'] ?: 'N/A'; ?></span>
                                                    </td>
                                                    <td><?php echo $barang['satuan']; ?></td>
                                                    <td>
                                                        <small class="text-muted">Rp</small>
                                                        <?php echo number_format($barang['harga_beli'], 0, ',', '.'); ?>
                                                    </td>
                                                    <td>
                                                        <strong>Rp
                                                            <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $stok_class = 'bg-success';
                                                        $stok_icon = 'fas fa-check-circle';
                                                        if ($barang['stok'] == 0) {
                                                            $stok_class = 'bg-danger';
                                                            $stok_icon = 'fas fa-times-circle';
                                                        } elseif ($barang['stok'] <= 5) {
                                                            $stok_class = 'bg-warning';
                                                            $stok_icon = 'fas fa-exclamation-triangle';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $stok_class; ?>">
                                                            <i class="<?php echo $stok_icon; ?>"></i>
                                                            <?php echo $barang['stok']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-warning" title="Edit"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editModal<?php echo $barang['id_barang']; ?>">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-info" title="Detail"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#detailModal<?php echo $barang['id_barang']; ?>">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <form method="POST" style="display: inline;"
                                                                onsubmit="return confirm('Yakin hapus barang <?php echo $barang['nama_barang']; ?>?')">
                                                                <input type="hidden" name="action" value="delete">
                                                                <input type="hidden" name="id_barang"
                                                                    value="<?php echo $barang['id_barang']; ?>">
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
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Modal -->
        <div class="modal fade" id="addModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-plus me-2"></i>Tambah Barang Baru
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="action" value="add">

                            <!-- Image Upload Section -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-image me-1"></i>Gambar Barang
                                </label>
                                <input type="file" class="form-control" name="gambar" id="gambar_add" accept="image/*" onchange="previewImage(this, 'preview_add')">
                                <small class="text-muted">Format: JPG, JPEG, PNG, GIF (Max 2MB)</small>
                                <div class="image-preview mt-2" id="preview_add">
                                    <div class="image-preview-text">
                                        <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                        <p class="mb-0">Preview gambar</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-barcode me-1"></i>Kode Barang
                                        </label>
                                        <input type="text" class="form-control" name="kode_barang" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-cube me-1"></i>Nama Barang
                                        </label>
                                        <input type="text" class="form-control" name="nama_barang" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-tag me-1"></i>Kategori
                                        </label>
                                        <select class="form-control" name="id_kategori" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php foreach ($kategori_list as $kategori): ?>
                                                <option value="<?= $kategori['id_kategoribarang']; ?>">
                                                    <?= $kategori['nama_kategori']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-map-marker-alt me-1"></i>Lokasi
                                        </label>
                                        <select class="form-control" name="id_lokbarang" required>
                                            <option value="">Pilih Lokasi</option>
                                            <?php foreach ($lokasi_list as $lokasi): ?>
                                                <option value="<?= $lokasi['id_lokbarang']; ?>">
                                                    <?= $lokasi['nama_lokasi']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-scale-balanced me-1"></i>Satuan
                                        </label>
                                        <select class="form-control" name="satuan" required>
                                            <option value="">Pilih Satuan</option>
                                            <option value="pcs">Pcs</option>
                                            <option value="set">Set</option>
                                            <option value="liter">Liter</option>
                                            <option value="kg">Kg</option>
                                            <option value="meter">Meter</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-box me-1"></i>Stok
                                        </label>
                                        <input type="number" class="form-control" name="stok" value="0" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-money-bill-wave me-1"></i>Harga Beli
                                        </label>
                                        <input type="number" step="0.01" class="form-control" name="harga_beli" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-tag me-1"></i>Harga Jual
                                        </label>
                                        <input type="number" step="0.01" class="form-control" name="harga_jual" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-notes-medical me-1"></i>Deskripsi
                                </label>
                                <textarea class="form-control" name="deskripsi" rows="3" placeholder="Masukkan deskripsi barang (opsional)"></textarea>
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

        <!-- Edit Modal untuk setiap barang -->
        <?php foreach ($barang_list as $barang): ?>
        <div class="modal fade" id="editModal<?php echo $barang['id_barang']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-edit me-2"></i>Edit Barang: <?php echo $barang['nama_barang']; ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="id_barang" value="<?php echo $barang['id_barang']; ?>">

                            <!-- Image Upload Section -->
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-image me-1"></i>Gambar Barang
                                </label>
                                <input type="file" class="form-control" name="gambar" id="gambar_edit_<?php echo $barang['id_barang']; ?>" accept="image/*" onchange="previewImage(this, 'preview_edit_<?php echo $barang['id_barang']; ?>')">
                                <small class="text-muted">Format: JPG, JPEG, PNG, GIF (Max 2MB) - Kosongkan jika tidak ingin mengubah gambar</small>
                                <div class="image-preview mt-2" id="preview_edit_<?php echo $barang['id_barang']; ?>">
                                    <?php if ($barang['gambar'] && file_exists('../uploads/barang/' . $barang['gambar'])): ?>
                                        <img src="../uploads/barang/<?php echo $barang['gambar']; ?>" alt="Current Image">
                                    <?php else: ?>
                                        <div class="image-preview-text">
                                            <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                            <p class="mb-0">Preview gambar</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-barcode me-1"></i>Kode Barang
                                        </label>
                                        <input type="text" class="form-control" value="<?php echo $barang['kode_barang']; ?>" disabled>
                                        <small class="text-muted">Kode barang tidak dapat diubah</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-cube me-1"></i>Nama Barang
                                        </label>
                                        <input type="text" class="form-control" name="nama_barang" value="<?php echo $barang['nama_barang']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-tag me-1"></i>Kategori
                                        </label>
                                        <select class="form-control" name="id_kategori" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php foreach ($kategori_list as $kategori): ?>
                                                <option value="<?= $kategori['id_kategoribarang']; ?>"
                                                    <?= ($barang['id_kategori'] == $kategori['id_kategoribarang']) ? 'selected' : ''; ?>>
                                                    <?= $kategori['nama_kategori']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-map-marker-alt me-1"></i>Lokasi
                                        </label>
                                        <select class="form-control" name="id_lokbarang" required>
                                            <option value="">Pilih Lokasi</option>
                                            <?php foreach ($lokasi_list as $lokasi): ?>
                                                <option value="<?= $lokasi['id_lokbarang']; ?>"
                                                    <?= ($barang['id_lokbarang'] == $lokasi['id_lokbarang']) ? 'selected' : ''; ?>>
                                                    <?= $lokasi['nama_lokasi']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-scale-balanced me-1"></i>Satuan
                                        </label>
                                        <select class="form-control" name="satuan" required>
                                            <option value="">Pilih Satuan</option>
                                            <option value="pcs" <?= ($barang['satuan'] == 'pcs') ? 'selected' : ''; ?>>Pcs</option>
                                            <option value="set" <?= ($barang['satuan'] == 'set') ? 'selected' : ''; ?>>Set</option>
                                            <option value="liter" <?= ($barang['satuan'] == 'liter') ? 'selected' : ''; ?>>Liter</option>
                                            <option value="kg" <?= ($barang['satuan'] == 'kg') ? 'selected' : ''; ?>>Kg</option>
                                            <option value="meter" <?= ($barang['satuan'] == 'meter') ? 'selected' : ''; ?>>Meter</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-box me-1"></i>Stok
                                        </label>
                                        <input type="number" class="form-control" name="stok" value="<?php echo $barang['stok']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-money-bill-wave me-1"></i>Harga Beli
                                        </label>
                                        <input type="number" step="0.01" class="form-control" name="harga_beli" value="<?php echo $barang['harga_beli']; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-tag me-1"></i>Harga Jual
                                        </label>
                                        <input type="number" step="0.01" class="form-control" name="harga_jual" value="<?php echo $barang['harga_jual']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-notes-medical me-1"></i>Deskripsi
                                </label>
                                <textarea class="form-control" name="deskripsi" rows="3"><?php echo $barang['deskripsi']; ?></textarea>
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
        <?php endforeach; ?>

        <!-- Detail Modal untuk setiap barang -->
        <?php foreach ($barang_list as $barang): ?>
        <div class="modal fade" id="detailModal<?php echo $barang['id_barang']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-info-circle me-2"></i>Detail Barang: <?php echo $barang['nama_barang']; ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Gambar Barang -->
                        <?php if ($barang['gambar'] && file_exists('../uploads/barang/' . $barang['gambar'])): ?>
                        <div class="text-center mb-4">
                            <img src="../uploads/barang/<?php echo $barang['gambar']; ?>" 
                                 alt="<?php echo $barang['nama_barang']; ?>" 
                                 class="detail-image"
                                 style="max-height: 300px;">
                        </div>
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong><i class="fas fa-box me-2"></i>Informasi Dasar</strong>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <td width="40%"><strong>Kode Barang:</strong></td>
                                                <td><code class="bg-light px-2 py-1"><?php echo $barang['kode_barang']; ?></code></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Nama Barang:</strong></td>
                                                <td><?php echo $barang['nama_barang']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Kategori:</strong></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo $barang['nama_kategori'] ?: 'N/A'; ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Lokasi:</strong></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $barang['nama_lokasi'] ?: 'N/A'; ?></span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Satuan:</strong></td>
                                                <td><?php echo strtoupper($barang['satuan']); ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <strong><i class="fas fa-dollar-sign me-2"></i>Informasi Harga & Stok</strong>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <td width="40%"><strong>Harga Beli:</strong></td>
                                                <td>
                                                    <span class="text-primary">
                                                        Rp <?php echo number_format($barang['harga_beli'], 0, ',', '.'); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Harga Jual:</strong></td>
                                                <td>
                                                    <span class="text-success fw-bold">
                                                        Rp <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Margin:</strong></td>
                                                <td>
                                                    <?php 
                                                    $margin = $barang['harga_jual'] - $barang['harga_beli'];
                                                    $margin_persen = ($barang['harga_beli'] > 0) ? ($margin / $barang['harga_beli'] * 100) : 0;
                                                    ?>
                                                    <span class="text-success">
                                                        Rp <?php echo number_format($margin, 0, ',', '.'); ?>
                                                        (<?php echo number_format($margin_persen, 2); ?>%)
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Stok Tersedia:</strong></td>
                                                <td>
                                                    <?php
                                                    $stok_class = 'bg-success';
                                                    $stok_icon = 'fas fa-check-circle';
                                                    $stok_text = 'Stok Aman';
                                                    if ($barang['stok'] == 0) {
                                                        $stok_class = 'bg-danger';
                                                        $stok_icon = 'fas fa-times-circle';
                                                        $stok_text = 'Stok Habis';
                                                    } elseif ($barang['stok'] <= 10) {
                                                        $stok_class = 'bg-warning';
                                                        $stok_icon = 'fas fa-exclamation-triangle';
                                                        $stok_text = 'Stok Rendah';
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $stok_class; ?> fs-6">
                                                        <i class="<?php echo $stok_icon; ?>"></i>
                                                        <?php echo $barang['stok']; ?> <?php echo strtoupper($barang['satuan']); ?>
                                                    </span>
                                                    <br>
                                                    <small class="text-muted"><?php echo $stok_text; ?></small>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Nilai Stok:</strong></td>
                                                <td>
                                                    <span class="text-info fw-bold">
                                                        Rp <?php echo number_format($barang['harga_beli'] * $barang['stok'], 0, ',', '.'); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($barang['deskripsi'])): ?>
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong><i class="fas fa-file-alt me-2"></i>Deskripsi</strong>
                            </div>
                            <div class="card-body">
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($barang['deskripsi'])); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Informasi Tambahan -->
                        <div class="card mt-3">
                            <div class="card-header bg-light">
                                <strong><i class="fas fa-chart-line me-2"></i>Analisis Singkat</strong>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <div class="p-3 border rounded">
                                            <h6 class="text-muted mb-2">Potensi Keuntungan</h6>
                                            <h4 class="text-success mb-0">
                                                Rp <?php echo number_format($margin * $barang['stok'], 0, ',', '.'); ?>
                                            </h4>
                                            <small class="text-muted">Jika semua terjual</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 border rounded">
                                            <h6 class="text-muted mb-2">Modal Tertanam</h6>
                                            <h4 class="text-primary mb-0">
                                                Rp <?php echo number_format($barang['harga_beli'] * $barang['stok'], 0, ',', '.'); ?>
                                            </h4>
                                            <small class="text-muted">Nilai stok saat ini</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-3 border rounded">
                                            <h6 class="text-muted mb-2">Margin Keuntungan</h6>
                                            <h4 class="text-info mb-0">
                                                <?php echo number_format($margin_persen, 2); ?>%
                                            </h4>
                                            <small class="text-muted">Per unit</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Tutup
                        </button>
                        <button type="button" class="btn btn-warning" data-bs-dismiss="modal" 
                                data-bs-toggle="modal" data-bs-target="#editModal<?php echo $barang['id_barang']; ?>">
                            <i class="fas fa-edit me-1"></i>Edit Barang
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>
        function previewImage(input, previewId) {
            const preview = document.getElementById(previewId);
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        </script>
    </body>

    </html>