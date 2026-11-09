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

<?php
$pageTitle = 'Pinjam';
$activePage = 'pinjam';
include 'partials/head.php';

$asalOptions = ['Orang', 'Bank Jago', 'Bank BCA', 'Bank SeaBank', 'Bank BRI', 'DANA', 'GoPay'];

$toastMsg = '';
$toastType = 'ok';
$flash = $_GET['status'] ?? '';
if ($flash === 'success') {
    $toastMsg = 'Pinjaman berhasil ditambahkan';
} elseif ($flash === 'updated') {
    $toastMsg = 'Pinjaman berhasil diperbarui';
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
                        <h1 class="mn-title">Pinjaman</h1>
                        <p class="mn-sub"><?= htmlspecialchars(mn_bulan_label($periode)) ?></p>
                    </div>
                </div>
                <div class="mn-tools">
                    <form method="GET" class="mn-tools">
                        <div class="mn-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <label for="searchInput" class="mn-sr">Cari pinjaman</label>
                            <input type="text" name="keyword" id="searchInput" class="mn-input" placeholder="Cari"
                                value="<?= htmlspecialchars($keyword) ?>" autocomplete="off" data-mn-search="#tabelPinjam">
                            <button type="button" class="mn-icon-btn mn-search-clear" data-mn-clear hidden aria-label="Hapus pencarian">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <label for="periode" class="mn-sr">Periode</label>
                        <input type="month" id="periode" name="periode" class="mn-input"
                            value="<?= htmlspecialchars($periode) ?>" onchange="this.form.submit()">
                    </form>
                    <button type="button" class="mn-btn mn-btn-primary" data-mn-open="#modalTambah">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>Tambah pinjaman
                    </button>
                </div>
            </header>

            <section class="mn-card mn-tablecard mn-rise mn-d1">
                <div class="mn-tablewrap">
                    <table class="mn-table" id="tabelPinjam">
                        <thead>
                            <tr>
                                <th class="mn-no">No</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Asal pinjam</th>
                                <th class="mn-num">Jumlah</th>
                                <th class="mn-act"><span class="mn-sr">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($query) > 0) {
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($query)) {
                                    $values = [
                                        'id_pinjam' => $row['id'],
                                        'tanggal' => $row['tanggal'],
                                        'keterangan' => $row['keterangan'],
                                        'asal_pinjam' => $row['asal_pinjam'],
                                        'jumlah' => $row['jumlah'],
                                    ];
                                    ?>
                                    <tr data-row data-amount="<?= (float) $row['jumlah'] ?>">
                                        <td class="mn-fig mn-muted"><?= $no++; ?></td>
                                        <td class="mn-fig"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                                        <td><?= htmlspecialchars($row['keterangan']); ?></td>
                                        <td><span class="mn-tag"><?= htmlspecialchars($row['asal_pinjam']); ?></span></td>
                                        <td class="mn-num is-loan">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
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
                                    <td colspan="6" class="mn-empty">
                                        <p class="mn-empty-t">Belum ada pinjaman</p>
                                        <p class="mn-empty-s">Catat pinjaman pertama untuk bulan ini</p>
                                    </td>
                                </tr>
                            <?php } ?>
                            <tr data-empty-search hidden>
                                <td colspan="6" class="mn-empty">Tidak ada pinjaman yang cocok dengan pencarian</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">Total pinjaman</td>
                                <td class="mn-num is-loan" data-total="amount">Rp <?= number_format($totalPinjam, 0, ',', '.'); ?></td>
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
                <h2 id="judulTambah">Tambah pinjaman</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="">
                <div class="mn-field">
                    <label for="tambah_tanggal">Tanggal</label>
                    <input type="date" id="tambah_tanggal" name="tanggal" class="mn-input" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="mn-field">
                    <label for="tambah_keterangan">Keterangan atau keperluan</label>
                    <input type="text" id="tambah_keterangan" name="keterangan" class="mn-input" required placeholder="Contoh: Beli bahan baku" autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="tambah_asal">Asal pinjam</label>
                    <select id="tambah_asal" name="asal_pinjam" class="mn-select" required>
                        <option value="" disabled selected>Pilih asal pinjam</option>
                        <?php foreach ($asalOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mn-field">
                    <label for="tambah_jumlah">Jumlah pinjam (Rp)</label>
                    <input type="number" id="tambah_jumlah" name="jumlah" class="mn-input" required min="1" placeholder="500000">
                </div>
                <button type="submit" name="simpan_pinjam" class="mn-btn mn-btn-primary mn-btn-block">Simpan</button>
            </form>
        </div>
    </div>

    <div class="mn-modal" id="modalEdit" role="dialog" aria-modal="true" aria-labelledby="judulEdit" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulEdit">Edit pinjaman</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id_pinjam">
                <div class="mn-field">
                    <label for="edit_tanggal">Tanggal</label>
                    <input type="date" id="edit_tanggal" name="tanggal" class="mn-input" required>
                </div>
                <div class="mn-field">
                    <label for="edit_keterangan">Keterangan atau keperluan</label>
                    <input type="text" id="edit_keterangan" name="keterangan" class="mn-input" required autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="edit_asal">Asal pinjam</label>
                    <select id="edit_asal" name="asal_pinjam" class="mn-select" required>
                        <?php foreach ($asalOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mn-field">
                    <label for="edit_jumlah">Jumlah pinjam (Rp)</label>
                    <input type="number" id="edit_jumlah" name="jumlah" class="mn-input" required min="1">
                </div>
                <button type="submit" name="edit_pinjam" class="mn-btn mn-btn-primary mn-btn-block">Simpan perubahan</button>
            </form>
        </div>
    </div>

    <?php include 'partials/foot.php'; ?>
</body>

</html>
