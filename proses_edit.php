<?php
include 'koneksi.php';

if(isset($_POST['update'])){
    $id = (int)$_POST['id'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama_usaha']);
    $pemilik = mysqli_real_escape_string($conn, $_POST['pemilik']);
    $omzet = (int)$_POST['omzet'];
    $kec = mysqli_real_escape_string($conn, $_POST['kecamatan']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $status = mysqli_real_escape_string($conn, $_POST['status_kesejahteraan']);
    $lat = isset($_POST['latitude']) && $_POST['latitude'] ? "'" . floatval($_POST['latitude']) . "'" : "NULL";
    $lng = isset($_POST['longitude']) && $_POST['longitude'] ? "'" . floatval($_POST['longitude']) . "'" : "NULL";

    $query = "UPDATE umkm SET 
              nama_usaha='$nama', 
              pemilik='$pemilik',
              omzet=$omzet, 
              kecamatan='$kec',
              kategori='$kategori',
              status_kesejahteraan='$status',
              latitude=$lat,
              longitude=$lng
              WHERE id=$id";

    if(mysqli_query($conn, $query)){
        header("Location: index.php?pesan=Data%20UMKM%20berhasil%20diperbarui");
    } else {
        header("Location: edit.php?id=$id&pesan=error");
    }
}
?>
