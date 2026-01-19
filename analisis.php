<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';


function prediksi_status($omzet) {
    // Simulasi Algoritma Klasifikasi Sederhana
    if ($omzet > 20000000) {
        return "Potensi Ekspor (High Growth)";
    } elseif ($omzet >= 10000000) {
        return "Stabil (Scale Up)";
    } else {
        return "Butuh Pendampingan (Low Growth)";
    }
}

$query = mysqli_query($conn, "SELECT * FROM umkm");
?>

<div class="card mt-4 border-0 shadow-sm">
    <div class="card-header bg-dark text-white">
        <i class="bi bi-cpu me-2"></i> AI Analysis: Prediksi Pertumbuhan UMKM
    </div>
    <div class="table-responsive p-3">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Nama UMKM</th>
                    <th>Omzet Current</th>
                    <th>Hasil Analisis Mesin</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_array($query)): ?>
                <tr>
                    <td><?= $row['nama_usaha'] ?></td>
                    <td>Rp <?= number_format($row['omzet']) ?></td>
                    <td>
                        <span class="badge bg-info text-dark">
                            <?= prediksi_status($row['omzet']) ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>