<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Sadece GET istegi kabul edilmektedir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rol = strtolower(trim((string)($_GET['rol'] ?? '')));
$hastaIdParam = isset($_GET['hasta_id']) && $_GET['hasta_id'] !== '' ? (int)$_GET['hasta_id'] : 0;
$kullaniciAdi = trim((string)($_GET['kullanici_adi'] ?? ''));

try {
    $hedefHastaId = 0;

    if ($rol === 'hasta') {
        if ($hastaIdParam > 0) {
            $hedefHastaId = $hastaIdParam;
        } else {
            // Varsayilan hasta hesabi (hasta1) ilk hasta kaydina eslesir
            $stmtIlk = $pdo->query("SELECT id FROM hastalar ORDER BY id ASC LIMIT 1");
            $ilkHasta = $stmtIlk->fetch();
            $hedefHastaId = $ilkHasta ? (int)$ilkHasta['id'] : 1;
        }
    } else {
        $hedefHastaId = $hastaIdParam;
    }

    $sql = "
        SELECT
            t.id,
            t.hasta_id,
            t.doktor_id,
            t.tahlil_adi,
            t.sonuc_degeri,
            t.referans_araligi,
            t.durum,
            t.notlar,
            t.tarih,
            h.tc_no,
            CONCAT(h.ad, ' ', h.soyad) AS hasta_ad_soyad,
            COALESCE(CONCAT(d.unvan, ' ', d.ad_soyad), 'Belirtilmedi') AS doktor_ad_soyad
        FROM tahliller t
        INNER JOIN hastalar h ON h.id = t.hasta_id
        LEFT JOIN doktorlar d ON d.id = t.doktor_id
    ";

    $params = [];
    if ($hedefHastaId > 0) {
        $sql .= " WHERE t.hasta_id = :hasta_id";
        $params[':hasta_id'] = $hedefHastaId;
    }

    $sql .= " ORDER BY t.tarih DESC, t.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tahliller = $stmt->fetchAll();

    echo json_encode([
        'ok'      => true,
        'message' => 'Tahlil sonuclari listelendi.',
        'data'    => [
            'tahliller'      => $tahliller,
            'aktif_hasta_id' => $hedefHastaId,
            'kullanici_adi'  => $kullaniciAdi
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Tahlil sonuclari alinirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}