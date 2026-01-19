<?php
include 'auth.php';
include 'koneksi.php';

// ===== GROWTH ADVISOR ENGINE: Multiple Metrics Scoring =====

function calculateGrowthScore($umkm_id, $omzet, $status, $kategori, $kecamatan) {
    global $conn;
    
    // 1. OMZET METRIC (0-30 poin)
    $omzet_score = 0;
    if ($omzet >= 50000000) $omzet_score = 30;
    elseif ($omzet >= 30000000) $omzet_score = 25;
    elseif ($omzet >= 15000000) $omzet_score = 20;
    elseif ($omzet >= 5000000) $omzet_score = 10;
    else $omzet_score = 5;
    
    // 2. STATUS METRIC (0-20 poin)
    $status_score = 0;
    if ($status == 'Mandiri') $status_score = 20;
    elseif ($status == 'Sejahtera') $status_score = 10;
    else $status_score = 5;
    
    // 3. MARKET DENSITY (0-20 poin)
    $kategori_count = mysqli_fetch_array(
        mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kategori='$kategori'")
    )['cnt'];
    
    $market_score = 0;
    if ($kategori_count <= 2) $market_score = 20; // Low competition = high growth potential
    elseif ($kategori_count <= 5) $market_score = 15;
    elseif ($kategori_count <= 10) $market_score = 10;
    else $market_score = 5;
    
    // 4. REGIONAL OPPORTUNITY (0-15 poin)
    $region_count = mysqli_fetch_array(
        mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kecamatan='$kecamatan'")
    )['cnt'];
    
    $avg_omzet_region = mysqli_fetch_array(
        mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm WHERE kecamatan='$kecamatan'")
    )['avg'];
    
    $region_score = 0;
    $omzet_vs_regional = ($avg_omzet_region > 0) ? ($omzet / $avg_omzet_region) : 0;
    
    if ($omzet_vs_regional >= 1.5) $region_score = 15; // Above average di region
    elseif ($omzet_vs_regional >= 1.0) $region_score = 12;
    elseif ($omzet_vs_regional >= 0.5) $region_score = 8;
    else $region_score = 4;
    
    // 5. CATEGORY GROWTH POTENTIAL (0-15 poin)
    $cat_avg_omzet = mysqli_fetch_array(
        mysqli_query($conn, "SELECT AVG(omzet) as avg FROM umkm WHERE kategori='$kategori'")
    )['avg'];
    
    $cat_mandiri_percent = (mysqli_fetch_array(
        mysqli_query($conn, "SELECT COUNT(*) as cnt FROM umkm WHERE kategori='$kategori' AND status_kesejahteraan='Mandiri'")
    )['cnt'] / $kategori_count) * 100;
    
    $category_score = 0;
    if ($cat_mandiri_percent >= 70) $category_score = 15;
    elseif ($cat_mandiri_percent >= 50) $category_score = 12;
    elseif ($cat_mandiri_percent >= 30) $category_score = 8;
    else $category_score = 4;
    
    $total_score = $omzet_score + $status_score + $market_score + $region_score + $category_score;
    
    return [
        'total' => round($total_score, 1),
        'omzet_score' => $omzet_score,
        'status_score' => $status_score,
        'market_score' => $market_score,
        'region_score' => $region_score,
        'category_score' => $category_score,
        'kategori_count' => $kategori_count,
        'region_count' => $region_count,
        'omzet_vs_regional' => round($omzet_vs_regional, 2),
        'cat_mandiri_percent' => round($cat_mandiri_percent, 1),
        'avg_omzet_region' => $avg_omzet_region
    ];
}

// Generate recommendations based on score
function generateRecommendations($score, $omzet, $status, $kategori, $region_score_data) {
    $recommendations = [];
    
    if ($score['total'] >= 80) {
        $recommendations[] = [
            'icon' => 'rocket-fill',
            'title' => 'Akselerator Pertumbuhan',
            'desc' => 'UMKM siap untuk ekspansi. Pertimbangkan akses ke pasar digital dan diversifikasi produk.',
            'action' => 'Daftarkan ke program akselerasi bisnis regional'
        ];
        $recommendations[] = [
            'icon' => 'globe',
            'title' => 'Ekspor & Global Reach',
            'desc' => 'Omzet sudah mencukupi untuk go regional/nasional',
            'action' => 'Ikuti training export & branding internasional'
        ];
    }
    elseif ($score['total'] >= 60) {
        $recommendations[] = [
            'icon' => 'trending-up',
            'title' => 'Optimasi Operasional',
            'desc' => 'Fokus pada efisiensi dan peningkatan margin keuntungan',
            'action' => 'Training manajemen keuangan & produktivitas'
        ];
        $recommendations[] = [
            'icon' => 'graph-up',
            'title' => 'Market Expansion',
            'desc' => 'Pasar lokal masih terbuka untuk pertumbuhan',
            'action' => 'Strategi marketing digital & social media'
        ];
    }
    else {
        $recommendations[] = [
            'icon' => 'lightbulb-fill',
            'title' => 'Inovasi Produk',
            'desc' => 'Diversifikasi produk untuk menarik pasar lebih luas',
            'action' => 'R&D support & design thinking workshop'
        ];
        $recommendations[] = [
            'icon' => 'cash-coin',
            'title' => 'Akses Pembiayaan',
            'desc' => 'Butuh modal untuk scale up operasional',
            'action' => 'Akses ke skema kredit mikro dan modal ventura'
        ];
        $recommendations[] = [
            'icon' => 'people-fill',
            'title' => 'Mentorship Program',
            'desc' => 'Match dengan mentor dari UMKM mandiri sejenis',
            'action' => 'Join peer learning & mentorship network'
        ];
    }
    
    return $recommendations;
}

// Get growth level label
function getGrowthLevel($score) {
    if ($score >= 85) return ['🚀 BOOSTER', 'success', 'Siap ekspansi & akselerasi'];
    elseif ($score >= 70) return ['⭐ GROWTH', 'info', 'Potensi pertumbuhan tinggi'];
    elseif ($score >= 55) return ['📈 DEVELOPING', 'warning', 'Sedang berkembang'];
    elseif ($score >= 40) return ['🔧 EMERGING', 'secondary', 'Tahap awal pertumbuhan'];
    else return ['💪 STARTER', 'danger', 'Butuh support intensif'];
}

$all_umkm = [];
$query = mysqli_query($conn, "SELECT * FROM umkm ORDER BY omzet DESC");
while($row = mysqli_fetch_array($query)) {
    $score = calculateGrowthScore($row['id'], $row['omzet'], $row['status_kesejahteraan'], $row['kategori'], $row['kecamatan']);
    $all_umkm[] = [
        'data' => $row,
        'score' => $score,
        'level' => getGrowthLevel($score['total'])
    ];
}

// Sort by growth score
usort($all_umkm, function($a, $b) {
    return $b['score']['total'] <=> $a['score']['total'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Growth Advisor - AI Growth Intelligence</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Inter', sans-serif; }
        .page-header { color: white; padding: 40px 0; text-align: center; }
        .page-header h2 { font-size: 2.5rem; font-weight: 800; margin-bottom: 10px; }
        .page-header p { font-size: 1.1rem; opacity: 0.9; }
        
        .container-main { padding-bottom: 50px; }
        
        /* Growth Score Card */
        .growth-card { 
            background: white; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
            overflow: hidden;
            transition: 0.3s;
            margin-bottom: 25px;
        }
        .growth-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.3); }
        
        .growth-score-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            display: flex;
            justify-content: space-between;
            align-items: start;
        }
        
        .growth-score-value {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1;
        }
        
        .growth-level-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 0.9rem;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid white;
        }
        
        .growth-metrics {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .metric-item {
            text-align: center;
        }
        
        .metric-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #667eea;
        }
        
        .metric-label {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 5px;
            font-weight: 600;
        }
        
        .umkm-info {
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .umkm-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
        }
        
        .umkm-details {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6c757d;
        }
        
        .detail-item strong { color: #333; }
        
        .recommendation-section {
            padding: 25px;
        }
        
        .recommendation-title {
            font-size: 1rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }
        
        .recommendation-item {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 8px;
            transition: 0.3s;
        }
        
        .recommendation-item:hover {
            background: #f0f2f5;
            border-left-color: #764ba2;
        }
        
        .rec-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
            color: #667eea;
        }
        
        .rec-title {
            font-weight: 700;
            color: #333;
            font-size: 0.95rem;
            margin-bottom: 5px;
        }
        
        .rec-desc {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 8px;
        }
        
        .rec-action {
            background: #667eea;
            color: white;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .rec-action:hover {
            background: #764ba2;
            text-decoration: none;
            color: white;
        }
        
        /* Ranking Badge */
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-weight: 800;
            font-size: 0.9rem;
            color: white;
            margin-right: 10px;
        }
        
        .rank-1 { background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); }
        .rank-2 { background: linear-gradient(135deg, #C0C0C0 0%, #808080 100%); }
        .rank-3 { background: linear-gradient(135deg, #CD7F32 0%, #8B4513 100%); }
        .rank-other { background: #667eea; }
        
        .progress-bar-custom {
            height: 8px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
        }
        
        @media (max-width: 768px) {
            .growth-metrics {
                grid-template-columns: repeat(3, 1fr);
            }
            .growth-score-value {
                font-size: 2.5rem;
            }
            .umkm-details {
                flex-direction: column;
                gap: 8px;
            }
        }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container">
        <h2><i class="bi bi-rocket-takeoff-fill me-2"></i> Growth Advisor</h2>
        <p>AI-Powered Intelligence untuk Pertumbuhan Bisnis UMKM</p>
        <a href="index.php" class="btn btn-light btn-sm mt-3"><i class="bi bi-arrow-left me-2"></i> Kembali Dashboard</a>
    </div>
</div>

<div class="container container-main">
    <div class="row">
        <div class="col-lg-12">
            <!-- Summary Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card bg-white border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div style="font-size: 2rem; font-weight: 800; color: #667eea;">
                                <?php echo count(array_filter($all_umkm, fn($u) => $u['score']['total'] >= 80)); ?>
                            </div>
                            <small class="text-muted">🚀 Booster Stage</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-white border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div style="font-size: 2rem; font-weight: 800; color: #0dcaf0;">
                                <?php echo count(array_filter($all_umkm, fn($u) => $u['score']['total'] >= 60 && $u['score']['total'] < 80)); ?>
                            </div>
                            <small class="text-muted">⭐ Growth Stage</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-white border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div style="font-size: 2rem; font-weight: 800; color: #ffc107;">
                                <?php echo count(array_filter($all_umkm, fn($u) => $u['score']['total'] >= 40 && $u['score']['total'] < 60)); ?>
                            </div>
                            <small class="text-muted">📈 Developing</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-white border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div style="font-size: 2rem; font-weight: 800; color: #dc3545;">
                                <?php echo count(array_filter($all_umkm, fn($u) => $u['score']['total'] < 40)); ?>
                            </div>
                            <small class="text-muted">💪 Starter</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Growth Cards - Top Performers -->
            <?php 
            $rank = 1;
            foreach($all_umkm as $item): 
                $rank_class = $rank == 1 ? 'rank-1' : ($rank == 2 ? 'rank-2' : ($rank == 3 ? 'rank-3' : 'rank-other'));
                $recommendations = generateRecommendations($item['score'], $item['data']['omzet'], $item['data']['status_kesejahteraan'], $item['data']['kategori'], $item['score']);
            ?>
            <div class="growth-card">
                <div class="growth-score-header">
                    <div>
                        <div style="font-size: 0.9rem; color: rgba(255,255,255,0.9); margin-bottom: 5px;">
                            <span class="rank-badge <?= $rank_class ?>">#<?= $rank ?></span>
                            GROWTH SCORE
                        </div>
                        <div class="growth-score-value"><?= $item['score']['total'] ?>/100</div>
                    </div>
                    <div class="text-end">
                        <div class="growth-level-badge"><?= $item['level'][0] ?></div>
                        <div style="font-size: 0.8rem; color: rgba(255,255,255,0.8); margin-top: 10px;">
                            <?= $item['level'][2] ?>
                        </div>
                    </div>
                </div>

                <!-- Metrics Breakdown -->
                <div class="growth-metrics">
                    <div class="metric-item">
                        <div class="metric-value"><?= $item['score']['omzet_score'] ?></div>
                        <div class="metric-label">Omzet Strength</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $item['score']['status_score'] ?></div>
                        <div class="metric-label">Status Level</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $item['score']['market_score'] ?></div>
                        <div class="metric-label">Market Position</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $item['score']['region_score'] ?></div>
                        <div class="metric-label">Regional Rank</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?= $item['score']['category_score'] ?></div>
                        <div class="metric-label">Category Potential</div>
                    </div>
                </div>

                <!-- UMKM Info -->
                <div class="umkm-info">
                    <div class="umkm-name"><?= $item['data']['nama_usaha'] ?></div>
                    <div class="umkm-details">
                        <div class="detail-item">
                            <i class="bi bi-person-fill"></i>
                            <strong><?= $item['data']['pemilik'] ?></strong>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-tag-fill"></i>
                            <strong><?= $item['data']['kategori'] ?></strong>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <strong><?= $item['data']['kecamatan'] ?></strong>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-cash-coin"></i>
                            <strong>Rp <?= number_format($item['data']['omzet'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-shield-check"></i>
                            <strong><?= $item['data']['status_kesejahteraan'] ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Key Insights -->
                <div style="padding: 20px 25px; background: #f8f9fa; border-bottom: 1px solid #e9ecef;">
                    <div style="font-size: 0.9rem; font-weight: 700; color: #333; margin-bottom: 12px;">📊 Key Insights</div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <div style="background: white; padding: 12px; border-radius: 8px; border-left: 3px solid #667eea;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Kompetitor Sejenis</div>
                                <div style="font-size: 1.3rem; font-weight: 800; color: #667eea;"><?= $item['score']['kategori_count'] ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: white; padding: 12px; border-radius: 8px; border-left: 3px solid #0dcaf0;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Posisi di Region</div>
                                <div style="font-size: 1.3rem; font-weight: 800; color: #0dcaf0;"><?= round($item['score']['omzet_vs_regional']*100, 0) ?>%</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: white; padding: 12px; border-radius: 8px; border-left: 3px solid #198754;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Kategori Mandiri</div>
                                <div style="font-size: 1.3rem; font-weight: 800; color: #198754;"><?= $item['score']['cat_mandiri_percent'] ?>%</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div style="background: white; padding: 12px; border-radius: 8px; border-left: 3px solid #ffc107;">
                                <div style="font-size: 0.8rem; color: #6c757d;">Rata² Regional</div>
                                <div style="font-size: 1rem; font-weight: 700; color: #ffc107;">Rp<?= number_format($item['score']['avg_omzet_region']/1000000, 1) ?>M</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recommendations -->
                <div class="recommendation-section">
                    <div class="recommendation-title">💡 Recommended Actions</div>
                    <div class="row g-3">
                        <?php foreach($recommendations as $rec): ?>
                        <div class="col-md-6">
                            <div class="recommendation-item">
                                <div class="rec-icon"><i class="bi bi-<?= $rec['icon'] ?>"></i></div>
                                <div class="rec-title"><?= $rec['title'] ?></div>
                                <div class="rec-desc"><?= $rec['desc'] ?></div>
                                <a href="#" class="rec-action"><?= $rec['action'] ?></a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php 
            $rank++;
            endforeach; 
            ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
