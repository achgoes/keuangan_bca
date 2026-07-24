<?php
require_once 'session_helper.php';
require 'koneksi.php';

// Keamanan: Cek apakah user sudah login dan role adalah Admin
if (!isset($_SESSION['login']) || !isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: users.php");
    exit;
}

// Proteksi: Tidak diperbolehkan menghapus akun milik sendiri yang sedang digunakan
if ($id == $_SESSION['user_id']) {
    header("Location: users.php?status=self_delete_error");
    exit;
}

$sql = "DELETE FROM myuserv2 WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: users.php?status=deleted");
    exit;
} else {
    header("Location: users.php?status=gagal");
    exit;
}
?>
