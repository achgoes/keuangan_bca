<?php
require_once 'session_helper.php';
require 'koneksi.php';

// Keamanan: Cek apakah user sudah login dan role adalah Admin
if (!isset($_SESSION['login']) || !isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$id = intval($_POST['id'] ?? 0);
$user = trim($_POST['user'] ?? '');
$password = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? '');

if ($id <= 0 || empty($user) || empty($role)) {
    header("Location: users.php?status=gagal");
    exit;
}

/* Cek apakah username baru sudah digunakan oleh user lain */
$sqlCek = "SELECT id FROM myuserv2 WHERE user = ? AND id != ?";
$stmtCek = $conn->prepare($sqlCek);
$stmtCek->bind_param("si", $user, $id);
$stmtCek->execute();

if ($stmtCek->get_result()->num_rows > 0) {
    header("Location: users.php?status=ada");
    exit;
}

if (!empty($password)) {
    /* Update user, password, dan role */
    $sql = "UPDATE myuserv2 SET user = ?, password = ?, role = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $user, $password, $role, $id);
} else {
    /* Update user dan role saja (tanpa merubah password) */
    $sql = "UPDATE myuserv2 SET user = ?, role = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $user, $role, $id);
}

if ($stmt->execute()) {
    // Jika admin mengedit akun miliknya sendiri, perbarui data di session
    if ($id == $_SESSION['user_id']) {
        $_SESSION['username'] = $user;
        $_SESSION['role'] = $role;
    }
    header("Location: users.php?status=edited");
    exit;
} else {
    header("Location: users.php?status=gagal");
    exit;
}
?>
