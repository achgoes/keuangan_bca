<?php
// Set durasi timeout session (10 menit = 600 detik)
$timeout_duration = 600;

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', $timeout_duration);
    session_set_cookie_params([
        'lifetime' => $timeout_duration,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Restorasi session dari Cookie "Save Session" jika belum login di Sesi aktif
if (!isset($_SESSION['login']) && isset($_COOKIE['remember_user_id']) && isset($_COOKIE['remember_username'])) {
    if (isset($_COOKIE['remember_login_time']) && (time() - (int)$_COOKIE['remember_login_time'] > $timeout_duration)) {
        // Cookie melebih batas 10 menit -> Hapus Cookie
        setcookie('remember_user_id', '', time() - 3600, "/");
        setcookie('remember_username', '', time() - 3600, "/");
        setcookie('remember_role', '', time() - 3600, "/");
        setcookie('remember_login_time', '', time() - 3600, "/");
    } else {
        $_SESSION['login'] = true;
        $_SESSION['user_id'] = $_COOKIE['remember_user_id'];
        $_SESSION['username'] = $_COOKIE['remember_username'];
        $_SESSION['role'] = $_COOKIE['remember_role'] ?? 'user';
        $_SESSION['last_activity'] = time();
    }
}

// Auto End Session jika tidak ada aktivitas lebih dari 10 menit (600 detik)
if (isset($_SESSION['login'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_duration)) {
        // Hapus data session
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();

        // Hapus cookie remember me
        setcookie('remember_user_id', '', time() - 3600, "/");
        setcookie('remember_username', '', time() - 3600, "/");
        setcookie('remember_role', '', time() - 3600, "/");
        setcookie('remember_login_time', '', time() - 3600, "/");

        // Alihkan ke index.php jika user sedang di halaman lain
        $current_page = basename($_SERVER['PHP_SELF']);
        if ($current_page !== 'index.php' && $current_page !== 'login.php') {
            header("Location: index.php?error=expired");
            exit;
        }
    } else {
        // Perbarui timestamp aktivitas terakhir
        $_SESSION['last_activity'] = time();
    }
}
?>
