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
    <title>Laporan Riwayat Keuangan - MoneyNote</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="assets/css/print.css">
</head>

<body class="mn-print" data-mn-autoprint>
    <div class="mn-print-bar">
        <a class="mn-print-btn" href="riwayat.php?tanggal_mulai=<?= urlencode($tanggalMulai) ?>&tanggal_akhir=<?= urlencode($tanggalAkhir) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke riwayat
        </a>
        <button type="button" class="mn-print-btn is-primary" data-mn-print>
            <i class="fa-solid fa-print" aria-hidden="true"></i>Cetak atau simpan PDF
        </button>
    </div>

    <main class="mn-print-doc">
        <header class="mn-print-head">
            <div class="mn-print-brand">
                <img src="new_logo_fix.png" alt="">
                <span>MoneyNote</span>
            </div>
            <div class="mn-print-info">
                <h2>Laporan riwayat keuangan</h2>
                <p>Dicetak pada <?= date('d/m/Y H:i') ?></p>
            </div>
        </header>

        <div class="mn-print-meta">
            <div><span>Pengguna</span> <strong><?= htmlspecialchars($username) ?></strong></div>
            <div><span>Periode</span> <strong class="mono"><?= date('d-m-Y', strtotime($tanggalMulai)) ?> s.d <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></strong></div>
        </div>

        <table class="mn-print-table">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-date">Tanggal</th>
                    <th>Keterangan</th>
                    <th class="r col-amt">Uang masuk</th>
                    <th class="r col-amt">Uang keluar</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (mysqli_num_rows($query) > 0) {
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($query)) {
                        ?>
                        <tr>
                            <td class="mono dim"><?= $no++; ?></td>
                            <td class="mono"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                            <td><?= htmlspecialchars($row['keterangan']); ?></td>
                            <td class="r mono <?= $row['uang_masuk'] > 0 ? 'in' : 'dim'; ?>">
                                <?= $row['uang_masuk'] > 0 ? "Rp " . number_format($row['uang_masuk'], 0, ',', '.') : "-"; ?>
                            </td>
                            <td class="r mono <?= $row['uang_keluar'] > 0 ? 'out' : 'dim'; ?>">
                                <?= $row['uang_keluar'] > 0 ? "Rp " . number_format($row['uang_keluar'], 0, ',', '.') : "-"; ?>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="5" class="mn-print-empty">Tidak ada transaksi pada rentang tanggal tersebut</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <section class="mn-print-summary" aria-label="Ringkasan">
            <div class="mn-print-card">
                <p>Total masuk</p>
                <h3 class="mono in">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></h3>
            </div>
            <div class="mn-print-card">
                <p>Total keluar</p>
                <h3 class="mono out">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></h3>
            </div>
            <div class="mn-print-card">
                <p>Sisa uang kumulatif</p>
                <h3 class="mono <?= $sisaUang < 0 ? 'out' : '' ?>">Rp <?= number_format($sisaUang, 0, ',', '.'); ?></h3>
            </div>
        </section>
    </main>

    <?php include 'partials/foot.php'; ?>
</body>

</html>