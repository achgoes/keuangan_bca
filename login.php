<?php
require_once 'session_helper.php';
require 'koneksi.php';

$username = trim($_POST['username']);
$password = $_POST['password'];

$sql = "SELECT * FROM myuserv2 WHERE user=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    if ($password !== $user['password']) {
        header("Location: index.php?error=password");
        exit;
    }

    $_SESSION['login'] = true;
    $_SESSION['username'] = $user['user'];
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role']; // Role otomatis dari database
    $_SESSION['last_activity'] = time();

    // Auto Save Session selama 10 menit (600 detik)
    $expiry = time() + 600; // 10 Menit
    setcookie('remember_user_id', $user['id'], $expiry, "/");
    setcookie('remember_username', $user['user'], $expiry, "/");
    setcookie('remember_role', $user['role'], $expiry, "/");
    setcookie('remember_login_time', time(), $expiry, "/");

    header("Location: dashboard.php");
    exit;
} else {
    header("Location: index.php?error=username");
    exit;
}