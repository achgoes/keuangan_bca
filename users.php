<?php
require_once 'session_helper.php';
include "koneksi.php";

// Keamanan: Cek apakah user sudah login
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

// Keamanan Tambahan: Cek apakah role adalah Admin
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Query untuk mengambil semua daftar user dari tabel myuserv2
$queryUsers = mysqli_query($conn, "SELECT id, user, role FROM myuserv2 ORDER BY id ASC");
?>

<?php
$pageTitle = 'Pengguna';
$activePage = 'users';
include 'partials/head.php';

$toastMsg = '';
$toastType = 'ok';
$flash = $_GET['status'] ?? '';
$pesan = [
    'berhasil' => ['Pengguna berhasil ditambahkan', 'ok'],
    'edited' => ['Data pengguna diperbarui', 'ok'],
    'deleted' => ['Pengguna dihapus', 'ok'],
    'self_delete_error' => ['Akun yang sedang dipakai tidak bisa dihapus', 'err'],
    'ada' => ['Username sudah dipakai', 'err'],
    'gagal' => ['Gagal memproses data', 'err'],
];
if ($flash !== '' && isset($pesan[$flash])) {
    list($toastMsg, $toastType) = $pesan[$flash];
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
                        <h1 class="mn-title">Pengguna</h1>
                        <p class="mn-sub">Kelola akun yang bisa masuk ke MoneyNote</p>
                    </div>
                </div>
                <button type="button" class="mn-btn mn-btn-primary" data-mn-open="#modalTambah">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>Tambah pengguna
                </button>
            </header>

            <section class="mn-card mn-tablecard mn-rise mn-d1">
                <div class="mn-tablewrap">
                    <table class="mn-table">
                        <thead>
                            <tr>
                                <th class="mn-no">No</th>
                                <th>Username</th>
                                <th>Peran</th>
                                <th class="mn-act"><span class="mn-sr">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($queryUsers && mysqli_num_rows($queryUsers) > 0) {
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($queryUsers)) {
                                    $isAdminRow = strtolower($row['role']) === 'admin';
                                    $values = ['id' => $row['id'], 'user' => $row['user'], 'role' => $row['role']];
                                    ?>
                                    <tr>
                                        <td class="mn-fig mn-muted"><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($row['user']); ?></td>
                                        <td><span class="mn-tag<?= $isAdminRow ? ' is-admin' : '' ?>"><?= htmlspecialchars(ucfirst($row['role'] ?? 'user')); ?></span></td>
                                        <td class="mn-act">
                                            <div class="mn-row-actions">
                                                <button type="button" class="mn-btn mn-btn-ghost mn-btn-sm" data-mn-open="#modalEdit"
                                                    data-values="<?= htmlspecialchars(json_encode($values), ENT_QUOTES) ?>">
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>Edit
                                                </button>
                                                <button type="button" class="mn-btn mn-btn-danger mn-btn-sm" data-mn-open="#modalHapus"
                                                    data-delete-id="<?= (int) $row['id'] ?>" data-delete-name="<?= htmlspecialchars($row['user'], ENT_QUOTES) ?>">
                                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                ?>
                                <tr>
                                    <td colspan="4" class="mn-empty">
                                        <p class="mn-empty-t">Belum ada pengguna</p>
                                        <p class="mn-empty-s">Tambahkan akun pertama dengan tombol di atas</p>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </main>

    <div class="mn-modal" id="modalTambah" role="dialog" aria-modal="true" aria-labelledby="judulTambah" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulTambah">Tambah pengguna</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form action="proses_daftar.php" method="POST">
                <input type="hidden" name="from" value="users">
                <div class="mn-field">
                    <label for="tambah_user">Username</label>
                    <input type="text" id="tambah_user" name="user" class="mn-input" required autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="tambah_password">Password</label>
                    <div class="mn-pass">
                        <input type="password" id="tambah_password" name="password" class="mn-input" required autocomplete="new-password">
                        <button type="button" class="mn-icon-btn" data-mn-eye="#tambah_password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="mn-field">
                    <label for="tambah_role">Peran</label>
                    <select id="tambah_role" name="role" class="mn-select" required>
                        <option value="" disabled selected>Pilih peran</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <button type="submit" class="mn-btn mn-btn-primary mn-btn-block">Simpan</button>
            </form>
        </div>
    </div>

    <div class="mn-modal" id="modalEdit" role="dialog" aria-modal="true" aria-labelledby="judulEdit" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulEdit">Edit pengguna</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form action="proses_edit_user.php" method="POST">
                <input type="hidden" name="id">
                <div class="mn-field">
                    <label for="edit_user">Username</label>
                    <input type="text" id="edit_user" name="user" class="mn-input" required autocomplete="off">
                </div>
                <div class="mn-field">
                    <label for="edit_password">Password baru</label>
                    <div class="mn-pass">
                        <input type="password" id="edit_password" name="password" class="mn-input" placeholder="Kosongkan bila tidak diubah" autocomplete="new-password">
                        <button type="button" class="mn-icon-btn" data-mn-eye="#edit_password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="mn-field">
                    <label for="edit_role">Peran</label>
                    <select id="edit_role" name="role" class="mn-select" required>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <button type="submit" class="mn-btn mn-btn-primary mn-btn-block">Simpan perubahan</button>
            </form>
        </div>
    </div>

    <div class="mn-modal" id="modalHapus" role="dialog" aria-modal="true" aria-labelledby="judulHapus" aria-hidden="true">
        <div class="mn-panel">
            <div class="mn-panel-head">
                <h2 id="judulHapus">Hapus pengguna</h2>
                <button type="button" class="mn-icon-btn" data-mn-close aria-label="Tutup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <p class="mn-panel-text">Akun <strong id="hapusNama"></strong> akan dihapus dan tidak bisa masuk lagi.</p>
            <div class="mn-panel-actions">
                <button type="button" class="mn-btn mn-btn-ghost" data-mn-close>Batal</button>
                <a class="mn-btn mn-btn-danger" id="hapusLink" href="users.php">Hapus</a>
            </div>
        </div>
    </div>

    <?php include 'partials/foot.php'; ?>
</body>

</html>
