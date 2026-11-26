<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Sadece POST istegi kabul edilmektedir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonData = json_decode($rawInput, true);
$input = is_array($jsonData) ? $jsonData : $_POST;

$adSoyad      = trim((string)($input['ad_soyad'] ?? ''));
$unvan        = trim((string)($input['unvan'] ?? 'Uzm. Dr.'));
$poliklinikId = isset($input['poliklinik_id']) ? (int)$input['poliklinik_id'] : 0;

if ($adSoyad === '' || $poliklinikId <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Doktor ad soyad ve gecerli bir poliklinik secimi zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtCheck = $pdo->prepare("SELECT id, ad FROM poliklinikler WHERE id = :id LIMIT 1");
    $stmtCheck->execute([':id' => $poliklinikId]);
    $poliklinik = $stmtCheck->fetch();

    if (!$poliklinik) {
        http_response_code(404);
        echo json_encode([
            'ok'      => false,
            'message' => 'Secilen poliklinik bulunamadi.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO doktorlar (poliklinik_id, ad_soyad, unvan)
        VALUES (:poliklinik_id, :ad_soyad, :unvan)
    ");
    $stmtInsert->execute([
        ':poliklinik_id' => $poliklinikId,
        ':ad_soyad'      => $adSoyad,
        ':unvan'         => $unvan !== '' ? $unvan : 'Uzm. Dr.',
    ]);

    $yeniId = (int)$pdo->lastInsertId();

    echo json_encode([
        'ok'      => true,
        'message' => 'Yeni doktor basariyla poliklinige atandi.',
        'data'    => [
            'id'             => $yeniId,
            'poliklinik_id'  => $poliklinikId,
            'poliklinik_adi' => $poliklinik['ad'],
            'ad_soyad'       => $adSoyad,
            'unvan'          => $unvan !== '' ? $unvan : 'Uzm. Dr.',
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Doktor eklenirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}