<?php

require_once 'session_helper.php';
include "koneksi.php";

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil periode dari input type="month" (format YYYY-MM)
$periode = isset($_GET['periode']) ? $_GET['periode'] : date("Y-m");
$tahun = substr($periode, 0, 4);
$bulan = substr($periode, 5, 2);
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$keyword_sql = mysqli_real_escape_string($conn, $keyword);

// ==========================================
// LOGIKA TAMBAH DATA PINJAMAN
// ==========================================
if (isset($_POST['simpan_pinjam'])) {
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $asal_pinjam = $_POST['asal_pinjam'];
    $jumlah_raw = $_POST['jumlah'] ?? '';
    $jumlah = floatval($jumlah_raw);

    if ($jumlah < 1 || strpos(strval($jumlah_raw), '-') !== false) {
        header("Location: pinjam.php?periode=$periode&status=invalid_value");
        exit;
    }

    // Insert ke tabel pinjam dengan menyertakan user_id
    $insert = mysqli_query($conn, "INSERT INTO pinjam (user_id, tanggal, keterangan, asal_pinjam, jumlah) VALUES ('$user_id', '$tanggal', '$keterangan', '$asal_pinjam', '$jumlah')");

    if ($insert) {
        header("Location: pinjam.php?periode=$periode&status=success");
        exit;
    } else {
        header("Location: pinjam.php?periode=$periode");
        exit;
    }
}
// ==========================================
// LOGIKA EDIT DATA PINJAMAN
// ==========================================
if (isset($_POST['edit_pinjam'])) {
    $id = intval($_POST['id_pinjam']);
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $asal_pinjam = $_POST['asal_pinjam'];
    $jumlah_raw = $_POST['jumlah'] ?? '';
    $jumlah = floatval($jumlah_raw);

    if ($jumlah < 1 || strpos(strval($jumlah_raw), '-') !== false) {
        header("Location: pinjam.php?periode=$periode&status=invalid_value");
        exit;
    }

    $update = mysqli_query($conn, "UPDATE pinjam SET tanggal='$tanggal', keterangan='$keterangan', asal_pinjam='$asal_pinjam', jumlah='$jumlah' WHERE id='$id' AND user_id='$user_id'");

    if ($update) {
        header("Location: pinjam.php?periode=$periode&status=updated");
        exit;
    } else {
        header("Location: pinjam.php?periode=$periode");
        exit;
    }
}
// ==========================================

// Query data pinjam khusus user ini
$where_pinjam = "WHERE user_id = '$user_id' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'";
if ($keyword !== '') {
    $where_pinjam .= " AND (keterangan LIKE '%$keyword_sql%' OR asal_pinjam LIKE '%$keyword_sql%' OR tanggal LIKE '%$keyword_sql%' OR jumlah LIKE '%$keyword_sql%')";
}

$query = mysqli_query($conn, "
SELECT * FROM pinjam
$where_pinjam
ORDER BY tanggal ASC
");

// Total jumlah pinjaman user ini
$totalPinjam = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(jumlah) AS total
FROM pinjam
$where_pinjam
"))['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjam - MoneyNote</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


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
            --color-pinjam: #f59e0b;
            /* Warna kuning emas/amber khusus untuk pinjaman */
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Open Sans', sans-serif;
            /* Menggunakan Open Sans */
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
            transition: margin-left 0.3s ease, left 0.3s ease;
        }

        .sidebar.collapsed {
            margin-left: -250px;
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

        /* --- MAIN CONTENT & HEADER --- */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            position: relative;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-title-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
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

        .filter-form {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            color: var(--text-muted);
            font-size: 14px;
            pointer-events: none;
        }

        .search-input {
            background-color: transparent;
            color: var(--text-main);
            border: 1px solid var(--border-color);
            padding: 8px 34px 8px 34px;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            width: 240px;
        }

        .search-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        .search-clear {
            position: absolute;
            right: 10px;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 14px;
            display: none;
            transition: color 0.2s;
            background: transparent;
            border: none;
            padding: 2px;
        }

        .search-clear:hover {
            color: var(--text-main);
        }

        .month-picker {
            background-color: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            cursor: pointer;
            color-scheme: dark;
        }

        /* --- TABLE --- */
        .table-container {
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 80px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            color: var(--text-muted);
            font-weight: 600;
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

        th:nth-child(1),
        td:nth-child(1) {
            width: 5%;
        }

        th:nth-child(2),
        td:nth-child(2) {
            width: 15%;
            white-space: nowrap;
        }

        .pinjam-text {
            color: var(--color-pinjam);
            font-weight: 600;
        }

        .font-bold {
            font-weight: bold;
            color: var(--text-main);
        }

        /* --- FLOATING BUTTON --- */
        .btn-add-floating {
            position: fixed;
            bottom: 40px;
            right: 40px;
            width: 60px;
            height: 60px;
            background-color: var(--color-pinjam);
            color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 24px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
            transition: all 0.3s ease;
            z-index: 100;
        }

        .btn-add-floating:hover {
            transform: scale(1.1);
            background-color: #d97706;
        }

        /* --- MODAL / POP-UP --- */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: var(--bg-card);
            padding: 30px;
            border-radius: 12px;
            width: 400px;
            max-width: 90%;
            border: 1px solid var(--border-color);
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            animation: modalFadeIn 0.3s;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close-btn {
            position: absolute;
            top: 20px;
            right: 25px;
            color: var(--text-muted);
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .close-btn:hover {
            color: var(--text-main);
        }

        .modal-title {
            margin-bottom: 25px;
            font-size: 20px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-muted);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            color-scheme: dark;
        }

        .form-control:focus {
            border-color: var(--color-pinjam);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: var(--color-pinjam);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background-color: #d97706;
        }

        /* --- RESPONSIVE CSS --- */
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

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 600px;
            }

            .btn-add-floating {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 20px;
            }

            .modal-content {
                width: 95%;
                padding: 20px;
            }
        }

        /* Toast Pop-up Notification */
        .toast-notification {
            position: fixed;
            top: 24px;
            right: 24px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            padding: 14px 22px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            font-weight: 600;
            z-index: 99999;
            animation: toastSlideIn 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55) forwards;
            transition: all 0.4s ease;
        }

        @keyframes toastSlideIn {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Action Button (Edit) */
        .btn-action {
            background: rgba(59, 130, 246, 0.15);
            color: var(--accent-blue);
            border: 1px solid rgba(59, 130, 246, 0.3);
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-action:hover {
            background: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
    </style>
</head>

<body>
    <?php if (isset($_GET['status']) && ($_GET['status'] == 'success' || $_GET['status'] == 'updated')): ?>
        <div class="toast-notification" id="toastSuccess">
            <i class="fas fa-circle-check" style="font-size: 18px;"></i>
            <span><?= $_GET['status'] == 'updated' ? 'Berhasil Diperbarui' : 'Berhasil Ditambahkan'; ?></span>
        </div>
        <script>
            setTimeout(function () {
                var toast = document.getElementById('toastSuccess');
                if (toast) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-20px)';
                    setTimeout(function () { toast.remove(); }, 400);
                }
            }, 3000);

            if (window.history.replaceState && (window.location.search.includes('status=success') || window.location.search.includes('status=updated'))) {
                var url = new URL(window.location.href);
                url.searchParams.delete('status');
                window.history.replaceState({}, document.title, url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : ''));
            }
        </script>
    <?php endif; ?>
    <?php if (isset($_GET['status']) && $_GET['status'] == 'invalid_value'): ?>
        <div class="toast-notification" id="toastError" style="background-color: #ef4444; border-color: #dc2626;">
            <i class="fas fa-exclamation-triangle" style="font-size: 18px;"></i>
            <span>Gagal: Nominal harus bernilai 1 atau lebih dan tidak boleh mengandung tanda minus (-)!</span>
        </div>
        <script>
            setTimeout(function () {
                var toast = document.getElementById('toastError');
                if (toast) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-20px)';
                    setTimeout(function () { toast.remove(); }, 400);
                }
            }, 4000);

            if (window.history.replaceState && window.location.search.includes('status=invalid_value')) {
                var url = new URL(window.location.href);
                url.searchParams.delete('status');
                window.history.replaceState({}, document.title, url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : ''));
            }
        </script>
    <?php endif; ?>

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
            <a href="riwayat.php" class="nav-link"><i class="fas fa-history"></i> Riwayat</a>
            <a href="pinjam.php" class="nav-link active"><i class="fas fa-hand-holding-usd"></i> Pinjam</a>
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
                <button id="menuToggle" class="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Data Pinjaman</h2>
            </div>
            <form method="GET" class="filter-form">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="keyword" id="searchInput" class="search-input"
                        placeholder="Cari pinjaman..." value="<?= htmlspecialchars($keyword) ?>" autocomplete="off">
                    <button type="button" id="btnClearSearch" class="search-clear" title="Hapus pencarian">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <input type="month" name="periode" class="month-picker" value="<?= $periode ?>"
                    onchange="this.form.submit()">
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Asal Pinjam</th>
                        <th>Jumlah</th>
                        <th style="text-align: center;">Aksi</th>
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
                                <td><?= htmlspecialchars($row['keterangan']); ?></td>
                                <td><?= htmlspecialchars($row['asal_pinjam']); ?></td>
                                <td class="pinjam-text">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                                <td style="text-align: center;">
                                    <button class="btn-action" title="Edit Data"
                                        onclick="openEditModal(<?= $row['id']; ?>, '<?= $row['tanggal']; ?>', '<?= htmlspecialchars(addslashes($row['keterangan']), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($row['asal_pinjam']), ENT_QUOTES); ?>', <?= $row['jumlah']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px;">Belum ada data pinjaman.</td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="font-bold" style="text-align: right; padding-right: 20px;">Total Pinjaman
                        </td>
                        <td class="pinjam-text font-bold">Rp <?= number_format($totalPinjam, 0, ',', '.'); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <button class="btn-add-floating" id="btnOpenModal" title="Tambah Data Pinjaman">
            <i class="fas fa-plus"></i>
        </button>

        <div id="modalTambah" class="modal">
            <div class="modal-content">
                <span class="close-btn" id="btnCloseModal">&times;</span>
                <h3 class="modal-title">Tambah Data Pinjaman</h3>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="tanggal">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" required
                            value="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="form-group">
                        <label for="keterangan">Keterangan / Keperluan</label>
                        <input type="text" id="keterangan" name="keterangan" class="form-control" required
                            placeholder="Contoh: Beli bahan baku" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="asal_pinjam">Asal Pinjam</label>
                        <select id="asal_pinjam" name="asal_pinjam" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Asal Pinjam --</option>
                            <option value="Orang">Orang</option>
                            <option value="Bank Jago">Bank Jago</option>
                            <option value="Bank BCA">Bank BCA</option>
                            <option value="Bank SeaBank">Bank SeaBank</option>
                            <option value="Bank BRI">Bank BRI</option>
                            <option value="DANA">DANA</option>
                            <option value="GoPay">GoPay</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jumlah">Jumlah Pinjam (Rp)</label>
                        <input type="number" id="jumlah" name="jumlah" class="form-control" required min="1"
                            placeholder="Contoh: 500000">
                    </div>

                    <button type="submit" name="simpan_pinjam" class="btn-submit">Simpan Data</button>
                </form>
            </div>
        </div>

        <!-- Modal Edit Pinjaman -->
        <div id="modalEdit" class="modal">
            <div class="modal-content">
                <span class="close-btn" id="btnCloseEditModal">&times;</span>
                <h3 class="modal-title"><i class="fas fa-edit"
                        style="color: var(--accent-blue); margin-right: 8px;"></i> Edit Data Pinjaman</h3>

                <form method="POST" action="">
                    <input type="hidden" id="edit_id" name="id_pinjam">

                    <div class="form-group">
                        <label for="edit_tanggal">Tanggal</label>
                        <input type="date" id="edit_tanggal" name="tanggal" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_keterangan">Keterangan / Keperluan</label>
                        <input type="text" id="edit_keterangan" name="keterangan" class="form-control" required
                            autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="edit_asal_pinjam">Asal Pinjam</label>
                        <select id="edit_asal_pinjam" name="asal_pinjam" class="form-control" required>
                            <option value="" disabled>-- Pilih Asal Pinjam --</option>
                            <option value="Orang">Orang</option>
                            <option value="Bank Jago">Bank Jago</option>
                            <option value="Bank BCA">Bank BCA</option>
                            <option value="Bank SeaBank">Bank SeaBank</option>
                            <option value="Bank BRI">Bank BRI</option>
                            <option value="DANA">DANA</option>
                            <option value="GoPay">GoPay</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_jumlah">Jumlah Pinjam (Rp)</label>
                        <input type="number" id="edit_jumlah" name="jumlah" class="form-control" required min="1">
                    </div>

                    <button type="submit" name="edit_pinjam" class="btn-submit"
                        style="background-color: var(--accent-blue);">Simpan Perubahan</button>
                </form>
            </div>
        </div>

    </main>

    <script>
        // Logika Sidebar Responsive & Hamburger Menu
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

        // Logika Modal Pop-up
        const modal = document.getElementById("modalTambah");
        const btnOpen = document.getElementById("btnOpenModal");
        const btnClose = document.getElementById("btnCloseModal");

        const modalEdit = document.getElementById("modalEdit");
        const btnCloseEdit = document.getElementById("btnCloseEditModal");

        function openEditModal(id, tanggal, keterangan, asalPinjam, jumlah) {
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_tanggal").value = tanggal;
            document.getElementById("edit_keterangan").value = keterangan;
            document.getElementById("edit_asal_pinjam").value = asalPinjam;
            document.getElementById("edit_jumlah").value = jumlah;
            modalEdit.style.display = "flex";
        }

        btnOpen.onclick = function () {
            modal.style.display = "flex";
        }
        btnClose.onclick = function () {
            modal.style.display = "none";
        }
        if (btnCloseEdit) {
            btnCloseEdit.onclick = function () {
                modalEdit.style.display = "none";
            }
        }
        window.onclick = function (event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
            if (event.target == modalEdit) {
                modalEdit.style.display = "none";
            }
        }

        // Validasi real-time dan pencegahan tanda minus (-)
        document.querySelectorAll('input[name="jumlah"]').forEach(function(input) {
            input.addEventListener('keydown', function(e) {
                if (e.key === '-' || e.key === 'e' || e.key === 'E') {
                    e.preventDefault();
                }
            });
        });

        document.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const inputJumlah = form.querySelector('input[name="jumlah"]');
                if (inputJumlah) {
                    const val = parseFloat(inputJumlah.value);
                    if (isNaN(val) || val < 1 || inputJumlah.value.includes('-')) {
                        e.preventDefault();
                        alert('Warning: Nominal tidak boleh mengandung tanda minus (-) dan harus bernilai 1 atau lebih!');
                        inputJumlah.focus();
                        return false;
                    }
                }
            });
        });
    </script>
    <script>
        // Fitur Real-time Search Table Pinjam
        const searchInput = document.getElementById('searchInput');
        const btnClearSearch = document.getElementById('btnClearSearch');
        const tableBody = document.querySelector('.table-container tbody');
        const tableFooterTotal = document.querySelector('.table-container tfoot td.pinjam-text');

        function filterTable() {
            if (!searchInput || !tableBody) return;
            const filter = searchInput.value.toLowerCase().trim();
            if (btnClearSearch) {
                btnClearSearch.style.display = filter.length > 0 ? 'block' : 'none';
            }

            const rows = tableBody.querySelectorAll('tr:not(.no-data-search-row)');
            let visibleCount = 0;
            let totalSum = 0;

            rows.forEach(function (row) {
                if (row.cells.length < 5) return;

                const noText = row.cells[0].textContent.toLowerCase();
                const tanggalText = row.cells[1].textContent.toLowerCase();
                const ketText = row.cells[2].textContent.toLowerCase();
                const asalText = row.cells[3].textContent.toLowerCase();
                const jumlahText = row.cells[4].textContent.toLowerCase();

                const editBtn = row.querySelector('.btn-action');
                let rawAmount = 0;
                if (editBtn) {
                    const onclickAttr = editBtn.getAttribute('onclick') || '';
                    const parts = onclickAttr.split(',');
                    if (parts.length >= 5) {
                        const lastPart = parts[parts.length - 1].replace(/[^0-9.]/g, '');
                        rawAmount = parseFloat(lastPart) || 0;
                    }
                }
                if (rawAmount === 0) {
                    const numStr = row.cells[4].textContent.replace(/[^0-9]/g, '');
                    rawAmount = parseFloat(numStr) || 0;
                }

                if (noText.includes(filter) || tanggalText.includes(filter) || ketText.includes(filter) || asalText.includes(filter) || jumlahText.includes(filter)) {
                    row.style.display = '';
                    visibleCount++;
                    totalSum += rawAmount;
                } else {
                    row.style.display = 'none';
                }
            });

            let noDataRow = tableBody.querySelector('.no-data-search-row');
            if (visibleCount === 0 && rows.length > 0) {
                if (!noDataRow) {
                    noDataRow = document.createElement('tr');
                    noDataRow.className = 'no-data-search-row';
                    noDataRow.innerHTML = '<td colspan="6" style="text-align: center; padding: 30px;">Tidak ada data pinjaman yang cocok dengan pencarian.</td>';
                    tableBody.appendChild(noDataRow);
                } else {
                    noDataRow.style.display = '';
                }
            } else if (noDataRow) {
                noDataRow.style.display = 'none';
            }

            if (tableFooterTotal) {
                tableFooterTotal.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(totalSum);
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
</body>

</html>