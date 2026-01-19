<?php
function AI_Advanced_Analysis($omzet, $status_saat_ini, $kategori) {
    $score = 0;

    // 1. Analisis Berdasarkan Omzet
    if ($omzet < 5000000) $score += 10;
    elseif ($omzet < 15000000) $score += 5;
    else $score += 0;

    // 2. Analisis Berdasarkan Status Kesejahteraan (Data Historis)
    if ($status_saat_ini == 'Pra-Sejahtera') $score += 15;
    elseif ($status_saat_ini == 'Sejahtera') $score += 5;

    // 3. Analisis Sektoral (Contoh: Kuliner dianggap lebih berisiko/butuh modal cepat)
    if ($kategori == 'Kuliner') $score += 5;

    // DETERMINASI HASIL (Thresholding)
    if ($score >= 25) {
        return [
            "label" => "PRIORITAS INTERVENSI",
            "color" => "danger",
            "desc" => "Butuh bantuan modal segera & pendampingan intensif."
        ];
    } elseif ($score >= 15) {
        return [
            "label" => "POTENSI BERKEMBANG",
            "color" => "warning",
            "desc" => "Butuh pelatihan digital marketing untuk naik kelas."
        ];
    } else {
        return [
            "label" => "UMKM MANDIRI",
            "color" => "success",
            "desc" => "Kondisi stabil, disarankan untuk menjadi mentor UMKM lain."
        ];
    }
}
?>