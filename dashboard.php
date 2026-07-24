<?php
require_once 'session_helper.php';
include "koneksi.php";

// Keamanan: Cek apakah user sudah login
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id']; // Ambil ID user dari session

// Ambil periode dari input type="month" (format YYYY-MM)
$periode = isset($_GET['periode']) ? $_GET['periode'] : date("Y-m");
$tahun = substr($periode, 0, 4);
$bulan = substr($periode, 5, 2);

// Menentukan tanggal terakhir dari bulan yang dipilih untuk perhitungan kumulatif
$tanggalAkhirBulan = date('Y-m-t', strtotime("$tahun-$bulan-01"));

// 1. Hitung Saldo Terakhir
$querySaldo = mysqli_query($conn, "SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS saldo_terakhir FROM keuangan WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhirBulan'");
$saldoTerakhir = mysqli_fetch_assoc($querySaldo)['saldo_terakhir'] ?? 0;

// 2. Hitung Total Masuk (Bulan Ini)
$queryMasuk = mysqli_query($conn, "SELECT SUM(uang_masuk) AS total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");
$totalMasuk = mysqli_fetch_assoc($queryMasuk)['total'] ?? 0;

// 3. Hitung Total Keluar (Bulan Ini)
$queryKeluar = mysqli_query($conn, "SELECT SUM(uang_keluar) AS total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");
$totalKeluar = mysqli_fetch_assoc($queryKeluar)['total'] ?? 0;

// 4. Hitung Total Pinjam (Bulan Ini)
$queryPinjam = mysqli_query($conn, "SELECT SUM(jumlah) AS total FROM pinjam WHERE user_id = '$user_id' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");
$totalPinjam = mysqli_fetch_assoc($queryPinjam)['total'] ?? 0;

// ==========================================
// LOGIKA DATA UNTUK GRAFIK TAHUNAN (JAN-DES)
// ==========================================
$grafikMasuk = array_fill(1, 12, 0);
$grafikKeluar = array_fill(1, 12, 0);
$grafikPinjam = array_fill(1, 12, 0);

$qBulanMasuk = mysqli_query($conn, "SELECT MONTH(tanggal) as bulan, SUM(uang_masuk) as total FROM keuangan WHERE user_id = '$user_id' AND YEAR(tanggal) = '$tahun' GROUP BY MONTH(tanggal)");
while ($row = mysqli_fetch_assoc($qBulanMasuk)) {
    $grafikMasuk[$row['bulan']] = $row['total'];
}

$qBulanKeluar = mysqli_query($conn, "SELECT MONTH(tanggal) as bulan, SUM(uang_keluar) as total FROM keuangan WHERE user_id = '$user_id' AND YEAR(tanggal) = '$tahun' GROUP BY MONTH(tanggal)");
while ($row = mysqli_fetch_assoc($qBulanKeluar)) {
    $grafikKeluar[$row['bulan']] = $row['total'];
}

$qBulanPinjam = mysqli_query($conn, "SELECT MONTH(tanggal) as bulan, SUM(jumlah) as total FROM pinjam WHERE user_id = '$user_id' AND YEAR(tanggal) = '$tahun' GROUP BY MONTH(tanggal)");
while ($row = mysqli_fetch_assoc($qBulanPinjam)) {
    $grafikPinjam[$row['bulan']] = $row['total'];
}

$jsonMasuk = json_encode(array_values($grafikMasuk));
$jsonKeluar = json_encode(array_values($grafikKeluar));
$jsonPinjam = json_encode(array_values($grafikPinjam));

// ==========================================
// LOGIKA DATA UNTUK GRAFIK MINGGUAN (Bulan Terpilih)
// ==========================================
$periodeMinggu = isset($_GET['periode_minggu']) && !empty($_GET['periode_minggu']) ? $_GET['periode_minggu'] : $periode;
$tahunMinggu = substr($periodeMinggu, 0, 4);
$bulanMinggu = substr($periodeMinggu, 5, 2);

$mingguMasuk = array_fill(1, 5, 0);
$mingguKeluar = array_fill(1, 5, 0);
$mingguPinjam = array_fill(1, 5, 0);

// Mengelompokkan berdasarkan tanggal: 1-7 (M1), 8-14 (M2), 15-21 (M3), 22-28 (M4), 29+ (M5)
$qMingguMasuk = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(uang_masuk) as total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qMingguMasuk)) {
    $week = ceil($row['hari'] / 7);
    if ($week > 5)
        $week = 5;
    $mingguMasuk[$week] += $row['total'];
}

$qMingguKeluar = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(uang_keluar) as total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qMingguKeluar)) {
    $week = ceil($row['hari'] / 7);
    if ($week > 5)
        $week = 5;
    $mingguKeluar[$week] += $row['total'];
}

$qMingguPinjam = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(jumlah) as total FROM pinjam WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qMingguPinjam)) {
    $week = ceil($row['hari'] / 7);
    if ($week > 5)
        $week = 5;
    $mingguPinjam[$week] += $row['total'];
}

$jsonMingguMasuk = json_encode(array_values($mingguMasuk));
$jsonMingguKeluar = json_encode(array_values($mingguKeluar));
$jsonMingguPinjam = json_encode(array_values($mingguPinjam));

// ==========================================
// LOGIKA DATA UNTUK GRAFIK HARIAN (Bulan Terpilih Mingguan)
// ==========================================
$jumlahHari = (int) date('t', strtotime("$tahunMinggu-$bulanMinggu-01"));
$harianLabels = [];
$harianMasuk = array_fill(1, $jumlahHari, 0);
$harianKeluar = array_fill(1, $jumlahHari, 0);
$harianPinjam = array_fill(1, $jumlahHari, 0);

for ($i = 1; $i <= $jumlahHari; $i++) {
    $harianLabels[] = "Tgl " . $i;
}

$qHarianMasuk = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(uang_masuk) as total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qHarianMasuk)) {
    $h = (int) $row['hari'];
    if ($h >= 1 && $h <= $jumlahHari) {
        $harianMasuk[$h] = (float) $row['total'];
    }
}

$qHarianKeluar = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(uang_keluar) as total FROM keuangan WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qHarianKeluar)) {
    $h = (int) $row['hari'];
    if ($h >= 1 && $h <= $jumlahHari) {
        $harianKeluar[$h] = (float) $row['total'];
    }
}

$qHarianPinjam = mysqli_query($conn, "SELECT DAY(tanggal) as hari, SUM(jumlah) as total FROM pinjam WHERE user_id = '$user_id' AND MONTH(tanggal) = '$bulanMinggu' AND YEAR(tanggal) = '$tahunMinggu' GROUP BY DAY(tanggal)");
while ($row = mysqli_fetch_assoc($qHarianPinjam)) {
    $h = (int) $row['hari'];
    if ($h >= 1 && $h <= $jumlahHari) {
        $harianPinjam[$h] = (float) $row['total'];
    }
}

$jsonHarianLabels = json_encode($harianLabels);
$jsonHarianMasuk = json_encode(array_values($harianMasuk));
$jsonHarianKeluar = json_encode(array_values($harianKeluar));
$jsonHarianPinjam = json_encode(array_values($harianPinjam));

// Translate Bulan ke Indonesia untuk Title
$namaBulanIndo = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];
$teksBulanIni = $namaBulanIndo[date("F", strtotime("$tahun-$bulan-01"))];
$teksBulanMinggu = $namaBulanIndo[date("F", strtotime("$tahunMinggu-$bulanMinggu-01"))];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MoneyNote</title>

    <link rel="shortcut icon" href="new_logo_fix.png" type="image/png">
    <link rel="icon" href="new_logo_fix.png" type="image/png">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- Tambahkan library Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            --color-pinjam: #f59e0b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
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

        /* --- TAMPILAN BARU LOGOUT & PROFIL --- */
        .logout-container {
            padding: 15px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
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
        }

        .btn-logout:hover {
            background-color: rgba(239, 68, 68, 0.1);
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
            margin-bottom: 40px;
        }

        .header h2 {
            font-size: 28px;
            font-weight: bold;
        }

        /* --- FORM FILTER --- */
        .filter-form {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--text-muted);
            font-size: 14px;
        }

        .month-picker {
            background-color: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            cursor: pointer;
            color-scheme: dark;
        }

        /* --- DASHBOARD CARDS --- */
        .card-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
        }

        .card {
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .icon-box {
            width: 65px;
            height: 65px;
            border-radius: 16px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 26px;
        }

        .icon-blue {
            background-color: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
        }

        .icon-green {
            background-color: rgba(16, 185, 129, 0.15);
            color: var(--color-masuk);
        }

        .icon-red {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--color-keluar);
        }

        .icon-yellow {
            background-color: rgba(245, 158, 11, 0.15);
            color: var(--color-pinjam);
        }

        .card-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .card-title {
            color: var(--text-muted);
            font-size: 14px;
        }

        .card-amount {
            font-size: 26px;
            font-weight: bold;
        }

        .text-white {
            color: var(--text-main);
        }

        .text-green {
            color: var(--color-masuk);
        }

        .text-red {
            color: var(--color-keluar);
        }

        .text-yellow {
            color: var(--color-pinjam);
        }

        /* --- CSS UNTUK GRAFIK --- */
        .chart-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
            margin-top: 30px;
        }

        .chart-wrapper {
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 25px;
            position: relative;
            height: 400px;
            width: 100%;
        }

        .chart-header {
            margin-bottom: 20px;
            color: var(--text-muted);
            font-size: 16px;
            font-weight: 600;
        }

        .chart-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .chart-header-container .chart-header {
            margin-bottom: 0;
        }

        .filter-form-mini {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-muted);
        }

        .month-picker-small {
            background-color: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            outline: none;
            cursor: pointer;
            color-scheme: dark;
            transition: 0.3s;
        }

        .month-picker-small:hover,
        .month-picker-small:focus {
            border-color: var(--accent-blue);
            color: var(--text-main);
        }

        /* =========================================
           CSS UNTUK MENU GARIS TIGA & RESPONSIF 
           ========================================= */
        .sidebar {
            transition: margin-left 0.3s ease, left 0.3s ease;
        }

        .sidebar.collapsed {
            margin-left: -250px;
        }

        .menu-toggle {
            background: transparent;
            border: none;
            color: var(--text-main);
            font-size: 24px;
            cursor: pointer;
            display: block;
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
        @media (max-width: 1024px) {
            .card-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -260px;
                top: 0;
                bottom: 0;
                z-index: 999;
                margin-left: 0 !important;
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.5);
            }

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

            .card-container,
            .chart-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .chart-wrapper {
                height: 300px;
                padding: 15px;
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
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="uang_masuk.php" class="nav-link"><i class="fas fa-arrow-trend-up"></i> Uang Masuk</a>
            <a href="uang_keluar.php" class="nav-link"><i class="fas fa-arrow-trend-down"></i> Uang Keluar</a>
            <a href="riwayat.php" class="nav-link"><i class="fas fa-history"></i> Riwayat</a>
            <a href="pinjam.php" class="nav-link"><i class="fas fa-hand-holding-usd"></i> Pinjam</a>
            <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                <a href="users.php" class="nav-link"><i class="fas fa-users"></i> Users</a>
            <?php endif; ?>
        </nav>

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
                <button id="menuToggle" class="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Dashboard</h2>
            </div>
            <form method="GET" class="filter-form">
                <label for="periode">Pilih Bulan & Tahun:</label>
                <input type="month" id="periode" name="periode" class="month-picker" value="<?= $periode ?>"
                    onchange="this.form.submit()">
            </form>
        </div>

        <div class="card-container">
            <div class="card">
                <div class="icon-box icon-blue"><i class="fas fa-scale-balanced"></i></div>
                <div class="card-info">
                    <span class="card-title">Saldo Terakhir</span>
                    <span class="card-amount text-white">Rp <?= number_format($saldoTerakhir, 0, ',', '.'); ?></span>
                </div>
            </div>
            <div class="card">
                <div class="icon-box icon-green"><i class="fas fa-arrow-trend-up"></i></div>
                <div class="card-info">
                    <span class="card-title">Total Masuk (Bulan Ini)</span>
                    <span class="card-amount text-green">Rp <?= number_format($totalMasuk, 0, ',', '.'); ?></span>
                </div>
            </div>
            <div class="card">
                <div class="icon-box icon-red"><i class="fas fa-arrow-trend-down"></i></div>
                <div class="card-info">
                    <span class="card-title">Total Keluar (Bulan Ini)</span>
                    <span class="card-amount text-red">Rp <?= number_format($totalKeluar, 0, ',', '.'); ?></span>
                </div>
            </div>
            <div class="card">
                <div class="icon-box icon-yellow"><i class="fas fa-hand-holding-usd"></i></div>
                <div class="card-info">
                    <span class="card-title">Total Pinjam (Bulan Ini)</span>
                    <span class="card-amount text-yellow">Rp <?= number_format($totalPinjam, 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- WADAH UNTUK GRAFIK (CHART.JS) -->
        <!-- ========================================== -->
        <div class="chart-grid">

            <!-- GRAFIK TAHUNAN -->
            <div class="chart-wrapper">
                <div class="chart-header">Tren Keuangan Tahun <?= $tahun ?></div>
                <canvas id="keuanganChart"></canvas>
            </div>

            <!-- GRAFIK MINGGUAN -->
            <div class="chart-wrapper">
                <div class="chart-header-container">
                    <div class="chart-header">Rincian Per Minggu - <?= $teksBulanMinggu ?> <?= $tahunMinggu ?></div>
                    <form method="GET" class="filter-form-mini">
                        <input type="hidden" name="periode" value="<?= $periode ?>">
                        <label for="periode_minggu">Pilih Bulan:</label>
                        <input type="month" id="periode_minggu" name="periode_minggu" class="month-picker-small"
                            value="<?= $periodeMinggu ?>" onchange="this.form.submit()">
                    </form>
                </div>
                <canvas id="weeklyChart"></canvas>
            </div>

            <!-- GRAFIK HARIAN -->
            <div class="chart-wrapper">
                <div class="chart-header">Rincian Per Hari - <?= $teksBulanMinggu ?> <?= $tahunMinggu ?></div>
                <canvas id="dailyChart"></canvas>
            </div>

        </div>

    </main>

    <!-- SCRIPT UNTUK MENU RESPONSIVE -->
    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.toggle('active');
                    if (overlay) overlay.classList.toggle('active');
                } else {
                    sidebar.classList.toggle('collapsed');
                }
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
    </script>

    <!-- SCRIPT UNTUK MERENDER GRAFIK CHART.JS -->
    <script>
        // Konfigurasi Umum Teks
        Chart.defaults.color = '#9ca3af';
        Chart.defaults.font.family = "'Open Sans', sans-serif";

        // ===================================
        // 1. CHART TAHUNAN (Garis)
        // ===================================
        const ctxTahunan = document.getElementById('keuanganChart').getContext('2d');
        new Chart(ctxTahunan, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [
                    {
                        label: 'Total Masuk',
                        data: <?= $jsonMasuk ?>,
                        borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    },
                    {
                        label: 'Total Keluar',
                        data: <?= $jsonKeluar ?>,
                        borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    },
                    {
                        label: 'Total Pinjam',
                        data: <?= $jsonPinjam ?>,
                        borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index', intersect: false,
                        callbacks: {
                            label: function (context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { color: '#1f2937' } },
                    y: { grid: { color: '#1f2937' } }
                },
                interaction: { mode: 'nearest', axis: 'x', intersect: false }
            }
        });

        // ===================================
        // 2. CHART MINGGUAN (Batang)
        // ===================================
        const ctxMingguan = document.getElementById('weeklyChart').getContext('2d');
        new Chart(ctxMingguan, {
            type: 'bar', // Tipe Bar cocok untuk data mingguan
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4', 'Minggu 5'],
                datasets: [
                    {
                        label: 'Total Masuk',
                        data: <?= $jsonMingguMasuk ?>,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderRadius: 4
                    },
                    {
                        label: 'Total Keluar',
                        data: <?= $jsonMingguKeluar ?>,
                        backgroundColor: 'rgba(239, 68, 68, 0.8)',
                        borderRadius: 4
                    },
                    {
                        label: 'Total Pinjam',
                        data: <?= $jsonMingguPinjam ?>,
                        backgroundColor: 'rgba(245, 158, 11, 0.8)',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index', intersect: false,
                        callbacks: {
                            label: function (context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { color: '#1f2937' } },
                    y: { grid: { color: '#1f2937' } }
                }
            }
        });

        // ===================================
        // 3. CHART HARIAN (Garis / Tren Per Hari)
        // ===================================
        const ctxHarian = document.getElementById('dailyChart').getContext('2d');
        new Chart(ctxHarian, {
            type: 'line',
            data: {
                labels: <?= $jsonHarianLabels ?>,
                datasets: [
                    {
                        label: 'Total Masuk',
                        data: <?= $jsonHarianMasuk ?>,
                        borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    },
                    {
                        label: 'Total Keluar',
                        data: <?= $jsonHarianKeluar ?>,
                        borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    },
                    {
                        label: 'Total Pinjam',
                        data: <?= $jsonHarianPinjam ?>,
                        borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        borderWidth: 2, tension: 0.3, fill: true
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index', intersect: false,
                        callbacks: {
                            label: function (context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { color: '#1f2937' } },
                    y: { grid: { color: '#1f2937' } }
                },
                interaction: { mode: 'nearest', axis: 'x', intersect: false }
            }
        });
    </script>

</body>

</html>