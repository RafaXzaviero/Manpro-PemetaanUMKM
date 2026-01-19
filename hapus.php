<?php
include 'auth.php';
include 'koneksi.php';
$id = $_GET['id'] ?? 0;
$isAjax = $_GET['ajax'] ?? 0;

if ($id) {
    $query = "DELETE FROM umkm WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        if ($isAjax) {
            echo 'success';
        } else {
            header("Location: index.php?pesan=Data Berhasil Dihapus");
        }
    } else {
        if ($isAjax) {
            echo 'error';
        } else {
            header("Location: index.php?pesan=Gagal Menghapus Data");
        }
    }
} else {
    header("Location: index.php");
}
?>