<?php

$host = "100.10.10.100:3306";
$user = "root";
$pass = "ramayana";
$db = "dbku";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {

    die("Koneksi gagal : " . $conn->connect_error);

}

?>