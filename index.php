<?php
include 'auth.php';
include 'koneksi.php';

// --- 1. LOGIKA STATISTIK DINAMIS (CARD ATAS) ---
$total_umkm = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm"));
$total_mandiri = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm WHERE status_kesejahteraan='Mandiri'"));
$total_kecamatan = mysqli_num_rows(mysqli_query($conn, "SELECT DISTINCT kecamatan FROM umkm"));
$total_sejahtera = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm WHERE status_kesejahteraan IN ('Sejahtera', 'Mandiri')"));

// --- 2. DATA UNTUK PIE CHART (KATEGORI) ---
$cat_labels = []; 
$cat_values = [];
$q_cat = mysqli_query($conn, "SELECT kategori, COUNT(*) as jml FROM umkm GROUP BY kategori");
while($row_cat = mysqli_fetch_array($q_cat)){
    $cat_labels[] = $row_cat['kategori'];
    $cat_values[] = $row_cat['jml'];
}

// --- 3. DATA UNTUK CHART OMZET ---
$omzet_labels = []; 
$omzet_values = [];
$q_omzet = mysqli_query($conn, "SELECT nama_usaha, omzet FROM umkm ORDER BY omzet DESC LIMIT 10");
while($row_omz = mysqli_fetch_array($q_omzet)){
    $omzet_labels[] = $row_omz['nama_usaha'];
    $omzet_values[] = $row_omz['omzet'];
}

// --- 4. DATA UNTUK STATUS KESEJAHTERAAN ---
$status_labels = []; 
$status_values = [];
$q_status = mysqli_query($conn, "SELECT status_kesejahteraan, COUNT(*) as jml FROM umkm GROUP BY status_kesejahteraan");
while($row_stat = mysqli_fetch_array($q_status)){
    $status_labels[] = $row_stat['status_kesejahteraan'];
    $status_values[] = $row_stat['jml'];
}

// --- 5. LOGIKA MACHINE LEARNING (SCORING AI) ---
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Carter - Dashboard UMKM Semarang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f2f5; scroll-behavior: smooth; }
        .sidebar { min-height: 100vh; background: #1a202c; color: white; position: fixed; width: 16.6%; z-index: 1000; }
        .nav-link { color: #a0aec0; transition: 0.3s; margin-bottom: 8px; cursor: pointer; }
        .nav-link:hover, .nav-link.active { color: white; background: #2d3748; border-radius: 8px; }
        .main-content { margin-left: 16.6%; padding: 30px; }
        .card-stat { border: none; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: 0.3s; position: relative; overflow: hidden; }
        .card-stat:hover { transform: translateY(-5px); box-shadow: 0 8px 12px rgba(0,0,0,0.1); }
        .card-stat::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #0d6efd, #198754); }
        .progress-small { height: 8px; border-radius: 10px; }
        
        /* Toast Notifications */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .toast { animation: slideIn 0.3s ease-out; }
        @keyframes slideIn { from { transform: translateX(400px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        
        /* Loading Animation */
        .spinner-mini { width: 1rem; height: 1rem; border: 2px solid #f3f3f3; border-top: 2px solid #0d6efd; border-radius: 50%; animation: spin 1s linear infinite; display: inline-block; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        /* Search & Filter */
        .search-box { border-radius: 10px; border: 2px solid #e9ecef; transition: 0.3s; }
        .search-box:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25); }
        .filter-badge { cursor: pointer; transition: 0.2s; }
        .filter-badge:hover { transform: scale(1.05); }
        .filter-badge.active { background-color: #0d6efd !important; color: white !important; }
        
        /* Modal Improvements */
        .modal-header { background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%); }
        .modal-header .btn-close { filter: invert(1); }
        
        /* Table Hover Effect */
        .table tbody tr { transition: 0.2s; cursor: pointer; }
        .table tbody tr:hover { background-color: #f8f9fa; }
        
        /* Chart Container */
        .chart-container { position: relative; height: 300px; }
        
        /* Stat Card Number Animation */
        .stat-number { animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; min-height: auto; }
            .main-content { margin-left: 0; padding: 15px; }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<!-- Toast Notification Container -->
<div class="toast-container"></div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-3 d-none d-md-block">
            <div class="text-center py-4">
                <h5 class="fw-bold text-white">CARTER PROJECT</h5>
                <small class="text-secondary">Kota Semarang</small>
            </div>
            <hr class="text-secondary">
            <ul class="nav flex-column mt-3">
                <li class="nav-item"><a href="index.php" class="nav-link active p-3"><i class="bi bi-grid-1x2-fill me-2"></i> Dashboard</a></li>
                <li class="nav-item"><a href="peta_umkm.php" class="nav-link p-3"><i class="bi bi-map-fill me-2"></i> Peta UMKM</a></li>
                <li class="nav-item"><a href="growth_advisor.php" class="nav-link p-3 text-info"><i class="bi bi-rocket-takeoff-fill me-2"></i> Growth Advisor</a></li>
                <li class="nav-item"><a href="risk_health_analytics.php" class="nav-link p-3 text-danger"><i class="bi bi-heart-pulse-fill me-2"></i> Risk & Health</a></li>
                <li class="nav-item"><a href="predictive_analytics.php" class="nav-link p-3 text-warning"><i class="bi bi-graph-up-arrow me-2"></i> Predictive AI</a></li>
                <li class="nav-item mt-4"><a href="logout.php" class="btn btn-danger btn-sm w-100"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>

        <div class="col-md-10 main-content">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold mb-0">Pemetaan & Produktivitas UMKM</h3>
                    <p class="text-muted small">Monitoring Data Terintegrasi • Powered by AI</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-outline-secondary btn-sm" onclick="exportExcel()"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</button>
                    <a href="tambah.php" class="btn btn-primary px-4 shadow-sm fw-bold"><i class="bi bi-plus-lg me-2"></i> Tambah UMKM</a>
                </div>
            </div>

            <!-- Statistik Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="card card-stat p-4 bg-white text-center">
                        <small class="text-muted d-block text-uppercase fw-bold mb-2">Total UMKM</small>
                        <span class="h2 fw-bold text-primary stat-number"><?= number_format($total_umkm); ?></span>
                        <small class="text-muted mt-2">Terdaftar di sistem</small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card card-stat p-4 bg-white text-center">
                        <small class="text-muted d-block text-uppercase fw-bold mb-2">UMKM Sejahtera</small>
                        <span class="h2 fw-bold text-success stat-number"><?= number_format($total_sejahtera); ?></span>
                        <small class="text-muted mt-2"><?= round(($total_sejahtera/$total_umkm)*100); ?>% dari total</small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card card-stat p-4 bg-white text-center">
                        <small class="text-muted d-block text-uppercase fw-bold mb-2">Kecamatan Aktif</small>
                        <span class="h2 fw-bold text-info stat-number"><?= $total_kecamatan; ?></span>
                        <small class="text-muted mt-2">Wilayah Operasional</small>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card card-stat p-4 bg-white text-center">
                        <small class="text-muted d-block text-uppercase fw-bold mb-2">Total Omzet</small>
                        <span class="h3 fw-bold text-warning stat-number">Rp<?= number_format(mysqli_fetch_array(mysqli_query($conn, "SELECT SUM(omzet) as total FROM umkm"))['total'], 0, ',', '.'); ?></span>
                        <small class="text-muted mt-2">Agregat bulanan</small>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card card-stat border-0 shadow-sm p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Komposisi Kategori UMKM</h6>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-stat border-0 shadow-sm p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-graph-up me-2 text-success"></i>Status Kesejahteraan UMKM</h6>
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top 10 Omzet Chart -->
            <div class="card card-stat border-0 shadow-sm p-4 mb-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2 text-warning"></i>Top 10 UMKM Berdasarkan Omzet</h6>
                <div style="position: relative; height: 300px;">
                    <canvas id="omzetChart"></canvas>
                </div>
            </div>

            <!-- Search & Filter Section -->
            <div class="card card-stat border-0 shadow-sm p-4 mb-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-search me-2"></i>Cari & Filter Data</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" id="searchBox" class="form-control search-box" placeholder="Cari nama UMKM, pemilik, atau kecamatan..." autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <select id="filterStatus" class="form-select search-box">
                            <option value="">Semua Status Kesejahteraan</option>
                            <option value="Pra-Sejahtera">Pra-Sejahtera</option>
                            <option value="Sejahtera">Sejahtera</option>
                            <option value="Mandiri">Mandiri</option>
                        </select>
                    </div>
                </div>
                <div id="searchResults" class="mt-3"></div>
            </div>

            <!-- Data UMKM Table -->
            <div class="row g-4">
                <div class="col-md-12">
                    <div class="card card-stat border-0 shadow-sm">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold"><i class="bi bi-table me-2"></i>Data UMKM & Rekomendasi</h6>
                            <span id="tableCount" class="badge bg-primary">Total: <?= $total_umkm; ?></span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table align-middle table-hover" id="umkmTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>USAHA</th>
                                            <th>PEMILIK</th>
                                            <th>KECAMATAN</th>
                                            <th>OMZET</th>
                                            <th>STATUS</th>
                                            <th>REKOMENDASI</th>
                                            <th class="text-center">AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = mysqli_query($conn, "SELECT * FROM umkm ORDER BY id DESC");
                                        while($row = mysqli_fetch_array($query)){
                                            $ai = AI_Analisis_Sistem($row['omzet'], $row['status_kesejahteraan']);
                                        ?>
                                        <tr onclick="showDetail(<?= $row['id']; ?>)" style="cursor: pointer;">
                                            <td>
                                                <div class="fw-bold"><?= $row['nama_usaha']; ?></div>
                                                <small class="text-muted"><?= $row['kategori']; ?></small>
                                            </td>
                                            <td><?= $row['pemilik']; ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark"><?= $row['kecamatan']; ?></span>
                                            </td>
                                            <td>Rp <?= number_format($row['omzet'], 0, ',', '.'); ?></td>
                                            <td>
                                                <span class="badge" style="background-color: <?php 
                                                    echo ($row['status_kesejahteraan'] == 'Pra-Sejahtera') ? '#dc3545' : 
                                                         (($row['status_kesejahteraan'] == 'Sejahtera') ? '#ffc107' : '#198754'); 
                                                ?>; color: <?php echo ($row['status_kesejahteraan'] == 'Sejahtera') ? '#333' : 'white'; ?>">
                                                    <?= $row['status_kesejahteraan']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $ai[1]; ?> rounded-pill px-2" title="<?= $ai[2]; ?>">
                                                    <i class="bi bi-info-circle me-1"></i> <?= $ai[0]; ?>
                                                </span>
                                            </td>
                                            <td class="text-center" onclick="event.stopPropagation();">
                                                <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                                <button onclick="deleteUmkm(<?= $row['id']; ?>, '<?= $row['nama_usaha']; ?>')" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Sidebar -->
                <div class="col-md-4 d-none d-md-block">
                    <div class="card card-stat border-0 shadow-sm">
                        <div class="card-header bg-dark text-white py-3">
                            <h6 class="m-0 fw-bold"><i class="bi bi-bar-chart-fill me-2"></i>Top Kecamatan</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $sql_stat = "SELECT kecamatan, COUNT(*) as jumlah FROM umkm GROUP BY kecamatan ORDER BY jumlah DESC LIMIT 8";
                            $res_stat = mysqli_query($conn, $sql_stat);
                            while($stat = mysqli_fetch_array($res_stat)){
                                $persen = ($stat['jumlah'] / $total_umkm) * 100;
                            ?>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold text-dark"><?= $stat['kecamatan']; ?></span>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill"><?= $stat['jumlah']; ?></span>
                                </div>
                                <div class="progress progress-small bg-light">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $persen; ?>%"></div>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail UMKM -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="bi bi-info-circle me-2"></i> Detail UMKM</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalBody">
                <div class="text-center"><div class="spinner-mini"></div> Loading...</div>
            </div>
        </div>
    </div>
</div>

<script>
    // --- TOAST NOTIFICATION SYSTEM ---
    function showToast(message, type = 'success') {
        const toastHtml = `
            <div class="toast" role="alert" style="min-width: 300px;">
                <div class="toast-header bg-${type} text-white">
                    <strong class="me-auto"><i class="bi bi-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>${type.toUpperCase()}</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            </div>
        `;
        const container = document.querySelector('.toast-container');
        const toastEl = document.createElement('div');
        toastEl.innerHTML = toastHtml;
        container.appendChild(toastEl);
        
        const toast = new bootstrap.Toast(toastEl.querySelector('.toast'));
        toast.show();
        
        setTimeout(() => toastEl.remove(), 4000);
    }

    // --- LIVE SEARCH FUNCTIONALITY ---
    let searchTimeout;
    document.getElementById('searchBox').addEventListener('keyup', function() {
        clearTimeout(searchTimeout);
        const query = this.value.toLowerCase();
        const rows = document.querySelectorAll('#umkmTable tbody tr');
        const status = document.getElementById('filterStatus').value;
        let count = 0;
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.querySelector('td:nth-child(5)').textContent.trim();
            
            if ((text.includes(query)) && (!status || rowStatus === status)) {
                row.style.display = '';
                count++;
            } else {
                row.style.display = 'none';
            }
        });
        
        document.getElementById('tableCount').textContent = `Ditampilkan: ${count}`;
    });

    // --- FILTER BY STATUS ---
    document.getElementById('filterStatus').addEventListener('change', function() {
        const status = this.value.toLowerCase();
        const query = document.getElementById('searchBox').value.toLowerCase();
        const rows = document.querySelectorAll('#umkmTable tbody tr');
        let count = 0;
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.querySelector('td:nth-child(5)').textContent.trim().toLowerCase();
            
            if ((!status || rowStatus === status) && text.includes(query)) {
                row.style.display = '';
                count++;
            } else {
                row.style.display = 'none';
            }
        });
        
        document.getElementById('tableCount').textContent = `Ditampilkan: ${count}`;
    });

    // --- SHOW DETAIL MODAL ---
    function showDetail(id) {
        const modal = new bootstrap.Modal(document.getElementById('detailModal'));
        const modalBody = document.getElementById('modalBody');
        
        modalBody.innerHTML = '<div class="text-center"><div class="spinner-mini"></div> Loading...</div>';
        modal.show();
        
        fetch('get_detail.php?id=' + id)
            .then(response => response.text())
            .then(data => {
                modalBody.innerHTML = data;
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger">Error loading data</div>';
                showToast('Gagal memuat detail UMKM', 'error');
            });
    }

    // --- DELETE UMKM ---
    function deleteUmkm(id, nama) {
        if (confirm(`Apakah Anda yakin ingin menghapus UMKM "${nama}"?`)) {
            fetch('hapus.php?id=' + id + '&ajax=1')
                .then(response => response.text())
                .then(data => {
                    if (data.includes('success')) {
                        document.querySelector(`tr[onclick="showDetail(${id})"]`).remove();
                        showToast('Data UMKM berhasil dihapus', 'success');
                        location.reload();
                    } else {
                        showToast('Gagal menghapus data', 'error');
                    }
                });
        }
    }

    // --- EXPORT TO EXCEL ---
    function exportExcel() {
        const table = document.getElementById('umkmTable');
        let csv = 'NAMA USAHA,PEMILIK,KECAMATAN,KATEGORI,OMZET,STATUS\n';
        
        table.querySelectorAll('tbody tr').forEach(row => {
            if (row.style.display !== 'none') {
                const cells = row.querySelectorAll('td');
                const nama = cells[0].textContent.split('\n')[0];
                const pemilik = cells[1].textContent;
                const kecamatan = cells[2].textContent;
                const kategori = cells[0].textContent.split('\n')[1];
                const omzet = cells[3].textContent;
                const status = cells[4].textContent;
                csv += `"${nama}","${pemilik}","${kecamatan}","${kategori}","${omzet}","${status}"\n`;
            }
        });
        
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'UMKM_Semarang_' + new Date().getTime() + '.csv';
        a.click();
        
        showToast('Data berhasil diexport ke Excel', 'success');
    }

    // --- INITIALIZE CHARTS ---
    // Pie Chart - Kategori
    const ctx1 = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx1, {
        type: 'pie',
        data: {
            labels: <?= json_encode($cat_labels); ?>,
            datasets: [{
                data: <?= json_encode($cat_values); ?>,
                backgroundColor: [
                    '#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0', '#fd7e14', '#6f42c1', '#e83e8c'
                ],
                borderWidth: 3,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800 },
            plugins: {
                legend: {
                    position: 'right',
                    labels: { boxWidth: 15, padding: 15, font: { size: 12, weight: 'bold' } }
                }
            }
        }
    });

    // Bar Chart - Omzet
    const ctx2 = document.getElementById('omzetChart').getContext('2d');
    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: <?= json_encode($omzet_labels); ?>,
            datasets: [{
                label: 'Omzet Bulanan (Rp)',
                data: <?= json_encode($omzet_values); ?>,
                backgroundColor: 'rgba(253, 126, 20, 0.8)',
                borderColor: 'rgba(253, 126, 20, 1)',
                borderWidth: 2,
                borderRadius: 8
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800, delay: (ctx) => ctx.dataIndex * 50 },
            plugins: {
                legend: { display: true }
            },
            scales: {
                x: {
                    ticks: {
                        callback: function(value) {
                            return 'Rp' + (value / 1000000).toFixed(0) + 'M';
                        }
                    }
                }
            }
        }
    });

    // Doughnut Chart - Status
    const ctx3 = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx3, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($status_labels); ?>,
            datasets: [{
                data: <?= json_encode($status_values); ?>,
                backgroundColor: ['#dc3545', '#ffc107', '#198754'],
                borderWidth: 3,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800 },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 15, font: { size: 11, weight: 'bold' } }
                }
            }
        }
    });

    // Check for notification messages from URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('pesan')) {
        showToast(urlParams.get('pesan'), 'success');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>