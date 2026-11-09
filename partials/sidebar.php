<?php
// Sidebar bersama. Variabel: $activePage (dashboard|masuk|keluar|pinjam|riwayat|users).
$activePage = $activePage ?? '';
$navUser = $_SESSION['username'] ?? 'User';
$navRole = ucfirst($_SESSION['role'] ?? 'user');
$navAdmin = isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';

$navGroups = [
    'Ringkasan' => [
        ['dashboard', 'dashboard.php', 'Dashboard', 'fa-chart-pie'],
    ],
    'Transaksi' => [
        ['masuk', 'uang_masuk.php', 'Uang masuk', 'fa-arrow-trend-up'],
        ['keluar', 'uang_keluar.php', 'Uang keluar', 'fa-arrow-trend-down'],
        ['pinjam', 'pinjam.php', 'Pinjam', 'fa-hand-holding-dollar'],
        ['riwayat', 'riwayat.php', 'Riwayat', 'fa-clock-rotate-left'],
    ],
];
if ($navAdmin) {
    $navGroups['Admin'] = [['users', 'users.php', 'Pengguna', 'fa-users']];
}
?>
<a class="mn-skip" href="#mnMain">Lewati ke konten</a>
<div class="mn-overlay" data-mn-overlay></div>

<aside class="mn-side" id="mnSide" aria-label="Navigasi utama">
    <div class="mn-brand">
        <div class="mn-brand-l">
            <span class="mn-brand-logo"><img src="new_logo_fix.png" alt="" width="22" height="22"></span>
            <span>MoneyNote</span>
        </div>
        <span class="mn-brand-badge">Buku kas</span>
    </div>

    <nav class="mn-nav">
        <?php foreach ($navGroups as $label => $items): ?>
            <p class="mn-nav-label"><?= htmlspecialchars($label) ?></p>
            <?php foreach ($items as $item): ?>
                <a class="mn-nav-link<?= $activePage === $item[0] ? ' is-active' : '' ?>" href="<?= $item[1] ?>"
                    <?= $activePage === $item[0] ? 'aria-current="page"' : '' ?>>
                    <i class="fa-solid <?= $item[3] ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($item[2]) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="mn-side-foot">
        <div class="mn-user">
            <span class="mn-avatar" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($navUser, 0, 1))) ?></span>
            <div class="mn-user-meta">
                <span class="mn-user-name"><?= htmlspecialchars($navUser) ?></span>
                <span class="mn-user-role"><?= htmlspecialchars($navRole) ?></span>
            </div>
        </div>
        <button type="button" class="mn-icon-btn" data-mn-theme aria-label="Ganti tema" title="Ganti tema">
            <i class="fa-solid fa-sun mn-ic-sun" aria-hidden="true"></i>
            <i class="fa-solid fa-moon mn-ic-moon" aria-hidden="true"></i>
        </button>
        <a class="mn-icon-btn" href="logout.php" aria-label="Keluar" title="Keluar">
            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
        </a>
    </div>
</aside>
