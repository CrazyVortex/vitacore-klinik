<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$hastaId   = isset($_GET['hasta_id']) && $_GET['hasta_id'] !== '' ? (int)$_GET['hasta_id'] : 0;
$randevuId = isset($_GET['randevu_id']) && $_GET['randevu_id'] !== '' ? (int)$_GET['randevu_id'] : 0;

if ($hastaId <= 0 && $randevuId > 0) {
    $stmtR = $pdo->prepare("SELECT hasta_id FROM randevular WHERE id = :id LIMIT 1");
    $stmtR->execute([':id' => $randevuId]);
    $rowR = $stmtR->fetch();
    if ($rowR) {
        $hastaId = (int)$rowR['hasta_id'];
    }
}

if ($hastaId <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gecerli bir hasta_id veya randevu_id parametresi gereklidir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtHasta = $pdo->prepare("
        SELECT id, tc_no, ad, soyad, dogum_tarihi, cinsiyet, telefon, kan_grubu
        FROM hastalar
        WHERE id = :id
        LIMIT 1
    ");
    $stmtHasta->execute([':id' => $hastaId]);
    $hasta = $stmtHasta->fetch();

    if (!$hasta) {
        http_response_code(404);
        echo json_encode([
            'ok'      => false,
            'message' => 'Hasta kaydi bulunamadi.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtGecmis = $pdo->prepare("
        SELECT
            m.id AS muayene_id,
            m.randevu_id,
            m.sikayet,
            m.tani,
            m.recete,
            m.olusturma_tarihi,
            r.randevu_tarihi,
            r.randevu_saati,
            CONCAT(d.unvan, ' ', d.ad_soyad) AS doktor_adi,
            p.ad AS poliklinik_adi
        FROM muayeneler m
        INNER JOIN randevular r ON r.id = m.randevu_id
        INNER JOIN doktorlar d ON d.id = r.doktor_id
        INNER JOIN poliklinikler p ON p.id = d.poliklinik_id
        WHERE r.hasta_id = :hasta_id
        ORDER BY m.olusturma_tarihi DESC, m.id DESC
    ");
    $stmtGecmis->execute([':hasta_id' => $hastaId]);
    $muayeneler = $stmtGecmis->fetchAll();

    echo json_encode([
        'ok'      => true,
        'message' => 'Hasta muayene gecmisi getirildi.',
        'data'    => [
            'hasta'      => $hasta,
            'muayeneler' => $muayeneler
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Muayene gecmisi alinirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}