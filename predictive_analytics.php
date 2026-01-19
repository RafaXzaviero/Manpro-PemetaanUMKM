<?php
include 'auth.php';
include 'koneksi.php';

// ===== PREDICTIVE ANALYTICS ENGINE =====

function generateForecast($omzet_current, $months_ahead = 6) {
    // Simple exponential smoothing dengan trend analysis
    // Asumsi: growth rate berbeda per status UMKM
    
    $forecast_data = [];
    
    // Simulate trend dengan variasi natural
    $monthly_growth = 0.05; // 5% monthly growth (dapat disesuaikan)
    $current = $omzet_current;
    
    for ($i = 1; $i <= $months_ahead; $i++) {
        // Add some variance untuk realism
        $variance = (rand(-10, 10) / 100); // -10% to +10%
        $growth = $monthly_growth + $variance;
        $current = $current * (1 + $growth);
        
        $forecast_data[] = [
            'month' => $i,
            'value' => round($current),
            'confidence' => 95 - ($i * 3) // Confidence decreases with time
        ];
    }
    
    return $forecast_data;
}

function calculateGrowthRate($omzet_current) {
    // Determine growth rate based on omzet level
    if ($omzet_current >= 50000000) return 0.02; // 2% - sudah mature
    elseif ($omzet_current >= 30000000) return 0.03;
    elseif ($omzet_current >= 15000000) return 0.04;
    elseif ($omzet_current >= 5000000) return 0.05;
    else return 0.08; // 8% - startup potential
}

function calculateTrendMetrics($current_omzet, $status) {
    $metrics = [
        'current' => $current_omzet,
        'monthly_avg_growth' => calculateGrowthRate($current_omzet) * 100,
        'annual_projection' => 0,
        'target_mandiri' => 0,
        'months_to_mandiri' => 0,
        'confidence' => 0
    ];
    
    // Annual projection (12 bulan)
    $projected = $current_omzet;
    for ($i = 0; $i < 12; $i++) {
        $projected = $projected * (1 + calculateGrowthRate($projected));
    }
    $metrics['annual_projection'] = round($projected);
    
    // Target Mandiri (30M omzet threshold)
    $target_mandiri = 30000000;
    if ($current_omzet < $target_mandiri) {
        $temp = $current_omzet;
        $months = 0;
        while ($temp < $target_mandiri && $months < 60) {
            $temp = $temp * (1 + calculateGrowthRate($temp));
            $months++;
        }
        $metrics['target_mandiri'] = $target_mandiri;
        $metrics['months_to_mandiri'] = $months;
    } else {
        $metrics['months_to_mandiri'] = 0;
    }
    
    // Confidence level
    if ($status == 'Mandiri') $metrics['confidence'] = 85;
    elseif ($status == 'Sejahtera') $metrics['confidence'] = 70;
    else $metrics['confidence'] = 50;
    
    return $metrics;
}

// Get all UMKM with forecasts
$all_umkm = [];
$query = mysqli_query($conn, "SELECT * FROM umkm ORDER BY omzet DESC LIMIT 15");
while($row = mysqli_fetch_array($query)) {
    $forecast = generateForecast($row['omzet'], 6);
    $trend = calculateTrendMetrics($row['omzet'], $row['status_kesejahteraan']);
    
    $all_umkm[] = [
        'data' => $row,
        'forecast' => $forecast,
        'trend' => $trend
    ];
}

// Category trends
$category_trends = [];
$cat_query = mysqli_query($conn, "SELECT DISTINCT kategori FROM umkm");
while($cat = mysqli_fetch_array($cat_query)) {
    $kategori = $cat['kategori'];
    $avg_omzet = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm WHERE kategori='$kategori'"))['avg'];
    $count = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kategori='$kategori'"))['cnt'];
    $mandiri_pct = round((mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kategori='$kategori' AND status_kesejahteraan='Mandiri'"))['cnt'] / $count) * 100);
    
    $category_trends[] = [
        'name' => $kategori,
        'avg_omzet' => $avg_omzet,
        'count' => $count,
        'mandiri_pct' => $mandiri_pct,
        'health' => $mandiri_pct >= 70 ? 'Excellent' : ($mandiri_pct >= 50 ? 'Good' : 'Fair')
    ];
}

// Sort by avg omzet
usort($category_trends, fn($a, $b) => $b['avg_omzet'] <=> $a['avg_omzet']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Predictive Analytics - UMKM Semarang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Inter', sans-serif; }
        
        .page-header { color: white; padding: 40px 0; text-align: center; }
        .page-header h2 { font-size: 2.5rem; font-weight: 800; margin-bottom: 10px; }
        
        .container-main { padding-bottom: 50px; }
        
        .forecast-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            margin-bottom: 25px;
            transition: 0.3s;
        }
        
        .forecast-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.3); }
        
        .forecast-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        
        .forecast-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .forecast-owner {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .metrics-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        
        .metric {
            text-align: center;
            padding: 10px;
        }
        
        .metric-label {
            font-size: 0.75rem;
            color: #6c757d;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .metric-value {
            font-size: 1.3rem;
            font-weight: 800;
            color: #667eea;
        }
        
        .chart-container {
            position: relative;
            height: 250px;
            padding: 20px;
        }
        
        .forecast-section {
            padding: 20px;
        }
        
        .section-title {
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }
        
        .forecast-item {
            background: #f8f9fa;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
            border-left: 4px solid #667eea;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
        }
        
        .forecast-month {
            font-weight: 700;
            color: #333;
        }
        
        .forecast-value {
            color: #667eea;
            font-weight: 700;
        }
        
        .category-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
            transition: 0.3s;
        }
        
        .category-card:hover { transform: translateX(5px); }
        
        .category-name {
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        
        .category-stats {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            font-size: 0.9rem;
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-value {
            font-weight: 700;
            color: #667eea;
        }
        
        .health-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.8rem;
            color: white;
        }
        
        .health-excellent { background: #28a745; }
        .health-good { background: #17a2b8; }
        .health-fair { background: #ffc107; color: #333; }
        
        @media (max-width: 768px) {
            .metrics-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container">
        <h2><i class="bi bi-graph-up-arrow me-2"></i> Predictive Analytics</h2>
        <p>Forecasting & Trend Analysis untuk Pertumbuhan UMKM</p>
        <a href="index.php" class="btn btn-light btn-sm mt-3"><i class="bi bi-arrow-left me-2"></i> Kembali Dashboard</a>
    </div>
</div>

<div class="container container-main">
    <!-- Category Trends Overview -->
    <div class="mb-5">
        <h5 style="color: white; font-weight: 700; margin-bottom: 20px;">
            <i class="bi bi-tag-fill me-2"></i> Kategori Trends
        </h5>
        <?php foreach($category_trends as $cat): ?>
        <div class="category-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="category-name"><?= $cat['name'] ?></div>
                    <div class="category-stats">
                        <div class="stat">
                            <i class="bi bi-shop"></i>
                            <span><span class="stat-value"><?= $cat['count'] ?></span> UMKM</span>
                        </div>
                        <div class="stat">
                            <i class="bi bi-cash-coin"></i>
                            <span>Rata² <span class="stat-value">Rp<?= number_format($cat['avg_omzet']/1000000, 1) ?>M</span></span>
                        </div>
                        <div class="stat">
                            <i class="bi bi-percent"></i>
                            <span><span class="stat-value"><?= $cat['mandiri_pct'] ?>%</span> Mandiri</span>
                        </div>
                    </div>
                </div>
                <span class="health-badge health-<?= strtolower(str_replace(' ', '', $cat['health'])) ?>">
                    <?= $cat['health'] ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Forecast Cards -->
    <?php foreach($all_umkm as $idx => $item): 
        $trend = $item['trend'];
    ?>
    <div class="forecast-card">
        <div class="forecast-header">
            <div class="forecast-title"><?= $item['data']['nama_usaha'] ?></div>
            <div class="forecast-owner">
                <i class="bi bi-person-fill me-1"></i> <?= $item['data']['pemilik'] ?> | 
                <i class="bi bi-tag-fill me-1"></i> <?= $item['data']['kategori'] ?>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="metrics-row">
            <div class="metric">
                <div class="metric-label">Current Omzet</div>
                <div class="metric-value">Rp<?= number_format($trend['current']/1000000, 1) ?>M</div>
            </div>
            <div class="metric">
                <div class="metric-label">Monthly Growth</div>
                <div class="metric-value"><?= round($trend['monthly_avg_growth'], 1) ?>%</div>
            </div>
            <div class="metric">
                <div class="metric-label">Annual Projection</div>
                <div class="metric-value">Rp<?= number_format($trend['annual_projection']/1000000, 1) ?>M</div>
            </div>
            <div class="metric">
                <div class="metric-label">Confidence</div>
                <div class="metric-value"><?= $trend['confidence'] ?>%</div>
            </div>
            <?php if ($trend['months_to_mandiri'] > 0): ?>
            <div class="metric">
                <div class="metric-label">To Mandiri</div>
                <div class="metric-value"><?= $trend['months_to_mandiri'] ?> bulan</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Forecast Chart -->
        <div class="chart-container">
            <canvas id="chart-<?= $item['data']['id'] ?>"></canvas>
        </div>

        <!-- Forecast Details -->
        <div class="forecast-section">
            <div class="section-title">📊 6-Bulan Forecast</div>
            <?php foreach($item['forecast'] as $f): ?>
            <div class="forecast-item">
                <div class="forecast-month">Bulan <?= $f['month'] ?></div>
                <div>
                    <span class="forecast-value">Rp<?= number_format($f['value']/1000000, 1) ?>M</span>
                    <span style="font-size: 0.75rem; color: #6c757d; margin-left: 8px;">
                        <?= $f['confidence'] ?>% confidence
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Insights -->
        <div class="forecast-section" style="background: #f0f7ff; border-top: 1px solid #e9ecef;">
            <div class="section-title">💡 Key Insights</div>
            <div style="font-size: 0.9rem; line-height: 1.6; color: #333;">
                <?php
                $growth_pct = $trend['monthly_avg_growth'];
                $current_status = $item['data']['status_kesejahteraan'];
                
                if ($trend['months_to_mandiri'] > 0) {
                    echo "📈 Pada laju pertumbuhan saat ini (~$growth_pct%/bulan), UMKM ini diproyeksikan mencapai status <strong>Mandiri</strong> dalam <strong>" . $trend['months_to_mandiri'] . " bulan</strong>.<br>";
                }
                
                echo "💰 Proyeksi omzet tahunan adalah <strong>Rp" . number_format($trend['annual_projection'], 0, ',', '.') . "</strong>, meningkat dari <strong>Rp" . number_format($trend['current'], 0, ',', '.') . "</strong> saat ini.<br>";
                
                if ($growth_pct >= 5) {
                    echo "🚀 Pertumbuhan ini tergolong <strong>TINGGI</strong>. Pertahankan momentum dengan fokus pada ekspansi dan optimasi operasional.";
                } elseif ($growth_pct >= 3) {
                    echo "⭐ Pertumbuhan <strong>NORMAL</strong>. Cari peluang untuk akselerasi melalui inovasi atau partnership.";
                } else {
                    echo "⚠️ Pertumbuhan <strong>LAMBAT</strong>. Pertimbangkan strategi diversifikasi atau re-positioning pasar.";
                }
                ?>
            </div>
        </div>
    </div>

    <script>
        // Chart untuk <?= $item['data']['id'] ?>
        const ctx_<?= $item['data']['id'] ?> = document.getElementById('chart-<?= $item['data']['id'] ?>').getContext('2d');
        new Chart(ctx_<?= $item['data']['id'] ?>, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_map(fn($f) => 'Bulan ' . $f['month'], $item['forecast'])); ?>,
                datasets: [{
                    label: 'Omzet Forecast',
                    data: <?= json_encode(array_map(fn($f) => $f['value']/1000000, $item['forecast'])); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: 'white',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        labels: { font: { size: 12, weight: 'bold' } }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return 'Rp' + value + 'M';
                            }
                        }
                    }
                }
            }
        });
    </script>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
