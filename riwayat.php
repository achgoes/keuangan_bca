<?php

require_once 'session_helper.php';
include "koneksi.php";

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil periode tanggal dari input (Default: dari tanggal 1 bulan ini sampai tanggal terakhir bulan ini)
$tanggalMulai = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : date("Y-m-01");
$tanggalAkhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date("Y-m-t");
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$keyword_sql = mysqli_real_escape_string($conn, $keyword);

$where_riwayat = "WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggalMulai' AND '$tanggalAkhir'";
if ($keyword !== '') {
    $where_riwayat .= " AND (keterangan LIKE '%$keyword_sql%' OR tanggal LIKE '%$keyword_sql%' OR uang_masuk LIKE '%$keyword_sql%' OR uang_keluar LIKE '%$keyword_sql%')";
}

// Query data berdasarkan rentang tanggal dan keyword
$query = mysqli_query($conn, "
SELECT * FROM keuangan
$where_riwayat
ORDER BY tanggal ASC
");

// Total pemasukan khusus user ini
$totalMasuk = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(uang_masuk) AS total
FROM keuangan
$where_riwayat
"))['total'] ?? 0;

// Total pengeluaran khusus user ini
$totalKeluar = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(uang_keluar) AS total
FROM keuangan
$where_riwayat
"))['total'] ?? 0;

// Hitung Sisa Uang Kumulatif khusus user ini
$querySisa = mysqli_query($conn, "
SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS akumulasi_sisa
FROM keuangan
WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhir'
");
$sisaUang = mysqli_fetch_assoc($querySisa)['akumulasi_sisa'] ?? 0;

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Keuangan - MoneyNote</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --bg-main: #0b0f19;
            --bg-sidebar: #111827;
            --bg-card: #111827;
            --bg-hover: #1f2937;
            --border-color: #1f2937;
            --text-main: #ffffff;
            --text-muted: #9ca3af;
            --accent-blue: #3b82f6;
            --color-masuk: #10b981;
            --color-keluar: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            /* font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; */
            /* font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; */
            font-family: 'Open Sans', sans-serif;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 250px;
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
        }

        .logo-container {
            padding: 24px 20px 10px 20px;
        }

        .logo-container h1 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .logo-img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .user-greeting {
            color: var(--accent-blue);
            font-size: 14px;
            padding: 0 20px 20px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            margin-top: 15px;
            flex: 1;
        }

        .nav-link {
            padding: 15px 20px;
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 15px;
            transition: 0.3s;
        }

        .nav-link:hover {
            color: var(--text-main);
            background-color: var(--bg-hover);
        }

        .nav-link.active {
            color: var(--text-main);
            background-color: var(--bg-hover);
            border-left: 4px solid var(--accent-blue);
            padding-left: 16px;
        }

        /* .logout-container {
            padding: 20px;
            border-top: 1px solid var(--border-color);
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 10px;
            background: transparent;
            color: var(--text-main);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
            cursor: pointer;
        }

        .btn-logout:hover {
            background-color: var(--bg-hover);
        } */

        /* --- TAMPILAN BARU LOGOUT & PROFIL --- */
        .logout-container {
            padding: 15px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            /* Membuat profil di kiri, tombol di kanan */
            gap: 12px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            overflow: hidden;
        }

        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--border-color);
            flex-shrink: 0;
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .profile-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
            white-space: nowrap;
            text-overflow: ellipsis;
            /* Memotong nama dengan titik-titik jika terlalu panjang */
            overflow: hidden;
            max-width: 110px;
            line-height: 1.2;
        }

        .profile-role {
            font-size: 11px;
            font-weight: 600;
            color: #00c6ff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            background: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
            cursor: pointer;
            flex-shrink: 0;
            /* Mencegah tombol gepeng */
        }

        .btn-logout:hover {
            background-color: rgba(239, 68, 68, 0.1);
            /* Efek merah transparan */
            color: #ef4444;
            border-color: #ef4444;
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h2 {
            font-size: 24px;
            font-weight: 600;
        }

        /* --- FILTER FORM --- */
        .filter-form {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-card);
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .filter-form span {
            color: var(--text-muted);
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-form {
            display: flex;
            align-items: center;
        }

        .date-filter-form {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-icon {
            position: absolute;
            left: 10px;
            color: var(--text-muted);
            font-size: 13px;
            pointer-events: none;
        }

        .search-input {
            background-color: transparent;
            color: var(--text-main);
            border: 1px solid var(--border-color);
            padding: 5px 28px 5px 28px;
            border-radius: 6px;
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            width: 190px;
        }

        .search-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        .search-clear {
            position: absolute;
            right: 8px;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 13px;
            display: none;
            transition: color 0.2s;
            background: transparent;
            border: none;
            padding: 2px;
        }

        .search-clear:hover {
            color: var(--text-main);
        }

        .date-picker {
            background-color: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 5px 8px;
            border-radius: 6px;
            font-size: 13px;
            outline: none;
            cursor: pointer;
            color-scheme: dark;
        }

        .btn-filter {
            background-color: var(--accent-blue);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-filter:hover {
            background-color: #2563eb;
        }

        /* --- EXPORT BUTTON & HEADER ACTIONS --- */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-export {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.2);
        }

        .btn-export:hover {
            background-color: #059669;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
        }

        /* --- MODAL EXPORT --- */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .modal-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 10px 10px -5px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            transform: scale(0.95);
            transition: transform 0.3s ease;
        }

        .modal-overlay.active .modal-card {
            transform: scale(1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-close {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
            transition: 0.2s;
        }

        .btn-close:hover {
            color: var(--text-main);
        }

        .modal-body {
            padding: 24px;
        }

        .modal-desc {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .modal-desc strong {
            color: var(--accent-blue);
        }

        .export-options {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .export-option-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px 20px;
            background-color: rgba(31, 41, 55, 0.5);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .export-option-card:hover {
            background-color: var(--bg-hover);
            transform: translateY(-2px);
        }

        .export-option-card.excel:hover {
            border-color: rgba(16, 185, 129, 0.6);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
        }

        .export-option-card.pdf:hover {
            border-color: rgba(239, 68, 68, 0.6);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        }

        .export-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .export-option-card.excel .export-icon {
            background-color: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .export-option-card.pdf .export-icon {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
        }

        .export-details h4 {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 2px;
        }

        .export-details p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .arrow-icon {
            margin-left: auto;
            color: var(--text-muted);
            font-size: 14px;
            transition: 0.2s;
        }

        .export-option-card:hover .arrow-icon {
            color: var(--text-main);
            transform: translateX(3px);
        }

        /* --- TABLE --- */
        .table-container {
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            color: var(--text-muted);
            font-weight: 500;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            font-size: 15px;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
            color: var(--text-muted);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tfoot td {
            border-top: 1px solid var(--border-color);
            padding: 16px 20px;
        }

        /* PERBAIKAN LEBAR KOLOM */
        th:nth-child(1),
        td:nth-child(1) {
            width: 5%;
        }

        th:nth-child(2),
        td:nth-child(2) {
            width: 15%;
            white-space: nowrap;
        }

        .masuk {
            color: var(--color-masuk);
            font-weight: 500;
        }

        .keluar {
            color: var(--color-keluar);
            font-weight: 500;
        }

        .font-bold {
            font-weight: bold;
            color: var(--text-main);
        }

        /* =========================================
   CSS UNTUK MENU GARIS TIGA & RESPONSIF 
   ========================================= */

        /* Transisi sidebar untuk efek show/hide yang halus */
        .sidebar {
            transition: margin-left 0.3s ease, left 0.3s ease;
        }

        /* Class untuk menyembunyikan sidebar di Laptop/PC */
        .sidebar.collapsed {
            margin-left: -250px;
        }

        /* Styling tombol menu (Garis Tiga) */
        .menu-toggle {
            background: transparent;
            border: none;
            color: var(--text-main);
            font-size: 24px;
            cursor: pointer;
            display: block;
            /* Tampil di PC dan HP */
            transition: 0.3s;
        }

        .menu-toggle:hover {
            color: var(--accent-blue);
        }

        .header-title-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Latar belakang gelap untuk layar HP saat menu terbuka */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(2px);
            z-index: 998;
        }

        /* --- TAMPILAN HP & TABLET --- */
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -260px;
                /* Sembunyikan menu ke kiri di HP */
                top: 0;
                bottom: 0;
                z-index: 999;
                margin-left: 0 !important;
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.5);
            }

            /* Munculkan sidebar di HP saat ditekan */
            .sidebar.active {
                left: 0;
            }

            .sidebar-overlay.active {
                display: block;
            }

            .main-content {
                padding: 20px 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .card-container {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 600px;
            }
        }
    </style>
</head>

<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar">
        <div class="logo-container">
            <h1><img src="new_logo_fix.png" alt="MoneyNote Logo" class="logo-img"> MoneyNote</h1>
        </div>
        <div class="user-greeting">
            Dokumentasi Keuangan
        </div>
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="uang_masuk.php" class="nav-link"><i class="fas fa-arrow-trend-up"></i> Uang Masuk</a>
            <a href="uang_keluar.php" class="nav-link"><i class="fas fa-arrow-trend-down"></i> Uang Keluar</a>
            <a href="riwayat.php" class="nav-link active"><i class="fas fa-history"></i> Riwayat</a>
            <a href="pinjam.php" class="nav-link"><i class="fas fa-hand-holding-usd"></i> Pinjam</a>
            <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users</a>
            <?php endif; ?>
        </nav>
        <!-- <div class="logout-container">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div> -->
        <div class="logout-container">
            <div class="user-profile">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['username']) ?>&background=3b82f6&color=fff&bold=true"
                    class="profile-img" alt="Profile">
                <div class="profile-info">
                    <span class="profile-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
                    <span class="profile-role"><?= htmlspecialchars(ucfirst($_SESSION['role'] ?? 'user')) ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout" title="Keluar">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header">
            <div class="header-title-wrapper">
                <!-- Ini tombol garis tiganya -->
                <button id="menuToggle" class="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Riwayat Keuangan</h2>
            </div>
            <div class="header-actions">
                <!-- Form Pencarian Terpisah -->
                <form method="GET" action="" class="search-form">
                    <input type="hidden" name="tanggal_mulai" value="<?= htmlspecialchars($tanggalMulai) ?>">
                    <input type="hidden" name="tanggal_akhir" value="<?= htmlspecialchars($tanggalAkhir) ?>">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="keyword" id="searchInput" class="search-input"
                            placeholder="Cari riwayat..." value="<?= htmlspecialchars($keyword) ?>" autocomplete="off">
                        <button type="button" id="btnClearSearch" class="search-clear" title="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </form>

                <!-- Form Filter Range Tanggal Terpisah -->
                <form method="GET" action="" class="date-filter-form">
                    <?php if (!empty($keyword)): ?>
                        <input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword) ?>">
                    <?php endif; ?>
                    <input type="date" name="tanggal_mulai" class="date-picker" value="<?= $tanggalMulai ?>" required>
                    <span style="font-size: 13px; color: var(--text-muted);">s.d</span>
                    <input type="date" name="tanggal_akhir" class="date-picker" value="<?= $tanggalAkhir ?>" required>
                    <button type="submit" class="btn-filter">Tampilkan</button>
                </form>

                <!-- Tombol Export -->
                <button type="button" id="btnExportModal" class="btn-export">
                    <i class="fas fa-file-export"></i> Export
                </button>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Uang Masuk</th>
                        <th>Uang Keluar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($query) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($query)) {
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                <td><?= $row['keterangan']; ?></td>
                                <td class="<?= $row['uang_masuk'] > 0 ? 'masuk' : ''; ?>">
                                    <?= $row['uang_masuk'] > 0 ? "Rp " . number_format($row['uang_masuk'], 0, ',', '.') : "-"; ?>
                                </td>
                                <td class="<?= $row['uang_keluar'] > 0 ? 'keluar' : ''; ?>">
                                    <?= $row['uang_keluar'] > 0 ? "Rp " . number_format($row['uang_keluar'], 0, ',', '.') : "-"; ?>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 30px;">Belum ada data pada rentang tanggal
                                tersebut.</td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="font-bold" style="text-align: left; padding-right: 20px;">Total Rentang
                            Dipilih</td>
                        <td class="masuk">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></td>
                        <td class="keluar">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></td>
                    </tr>
                    <tr>
                        <td colspan="3" class="font-bold" style="text-align: left; padding-right: 20px;">Total Sisa Uang
                            (Kumulatif hingga akhir batas terpilih)</td>
                        <td colspan="2" class="font-bold"
                            style="text-align: center; font-size: 16px; color: <?= $sisaUang < 0 ? 'var(--color-keluar)' : 'var(--accent-blue)' ?>;">
                            Rp <?= number_format($sisaUang, 0, ',', '.'); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </main>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                // Cek jika layar kecil (HP/Tablet)
                if (window.innerWidth <= 768) {
                    sidebar.classList.toggle('active');
                    if (overlay) overlay.classList.toggle('active');
                } else {
                    // Jika layar besar (PC/Laptop), sembunyikan ke samping
                    sidebar.classList.toggle('collapsed');
                }
            });
        }

        // Menutup menu jika area luar menu diklik (khusus di HP)
        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
    </script>
    <script>
        // Fitur Real-time Search Table Riwayat
        const searchInput = document.getElementById('searchInput');
        const btnClearSearch = document.getElementById('btnClearSearch');
        const tableBody = document.querySelector('.table-container tbody');
        const tableFooterTotalMasuk = document.querySelector('.table-container tfoot td.masuk');
        const tableFooterTotalKeluar = document.querySelector('.table-container tfoot td.keluar');

        function filterTable() {
            if (!searchInput || !tableBody) return;
            const filter = searchInput.value.toLowerCase().trim();
            if (btnClearSearch) {
                btnClearSearch.style.display = filter.length > 0 ? 'block' : 'none';
            }

            const rows = tableBody.querySelectorAll('tr:not(.no-data-search-row)');
            let visibleCount = 0;
            let totalSumMasuk = 0;
            let totalSumKeluar = 0;

            rows.forEach(function (row) {
                if (row.cells.length < 5) return;

                const noText = row.cells[0].textContent.toLowerCase();
                const tanggalText = row.cells[1].textContent.toLowerCase();
                const ketText = row.cells[2].textContent.toLowerCase();
                const masukText = row.cells[3].textContent.toLowerCase();
                const keluarText = row.cells[4].textContent.toLowerCase();

                const rawMasuk = parseFloat(row.cells[3].textContent.replace(/[^0-9]/g, '')) || 0;
                const rawKeluar = parseFloat(row.cells[4].textContent.replace(/[^0-9]/g, '')) || 0;

                if (noText.includes(filter) || tanggalText.includes(filter) || ketText.includes(filter) || masukText.includes(filter) || keluarText.includes(filter)) {
                    row.style.display = '';
                    visibleCount++;
                    totalSumMasuk += rawMasuk;
                    totalSumKeluar += rawKeluar;
                } else {
                    row.style.display = 'none';
                }
            });

            let noDataRow = tableBody.querySelector('.no-data-search-row');
            if (visibleCount === 0 && rows.length > 0) {
                if (!noDataRow) {
                    noDataRow = document.createElement('tr');
                    noDataRow.className = 'no-data-search-row';
                    noDataRow.innerHTML = '<td colspan="5" style="text-align: center; padding: 30px;">Tidak ada data riwayat yang cocok dengan pencarian.</td>';
                    tableBody.appendChild(noDataRow);
                } else {
                    noDataRow.style.display = '';
                }
            } else if (noDataRow) {
                noDataRow.style.display = 'none';
            }

            if (tableFooterTotalMasuk) {
                tableFooterTotalMasuk.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(totalSumMasuk);
            }
            if (tableFooterTotalKeluar) {
                tableFooterTotalKeluar.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(totalSumKeluar);
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterTable);
            if (searchInput.value.trim() !== '') {
                if (btnClearSearch) btnClearSearch.style.display = 'block';
            }

            if (btnClearSearch) {
                btnClearSearch.addEventListener('click', function () {
                    searchInput.value = '';
                    filterTable();
                    if (window.location.search.includes('keyword=')) {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('keyword');
                        window.location.href = url.toString();
                    }
                });
            }
        }
    </script>

    <!-- MODAL POP UP EXPORT -->
    <div class="modal-overlay" id="exportModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3><i class="fas fa-file-export" style="color: #10b981;"></i> Export Data Keuangan</h3>
                <button type="button" class="btn-close" id="btnCloseExportModal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-desc">
                    Pilih format ekspor data keuangan untuk rentang tanggal:<br>
                    <strong id="exportPeriodLabel"><?= date('d-m-Y', strtotime($tanggalMulai)) ?> s.d <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></strong>
                </p>

                <div class="export-options">
                    <a href="export_excel.php?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_akhir=<?= $tanggalAkhir ?>" id="btnExportExcel" class="export-option-card excel">
                        <div class="export-icon">
                            <i class="fas fa-file-excel"></i>
                        </div>
                        <div class="export-details">
                            <h4>Export ke Excel</h4>
                            <p>Unduh spreadsheet (.xls) lengkap dengan format & total</p>
                        </div>
                        <i class="fas fa-chevron-right arrow-icon"></i>
                    </a>

                    <a href="export_pdf.php?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_akhir=<?= $tanggalAkhir ?>" id="btnExportPdf" class="export-option-card pdf" target="_blank">
                        <div class="export-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <div class="export-details">
                            <h4>Export ke PDF</h4>
                            <p>Buka dokumen laporan terformat siap cetak / simpan PDF</p>
                        </div>
                        <i class="fas fa-chevron-right arrow-icon"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const btnExportModal = document.getElementById('btnExportModal');
        const exportModal = document.getElementById('exportModal');
        const btnCloseExportModal = document.getElementById('btnCloseExportModal');
        const btnExportExcel = document.getElementById('btnExportExcel');
        const btnExportPdf = document.getElementById('btnExportPdf');
        const inputTglMulai = document.querySelector('input[name="tanggal_mulai"]');
        const inputTglAkhir = document.querySelector('input[name="tanggal_akhir"]');
        const exportPeriodLabel = document.getElementById('exportPeriodLabel');

        function formatTanggalIndo(tglStr) {
            if (!tglStr) return '';
            const p = tglStr.split('-');
            if (p.length === 3) return p[2] + '-' + p[1] + '-' + p[0];
            return tglStr;
        }

        function updateExportUrls() {
            const tglMulai = inputTglMulai ? inputTglMulai.value : '<?= $tanggalMulai ?>';
            const tglAkhir = inputTglAkhir ? inputTglAkhir.value : '<?= $tanggalAkhir ?>';
            
            if (exportPeriodLabel) {
                exportPeriodLabel.textContent = formatTanggalIndo(tglMulai) + ' s.d ' + formatTanggalIndo(tglAkhir);
            }
            if (btnExportExcel) {
                btnExportExcel.href = `export_excel.php?tanggal_mulai=${tglMulai}&tanggal_akhir=${tglAkhir}`;
            }
            if (btnExportPdf) {
                btnExportPdf.href = `export_pdf.php?tanggal_mulai=${tglMulai}&tanggal_akhir=${tglAkhir}`;
            }
        }

        if (btnExportModal && exportModal) {
            btnExportModal.addEventListener('click', () => {
                updateExportUrls();
                exportModal.classList.add('active');
            });
        }

        if (btnCloseExportModal && exportModal) {
            btnCloseExportModal.addEventListener('click', () => {
                exportModal.classList.remove('active');
            });
        }

        if (exportModal) {
            exportModal.addEventListener('click', (e) => {
                if (e.target === exportModal) {
                    exportModal.classList.remove('active');
                }
            });
        }
    </script>
</body>

</html>