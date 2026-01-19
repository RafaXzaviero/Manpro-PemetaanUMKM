<?php
include 'auth.php';
include 'koneksi.php';

$id = $_GET['id'] ?? 0;

function AI_Analisis_Sistem($omzet, $status) {
    $skor = 0;
    if ($omzet < 5000000) $skor += 20;
    elseif ($omzet < 15000000) $skor += 10;
    if ($status == 'Pra-Sejahtera') $skor += 20;
    elseif ($status == 'Sejahtera') $skor += 5;

    if ($skor >= 30) return ["PRIORITAS UTAMA", "danger", "Butuh bantuan modal & alat."];
    if ($skor >= 15) return ["PERTIMBANGKAN", "warning", "Butuh pelatihan pemasaran digital."];
    return ["MANDIRI / STABIL", "success", "Kondisi aman, potensi jadi mentor."];
}

$query = mysqli_query($conn, "SELECT * FROM umkm WHERE id = $id");
if (!$query || mysqli_num_rows($query) === 0) {
    echo '<div class="alert alert-danger">Data tidak ditemukan</div>';
    exit;
}

$data = mysqli_fetch_array($query);
$ai = AI_Analisis_Sistem($data['omzet'], $data['status_kesejahteraan']);

// Hitung statistik perbandingan
$avg_omzet = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm"))['avg'];
$kategori_count = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as count FROM umkm WHERE kategori = '{$data['kategori']}'"))['count'];
$kecamatan_count = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as count FROM umkm WHERE kecamatan = '{$data['kecamatan']}'"))['count'];
?>

<div class="row">
    <div class="col-md-6">
        <div class="card bg-light border-0 mb-3">
            <div class="card-body">
                <h6 class="text-muted mb-1">Nama Usaha</h6>
                <h5 class="fw-bold text-primary"><?= $data['nama_usaha']; ?></h5>
            </div>
        </div>

        <div class="card bg-light border-0 mb-3">
            <div class="card-body">
                <h6 class="text-muted mb-1">Nama Pemilik</h6>
                <h5 class="fw-bold"><?= $data['pemilik']; ?></h5>
            </div>
        </div>

        <div class="card bg-light border-0 mb-3">
            <div class="card-body">
                <h6 class="text-muted mb-1">Kategori Usaha</h6>
                <div class="mt-2">
                    <span class="badge bg-info text-white fs-6"><?= $data['kategori']; ?></span>
                    <small class="text-muted ms-2"><?= $kategori_count; ?> UMKM sejenis</small>
                </div>
            </div>
        </div>

        <div class="card bg-light border-0 mb-3">
            <div class="card-body">
                <h6 class="text-muted mb-1">Kecamatan</h6>
                <h5 class="fw-bold text-success"><?= $data['kecamatan']; ?></h5>
                <small class="text-muted"><?= $kecamatan_count; ?> UMKM di kecamatan ini</small>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 mb-3" style="background: linear-gradient(135deg, #fd7e14 0%, #ff8c42 100%); color: white;">
            <div class="card-body">
                <h6 class="mb-1">Omzet Bulanan</h6>
                <h3 class="fw-bold">Rp <?= number_format($data['omzet'], 0, ',', '.'); ?></h3>
                <small class="mt-2 d-block">
                    <?php 
                    $diff = (($data['omzet'] - $avg_omzet) / $avg_omzet) * 100;
                    echo ($diff >= 0 ? '✓ ' : '✗ ') . abs(round($diff)) . '% dari rata-rata';
                    ?>
                </small>
            </div>
        </div>

        <div class="card border-0 mb-3" style="background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); color: white;">
            <div class="card-body">
                <h6 class="mb-1">Status Kesejahteraan</h6>
                <h4 class="fw-bold"><?= $data['status_kesejahteraan']; ?></h4>
                <div class="progress mt-2" style="background-color: rgba(255,255,255,0.3);">
                    <div class="progress-bar" style="width: <?php 
                        echo ($data['status_kesejahteraan'] == 'Mandiri' ? 100 : ($data['status_kesejahteraan'] == 'Sejahtera' ? 60 : 20));
                    ?>%; background-color: white;"></div>
                </div>
            </div>
        </div>

        <div class="card border-2 mb-3" style="border-color: #<?= $ai[1] === 'danger' ? 'dc3545' : ($ai[1] === 'warning' ? 'ffc107' : '198754'); ?> !important;">
            <div class="card-body">
                <h6 class="text-muted mb-2">Rekomendasi AI</h6>
                <span class="badge bg-<?= $ai[1]; ?> fs-6 mb-2"><?= $ai[0]; ?></span>
                <p class="mb-0 mt-2"><small><?= $ai[2]; ?></small></p>
            </div>
        </div>
    </div>
</div>

<?php if ($data['latitude'] && $data['longitude']): ?>
<div class="alert alert-info mt-3">
    <i class="bi bi-geo-alt-fill me-2"></i>
    <strong>Koordinat:</strong> <?= $data['latitude']; ?>, <?= $data['longitude']; ?>
</div>
<?php endif; ?>

<div class="mt-4 pt-3 border-top d-flex gap-2">
    <a href="edit.php?id=<?= $id; ?>" class="btn btn-primary flex-grow-1">
        <i class="bi bi-pencil-square me-2"></i> Edit Data
    </a>
    <button class="btn btn-secondary" data-bs-dismiss="modal">
        <i class="bi bi-x-lg me-2"></i> Tutup
    </button>
</div>
