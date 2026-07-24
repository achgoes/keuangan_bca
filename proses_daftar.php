<?php

require 'koneksi.php';

$user = trim($_POST['user'] ?? '');
$password = trim($_POST['password'] ?? '');
$role = isset($_POST['role']) ? trim($_POST['role']) : '';
$from = isset($_POST['from']) ? trim($_POST['from']) : 'daftar';

$redirectTarget = ($from === 'users') ? 'users.php' : 'daftar.php';

if (empty($user) || empty($password) || empty($role)) {
    header("Location: " . $redirectTarget);
    exit;
}

/* Cek apakah username sudah ada */

$sql = "SELECT id FROM myuserv2 WHERE user = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    header("Location: " . $redirectTarget . "?status=ada");
    exit;

}

/* Simpan user, password, dan role */

$sql = "INSERT INTO myuserv2 (user, password, role) VALUES (?, ?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $user, $password, $role);

if ($stmt->execute()) {

    header("Location: " . $redirectTarget . "?status=berhasil");
    exit;

} else {

    header("Location: " . $redirectTarget . "?status=gagal");
    exit;

}

?>