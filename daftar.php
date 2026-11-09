<?php
$pageTitle = 'Buat Akun';
include 'partials/head.php';

$pesan = [
    'ada' => ['Username sudah digunakan', 'err'],
    'berhasil' => ['Akun berhasil dibuat. Silakan masuk', 'ok'],
    'gagal' => ['Gagal menambahkan akun', 'err'],
];
$kode = $_GET['status'] ?? '';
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

            <h1 class="mn-title">Buat akun</h1>
            <p class="mn-sub">Isi data berikut untuk mulai mencatat keuangan</p>

            <?php if ($kode !== '' && isset($pesan[$kode])): ?>
                <div class="mn-alert" role="<?= $pesan[$kode][1] === 'err' ? 'alert' : 'status' ?>">
                    <span class="mn-dot is-<?= $pesan[$kode][1] ?>"></span>
                    <span><?= htmlspecialchars($pesan[$kode][0]) ?></span>
                </div>
            <?php endif; ?>

            <form action="proses_daftar.php" method="POST">
                <div class="mn-field">
                    <label for="user">Username</label>
                    <div class="mn-input-wrap">
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                        <input type="text" id="user" name="user" class="mn-input" required autofocus autocomplete="username" placeholder="Buat username">
                    </div>
                </div>
                <div class="mn-field">
                    <label for="password">Password</label>
                    <div class="mn-pass mn-input-wrap">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input type="password" id="password" name="password" class="mn-input" required autocomplete="new-password" placeholder="Buat password">
                        <button type="button" class="mn-icon-btn" data-mn-eye="#password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="mn-field">
                    <label for="role">Peran</label>
                    <select id="role" name="role" class="mn-select" required>
                        <option value="" disabled selected>Pilih peran</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <button type="submit" class="mn-btn mn-btn-primary mn-btn-block">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>Buat akun
                </button>
            </form>

            <p class="mn-auth-foot">Sudah punya akun? <a href="index.php">Masuk</a></p>
        </div>
    </main>

    <?php include 'partials/auth_preview.php'; ?>
    <?php include 'partials/foot.php'; ?>
</body>

</html>
