<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$bugun = date('Y-m-d');
$ortalamaMuayeneDk = 12;

try {
    $stmtToplamHasta = $pdo->query("SELECT COUNT(*) AS toplam FROM hastalar");
    $toplamHasta = (int)$stmtToplamHasta->fetch()['toplam'];

    $stmtBugunRandevu = $pdo->prepare("
        SELECT COUNT(*) AS toplam
        FROM randevular
        WHERE randevu_tarihi = :bugun AND durum != 'iptal'
    ");
    $stmtBugunRandevu->execute([':bugun' => $bugun]);
    $bugunRandevuSayisi = (int)$stmtBugunRandevu->fetch()['toplam'];

    $stmtBekleyen = $pdo->prepare("
        SELECT COUNT(*) AS toplam
        FROM randevular
        WHERE randevu_tarihi = :bugun AND durum = 'bekliyor'
    ");
    $stmtBekleyen->execute([':bugun' => $bugun]);
    $bekleyenSayisi = (int)$stmtBekleyen->fetch()['toplam'];

    $stmtTamamlanan = $pdo->prepare("
        SELECT COUNT(*) AS toplam
        FROM randevular
        WHERE randevu_tarihi = :bugun AND durum = 'tamamlandi'
    ");
    $stmtTamamlanan->execute([':bugun' => $bugun]);
    $tamamlananSayisi = (int)$stmtTamamlanan->fetch()['toplam'];

    $stmtRandevular = $pdo->prepare("
        SELECT
            r.id,
            r.randevu_tarihi,
            r.randevu_saati,
            r.durum,
            r.notlar,
            h.id AS hasta_id,
            h.tc_no,
            CONCAT(h.ad, ' ', h.soyad) AS hasta_adi,
            d.id AS doktor_id,
            CONCAT(d.unvan, ' ', d.ad_soyad) AS doktor_adi,
            p.id AS poliklinik_id,
            p.ad AS poliklinik_adi
        FROM randevular r
        INNER JOIN hastalar h ON h.id = r.hasta_id
        INNER JOIN doktorlar d ON d.id = r.doktor_id
        INNER JOIN poliklinikler p ON p.id = d.poliklinik_id
        WHERE r.randevu_tarihi = :bugun
        ORDER BY r.randevu_saati ASC, r.id ASC
    ");
    $stmtRandevular->execute([':bugun' => $bugun]);
    $randevular = $stmtRandevular->fetchAll();

    // Her randevu için o doktorda kendinden önceki bekleyen hasta sayısına göre tahmini bekleme süresi eklenir
    $doktorSiraSayaci = [];
    foreach ($randevular as &$r) {
        $dId = (int)$r['doktor_id'];
        if (!isset($doktorSiraSayaci[$dId])) {
            $doktorSiraSayaci[$dId] = 0;
        }
        $r['tahmini_bekleme_dk'] = ($r['durum'] === 'bekliyor')
            ? ($doktorSiraSayaci[$dId] * $ortalamaMuayeneDk)
            : 0;

        if ($r['durum'] === 'bekliyor') {
            $doktorSiraSayaci[$dId]++;
        }
    }
    unset($r);

    echo json_encode([
        'ok'      => true,
        'message' => 'Genel panel ozet verileri yuklendi.',
        'data'    => [
            'tarih'             => $bugun,
            'kayitli_hasta'     => $toplamHasta,
            'bugunku_randevu'   => $bugunRandevuSayisi,
            'bekleyen_hasta'    => $bekleyenSayisi,
            'tamamlanan_muayene'=> $tamamlananSayisi,
            'randevular'        => $randevular
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Panel verileri alinirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}