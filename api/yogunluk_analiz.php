<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$ortalamaMuayeneDk = isset($_GET['ortalama_dk']) ? max(1, (int)$_GET['ortalama_dk']) : 12;
$bugun = date('Y-m-d');

try {
    $sql = "
        SELECT
            p.id AS poliklinik_id,
            p.ad AS poliklinik_adi,
            p.konum,
            p.gunluk_kapasite,
            COUNT(CASE WHEN r.randevu_tarihi = :bugun1 AND r.durum = 'bekliyor' THEN 1 END) AS bekleyen_sayisi,
            COUNT(CASE WHEN r.randevu_tarihi = :bugun2 AND r.durum = 'muayenede' THEN 1 END) AS muayenede_sayisi,
            COUNT(CASE WHEN r.randevu_tarihi = :bugun3 AND r.durum != 'iptal' THEN 1 END) AS aktif_randevu_sayisi
        FROM poliklinikler p
        LEFT JOIN doktorlar d ON d.poliklinik_id = p.id
        LEFT JOIN randevular r ON r.doktor_id = d.id
        GROUP BY p.id, p.ad, p.konum, p.gunluk_kapasite
        ORDER BY p.id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':bugun1' => $bugun,
        ':bugun2' => $bugun,
        ':bugun3' => $bugun,
    ]);
    $rows = $stmt->fetchAll();

    $analizListesi = [];
    $kritikPoliklinikler = [];

    foreach ($rows as $row) {
        $kapasite = max(1, (int)$row['gunluk_kapasite']);
        $bekleyen = (int)$row['bekleyen_sayisi'];
        $aktif = (int)$row['aktif_randevu_sayisi'];

        // Yoğunluk oranı günlük kapasiteye göre aktif randevular üzerinden hesaplanır
        $yogunlukOrani = round(($aktif / $kapasite) * 100);
        $tahminiBeklemeDk = $bekleyen * $ortalamaMuayeneDk;

        if ($yogunlukOrani >= 81) {
            $seviye = 'KRITIK';
            $seviyeEtiket = 'Kritik';
            $uyariMesaji = 'Kritik yoğunluk! Yeni sıra/randevu öncesi alternatif poliklinik değerlendirilmelidir.';
            $kritikPoliklinikler[] = [
                'poliklinik_id' => (int)$row['poliklinik_id'],
                'poliklinik_adi' => $row['poliklinik_adi'],
                'yogunluk_orani' => $yogunlukOrani,
                'tahmini_bekleme_dk' => $tahminiBeklemeDk
            ];
        } elseif ($yogunlukOrani >= 51) {
            $seviye = 'YOGUN';
            $seviyeEtiket = 'Yoğun';
            $uyariMesaji = 'Poliklinik yoğunluğu artıyor; tahmini bekleme süresi dikkate alınmalıdır.';
        } else {
            $seviye = 'NORMAL';
            $seviyeEtiket = 'Normal';
            $uyariMesaji = 'Standart poliklinik akışı devam ediyor.';
        }

        $analizListesi[] = [
            'poliklinik_id'      => (int)$row['poliklinik_id'],
            'poliklinik_adi'     => $row['poliklinik_adi'],
            'konum'              => $row['konum'],
            'gunluk_kapasite'    => $kapasite,
            'bekleyen_sayisi'    => $bekleyen,
            'muayenede_sayisi'   => (int)$row['muayenede_sayisi'],
            'aktif_randevu_sayisi' => $aktif,
            'yogunluk_orani'     => $yogunlukOrani,
            'seviye'             => $seviye,
            'seviye_etiket'      => $seviyeEtiket,
            'tahmini_bekleme_dk' => $tahminiBeklemeDk,
            'uyari_mesaji'       => $uyariMesaji
        ];
    }

    echo json_encode([
        'ok'      => true,
        'message' => 'Poliklinik yogunluk ve bekleme suresi analizi hazirlandi.',
        'data'    => [
            'tarih'                => $bugun,
            'ortalama_muayene_dk'  => $ortalamaMuayeneDk,
            'poliklinikler'        => $analizListesi,
            'kritik_uyarilar'      => $kritikPoliklinikler
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Yogunluk analizi hesaplanirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}