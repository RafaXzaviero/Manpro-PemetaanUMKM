<?php
include 'auth.php';
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data UMKM - Semarang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        .form-container { 
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px 15px 0 0;
            padding: 25px;
            color: white;
        }
        .form-header h5 {
            font-weight: 700;
            margin: 0;
            font-size: 1.5rem;
        }
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.8rem;
            font-size: 0.95rem;
        }
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px 15px;
            transition: 0.3s;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .form-control::placeholder {
            color: #adb5bd;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 600;
            transition: 0.3s;
            width: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 576px) {
            .form-row-2 {
                grid-template-columns: 1fr;
            }
        }
        .info-badge {
            background: #e3f2fd;
            border-left: 4px solid #667eea;
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .back-link {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
            transition: 0.3s;
        }
        .back-link:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <a href="index.php" class="back-link"><i class="bi bi-arrow-left-circle-fill"></i> Kembali ke Dashboard</a>
            
            <div class="form-container">
                <div class="form-header">
                    <h5><i class="bi bi-plus-circle-fill me-2"></i> Tambah Data UMKM Baru</h5>
                </div>

                <div class="p-5">
                    <div class="info-badge">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Tip:</strong> Isi semua kolom dengan data yang akurat untuk hasil analisis AI terbaik
                    </div>

                    <form action="proses_tambah.php" method="POST" id="formTambah">
                        <!-- Row 1: Nama & Pemilik -->
                        <div class="form-row-2 mb-4">
                            <div class="form-group">
                                <label class="form-label">Nama Usaha <span class="text-danger">*</span></label>
                                <input type="text" name="nama_usaha" class="form-control" required 
                                       placeholder="Contoh: Lumpia Semarang Enak">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nama Pemilik <span class="text-danger">*</span></label>
                                <input type="text" name="pemilik" class="form-control" required 
                                       placeholder="Nama lengkap pemilik">
                            </div>
                        </div>

                        <!-- Row 2: Kecamatan & Kategori -->
                        <div class="form-row-2 mb-4">
                            <div class="form-group">
                                <label class="form-label">Kecamatan <span class="text-danger">*</span></label>
                                <select name="kecamatan" class="form-select" required>
                                    <option value="">-- Pilih Kecamatan --</option>
                                    <option value="Semarang Tengah">Semarang Tengah</option>
                                    <option value="Semarang Barat">Semarang Barat</option>
                                    <option value="Semarang Timur">Semarang Timur</option>
                                    <option value="Gunungpati">Gunungpati</option>
                                    <option value="Tembalang">Tembalang</option>
                                    <option value="Candisari">Candisari</option>
                                    <option value="Semarang Utara">Semarang Utara</option>
                                    <option value="Semarang Selatan">Semarang Selatan</option>
                                    <option value="Gajahmungkur">Gajahmungkur</option>
                                    <option value="Gayamsari">Gayamsari</option>
                                    <option value="Pedurungan">Pedurungan</option>
                                    <option value="Mijen">Mijen</option>
                                    <option value="Tugu">Tugu</option>
                                    <option value="Banyumanik">Banyumanik</option>
                                    <option value="Ngaliyan">Ngaliyan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Kategori Usaha <span class="text-danger">*</span></label>
                                <input type="text" name="kategori" class="form-control" required 
                                       placeholder="Contoh: Kuliner, Fashion, Jasa">
                            </div>
                        </div>

                        <!-- Row 3: Omzet & Status -->
                        <div class="form-row-2 mb-4">
                            <div class="form-group">
                                <label class="form-label">Omzet Bulanan (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="omzet" class="form-control" required 
                                       placeholder="Contoh: 5000000" step="100000">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status Kesejahteraan <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Pra-Sejahtera">Pra-Sejahtera</option>
                                    <option value="Sejahtera">Sejahtera</option>
                                    <option value="Mandiri">Mandiri</option>
                                </select>
                            </div>
                        </div>

                        <!-- Row 4: Koordinat -->
                        <div class="form-row-2 mb-4">
                            <div class="form-group">
                                <label class="form-label">Latitude (Opsional)</label>
                                <input type="text" name="latitude" class="form-control" 
                                       placeholder="Contoh: -6.9897">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Longitude (Opsional)</label>
                                <input type="text" name="longitude" class="form-control" 
                                       placeholder="Contoh: 110.4229">
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="index.php" class="btn btn-outline-secondary btn-lg">
                                <i class="bi bi-x-circle me-2"></i> Batal
                            </a>
                            <button type="submit" name="simpan" class="btn btn-submit btn-lg">
                                <i class="bi bi-check-circle me-2"></i> Simpan Data UMKM
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>