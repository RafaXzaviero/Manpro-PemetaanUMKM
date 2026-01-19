<?php
include 'auth.php';
include 'koneksi.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Sebaran UMKM Kota Semarang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        #map { 
            height: 600px; 
            width: 100%; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            border: 5px solid white;
        }
        /* Custom Styling agar Label Tooltip terlihat modern mirip SIGAP-UMKM */
        .leaflet-tooltip {
            background: #ffffff;
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            padding: 8px 12px;
            font-size: 12px;
            color: #333;
            font-weight: 600;
            border-left: 4px solid #0d6efd; /* Aksen warna biru */
        }
        .tooltip-owner {
            font-weight: 400;
            color: #6c757d;
            font-size: 11px;
            display: block;
        }
        .btn-back { border-radius: 10px; font-weight: 600; }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Peta Sebaran UMKM Kota Semarang</h3>
            <p class="text-muted small mb-0">Visualisasi titik lokasi otomatis berbasis database</p>
        </div>
        <a href="index.php" class="btn btn-dark btn-back px-4 shadow-sm">
            <i class="bi bi-arrow-left me-2"></i> Kembali ke Dashboard
        </a>
    </div>

    <div id="map"></div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // 1. Inisialisasi Peta terpusat di Kota Semarang
    var map = L.map('map').setView([-6.9932, 110.4203], 13);

    // 2. Load Tile Layer (Tampilan Peta)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // 3. Loop Data dari Database untuk memunculkan Marker & Tooltip Otomatis
    <?php
    $query = mysqli_query($conn, "SELECT * FROM umkm WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
    while($row = mysqli_fetch_array($query)) {
        $nama = addslashes($row['nama_usaha']);
        $pemilik = addslashes($row['pemilik']);
        $lat = $row['latitude'];
        $lng = $row['longitude'];
    ?>
        // Menambahkan marker
        var marker = L.marker([<?= $lat ?>, <?= $lng ?>]).addTo(map);

        // Menambahkan Tooltip PERMANENT agar langsung muncul tanpa diarahkan pointer
        marker.bindTooltip(
            "<div><strong><?= $nama ?></strong><span class='tooltip-owner'>Pemilik: <?= $pemilik ?></span></div>", 
            {
                permanent: true,   // Membuat label selalu terbuka
                direction: 'top',  // Posisi di atas marker
                offset: [0, -10],  // Jarak dari marker
                opacity: 0.9       // Transparansi label
            }
        ).openTooltip();
    <?php } ?>
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>