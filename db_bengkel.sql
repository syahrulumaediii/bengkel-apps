-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Jan 2026 pada 08.25
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bengkel`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `id_lokbarang` int(11) DEFAULT NULL,
  `stok` int(11) DEFAULT 0,
  `harga_beli` decimal(15,2) DEFAULT NULL,
  `harga_jual` decimal(15,2) DEFAULT NULL,
  `satuan` varchar(20) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `kode_barang`, `nama_barang`, `id_kategori`, `id_lokbarang`, `stok`, `harga_beli`, `harga_jual`, `satuan`, `status`, `deskripsi`, `gambar`, `created_at`, `updated_at`) VALUES
(101, 'MBL-OLI-001', 'Oli Mesin Mobil 5W-30', 6, 2, 60, 90000.00, 130000.00, 'Liter', 'aktif', 'Oli mesin mobil bensin modern', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(102, 'MBL-OLI-002', 'Oli Mesin Mobil 10W-40', 6, 2, 48, 85000.00, 120000.00, 'Liter', 'aktif', 'Oli mesin mobil harian', NULL, '2026-01-27 04:58:40', '2026-01-27 07:00:14'),
(103, 'MBL-OLI-003', 'Oli Transmisi ATF', 6, 2, 40, 110000.00, 160000.00, 'Liter', 'aktif', 'Oli transmisi otomatis', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(104, 'MBL-OLI-004', 'Coolant Radiator Mobil', 6, 2, 30, 40000.00, 70000.00, 'pcs', 'aktif', 'Pendingin radiator mobil', 'barang_1769496400_69785f503b824.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:46:40'),
(105, 'MBL-REM-001', 'Kampas Rem Depan Mobil', 4, 1, 30, 180000.00, 250000.00, 'Set', 'aktif', 'Kampas rem cakram depan mobil', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(106, 'MBL-REM-002', 'Kampas Rem Belakang Mobil', 4, 1, 28, 160000.00, 230000.00, 'Set', 'aktif', 'Kampas rem belakang mobil', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(107, 'MBL-REM-003', 'Minyak Rem DOT 4', 4, 2, 25, 45000.00, 75000.00, 'Botol', 'aktif', 'Minyak rem mobil DOT 4', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(108, 'MBL-MSN-001', 'Busi Mobil Iridium', 1, 1, 40, 60000.00, 90000.00, 'pcs', 'aktif', 'Busi iridium mobil', 'barang_1769496314_69785efad94a0.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:45:14'),
(109, 'MBL-MSN-002', 'Filter Oli Mobil', 1, 1, 50, 35000.00, 60000.00, 'set', 'aktif', 'Filter oli mesin mobil', 'barang_1769496460_69785f8c108f9.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:47:40'),
(110, 'MBL-MSN-003', 'Filter Udara Mobil', 1, 1, 35, 45000.00, 75000.00, 'Pcs', 'aktif', 'Filter udara mobil', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(111, 'MBL-LST-001', 'Aki Mobil 12V 45Ah', 2, 3, 18, 650000.00, 850000.00, 'pcs', 'aktif', 'Aki kering mobil', 'barang_1769496063_69785dffe8259.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:41:03'),
(112, 'MBL-LST-002', 'Lampu Headlamp Mobil LED', 2, 3, 15, 250000.00, 400000.00, 'Set', 'aktif', 'Lampu LED headlamp mobil', NULL, '2026-01-27 04:58:40', '2026-01-27 04:58:40'),
(113, 'MBL-BAN-001', 'Ban Mobil 185/65 R15', 7, 1, 20, 550000.00, 750000.00, 'pcs', 'aktif', 'Ban mobil ring 15', 'barang_1769496132_69785e44905dc.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:42:12'),
(114, 'MBL-BAN-002', 'Ban Mobil 195/55 R16', 7, 1, 18, 650000.00, 900000.00, 'pcs', 'aktif', 'Ban mobil ring 16', 'barang_1769496295_69785ee7caf83.jpeg', '2026-01-27 04:58:40', '2026-01-27 06:44:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang_keluar`
--

CREATE TABLE `barang_keluar` (
  `id_barangkeluar` int(11) NOT NULL,
  `kode_keluar` varchar(20) NOT NULL,
  `tanggal_keluar` date NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `total_item` int(11) DEFAULT 0,
  `total_harga` decimal(15,2) DEFAULT 0.00,
  `tujuan` varchar(100) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang_masuk`
--

CREATE TABLE `barang_masuk` (
  `id_barangmasuk` int(11) NOT NULL,
  `kode_masuk` varchar(20) NOT NULL,
  `tanggal_masuk` date NOT NULL,
  `id_supplier` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `total_item` int(11) DEFAULT 0,
  `total_harga` decimal(15,2) DEFAULT 0.00,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_barang_keluar`
--

CREATE TABLE `detail_barang_keluar` (
  `id_det_barangkeluar` int(11) NOT NULL,
  `id_barangkeluar` int(11) DEFAULT NULL,
  `id_barang` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_barang_masuk`
--

CREATE TABLE `detail_barang_masuk` (
  `id_det_barangmasuk` int(11) NOT NULL,
  `id_barangmasuk` int(11) DEFAULT NULL,
  `id_barang` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_service_transaksi`
--

CREATE TABLE `detail_service_transaksi` (
  `id_detail_service` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_layanan` int(11) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL COMMENT 'Simpan nama untuk histori',
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `harga` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `id_mekanik` int(11) DEFAULT NULL COMMENT 'FK ke tabel mekanik',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_service_transaksi`
--

INSERT INTO `detail_service_transaksi` (`id_detail_service`, `id_transaksi`, `id_layanan`, `nama_layanan`, `jumlah`, `harga`, `subtotal`, `keterangan`, `id_mekanik`, `created_at`) VALUES
(1, 1, 104, 'Ganti Aki Mobil', 1, 40000.00, 40000.00, 'ok', NULL, '2026-01-27 05:04:13'),
(2, 3, 103, 'Tune Up Mobil', 1, 100000.00, 100000.00, '', NULL, '2026-01-27 05:06:11'),
(3, 4, 101, 'Ganti Oli Mesin Mobil', 1, 50000.00, 50000.00, 'kdek', 1, '2026-01-27 05:53:31'),
(4, 6, 101, 'Ganti Oli Mesin Mobil', 1, 50000.00, 50000.00, 'oli', 2, '2026-01-27 07:00:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_det_transaksi` int(11) NOT NULL,
  `id_transaksi` int(11) DEFAULT NULL,
  `id_barang` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_det_transaksi`, `id_transaksi`, `id_barang`, `jumlah`, `harga`, `subtotal`) VALUES
(1, 1, 111, 1, 850000.00, 850000.00),
(2, 4, 102, 1, 120000.00, 120000.00),
(3, 6, 102, 1, 120000.00, 120000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_barang`
--

CREATE TABLE `kategori_barang` (
  `id_kategoribarang` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori_barang`
--

INSERT INTO `kategori_barang` (`id_kategoribarang`, `nama_kategori`, `deskripsi`, `created_at`, `updated_at`) VALUES
(1, 'Spare Part Mesin', 'Komponen utama mesin seperti piston, klep, gasket', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(2, 'Sistem Kelistrikan', 'Aki, lampu, spul, kiprok, relay', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(3, 'Sistem Pendingin', 'Radiator, kipas, water pump, coolant', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(4, 'Sistem Rem & Kopling', 'Kampas rem, cakram, master rem, kopling', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(5, 'Transmisi & Kaki-kaki', 'Rantai, gear, shockbreaker, bearing', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(6, 'Oli & Pelumas', 'Oli mesin, oli gardan, grease, minyak rem', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(7, 'Ban', 'Ban dalam, ban tubeless, pentil, balancing', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(8, 'Velg', 'Velg standar, velg racing, velg alloy', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(9, 'Body', 'Fairing, cover body, spakbor', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(10, 'Aksesoris', 'Spion, handgrip, knalpot, variasi kendaraan dll', '2026-01-27 00:52:26', '2026-01-27 00:52:26'),
(11, 'Tools & Perlengkapan Bengkel', 'Peralatan kerja dan alat diagnosa', '2026-01-27 00:52:26', '2026-01-27 00:52:26');

-- --------------------------------------------------------

--
-- Struktur dari tabel `layanan_service`
--

CREATE TABLE `layanan_service` (
  `id_layanan` int(11) NOT NULL,
  `kode_layanan` varchar(30) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `kategori_layanan` varchar(50) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_layanan` int(11) NOT NULL,
  `durasi_estimasi` varchar(50) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `layanan_service`
--

INSERT INTO `layanan_service` (`id_layanan`, `kode_layanan`, `nama_layanan`, `kategori_layanan`, `deskripsi`, `harga_layanan`, `durasi_estimasi`, `status`, `created_at`, `updated_at`) VALUES
(101, 'SRV-MBL-001', 'Ganti Oli Mesin Mobil', 'Service Berkala', 'Jasa penggantian oli mesin mobil', 50000, '30', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56'),
(102, 'SRV-MBL-002', 'Service Rem Mobil', 'Sistem Rem', 'Perawatan dan perbaikan sistem rem mobil', 75000, '45', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56'),
(103, 'SRV-MBL-003', 'Tune Up Mobil', 'Mesin', 'Penyetelan dan pengecekan performa mesin mobil', 100000, '60', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56'),
(104, 'SRV-MBL-004', 'Ganti Aki Mobil', 'Kelistrikan', 'Jasa penggantian aki mobil', 40000, '20', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56'),
(105, 'SRV-MBL-005', 'Ganti Filter Oli', 'Service Berkala', 'Jasa penggantian filter oli mobil', 30000, '20', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56'),
(106, 'SRV-MBL-006', 'Ganti Ban Mobil', 'Ban & Kaki-kaki', 'Jasa bongkar pasang ban mobil', 60000, '30', 'aktif', '2026-01-27 12:01:56', '2026-01-27 12:01:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `lokasi_barang`
--

CREATE TABLE `lokasi_barang` (
  `id_lokbarang` int(11) NOT NULL,
  `nama_lokasi` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `lokasi_barang`
--

INSERT INTO `lokasi_barang` (`id_lokbarang`, `nama_lokasi`, `deskripsi`, `created_at`, `updated_at`) VALUES
(1, 'Gudang A', 'Gudang utama spare part', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(2, 'Gudang B', 'Gudang oli dan pelumas', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(3, 'Rak Display', 'Rak display toko', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(4, 'Workshop', 'Area workshop bengkel', '2026-01-26 06:56:57', '2026-01-26 06:56:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mekanik`
--

CREATE TABLE `mekanik` (
  `id_mekanik` int(11) NOT NULL,
  `kode_mekanik` varchar(20) NOT NULL,
  `nama_mekanik` varchar(100) NOT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('aktif','nonaktif','cuti') DEFAULT 'aktif',
  `tanggal_bergabung` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mekanik`
--

INSERT INTO `mekanik` (`id_mekanik`, `kode_mekanik`, `nama_mekanik`, `no_telp`, `alamat`, `email`, `status`, `tanggal_bergabung`, `created_at`, `updated_at`) VALUES
(1, 'MKN-001', 'Budi Santoso', '081234567890', 'Jl. Merdeka No. 45, Jakarta', 'budi.santoso@email.com', 'aktif', '2020-01-15', '2026-01-27 05:30:44', '2026-01-27 06:48:28'),
(2, 'MKN-002', 'Ahmad Hidayat', '081234567891', 'Jl. Gatot Subroto No. 12, Jakarta', 'ahmad.hidayat@email.com', 'aktif', '2021-03-20', '2026-01-27 05:30:44', '2026-01-27 05:30:44'),
(3, 'MKN-003', 'Dedi Setiawan', '081234567892', 'Jl. Sudirman No. 78, Jakarta', 'dedi.setiawan@email.com', 'aktif', '2021-06-10', '2026-01-27 05:30:44', '2026-01-27 06:48:34'),
(4, 'MKN-004', 'Eko Prasetyo', '081234567893', 'Jl. Asia Afrika No. 23, Jakarta', 'eko.prasetyo@email.com', 'aktif', '2023-02-01', '2026-01-27 05:30:44', '2026-01-27 05:30:44'),
(5, 'MKN-005', 'Fajar Ramadhan', '081234567894', 'Jl. Thamrin No. 56, Jakarta', 'fajar.ramadhan@email.com', 'aktif', '2023-08-15', '2026-01-27 05:30:44', '2026-01-27 05:30:44');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_history`
--

CREATE TABLE `stok_history` (
  `id_history` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jenis_transaksi` enum('masuk','keluar','adjustment_plus','adjustment_minus') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stok_history`
--

INSERT INTO `stok_history` (`id_history`, `id_barang`, `jenis_transaksi`, `jumlah`, `keterangan`, `id_user`, `tanggal`) VALUES
(2, 3, 'masuk', 10, 'Barang masuk: BM0001', 1, '2026-01-26 09:19:31'),
(3, 1, 'keluar', 5, 'Barang keluar: BK0001', 1, '2026-01-26 09:20:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `supplier`
--

CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL,
  `kode_supplier` varchar(20) NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `kontak_person` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `supplier`
--

INSERT INTO `supplier` (`id_supplier`, `kode_supplier`, `nama_supplier`, `alamat`, `telepon`, `email`, `kontak_person`, `created_at`, `updated_at`) VALUES
(1, 'SUP001', 'PT. Sumber Rejeki', 'Jl. Industri No. 123, Jakarta', '021-1234567', 'info@sumberrejeki.com', 'Budi Santoso', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(2, 'SUP002', 'CV. Maju Bersama', 'Jl. Raya Bogor No. 456, Bogor', '0251-987654', 'sales@majubersama.com', 'Siti Nurhaliza', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(3, 'SUP003', 'Toko Berkah Motor', 'Jl. Pasar Minggu No. 789, Jakarta', '021-5555666', 'berkahmotor@gmail.com', 'Ahmad Yani', '2026-01-26 06:56:57', '2026-01-26 06:56:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `kode_transaksi` varchar(20) NOT NULL,
  `tanggal_transaksi` date NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `total_item` int(11) DEFAULT 0,
  `total_harga` decimal(15,2) DEFAULT 0.00,
  `total_service` decimal(15,2) DEFAULT 0.00,
  `total_barang` decimal(15,2) DEFAULT 0.00,
  `diskon` decimal(15,2) DEFAULT 0.00,
  `pajak` decimal(15,2) DEFAULT 0.00,
  `grand_total` decimal(15,2) DEFAULT 0.00,
  `bayar` decimal(15,2) DEFAULT 0.00,
  `kembalian` decimal(15,2) DEFAULT 0.00,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `jenis_transaksi` enum('barang','service','mixed') DEFAULT 'barang',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `kode_transaksi`, `tanggal_transaksi`, `id_user`, `customer_name`, `total_item`, `total_harga`, `total_service`, `total_barang`, `diskon`, `pajak`, `grand_total`, `bayar`, `kembalian`, `status`, `jenis_transaksi`, `created_at`, `updated_at`) VALUES
(1, 'TRX20260127001', '2026-01-27', 1, 'kaka', 2, 890000.00, 40000.00, 850000.00, 0.00, 0.00, 890000.00, 900000.00, 10000.00, 'completed', 'mixed', '2026-01-27 05:04:13', '2026-01-27 05:04:13'),
(3, 'TRX20260127002', '2026-01-27', 1, 'dad', 1, 100000.00, 100000.00, 0.00, 0.00, 0.00, 100000.00, 100000.00, 0.00, 'completed', 'service', '2026-01-27 05:06:11', '2026-01-27 05:06:11'),
(4, 'TRX20260127003', '2026-01-27', 1, 'ken', 2, 170000.00, 50000.00, 120000.00, 0.00, 12.00, 190400.00, 200000.00, 9600.00, 'completed', 'mixed', '2026-01-27 05:53:31', '2026-01-27 05:53:31'),
(6, 'TRX20260127004', '2026-01-27', 1, 'niken', 2, 170000.00, 50000.00, 120000.00, 0.00, 0.00, 170000.00, 200000.00, 30000.00, 'completed', 'mixed', '2026-01-27 07:00:14', '2026-01-27 07:00:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','staff') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `nama`, `role`, `created_at`, `updated_at`) VALUES
(1, 'syahrul', '0192023a7bbd73250516f069df18b500', 'Syahrul Umaedi', 'admin', '2026-01-26 06:56:57', '2026-01-26 06:56:57'),
(2, 'ika', 'de9bf5643eabf80f4a56fda3bbb84483', 'Ika Marlena', 'staff', '2026-01-26 06:56:57', '2026-01-26 06:56:57');

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `vw_transaksi_lengkap`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `vw_transaksi_lengkap` (
`id_transaksi` int(11)
,`kode_transaksi` varchar(20)
,`tanggal_transaksi` date
,`customer_name` varchar(100)
,`jenis_transaksi` enum('barang','service','mixed')
,`total_item` int(11)
,`total_barang` decimal(15,2)
,`total_service` decimal(15,2)
,`total_harga` decimal(15,2)
,`diskon` decimal(15,2)
,`pajak` decimal(15,2)
,`grand_total` decimal(15,2)
,`bayar` decimal(15,2)
,`kembalian` decimal(15,2)
,`status` enum('pending','completed','cancelled')
,`nama_kasir` varchar(50)
,`jumlah_item_barang` bigint(21)
,`jumlah_item_service` bigint(21)
,`created_at` timestamp
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Struktur untuk view `vw_transaksi_lengkap`
--
DROP TABLE IF EXISTS `vw_transaksi_lengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_transaksi_lengkap`  AS SELECT `t`.`id_transaksi` AS `id_transaksi`, `t`.`kode_transaksi` AS `kode_transaksi`, `t`.`tanggal_transaksi` AS `tanggal_transaksi`, `t`.`customer_name` AS `customer_name`, `t`.`jenis_transaksi` AS `jenis_transaksi`, `t`.`total_item` AS `total_item`, `t`.`total_barang` AS `total_barang`, `t`.`total_service` AS `total_service`, `t`.`total_harga` AS `total_harga`, `t`.`diskon` AS `diskon`, `t`.`pajak` AS `pajak`, `t`.`grand_total` AS `grand_total`, `t`.`bayar` AS `bayar`, `t`.`kembalian` AS `kembalian`, `t`.`status` AS `status`, `u`.`username` AS `nama_kasir`, (select count(0) from `detail_transaksi` `dt` where `dt`.`id_transaksi` = `t`.`id_transaksi`) AS `jumlah_item_barang`, (select count(0) from `detail_service_transaksi` `ds` where `ds`.`id_transaksi` = `t`.`id_transaksi`) AS `jumlah_item_service`, `t`.`created_at` AS `created_at`, `t`.`updated_at` AS `updated_at` FROM (`transaksi` `t` left join `users` `u` on(`t`.`id_user` = `u`.`id_user`)) ORDER BY `t`.`tanggal_transaksi` DESC, `t`.`id_transaksi` DESC ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `id_kategori` (`id_kategori`),
  ADD KEY `id_lokbarang` (`id_lokbarang`);

--
-- Indeks untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD PRIMARY KEY (`id_barangkeluar`),
  ADD UNIQUE KEY `kode_keluar` (`kode_keluar`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD PRIMARY KEY (`id_barangmasuk`),
  ADD UNIQUE KEY `kode_masuk` (`kode_masuk`),
  ADD KEY `id_supplier` (`id_supplier`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  ADD PRIMARY KEY (`id_det_barangkeluar`),
  ADD KEY `id_barangkeluar` (`id_barangkeluar`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  ADD PRIMARY KEY (`id_det_barangmasuk`),
  ADD KEY `id_barangmasuk` (`id_barangmasuk`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_service_transaksi`
--
ALTER TABLE `detail_service_transaksi`
  ADD PRIMARY KEY (`id_detail_service`),
  ADD KEY `idx_transaksi` (`id_transaksi`),
  ADD KEY `idx_layanan` (`id_layanan`),
  ADD KEY `idx_id_mekanik` (`id_mekanik`);

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_det_transaksi`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `kategori_barang`
--
ALTER TABLE `kategori_barang`
  ADD PRIMARY KEY (`id_kategoribarang`);

--
-- Indeks untuk tabel `layanan_service`
--
ALTER TABLE `layanan_service`
  ADD PRIMARY KEY (`id_layanan`);

--
-- Indeks untuk tabel `lokasi_barang`
--
ALTER TABLE `lokasi_barang`
  ADD PRIMARY KEY (`id_lokbarang`);

--
-- Indeks untuk tabel `mekanik`
--
ALTER TABLE `mekanik`
  ADD PRIMARY KEY (`id_mekanik`),
  ADD UNIQUE KEY `kode_mekanik` (`kode_mekanik`);

--
-- Indeks untuk tabel `stok_history`
--
ALTER TABLE `stok_history`
  ADD PRIMARY KEY (`id_history`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id_supplier`),
  ADD UNIQUE KEY `kode_supplier` (`kode_supplier`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `idx_transaksi_customer` (`customer_name`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  MODIFY `id_barangkeluar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  MODIFY `id_barangmasuk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  MODIFY `id_det_barangkeluar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  MODIFY `id_det_barangmasuk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `detail_service_transaksi`
--
ALTER TABLE `detail_service_transaksi`
  MODIFY `id_detail_service` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_det_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `kategori_barang`
--
ALTER TABLE `kategori_barang`
  MODIFY `id_kategoribarang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `layanan_service`
--
ALTER TABLE `layanan_service`
  MODIFY `id_layanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT untuk tabel `lokasi_barang`
--
ALTER TABLE `lokasi_barang`
  MODIFY `id_lokbarang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `mekanik`
--
ALTER TABLE `mekanik`
  MODIFY `id_mekanik` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `stok_history`
--
ALTER TABLE `stok_history`
  MODIFY `id_history` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id_supplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_barang` (`id_kategoribarang`),
  ADD CONSTRAINT `barang_ibfk_2` FOREIGN KEY (`id_lokbarang`) REFERENCES `lokasi_barang` (`id_lokbarang`);

--
-- Ketidakleluasaan untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD CONSTRAINT `barang_keluar_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD CONSTRAINT `barang_masuk_ibfk_1` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`),
  ADD CONSTRAINT `barang_masuk_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  ADD CONSTRAINT `detail_barang_keluar_ibfk_1` FOREIGN KEY (`id_barangkeluar`) REFERENCES `barang_keluar` (`id_barangkeluar`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_barang_keluar_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  ADD CONSTRAINT `detail_barang_masuk_ibfk_1` FOREIGN KEY (`id_barangmasuk`) REFERENCES `barang_masuk` (`id_barangmasuk`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_barang_masuk_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `detail_service_transaksi`
--
ALTER TABLE `detail_service_transaksi`
  ADD CONSTRAINT `detail_service_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_service_transaksi_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `layanan_service` (`id_layanan`),
  ADD CONSTRAINT `detail_service_transaksi_ibfk_3` FOREIGN KEY (`id_mekanik`) REFERENCES `mekanik` (`id_mekanik`);

--
-- Ketidakleluasaan untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `stok_history`
--
ALTER TABLE `stok_history`
  ADD CONSTRAINT `stok_history_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `stok_history_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
