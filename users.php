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

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Users - MoneyNote</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --bg-main: #0b0f19;
            --bg-sidebar: #111827;
            --bg-card: #111827;
            --bg-hover: #1f2937;
            --border-color: #1f2937;
            --text-main: #ffffff;
            --text-muted: #9ca3af;
            --accent-blue: #3b82f6;
            --color-masuk: #10b981;
            --color-keluar: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Open Sans', sans-serif;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 250px;
            background-color: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease, left 0.3s ease;
        }

        .sidebar.collapsed {
            margin-left: -250px;
        }

        .logo-container {
            padding: 24px 20px 10px 20px;
        }

        .logo-container h1 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }

        .logo-img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .user-greeting {
            color: var(--accent-blue);
            font-size: 14px;
            padding: 0 20px 20px 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            margin-top: 15px;
            flex: 1;
        }

        .nav-link {
            padding: 15px 20px;
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 15px;
            transition: 0.3s;
        }

        .nav-link:hover {
            color: var(--text-main);
            background-color: var(--bg-hover);
        }

        .nav-link.active {
            color: var(--text-main);
            background-color: var(--bg-hover);
            border-left: 4px solid var(--accent-blue);
            padding-left: 16px;
        }

        .logout-container {
            padding: 15px 20px;
            border-top: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            overflow: hidden;
        }

        .profile-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--border-color);
            flex-shrink: 0;
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .profile-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-main);
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
            max-width: 110px;
            line-height: 1.2;
        }

        .profile-role {
            font-size: 11px;
            font-weight: 600;
            color: #00c6ff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 2px;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            color: #ef4444;
            background-color: rgba(239, 68, 68, 0.1);
            text-decoration: none;
            transition: 0.3s;
        }

        .btn-logout:hover {
            background-color: #ef4444;
            color: #ffffff;
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-title-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .menu-toggle {
            background: transparent;
            border: none;
            color: var(--text-main);
            font-size: 24px;
            cursor: pointer;
            display: block;
            transition: 0.3s;
        }

        .menu-toggle:hover {
            color: var(--accent-blue);
        }

        /* --- BUTTON TAMBAH USER --- */
        .btn-tambah {
            background-color: var(--accent-blue);
            color: white;
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-tambah:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        /* --- TABLE --- */
        .table-container {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background-color: rgba(255, 255, 255, 0.02);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            font-size: 15px;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background-color: var(--bg-hover);
        }

        .badge-role {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-admin {
            background-color: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.4);
        }

        .badge-user {
            background-color: rgba(16, 185, 129, 0.2);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.4);
        }

        /* --- ACTION BUTTONS --- */
        .action-buttons {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-action-edit {
            background-color: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.4);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-action-edit:hover {
            background-color: #3b82f6;
            color: white;
        }

        .btn-action-delete {
            background-color: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.4);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-action-delete:hover {
            background-color: #ef4444;
            color: white;
        }

        /* --- MODAL POPUP --- */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: var(--bg-card);
            padding: 30px;
            border-radius: 12px;
            width: 400px;
            max-width: 90%;
            border: 1px solid var(--border-color);
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            animation: modalFadeIn 0.3s;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close-btn {
            position: absolute;
            top: 20px;
            right: 25px;
            color: var(--text-muted);
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .close-btn:hover {
            color: var(--text-main);
        }

        .modal-title {
            margin-bottom: 25px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-main);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-muted);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            background-color: var(--bg-main);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            color-scheme: dark;
        }

        .form-control:focus {
            border-color: var(--accent-blue);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: var(--color-masuk);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background-color: #059669;
        }

        /* --- TOAST NOTIFICATION POPUP --- */
        .toast-notification {
            position: fixed;
            top: 25px;
            right: 25px;
            padding: 14px 22px;
            border-radius: 10px;
            color: white;
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            z-index: 2000;
            animation: toastIn 0.4s ease forwards;
            transition: all 0.4s ease;
        }

        .toast-success {
            background-color: #10b981;
        }

        .toast-error {
            background-color: #ef4444;
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(2px);
            z-index: 998;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -260px;
                top: 0;
                bottom: 0;
                z-index: 999;
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.5);
            }

            .sidebar.active {
                left: 0;
            }

            .sidebar-overlay.active {
                display: block;
            }

            .main-content {
                padding: 20px 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 600px;
            }

            .toast-notification {
                top: 15px;
                right: 15px;
                left: 15px;
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <?php if (isset($_GET['status'])): ?>
        <?php
        $status = $_GET['status'];
        $isSuccess = in_array($status, ['berhasil', 'edited', 'deleted']);
        ?>
        <div class="toast-notification <?= $isSuccess ? 'toast-success' : 'toast-error'; ?>" id="toastStatus">
            <i class="fas <?= $isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>" style="font-size: 18px;"></i>
            <span>
                <?php
                if ($status == 'berhasil') echo "User Berhasil Ditambahkan";
                elseif ($status == 'edited') echo "Data User Berhasil Diperbarui";
                elseif ($status == 'deleted') echo "User Berhasil Dihapus";
                elseif ($status == 'self_delete_error') echo "Tidak dapat menghapus akun Anda sendiri!";
                elseif ($status == 'ada') echo "Username sudah digunakan!";
                else echo "Gagal memproses data!";
                ?>
            </span>
        </div>
        <script>
            setTimeout(function () {
                var toast = document.getElementById('toastStatus');
                if (toast) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-20px)';
                    setTimeout(function () { toast.remove(); }, 400);
                }
            }, 3000);

            if (window.history.replaceState && window.location.search.includes('status=')) {
                var url = new URL(window.location.href);
                url.searchParams.delete('status');
                window.history.replaceState({}, document.title, url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : ''));
            }
        </script>
    <?php endif; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="sidebar">
        <div class="logo-container">
            <h1><img src="new_logo_fix.png" alt="MoneyNote Logo" class="logo-img"> MoneyNote</h1>
        </div>
        <div class="user-greeting">
            Dokumentasi Keuangan
        </div>
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-chart-pie"></i> Dashboard</a>
            <a href="uang_masuk.php" class="nav-link"><i class="fas fa-arrow-trend-up"></i> Uang Masuk</a>
            <a href="uang_keluar.php" class="nav-link"><i class="fas fa-arrow-trend-down"></i> Uang Keluar</a>
            <a href="riwayat.php" class="nav-link"><i class="fas fa-history"></i> Riwayat</a>
            <a href="pinjam.php" class="nav-link"><i class="fas fa-hand-holding-usd"></i> Pinjam</a>
            <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                <a href="users.php" class="nav-link active"><i class="fas fa-users"></i> Users</a>
            <?php endif; ?>
        </nav>

        <div class="logout-container">
            <div class="user-profile">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['username']) ?>&background=3b82f6&color=fff&bold=true"
                    class="profile-img" alt="Profile">
                <div class="profile-info">
                    <span class="profile-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
                    <span class="profile-role"><?= htmlspecialchars(ucfirst($_SESSION['role'] ?? 'user')) ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout" title="Keluar">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header">
            <div class="header-title-wrapper">
                <button id="menuToggle" class="menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Daftar Users System</h2>
            </div>
            <button class="btn-tambah" onclick="openModalTambah()">
                <i class="fas fa-user-plus"></i> Tambah User
            </button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>User</th>
                        <th>Role</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($queryUsers && mysqli_num_rows($queryUsers) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($queryUsers)) {
                            $roleClass = strtolower($row['role']) === 'admin' ? 'badge-admin' : 'badge-user';
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['user']); ?></td>
                                <td>
                                    <span class="badge-role <?= $roleClass; ?>">
                                        <?= htmlspecialchars(ucfirst($row['role'] ?? 'user')); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="action-buttons">
                                        <button class="btn-action-edit" title="Edit User"
                                            onclick="openModalEdit(<?= $row['id']; ?>, '<?= htmlspecialchars(addslashes($row['user']), ENT_QUOTES); ?>', '<?= htmlspecialchars(addslashes($row['role']), ENT_QUOTES); ?>')">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <a href="hapus_user.php?id=<?= $row['id']; ?>" class="btn-action-delete" title="Hapus User"
                                            onclick="return confirm('Apakah Anda yakin ingin menghapus user \'<?= htmlspecialchars(addslashes($row['user']), ENT_QUOTES); ?>\'?')">
                                            <i class="fas fa-trash-can"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 30px;">Belum ada data user.</td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL POPUP TAMBAH USER -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModalTambah()">&times;</span>
            <h3 class="modal-title"><i class="fas fa-user-plus"></i> Tambah User Baru</h3>
            <form action="proses_daftar.php" method="POST">
                <input type="hidden" name="from" value="users">
                
                <div class="form-group">
                    <label for="user"><i class="fas fa-user"></i> Username</label>
                    <input type="text" id="user" name="user" class="form-control" placeholder="Masukkan Username" required>
                </div>

                <div class="form-group">
                    <label for="passwordModal"><i class="fas fa-lock"></i> Password</label>
                    <div style="position: relative;">
                        <input type="password" id="passwordModal" name="password" class="form-control" placeholder="Masukkan Password" required>
                        <span onclick="togglePasswordModal()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted);">
                            <i class="fas fa-eye" id="eyeModal"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="role"><i class="fas fa-users"></i> Role</label>
                    <select id="role" name="role" class="form-control" required style="color-scheme: dark;">
                        <option value="" disabled selected>Pilih Role</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL POPUP EDIT USER -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModalEdit()">&times;</span>
            <h3 class="modal-title"><i class="fas fa-user-pen"></i> Edit Data User</h3>
            <form action="proses_edit_user.php" method="POST">
                <input type="hidden" id="edit_id" name="id">

                <div class="form-group">
                    <label for="edit_user"><i class="fas fa-user"></i> Username</label>
                    <input type="text" id="edit_user" name="user" class="form-control" placeholder="Masukkan Username" required>
                </div>

                <div class="form-group">
                    <label for="edit_password"><i class="fas fa-lock"></i> Password Baru (Opsional)</label>
                    <div style="position: relative;">
                        <input type="password" id="edit_password" name="password" class="form-control" placeholder="Kosongkan jika tidak merubah password">
                        <span onclick="togglePasswordEdit()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: var(--text-muted);">
                            <i class="fas fa-eye" id="eyeEdit"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_role"><i class="fas fa-users"></i> Role</label>
                    <select id="edit_role" name="role" class="form-control" required style="color-scheme: dark;">
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.toggle('active');
                    if (overlay) overlay.classList.toggle('active');
                } else {
                    sidebar.classList.toggle('collapsed');
                }
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }

        function openModalTambah() {
            document.getElementById("modalTambah").style.display = "flex";
        }

        function closeModalTambah() {
            document.getElementById("modalTambah").style.display = "none";
        }

        function openModalEdit(id, username, role) {
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_user").value = username;
            document.getElementById("edit_password").value = "";
            document.getElementById("edit_role").value = role;
            document.getElementById("modalEdit").style.display = "flex";
        }

        function closeModalEdit() {
            document.getElementById("modalEdit").style.display = "none";
        }

        function togglePasswordModal() {
            const pwd = document.getElementById("passwordModal");
            const eye = document.getElementById("eyeModal");
            if (pwd.type === "password") {
                pwd.type = "text";
                eye.classList.remove("fa-eye");
                eye.classList.add("fa-eye-slash");
            } else {
                pwd.type = "password";
                eye.classList.remove("fa-eye-slash");
                eye.classList.add("fa-eye");
            }
        }

        function togglePasswordEdit() {
            const pwd = document.getElementById("edit_password");
            const eye = document.getElementById("eyeEdit");
            if (pwd.type === "password") {
                pwd.type = "text";
                eye.classList.remove("fa-eye");
                eye.classList.add("fa-eye-slash");
            } else {
                pwd.type = "password";
                eye.classList.remove("fa-eye-slash");
                eye.classList.add("fa-eye");
            }
        }

        window.onclick = function (event) {
            const modalTambah = document.getElementById("modalTambah");
            const modalEdit = document.getElementById("modalEdit");
            if (event.target === modalTambah) {
                modalTambah.style.display = "none";
            }
            if (event.target === modalEdit) {
                modalEdit.style.display = "none";
            }
        };
    </script>
</body>

</html>
