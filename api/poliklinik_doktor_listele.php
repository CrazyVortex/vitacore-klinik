<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$ortalamaMuayeneDk = 12;
$bugun = date('Y-m-d');

try {
    $sqlPoliklinik = "
        SELECT
            p.id,
            p.ad,
            p.konum,
            p.gunluk_kapasite,
            COUNT(CASE WHEN r.randevu_tarihi = :bugun1 AND r.durum = 'bekliyor' THEN 1 END) AS bekleyen_sayisi,
            COUNT(CASE WHEN r.randevu_tarihi = :bugun2 AND r.durum != 'iptal' THEN 1 END) AS aktif_randevu_sayisi
        FROM poliklinikler p
        LEFT JOIN doktorlar d ON d.poliklinik_id = p.id
        LEFT JOIN randevular r ON r.doktor_id = d.id
        GROUP BY p.id, p.ad, p.konum, p.gunluk_kapasite
        ORDER BY p.id ASC
    ";
    $stmtPol =$pdo->prepare($sqlPoliklinik);$stmtPol->execute([
        ':bugun1' => $bugun,
        ':bugun2' => $bugun,
    ]);
    $rawPoliklinikler =$stmtPol->fetchAll();

    $poliklinikler = [];
    foreach ($rawPoliklinikler as $p) {$kapasite = max(1, (int)$p['gunluk_kapasite']);$bekleyen = (int)$p['bekleyen_sayisi'];$aktif = (int)$p['aktif_randevu_sayisi'];$oran = round(($aktif / $kapasite) * 100);

        if ($oran >= 81) {
            $seviye = 'KRITIK';$seviyeEtiket = 'Kritik';
        } elseif ($oran >= 51) {
            $seviye = 'YOGUN';$seviyeEtiket = 'Yoğun';
        } else {
            $seviye = 'NORMAL';$seviyeEtiket = 'Normal';
        }

        $poliklinikler[] = [
            'id'                   => (int)$p['id'],
            'ad'                   => $p['ad'],
            'konum'                => $p['konum'],
            'gunluk_kapasite'      => $kapasite,
            'bekleyen_sayisi'      => $bekleyen,
            'aktif_randevu_sayisi' => $aktif,
            'yogunluk_orani'       => $oran,
            'tahmini_bekleme_dk'   => $bekleyen * $ortalamaMuayeneDk,
            'seviye'               => $seviye,
            'seviye_etiket'        => $seviyeEtiket,
        ];
    }

    $sqlDoktor = "
        SELECT
            d.id,
            d.poliklinik_id,
            d.ad_soyad,
            d.unvan,
            p.ad AS poliklinik_adi,
            p.konum AS poliklinik_konum
        FROM doktorlar d
        INNER JOIN poliklinikler p ON p.id = d.poliklinik_id
        ORDER BY d.id ASC
    ";
    $doktorlar = $pdo->query($sqlDoktor)->fetchAll();

    echo json_encode([
        'ok'      => true,
        'message' => 'Poliklinik ve doktor listeleri getirildi.',
        'data'    => [
            'poliklinikler' => $poliklinikler,
            'doktorlar'     => $doktorlar,
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Poliklinik ve doktor verileri alinirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}