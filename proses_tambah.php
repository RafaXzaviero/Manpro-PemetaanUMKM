<?php
include 'koneksi.php';

if(isset($_POST['simpan'])){
    $nama = mysqli_real_escape_string($conn, $_POST['nama_usaha']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $kecamatan = mysqli_real_escape_string($conn, $_POST['kecamatan']);
    $omzet = (int)$_POST['omzet'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $pemilik = mysqli_real_escape_string($conn, $_POST['pemilik']);
    $lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : NULL; 
    $lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : NULL;

    $query = "INSERT INTO umkm (nama_usaha, pemilik, kategori, kecamatan, omzet, status_kesejahteraan, latitude, longitude) 
              VALUES ('$nama', '$pemilik', '$kategori', '$kecamatan', $omzet, '$status', " . 
              ($lat ? "'$lat'" : "NULL") . ", " . ($lng ? "'$lng'" : "NULL") . ")";

    if(mysqli_query($conn, $query)){
        header("Location: index.php?pesan=Data%20UMKM%20berhasil%20ditambahkan");
    } else {
        header("Location: tambah.php?pesan=error&msg=" . urlencode(mysqli_error($conn)));
    }
}
?>
