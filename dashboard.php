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

<?php
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
include 'partials/head.php';
$labelBulan = $teksBulanIni . ' ' . $tahun;
$labelBulanMinggu = $teksBulanMinggu . ' ' . $tahunMinggu;
$totalArus = max(1, (float) $totalMasuk + (float) $totalKeluar + (float) $totalPinjam);
$pctMasuk = (int) round(((float) $totalMasuk / $totalArus) * 100);
$pctKeluar = (int) round(((float) $totalKeluar / $totalArus) * 100);
$pctPinjam = (int) round(((float) $totalPinjam / $totalArus) * 100);
$rasioMasukKeluar = ((float) $totalMasuk + (float) $totalKeluar) > 0
    ? (int) round(((float) $totalMasuk / ((float) $totalMasuk + (float) $totalKeluar)) * 100)
    : 50;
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
                        <h1 class="mn-title">Dashboard</h1>
                        <p class="mn-sub">Ringkasan arus kas bulan <?= htmlspecialchars($labelBulan) ?></p>
                    </div>
                </div>
                <form method="GET" class="mn-tools">
                    <label for="periode" class="mn-label">Periode</label>
                    <input type="month" id="periode" name="periode" class="mn-input"
                        value="<?= htmlspecialchars($periode) ?>" onchange="this.form.submit()">
                </form>
            </header>

            <section class="mn-grid mn-grid-stats" aria-label="Ringkasan bulan terpilih">
                <article class="mn-card mn-pad mn-balance mn-rise">
                    <svg class="mn-ornament-svg" viewBox="0 0 160 160" fill="none" aria-hidden="true">
                        <circle cx="120" cy="40" r="44" stroke="currentColor" stroke-width="1.5" />
                        <circle cx="120" cy="40" r="70" stroke="currentColor" stroke-width="1.5" stroke-dasharray="4 6" />
                        <circle cx="120" cy="40" r="98" stroke="currentColor" stroke-width="1.5" />
                    </svg>
                    <div class="mn-stat-top">
                        <p class="mn-stat-label"><span class="mn-dot is-ok"></span>Saldo terakhir</p>
                        <span class="mn-tag <?= $saldoTerakhir < 0 ? 'is-out' : 'is-admin' ?>">
                            <?= $saldoTerakhir < 0 ? 'Defisit' : 'Kas aktif' ?>
                        </span>
                    </div>
                    <p class="mn-fig mn-fig-xl <?= $saldoTerakhir < 0 ? 'is-out' : '' ?>"
                        data-mn-count="<?= (float) $saldoTerakhir ?>">Rp <?= number_format($saldoTerakhir, 0, ',', '.'); ?></p>
                    <progress class="mn-progress" value="<?= $rasioMasukKeluar ?>" max="100" aria-label="Proporsi pemasukan terhadap pengeluaran"></progress>
                    <div class="mn-stat-foot">
                        <span class="mn-cap">Kumulatif s.d <?= htmlspecialchars($labelBulan) ?></span>
                        <span class="mn-fig mn-cap"><?= $rasioMasukKeluar ?>% arus masuk</span>
                    </div>
                </article>

                <article class="mn-card mn-pad mn-stat is-in-card mn-rise mn-d1">
                    <div class="mn-stat-top">
                        <p class="mn-stat-label"><span class="mn-dot is-in"></span>Pemasukan</p>
                        <span class="mn-ic-box is-in" aria-hidden="true"><i class="fa-solid fa-arrow-trend-up"></i></span>
                    </div>
                    <p class="mn-fig mn-fig-lg is-in" data-mn-count="<?= (float) $totalMasuk ?>">Rp <?= number_format($totalMasuk, 0, ',', '.'); ?></p>
                    <progress class="mn-progress is-in" value="<?= $pctMasuk ?>" max="100" aria-hidden="true"></progress>
                    <div class="mn-stat-foot">
                        <span class="mn-cap"><?= htmlspecialchars($labelBulan) ?></span>
                        <span class="mn-fig mn-cap"><?= $pctMasuk ?>%</span>
                    </div>
                </article>

                <article class="mn-card mn-pad mn-stat is-out-card mn-rise mn-d2">
                    <div class="mn-stat-top">
                        <p class="mn-stat-label"><span class="mn-dot is-out"></span>Pengeluaran</p>
                        <span class="mn-ic-box is-out" aria-hidden="true"><i class="fa-solid fa-arrow-trend-down"></i></span>
                    </div>
                    <p class="mn-fig mn-fig-lg is-out" data-mn-count="<?= (float) $totalKeluar ?>">Rp <?= number_format($totalKeluar, 0, ',', '.'); ?></p>
                    <progress class="mn-progress is-out" value="<?= $pctKeluar ?>" max="100" aria-hidden="true"></progress>
                    <div class="mn-stat-foot">
                        <span class="mn-cap"><?= htmlspecialchars($labelBulan) ?></span>
                        <span class="mn-fig mn-cap"><?= $pctKeluar ?>%</span>
                    </div>
                </article>

                <article class="mn-card mn-pad mn-stat is-loan-card mn-rise mn-d3">
                    <div class="mn-stat-top">
                        <p class="mn-stat-label"><span class="mn-dot is-loan"></span>Pinjaman</p>
                        <span class="mn-ic-box is-loan" aria-hidden="true"><i class="fa-solid fa-hand-holding-dollar"></i></span>
                    </div>
                    <p class="mn-fig mn-fig-lg is-loan" data-mn-count="<?= (float) $totalPinjam ?>">Rp <?= number_format($totalPinjam, 0, ',', '.'); ?></p>
                    <progress class="mn-progress is-loan" value="<?= $pctPinjam ?>" max="100" aria-hidden="true"></progress>
                    <div class="mn-stat-foot">
                        <span class="mn-cap"><?= htmlspecialchars($labelBulan) ?></span>
                        <span class="mn-fig mn-cap"><?= $pctPinjam ?>%</span>
                    </div>
                </article>
            </section>

            <?php
            $legend = '<ul class="mn-legend"><li><span class="mn-dot is-in"></span>Pemasukan</li><li><span class="mn-dot is-out"></span>Pengeluaran</li><li><span class="mn-dot is-loan"></span>Pinjaman</li></ul>';
            ?>

            <section class="mn-grid mn-grid-main">
                <article class="mn-card mn-pad mn-rise mn-d4">
                    <div class="mn-card-head">
                        <div class="mn-card-title">
                            <span class="mn-row-ic is-accent" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span>
                            <h2 class="mn-h2">Tren tahun <?= htmlspecialchars($tahun) ?></h2>
                        </div>
                        <?= $legend ?>
                    </div>
                    <div class="mn-chart is-loading" data-mn-chart>
                        <canvas id="keuanganChart" role="img" aria-label="Grafik garis pemasukan, pengeluaran, dan pinjaman per bulan"></canvas>
                        <p class="mn-chart-msg">Grafik tidak dapat dimuat</p>
                    </div>
                </article>

                <article class="mn-card mn-pad mn-rise mn-d5">
                    <div class="mn-card-head">
                        <div class="mn-card-title">
                            <span class="mn-row-ic" aria-hidden="true"><i class="fa-solid fa-chart-simple"></i></span>
                            <h2 class="mn-h2">Per minggu</h2>
                        </div>
                        <form method="GET" class="mn-tools">
                            <input type="hidden" name="periode" value="<?= htmlspecialchars($periode) ?>">
                            <label for="periode_minggu" class="mn-sr">Pilih bulan</label>
                            <input type="month" id="periode_minggu" name="periode_minggu" class="mn-input"
                                value="<?= htmlspecialchars($periodeMinggu) ?>" onchange="this.form.submit()">
                        </form>
                    </div>
                    <div class="mn-chart is-loading" data-mn-chart>
                        <canvas id="weeklyChart" role="img" aria-label="Grafik batang per minggu, <?= htmlspecialchars($labelBulanMinggu) ?>"></canvas>
                        <p class="mn-chart-msg">Grafik tidak dapat dimuat</p>
                    </div>
                </article>
            </section>

            <section class="mn-card mn-pad mn-rise mn-d6">
                <div class="mn-card-head">
                    <div class="mn-card-title">
                        <span class="mn-row-ic" aria-hidden="true"><i class="fa-solid fa-calendar-day"></i></span>
                        <h2 class="mn-h2">Per hari, <?= htmlspecialchars($labelBulanMinggu) ?></h2>
                    </div>
                    <?= $legend ?>
                </div>
                <div class="mn-chart mn-chart-day is-loading" data-mn-chart>
                    <canvas id="dailyChart" role="img" aria-label="Grafik garis harian, <?= htmlspecialchars($labelBulanMinggu) ?>"></canvas>
                    <p class="mn-chart-msg">Grafik tidak dapat dimuat</p>
                </div>
            </section>

        </div>
    </main>

    <script id="mnChartData" type="application/json">{"tahunan":{"masuk":<?= $jsonMasuk ?>,"keluar":<?= $jsonKeluar ?>,"pinjam":<?= $jsonPinjam ?>},"mingguan":{"masuk":<?= $jsonMingguMasuk ?>,"keluar":<?= $jsonMingguKeluar ?>,"pinjam":<?= $jsonMingguPinjam ?>},"harian":{"labels":<?= $jsonHarianLabels ?>,"masuk":<?= $jsonHarianMasuk ?>,"keluar":<?= $jsonHarianKeluar ?>,"pinjam":<?= $jsonHarianPinjam ?>}}</script>
    <?php include 'partials/foot.php'; ?>
    <script src="assets/js/dashboard.js"></script>
</body>

</html>