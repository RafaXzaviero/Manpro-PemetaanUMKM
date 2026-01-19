<?php
include 'auth.php';
include 'koneksi.php';

// ===== RISK & HEALTH SCORING ENGINE =====

function calculateHealthScore($umkm_id, $omzet, $status, $kecamatan) {
    global $conn;
    
    $health_metrics = [];
    
    // 1. FINANCIAL HEALTH (0-25 poin)
    $financial_score = 0;
    if ($omzet >= 30000000) $financial_score = 25;
    elseif ($omzet >= 15000000) $financial_score = 20;
    elseif ($omzet >= 5000000) $financial_score = 15;
    elseif ($omzet >= 1000000) $financial_score = 10;
    else $financial_score = 5;
    
    $health_metrics['financial'] = [
        'score' => $financial_score,
        'status' => $financial_score >= 20 ? 'Excellent' : ($financial_score >= 15 ? 'Good' : 'Fair'),
        'indicator' => $omzet
    ];
    
    // 2. OPERATIONAL HEALTH (0-25 poin)
    $operational_score = 0;
    if ($status == 'Mandiri') $operational_score = 25;
    elseif ($status == 'Sejahtera') $operational_score = 15;
    else $operational_score = 8;
    
    $health_metrics['operational'] = [
        'score' => $operational_score,
        'status' => $status,
        'indicator' => $status == 'Mandiri' ? 'Fully Operational' : ($status == 'Sejahtera' ? 'Semi Operational' : 'Limited Operations')
    ];
    
    // 3. MARKET STABILITY (0-25 poin)
    // Bandingkan dengan rata-rata kategori
    $kategori = mysqli_fetch_array(mysqli_query($conn, "SELECT kategori FROM umkm WHERE id='$umkm_id'"))['kategori'];
    
    $cat_avg = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm WHERE kategori='$kategori'"))['avg'];
    $cat_count = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kategori='$kategori'"))['cnt'];
    
    $market_score = 0;
    $omzet_ratio = $cat_avg > 0 ? ($omzet / $cat_avg) : 0;
    
    if ($omzet_ratio >= 1.3) $market_score = 25;
    elseif ($omzet_ratio >= 1.0) $market_score = 20;
    elseif ($omzet_ratio >= 0.7) $market_score = 15;
    elseif ($omzet_ratio >= 0.4) $market_score = 10;
    else $market_score = 5;
    
    $health_metrics['market'] = [
        'score' => $market_score,
        'status' => $omzet_ratio >= 1.2 ? 'Strong' : ($omzet_ratio >= 0.8 ? 'Stable' : 'Weak'),
        'indicator' => round($omzet_ratio * 100) . '% vs category avg'
    ];
    
    // 4. REGIONAL POSITIONING (0-25 poin)
    $region_avg = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm WHERE kecamatan='$kecamatan'"))['avg'];
    $region_count = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kecamatan='$kecamatan'"))['cnt'];
    
    $regional_score = 0;
    $region_ratio = $region_avg > 0 ? ($omzet / $region_avg) : 0;
    
    if ($region_ratio >= 1.4) $regional_score = 25;
    elseif ($region_ratio >= 1.0) $regional_score = 20;
    elseif ($region_ratio >= 0.6) $regional_score = 15;
    elseif ($region_ratio >= 0.3) $regional_score = 10;
    else $regional_score = 5;
    
    $health_metrics['regional'] = [
        'score' => $regional_score,
        'status' => $region_ratio >= 1.2 ? 'Top Performer' : ($region_ratio >= 0.8 ? 'Average' : 'Below Average'),
        'indicator' => round($region_ratio * 100) . '% vs region avg'
    ];
    
    $total_health = $financial_score + $operational_score + $market_score + $regional_score;
    
    return [
        'total' => round($total_health, 1),
        'metrics' => $health_metrics,
        'level' => getHealthLevel($total_health),
        'risk_level' => calculateRiskLevel($total_health, $omzet, $status)
    ];
}

function getHealthLevel($score) {
    if ($score >= 90) return ['🟢 Excellent', 'success', 'Kondisi bisnis sangat sehat'];
    elseif ($score >= 75) return ['🔵 Good', 'info', 'Kondisi bisnis baik'];
    elseif ($score >= 60) return ['🟡 Fair', 'warning', 'Kondisi bisnis cukup'];
    elseif ($score >= 40) return ['🟠 Poor', 'secondary', 'Kondisi bisnis perlu perhatian'];
    else return ['🔴 Critical', 'danger', 'Kondisi bisnis sangat kritis'];
}

function calculateRiskLevel($health_score, $omzet, $status) {
    $risk_score = 100 - $health_score; // Inverse
    
    $risk_factors = [];
    
    // Risk factor 1: Low omzet
    if ($omzet < 5000000) {
        $risk_factors[] = 'Omzet sangat rendah';
    }
    
    // Risk factor 2: Poor status
    if ($status == 'Pra-Sejahtera') {
        $risk_factors[] = 'Status kesejahteraan minimal';
    }
    
    // Risk factor 3: Low health
    if ($health_score < 60) {
        $risk_factors[] = 'Health score menurun';
    }
    
    $risk_level = $risk_score >= 60 ? 'CRITICAL' : ($risk_score >= 40 ? 'HIGH' : ($risk_score >= 25 ? 'MEDIUM' : 'LOW'));
    $risk_color = $risk_level == 'CRITICAL' ? 'danger' : ($risk_level == 'HIGH' ? 'warning' : ($risk_level == 'MEDIUM' ? 'secondary' : 'success'));
    
    return [
        'level' => $risk_level,
        'score' => $risk_score,
        'color' => $risk_color,
        'factors' => $risk_factors
    ];
}

// Get all UMKM with health scores
$all_umkm = [];
$query = mysqli_query($conn, "SELECT * FROM umkm ORDER BY omzet DESC");
while($row = mysqli_fetch_array($query)) {
    $health = calculateHealthScore($row['id'], $row['omzet'], $row['status_kesejahteraan'], $row['kecamatan']);
    $all_umkm[] = [
        'data' => $row,
        'health' => $health
    ];
}

// Sort by health score
usort($all_umkm, function($a, $b) {
    return $b['health']['total'] <=> $a['health']['total'];
});

// Statistics
$critical_count = count(array_filter($all_umkm, fn($u) => $u['health']['risk_level']['level'] == 'CRITICAL'));
$high_risk_count = count(array_filter($all_umkm, fn($u) => $u['health']['risk_level']['level'] == 'HIGH'));
$excellent_count = count(array_filter($all_umkm, fn($u) => $u['health']['total'] >= 90));
$critical_health = count(array_filter($all_umkm, fn($u) => $u['health']['total'] < 40));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risk & Health Analytics - UMKM Semarang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Inter', sans-serif; }
        
        .page-header { color: white; padding: 40px 0; text-align: center; }
        .page-header h2 { font-size: 2.5rem; font-weight: 800; margin-bottom: 10px; }
        
        .container-main { padding-bottom: 50px; }
        
        /* Alert Cards */
        .alert-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
            transition: 0.3s;
        }
        
        .alert-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        
        .alert-card-header {
            padding: 20px;
            color: white;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .alert-card.critical .alert-card-header { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }
        .alert-card.high .alert-card-header { background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: #333; }
        .alert-card.medium .alert-card-header { background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%); }
        .alert-card.low .alert-card-header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        
        .alert-count { font-size: 2rem; font-weight: 800; }
        
        .health-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            margin-bottom: 25px;
            transition: 0.3s;
        }
        
        .health-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.3); }
        
        .health-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            display: flex;
            justify-content: space-between;
            align-items: start;
        }
        
        .health-score-main {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1;
        }
        
        .health-level-badge {
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.9rem;
            background: rgba(255,255,255,0.2);
            border: 2px solid white;
            color: white;
        }
        
        .health-metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .metric-box {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #1e3c72;
        }
        
        .metric-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #1e3c72;
            margin-bottom: 5px;
        }
        
        .metric-label {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 600;
        }
        
        .umkm-info {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .umkm-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .umkm-details {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            font-size: 0.9rem;
        }
        
        .detail-tag {
            background: #f0f2f5;
            padding: 6px 12px;
            border-radius: 20px;
            color: #333;
            font-weight: 500;
        }
        
        .risk-section {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .risk-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        
        .risk-title {
            font-weight: 700;
            color: #333;
        }
        
        .risk-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            color: white;
        }
        
        .risk-badge.critical { background: #dc3545; }
        .risk-badge.high { background: #ffc107; color: #333; }
        .risk-badge.medium { background: #6c757d; }
        .risk-badge.low { background: #28a745; }
        
        .risk-factors {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .risk-factor {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            color: #dc3545;
        }
        
        .risk-factor:last-child { margin-bottom: 0; }
        
        .recommendations-section {
            padding: 20px;
            background: #f0f7ff;
            border-radius: 0 0 15px 15px;
        }
        
        .rec-title {
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        
        .rec-item {
            background: white;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 8px;
            border-left: 3px solid #2a5298;
            color: #333;
        }
        
        .stat-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 600;
            margin-top: 8px;
        }
        
        @media (max-width: 768px) {
            .health-metrics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .health-score-main {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container">
        <h2><i class="bi bi-heart-pulse-fill me-2"></i> Risk & Health Analytics</h2>
        <p>Monitoring Kesehatan dan Penilaian Risiko UMKM Semarang</p>
        <a href="index.php" class="btn btn-light btn-sm mt-3"><i class="bi bi-arrow-left me-2"></i> Kembali Dashboard</a>
    </div>
</div>

<div class="container container-main">
    <!-- Alert Section -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="alert-card critical">
                <div class="alert-card-header">
                    <div>⚠️ CRITICAL RISK</div>
                    <div class="alert-count"><?= $critical_count ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert-card high">
                <div class="alert-card-header">
                    <div>⚡ HIGH RISK</div>
                    <div class="alert-count"><?= $high_risk_count ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert-card low">
                <div class="alert-card-header">
                    <div>✓ HEALTHY</div>
                    <div class="alert-count"><?= $excellent_count ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="alert-card medium">
                <div class="alert-card-header">
                    <div>⚠ CRITICAL HEALTH</div>
                    <div class="alert-count"><?= $critical_health ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Health Score Cards -->
    <div class="row">
        <div class="col-lg-12">
            <?php foreach($all_umkm as $idx => $item): 
                $risk = $item['health']['risk_level'];
                $h = $item['health'];
            ?>
            <div class="health-card">
                <div class="health-header">
                    <div>
                        <div style="font-size: 0.9rem; color: rgba(255,255,255,0.9); margin-bottom: 8px;">
                            #<?= $idx + 1 ?> HEALTH SCORE
                        </div>
                        <div class="health-score-main"><?= $h['total'] ?>/100</div>
                    </div>
                    <div class="text-end">
                        <div class="health-level-badge"><?= $h['level'][0] ?></div>
                        <div style="font-size: 0.8rem; color: rgba(255,255,255,0.8); margin-top: 10px;">
                            <?= $h['level'][2] ?>
                        </div>
                    </div>
                </div>

                <!-- Metrics -->
                <div class="health-metrics-grid">
                    <div class="metric-box">
                        <div class="metric-value"><?= $h['metrics']['financial']['score'] ?></div>
                        <div class="metric-label">Financial Health</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-value"><?= $h['metrics']['operational']['score'] ?></div>
                        <div class="metric-label">Operational</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-value"><?= $h['metrics']['market']['score'] ?></div>
                        <div class="metric-label">Market Position</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-value"><?= $h['metrics']['regional']['score'] ?></div>
                        <div class="metric-label">Regional Rank</div>
                    </div>
                </div>

                <!-- UMKM Info -->
                <div class="umkm-info">
                    <div class="umkm-name"><?= $item['data']['nama_usaha'] ?></div>
                    <div class="umkm-details">
                        <span class="detail-tag"><i class="bi bi-person-fill me-1"></i> <?= $item['data']['pemilik'] ?></span>
                        <span class="detail-tag"><i class="bi bi-tag-fill me-1"></i> <?= $item['data']['kategori'] ?></span>
                        <span class="detail-tag"><i class="bi bi-geo-alt-fill me-1"></i> <?= $item['data']['kecamatan'] ?></span>
                        <span class="detail-tag"><i class="bi bi-cash-coin me-1"></i> Rp <?= number_format($item['data']['omzet'], 0, ',', '.') ?></span>
                        <span class="detail-tag"><i class="bi bi-shield-check me-1"></i> <?= $item['data']['status_kesejahteraan'] ?></span>
                    </div>
                </div>

                <!-- Metrics Details -->
                <div class="risk-section">
                    <div style="font-weight: 700; color: #333; margin-bottom: 15px;">📊 Detailed Metrics</div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #198754;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Financial</div>
                                <div style="font-size: 1.3rem; font-weight: 800; color: #198754;"><?= $h['metrics']['financial']['status'] ?></div>
                                <div style="font-size: 0.75rem; color: #6c757d; margin-top: 5px;">Rp <?= number_format($h['metrics']['financial']['indicator'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #0dcaf0;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Operational</div>
                                <div style="font-size: 1rem; font-weight: 800; color: #0dcaf0;"><?= $h['metrics']['operational']['indicator'] ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #ffc107;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Market Position</div>
                                <div style="font-size: 1rem; font-weight: 800; color: #ffc107;"><?= $h['metrics']['market']['status'] ?></div>
                                <div style="font-size: 0.75rem; color: #6c757d; margin-top: 5px;"><?= $h['metrics']['market']['indicator'] ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #667eea;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Regional</div>
                                <div style="font-size: 1rem; font-weight: 800; color: #667eea;"><?= $h['metrics']['regional']['status'] ?></div>
                                <div style="font-size: 0.75rem; color: #6c757d; margin-top: 5px;"><?= $h['metrics']['regional']['indicator'] ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Risk Assessment -->
                <div class="risk-section">
                    <div class="risk-header">
                        <div class="risk-title">⚠️ Risk Assessment</div>
                        <div class="risk-badge <?= strtolower($risk['level']) ?>">
                            <?= $risk['level'] ?> RISK
                        </div>
                    </div>
                    
                    <?php if (count($risk['factors']) > 0): ?>
                    <div class="risk-factors">
                        <?php foreach($risk['factors'] as $factor): ?>
                        <div class="risk-factor">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <?= $factor ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; font-size: 0.9rem;">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Semua faktor risiko dalam kondisi baik
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recommendations -->
                <div class="recommendations-section">
                    <div class="rec-title">💡 Recommended Actions</div>
                    <?php
                    $recommendations = [];
                    
                    if ($risk['level'] == 'CRITICAL') {
                        $recommendations[] = '🚨 Prioritas utama: Cari solusi pembiayaan darurat';
                        $recommendations[] = '📞 Hubungi tim pendampingan intensif';
                        $recommendations[] = '💼 Audit operasional menyeluruh diperlukan';
                    } elseif ($risk['level'] == 'HIGH') {
                        $recommendations[] = '⚡ Tingkatkan monitoring cashflow mingguan';
                        $recommendations[] = '📊 Lakukan efisiensi operasional';
                        $recommendations[] = '🤝 Cari partnership strategis';
                    } else {
                        $recommendations[] = '✅ Lanjutkan tren pertumbuhan saat ini';
                        $recommendations[] = '🎯 Fokus pada ekspansi pasar';
                        $recommendations[] = '📈 Optimalkan profitabilitas';
                    }
                    
                    foreach($recommendations as $rec):
                    ?>
                    <div class="rec-item"><?= $rec ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
