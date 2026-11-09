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

<?php
$pageTitle = 'Riwayat';
$activePage = 'riwayat';
include 'partials/head.php';
$toastMsg = '';
?>

<body class="mn-app">
    <?php include 'partials/sidebar.php'; ?>

    <main class="mn-main" id="mnMain">
        <div class="mn-wrap">

            <header class="mn-head">
                <div class="mn-head-l">
                    <button type="button" class="mn-icon-btn" data-mn-menu aria-label="Buka atau tutup menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <div>
                        <h1 class="mn-title">Riwayat</h1>
                        <p class="mn-sub"><?= date('d-m-Y', strtotime($tanggalMulai)) ?> s.d <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></p>
                    </div>
                </div>
                <div class="mn-tools">
                    <form method="GET" class="mn-tools">
                        <input type="hidden" name="tanggal_mulai" value="<?= htmlspecialchars($tanggalMulai) ?>">
                        <input type="hidden" name="tanggal_akhir" value="<?= htmlspecialchars($tanggalAkhir) ?>">
                        <div class="mn-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <label for="searchInput" class="mn-sr">Cari riwayat</label>
                            <input type="text" name="keyword" id="searchInput" class="mn-input" placeholder="Cari"
                                value="<?= htmlspecialchars($keyword) ?>" autocomplete="off" data-mn-search="#tabelRiwayat">
                            <button type="button" class="mn-icon-btn mn-search-clear" data-mn-clear hidden aria-label="Hapus pencarian">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                    <form method="GET" class="mn-tools">
                        <?php if (!empty($keyword)): ?>
                            <input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword) ?>">
                        <?php endif; ?>
                        <label for="tanggal_mulai" class="mn-sr">Tanggal mulai</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="mn-input" value="<?= htmlspecialchars($tanggalMulai) ?>" required>
                        <span class="mn-muted">s.d</span>
                        <label for="tanggal_akhir" class="mn-sr">Tanggal akhir</label>
                        <input type="date" id="tanggal_akhir" name="tanggal_akhir" class="mn-input" value="<?= htmlspecialchars($tanggalAkhir) ?>" required>
                        <button type="submit" class="mn-btn mn-btn-ghost">Tampilkan</button>
                    </form>
                    <button type="button" class="mn-btn mn-btn-primary" id="btnExport" data-mn-open="#exportModal">
                        <i class="fa-solid fa-file-export" aria-hidden="true"></i>Ekspor
                    </button>
                </div>
            </header>

            <?php
            $jmlBarisRiwayat = mysqli_num_rows($query);
            ?>
            <section class="mn-strip" aria-label="Ringkasan riwayat periode terpilih">
                <article class="mn-card mn-kpi is-in-card mn-rise">
                    <span class="mn-ic-box is-in" aria-hidden="true"><i class="fa-solid fa-arrow-trend-up"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Uang masuk periode ini</p>
                        <p class="mn-fig mn-fig-md is-in" data-mn-count="<?= (float) $totalMasuk ?>">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></p>
                    </div>
                </article>
                <article class="mn-card mn-kpi is-out-card mn-rise mn-d1">
                    <span class="mn-ic-box is-out" aria-hidden="true"><i class="fa-solid fa-arrow-trend-down"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Uang keluar periode ini</p>
                        <p class="mn-fig mn-fig-md is-out" data-mn-count="<?= (float) $totalKeluar ?>">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></p>
                    </div>
                </article>
                <article class="mn-card mn-kpi is-accent-card mn-rise mn-d2">
                    <span class="mn-ic-box is-accent" aria-hidden="true"><i class="fa-solid fa-wallet"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Sisa uang kumulatif</p>
                        <p class="mn-fig mn-fig-md <?= $sisaUang < 0 ? 'is-out' : '' ?>" data-mn-count="<?= (float) $sisaUang ?>">Rp <?= number_format($sisaUang, 0, ',', '.'); ?></p>
                    </div>
                </article>
            </section>

            <section class="mn-card mn-tablecard mn-rise mn-d3">
                <div class="mn-tablebar">
                    <span class="mn-tablebar-l"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>Buku riwayat transaksi</span>
                    <span class="mn-tag is-admin"><?= $jmlBarisRiwayat ?> catatan</span>
                </div>
                <div class="mn-tablewrap">
                    <table class="mn-table" id="tabelRiwayat">
                        <thead>
                            <tr>
                                <th class="mn-no">No</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th class="mn-num">Uang masuk</th>
                                <th class="mn-num">Uang keluar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($jmlBarisRiwayat > 0) {
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($query)) {
                                    $isInRow = $row['uang_masuk'] > 0;
                                    ?>
                                    <tr data-row data-masuk="<?= (float) $row['uang_masuk'] ?>" data-keluar="<?= (float) $row['uang_keluar'] ?>">
                                        <td class="mn-fig mn-muted"><?= $no++; ?></td>
                                        <td class="mn-fig"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                        <td>
                                            <div class="mn-cell-main">
                                                <span class="mn-row-ic <?= $isInRow ? 'is-in' : 'is-out' ?>" aria-hidden="true">
                                                    <i class="fa-solid <?= $isInRow ? 'fa-arrow-up' : 'fa-arrow-down' ?>"></i>
                                                </span>
                                                <span><?= htmlspecialchars($row['keterangan']); ?></span>
                                            </div>
                                        </td>
                                        <td class="mn-num <?= $row['uang_masuk'] > 0 ? 'is-in' : 'mn-muted'; ?>">
                                            <?= $row['uang_masuk'] > 0 ? "+Rp " . number_format($row['uang_masuk'], 0, ',', '.') : "-"; ?>
                                        </td>
                                        <td class="mn-num <?= $row['uang_keluar'] > 0 ? 'is-out' : 'mn-muted'; ?>">
                                            <?= $row['uang_keluar'] > 0 ? "-Rp " . number_format($row['uang_keluar'], 0, ',', '.') : "-"; ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                ?>
                                <tr>
                                    <td colspan="5" class="mn-empty">
                                        <span class="mn-empty-ic" aria-hidden="true"><i class="fa-solid fa-folder-open"></i></span>
                                        <p class="mn-empty-t">Belum ada transaksi</p>
                                        <p class="mn-empty-s">Ubah rentang tanggal untuk melihat periode lain</p>
                                    </td>
                                </tr>
                            <?php } ?>
                            <tr data-empty-search hidden>
                                <td colspan="5" class="mn-empty">Tidak ada riwayat yang cocok dengan pencarian</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total rentang dipilih</td>
                                <td class="mn-num is-in" data-total="masuk">Rp <?= number_format($totalMasuk ?? 0, 0, ',', '.'); ?></td>
                                <td class="mn-num is-out" data-total="keluar">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td colspan="3">Sisa uang kumulatif sampai <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></td>
                                <td colspan="2" class="mn-num <?= $sisaUang < 0 ? 'is-out' : '' ?>">Rp <?= number_format($sisaUang, 0, ',', '.'); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

        </div>
    </main>

    <div class="mn-modal" id="exportModal" role="dialog" aria-modal="true" aria-labelledby="judulEkspor" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulEkspor">Ekspor riwayat</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <p class="mn-panel-text">Rentang <strong class="mn-fig" id="exportPeriod"><?= date('d-m-Y', strtotime($tanggalMulai)) ?> s.d <?= date('d-m-Y', strtotime($tanggalAkhir)) ?></strong></p>
            <a class="mn-opt" id="btnExportExcel" href="export_excel.php?tanggal_mulai=<?= urlencode($tanggalMulai) ?>&tanggal_akhir=<?= urlencode($tanggalAkhir) ?>">
                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                <div><strong>Excel</strong><span>Unduh spreadsheet .xls lengkap dengan total</span></div>
            </a>
            <a class="mn-opt" id="btnExportPdf" target="_blank" rel="noopener" href="export_pdf.php?tanggal_mulai=<?= urlencode($tanggalMulai) ?>&tanggal_akhir=<?= urlencode($tanggalAkhir) ?>">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                <div><strong>PDF</strong><span>Buka laporan siap cetak atau simpan sebagai PDF</span></div>
            </a>
        </div>
    </div>

    <?php include 'partials/foot.php'; ?>
</body>

</html>
