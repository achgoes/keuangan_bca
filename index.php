<?php
require_once 'session_helper.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: dashboard.php");
    exit;
}

$pageTitle = 'Masuk';
include 'partials/head.php';

$galat = [
    'username' => 'Username tidak ditemukan',
    'password' => 'Password salah',
    'expired' => 'Sesi telah berakhir (10 menit). Silakan masuk kembali',
];
$kode = $_GET['error'] ?? '';
?>

<body class="mn-auth">
    <main class="mn-auth-form">
        <button type="button" class="mn-icon-btn mn-auth-theme" data-mn-theme aria-label="Ganti tema" title="Ganti tema">
            <i class="fa-solid fa-sun mn-ic-sun" aria-hidden="true"></i>
            <i class="fa-solid fa-moon mn-ic-moon" aria-hidden="true"></i>
        </button>

        <div class="mn-auth-card mn-rise">
            <div class="mn-auth-brand">
                <span class="mn-brand-logo"><img src="new_logo_fix.png" alt="" width="24" height="24"></span>
                <span>MoneyNote</span>
                <span class="mn-brand-badge">Buku kas</span>
            </div>

            <h1 class="mn-title">Masuk</h1>
            <p class="mn-sub">Catat uang masuk, uang keluar, dan pinjaman di satu buku</p>

            <?php if ($kode !== '' && isset($galat[$kode])): ?>
                <div class="mn-alert" role="alert">
                    <span class="mn-dot is-err"></span>
                    <span><?= htmlspecialchars($galat[$kode]) ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="mn-field">
                    <label for="username">Username</label>
                    <div class="mn-input-wrap">
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                        <input type="text" id="username" name="username" class="mn-input" required autofocus autocomplete="username" placeholder="Masukkan username">
                    </div>
                </div>
                <div class="mn-field">
                    <label for="password">Password</label>
                    <div class="mn-pass mn-input-wrap">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input type="password" id="password" name="password" class="mn-input" required autocomplete="current-password" placeholder="Masukkan password">
                        <button type="button" class="mn-icon-btn" data-mn-eye="#password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button type="submit" class="mn-btn mn-btn-primary mn-btn-block">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Masuk ke buku kas
                </button>
            </form>

            <p class="mn-auth-foot">Belum punya akun? <a href="daftar.php">Buat akun</a></p>
        </div>
    </main>

    <?php include 'partials/auth_preview.php'; ?>
    <?php include 'partials/foot.php'; ?>
</body>

</html>
