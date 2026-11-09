<?php

require_once 'session_helper.php';
include "koneksi.php";

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id']; // Ambil ID user dari session

// Ambil periode dari input type="month" (format YYYY-MM)
$periode = isset($_GET['periode']) ? $_GET['periode'] : date("Y-m");
$tahun = substr($periode, 0, 4);
$bulan = substr($periode, 5, 2);
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$keyword_sql = mysqli_real_escape_string($conn, $keyword);

// ==========================================
// LOGIKA TAMBAH DATA UANG KELUAR
// ==========================================
if (isset($_POST['simpan_keluar'])) {
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $jumlah_raw = $_POST['jumlah'] ?? '';
    $jumlah = floatval($jumlah_raw);

    if ($jumlah < 1 || strpos(strval($jumlah_raw), '-') !== false) {
        header("Location: uang_keluar.php?periode=$periode&status=invalid_value");
        exit;
    }

    // Insert ke tabel keuangan dengan menyertakan user_id
    $insert = mysqli_query($conn, "INSERT INTO keuangan (user_id, tanggal, keterangan, uang_masuk, uang_keluar) VALUES ('$user_id', '$tanggal', '$keterangan', 0, '$jumlah')");

    if ($insert) {
        header("Location: uang_keluar.php?periode=$periode&status=success");
        exit;
    } else {
        header("Location: uang_keluar.php?periode=$periode");
        exit;
    }
}
// ==========================================
// LOGIKA EDIT DATA UANG KELUAR
// ==========================================
if (isset($_POST['edit_keluar'])) {
    $id = intval($_POST['id_keuangan']);
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $jumlah_raw = $_POST['jumlah'] ?? '';
    $jumlah = floatval($jumlah_raw);

    if ($jumlah < 1 || strpos(strval($jumlah_raw), '-') !== false) {
        header("Location: uang_keluar.php?periode=$periode&status=invalid_value");
        exit;
    }

    $update = mysqli_query($conn, "UPDATE keuangan SET tanggal='$tanggal', keterangan='$keterangan', uang_keluar='$jumlah' WHERE id='$id' AND user_id='$user_id'");

    if ($update) {
        header("Location: uang_keluar.php?periode=$periode&status=updated");
        exit;
    } else {
        header("Location: uang_keluar.php?periode=$periode");
        exit;
    }
}
// ==========================================

// Query data - Hanya milik user ini
$where_keluar = "WHERE user_id = '$user_id' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun' AND uang_keluar > 0";
if ($keyword !== '') {
    $where_keluar .= " AND (keterangan LIKE '%$keyword_sql%' OR tanggal LIKE '%$keyword_sql%' OR uang_keluar LIKE '%$keyword_sql%')";
}

$query = mysqli_query($conn, "
SELECT * FROM keuangan
$where_keluar
ORDER BY tanggal ASC
");

// Total pengeluaran saja
$totalKeluar = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT SUM(uang_keluar) AS total
FROM keuangan
$where_keluar
"))['total'] ?? 0;

?>

<?php
$pageTitle = 'Uang Keluar';
$activePage = 'keluar';
include 'partials/head.php';

$toastMsg = '';
$toastType = 'ok';
$flash = $_GET['status'] ?? '';
if ($flash === 'success') {
    $toastMsg = 'Pengeluaran berhasil ditambahkan';
} elseif ($flash === 'updated') {
    $toastMsg = 'Pengeluaran berhasil diperbarui';
} elseif ($flash === 'invalid_value') {
    $toastMsg = 'Nominal harus 1 atau lebih dan tidak boleh negatif';
    $toastType = 'err';
}
?>

<body class="mn-app">
    <?php include 'partials/toast.php'; ?>
    <?php include 'partials/sidebar.php'; ?>

    <main class="mn-main" id="mnMain">
        <div class="mn-wrap">

            <header class="mn-head">
                <div class="mn-head-l">
                    <button type="button" class="mn-icon-btn" data-mn-menu aria-label="Buka atau tutup menu">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <div>
                        <h1 class="mn-title">Uang keluar</h1>
                        <p class="mn-sub"><?= htmlspecialchars(mn_bulan_label($periode)) ?></p>
                    </div>
                </div>
                <div class="mn-tools">
                    <form method="GET" class="mn-tools">
                        <div class="mn-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <label for="searchInput" class="mn-sr">Cari transaksi</label>
                            <input type="text" name="keyword" id="searchInput" class="mn-input" placeholder="Cari"
                                value="<?= htmlspecialchars($keyword) ?>" autocomplete="off" data-mn-search="#tabelKeluar">
                            <button type="button" class="mn-icon-btn mn-search-clear" data-mn-clear hidden aria-label="Hapus pencarian">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <label for="periode" class="mn-sr">Periode</label>
                        <input type="month" id="periode" name="periode" class="mn-input"
                            value="<?= htmlspecialchars($periode) ?>" onchange="this.form.submit()">
                    </form>
                    <button type="button" class="mn-btn mn-btn-primary" data-mn-open="#modalTambah">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>Tambah pengeluaran
                    </button>
                </div>
            </header>

            <?php
            $jmlBarisKeluar = mysqli_num_rows($query);
            $rataKeluar = $jmlBarisKeluar > 0 ? round(((float) $totalKeluar) / $jmlBarisKeluar) : 0;
            ?>
            <section class="mn-strip" aria-label="Ringkasan pengeluaran">
                <article class="mn-card mn-kpi is-out-card mn-rise">
                    <span class="mn-ic-box is-out" aria-hidden="true"><i class="fa-solid fa-arrow-trend-down"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Total pengeluaran</p>
                        <p class="mn-fig mn-fig-md is-out" data-mn-count="<?= (float) $totalKeluar ?>">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></p>
                    </div>
                </article>
                <article class="mn-card mn-kpi is-accent-card mn-rise mn-d1">
                    <span class="mn-ic-box is-accent" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Jumlah catatan</p>
                        <p class="mn-fig mn-fig-md"><?= $jmlBarisKeluar ?> transaksi</p>
                    </div>
                </article>
                <article class="mn-card mn-kpi mn-rise mn-d2">
                    <span class="mn-ic-box" aria-hidden="true"><i class="fa-solid fa-scale-balanced"></i></span>
                    <div class="mn-kpi-body">
                        <p class="mn-stat-label">Rata-rata per transaksi</p>
                        <p class="mn-fig mn-fig-md">Rp <?= number_format($rataKeluar, 0, ',', '.'); ?></p>
                    </div>
                </article>
            </section>

            <section class="mn-card mn-tablecard mn-rise mn-d3">
                <div class="mn-tablebar">
                    <span class="mn-tablebar-l"><i class="fa-solid fa-list-check" aria-hidden="true"></i>Daftar uang keluar</span>
                    <span class="mn-tag is-out"><?= $jmlBarisKeluar ?> catatan</span>
                </div>
                <div class="mn-tablewrap">
                    <table class="mn-table" id="tabelKeluar">
                        <thead>
                            <tr>
                                <th class="mn-no">No</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th class="mn-num">Jumlah</th>
                                <th class="mn-act"><span class="mn-sr">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($jmlBarisKeluar > 0) {
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($query)) {
                                    $values = [
                                        'id_keuangan' => $row['id'],
                                        'tanggal' => $row['tanggal'],
                                        'keterangan' => $row['keterangan'],
                                        'jumlah' => $row['uang_keluar'],
                                    ];
                                    ?>
                                    <tr data-row data-amount="<?= (float) $row['uang_keluar'] ?>">
                                        <td class="mn-fig mn-muted"><?= $no++; ?></td>
                                        <td class="mn-fig"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                        <td>
                                            <div class="mn-cell-main">
                                                <span class="mn-row-ic is-out" aria-hidden="true"><i class="fa-solid fa-arrow-down"></i></span>
                                                <span><?= htmlspecialchars($row['keterangan']); ?></span>
                                            </div>
                                        </td>
                                        <td class="mn-num is-out">-Rp <?= number_format($row['uang_keluar'], 0, ',', '.'); ?></td>
                                        <td class="mn-act">
                                            <button type="button" class="mn-btn mn-btn-ghost mn-btn-sm" data-mn-open="#modalEdit"
                                                data-values="<?= htmlspecialchars(json_encode($values), ENT_QUOTES) ?>">
                                                <i class="fa-solid fa-pen" aria-hidden="true"></i>Edit
                                            </button>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                ?>
                                <tr>
                                    <td colspan="5" class="mn-empty">
                                        <span class="mn-empty-ic" aria-hidden="true"><i class="fa-solid fa-folder-open"></i></span>
                                        <p class="mn-empty-t">Belum ada pengeluaran</p>
                                        <p class="mn-empty-s">Tambahkan transaksi pertama untuk bulan ini</p>
                                    </td>
                                </tr>
                            <?php } ?>
                            <tr data-empty-search hidden>
                                <td colspan="5" class="mn-empty">Tidak ada transaksi yang cocok dengan pencarian</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total pengeluaran</td>
                                <td class="mn-num is-out" data-total="amount">Rp <?= number_format($totalKeluar ?? 0, 0, ',', '.'); ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

        </div>
    </main>

    <div class="mn-modal" id="modalTambah" role="dialog" aria-modal="true" aria-labelledby="judulTambah" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulTambah">Tambah pengeluaran</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="">
                <div class="mn-field">
                    <label for="tambah_tanggal">Tanggal</label>
                    <input type="date" id="tambah_tanggal" name="tanggal" class="mn-input" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mn-field">
                    <label for="tambah_keterangan">Keterangan atau keperluan</label>
                    <input type="text" id="tambah_keterangan" name="keterangan" class="mn-input" required placeholder="Contoh: Beli bensin" autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="tambah_jumlah">Jumlah (Rp)</label>
                    <input type="number" id="tambah_jumlah" name="jumlah" class="mn-input" required min="1" placeholder="50000">
                </div>
                <button type="submit" name="simpan_keluar" class="mn-btn mn-btn-primary mn-btn-block">Simpan</button>
            </form>
        </div>
    </div>

    <div class="mn-modal" id="modalEdit" role="dialog" aria-modal="true" aria-labelledby="judulEdit" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulEdit">Edit pengeluaran</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id_keuangan">
                <div class="mn-field">
                    <label for="edit_tanggal">Tanggal</label>
                    <input type="date" id="edit_tanggal" name="tanggal" class="mn-input" required>
                </div>
                <div class="mn-field">
                    <label for="edit_keterangan">Keterangan atau keperluan</label>
                    <input type="text" id="edit_keterangan" name="keterangan" class="mn-input" required autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="edit_jumlah">Jumlah (Rp)</label>
                    <input type="number" id="edit_jumlah" name="jumlah" class="mn-input" required min="1">
                </div>
                <button type="submit" name="edit_keluar" class="mn-btn mn-btn-primary mn-btn-block">Simpan perubahan</button>
            </form>
        </div>
    </div>

    <?php include 'partials/foot.php'; ?>
</body>

</html>
