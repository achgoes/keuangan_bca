<?php
require_once 'session_helper.php';
include "koneksi.php";

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Ambil periode tanggal dari input
$tanggalMulai = isset($_GET['tanggal_mulai']) && !empty($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : date("Y-m-01");
$tanggalAkhir = isset($_GET['tanggal_akhir']) && !empty($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date("Y-m-t");

// Query data transaksi
$query = mysqli_query($conn, "
    SELECT * FROM keuangan
    WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggalMulai' AND '$tanggalAkhir'
    ORDER BY tanggal ASC
");

// Total pemasukan
$totalMasuk = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(uang_masuk) AS total
    FROM keuangan
    WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggalMulai' AND '$tanggalAkhir'
"))['total'] ?? 0;

// Total pengeluaran
$totalKeluar = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(uang_keluar) AS total
    FROM keuangan
    WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggalMulai' AND '$tanggalAkhir'
"))['total'] ?? 0;

// Sisa Uang Kumulatif
$sisaUang = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS akumulasi_sisa
    FROM keuangan
    WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhir'
"))['akumulasi_sisa'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export PDF - Laporan Riwayat Keuangan</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Open Sans', sans-serif;
        }

        body {
            background-color: #f9fafb;
            color: #1f2937;
            padding: 30px;
        }

        .pdf-container {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
        }

        .pdf-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #3b82f6;
            margin-bottom: 25px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand img {
            width: 38px;
            height: 38px;
        }

        .brand h1 {
            font-size: 24px;
            color: #111827;
            font-weight: 700;
        }

        .doc-info {
            text-align: right;
        }

        .doc-info h2 {
            font-size: 16px;
            color: #3b82f6;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .doc-info p {
            font-size: 13px;
            color: #6b7280;
            margin-top: 3px;
        }

        .meta-section {
            display: flex;
            justify-content: space-between;
            background-color: #f3f4f6;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .meta-item span {
            color: #6b7280;
        }

        .meta-item strong {
            color: #111827;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        th {
            background-color: #1f2937;
            color: #ffffff;
            font-weight: 600;
            text-align: left;
            padding: 12px 15px;
            font-size: 13px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
            color: #374151;
        }

        tr:nth-child(even) td {
            background-color: #f9fafb;
        }

        .masuk {
            color: #10b981;
            font-weight: 600;
        }

        .keluar {
            color: #ef4444;
            font-weight: 600;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .summary-card {
            border: 1px solid #e5e7eb;
            padding: 15px;
            border-radius: 8px;
            background: #ffffff;
        }

        .summary-card.masuk-card { border-left: 4px solid #10b981; }
        .summary-card.keluar-card { border-left: 4px solid #ef4444; }
        .summary-card.sisa-card { border-left: 4px solid #3b82f6; }

        .summary-card p {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
        }

        .summary-card h3 {
            font-size: 18px;
            margin-top: 5px;
            color: #111827;
        }

        .no-print-bar {
            max-width: 900px;
            margin: 0 auto 20px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background-color: #3b82f6;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-action:hover {
            background-color: #2563eb;
        }

        .btn-back {
            background-color: #6b7280;
        }
        .btn-back:hover {
            background-color: #4b5563;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .pdf-container {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar">
        <a href="riwayat.php?tanggal_mulai=<?= $tanggalMulai ?>&tanggal_akhir=<?= $tanggalAkhir ?>" class="btn-action btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Riwayat
        </a>
        <button onclick="window.print()" class="btn-action">
            <i class="fas fa-print"></i> Cetak / Simpan PDF
        </button>
    </div>

    <div class="pdf-container">
        <div class="pdf-header">
            <div class="brand">
                <img src="new_logo_fix.png" alt="Logo">
                <h1>MoneyNote</h1>
            </div>
            <div class="doc-info">
                <h2>Laporan Riwayat Keuangan</h2>
                <p>Dicetak pada: <?= date('d/m/Y H:i') ?></p>
            </div>
        </div>

        <div class="meta-section">
            <div class="meta-item">
                <span>Pengguna:</span> <strong><?= htmlspecialchars($username) ?></strong>
            </div>
            <div class="meta-item">
                <span>Periode:</span> <strong><?= date('d-m-Y', strtotime($tanggalMulai)) ?> s.d <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></strong>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 8%;">No.</th>
                    <th style="width: 17%;">Tanggal</th>
                    <th>Keterangan</th>
                    <th style="width: 22%;">Uang Masuk</th>
                    <th style="width: 22%;">Uang Keluar</th>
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
                        <td colspan="5" style="text-align: center; padding: 25px; color: #6b7280;">
                            Tidak ada transaksi pada rentang tanggal tersebut.
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>

        <div class="summary-grid">
            <div class="summary-card masuk-card">
                <p>Total Masuk</p>
                <h3 style="color: #10b981;">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></h3>
            </div>
            <div class="summary-card keluar-card">
                <p>Total Keluar</p>
                <h3 style="color: #ef4444;">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></h3>
            </div>
            <div class="summary-card sisa-card">
                <p>Total Sisa Uang (Kumulatif)</p>
                <h3 style="color: <?= $sisaUang < 0 ? '#ef4444' : '#3b82f6' ?>;">
                    Rp <?= number_format($sisaUang, 0, ',', '.'); ?>
                </h3>
            </div>
        </div>
    </div>

    <script>
        // Cetak otomatis saat halaman dimuat
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
