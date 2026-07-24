<?php
require_once 'session_helper.php';
include "koneksi.php";

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Ambil periode tanggal dari input (Default: tanggal 1 s.d akhir bulan ini)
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

// Sisa Uang Kumulatif hingga batas tanggal_akhir
$querySisa = mysqli_query($conn, "
    SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS akumulasi_sisa
    FROM keuangan
    WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhir'
");
$sisaUang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS akumulasi_sisa FROM keuangan WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhir'"))['akumulasi_sisa'] ?? 0;

$filename = "Laporan_Keuangan_" . date('d-m-Y', strtotime($tanggalMulai)) . "_sd_" . date('d-m-Y', strtotime($tanggalAkhir)) . ".xls";

// Header HTTP untuk download file Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Output UTF-8 BOM untuk kompatibilitas Excel
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .title { font-size: 16pt; font-weight: bold; text-align: center; margin-bottom: 5px; }
        .subtitle { font-size: 11pt; text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #1f2937; color: #ffffff; font-weight: bold; border: 1px solid #374151; padding: 8px; text-align: center; }
        td { border: 1px solid #d1d5db; padding: 8px; vertical-align: middle; }
        .number { text-align: right; }
        .text-center { text-align: center; }
        .masuk { color: #059669; font-weight: bold; }
        .keluar { color: #dc2626; font-weight: bold; }
        .footer-row { background-color: #f3f4f6; font-weight: bold; }
    </style>
</head>
<body>

    <div class="title">LAPORAN RIWAYAT KEUANGAN MONEYNOTE</div>
    <div class="subtitle">
        Pengguna: <?= htmlspecialchars($username) ?> | Periode: <?= date('d/m/Y', strtotime($tanggalMulai)) ?> s.d <?= date('d/m/Y', strtotime($tanggalAkhir)) ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50px;">No.</th>
                <th style="width: 120px;">Tanggal</th>
                <th style="width: 300px;">Keterangan</th>
                <th style="width: 150px;">Uang Masuk</th>
                <th style="width: 150px;">Uang Keluar</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if (mysqli_num_rows($query) > 0) {
                $no = 1;
                while ($row = mysqli_fetch_assoc($query)) {
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                        <td><?= htmlspecialchars($row['keterangan']); ?></td>
                        <td class="number <?= $row['uang_masuk'] > 0 ? 'masuk' : ''; ?>">
                            <?= $row['uang_masuk'] > 0 ? "Rp " . number_format($row['uang_masuk'], 0, ',', '.') : "-"; ?>
                        </td>
                        <td class="number <?= $row['uang_keluar'] > 0 ? 'keluar' : ''; ?>">
                            <?= $row['uang_keluar'] > 0 ? "Rp " . number_format($row['uang_keluar'], 0, ',', '.') : "-"; ?>
                        </td>
                    </tr>
                    <?php
                }
            } else {
                ?>
                <tr>
                    <td colspan="5" class="text-center" style="padding: 20px;">Belum ada data pada rentang tanggal tersebut.</td>
                </tr>
                <?php
            }
            ?>
        </tbody>
        <tfoot>
            <tr class="footer-row">
                <td colspan="3" style="text-align: right; padding-right: 15px;">Total Rentang Dipilih:</td>
                <td class="number masuk">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></td>
                <td class="number keluar">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></td>
            </tr>
            <tr class="footer-row">
                <td colspan="3" style="text-align: right; padding-right: 15px;">Total Sisa Uang (Kumulatif):</td>
                <td colspan="2" class="number" style="color: <?= $sisaUang < 0 ? '#dc2626' : '#2563eb' ?>;">
                    Rp <?= number_format($sisaUang, 0, ',', '.'); ?>
                </td>
            </tr>
        </tfoot>
    </table>

</body>
</html>
