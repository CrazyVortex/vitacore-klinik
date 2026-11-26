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

$poliklinikAdi  = trim((string)($input['poliklinik_adi'] ?? ''));
$konum          = trim((string)($input['konum'] ?? 'Zemin Kat'));
$gunlukKapasite = isset($input['gunluk_kapasite']) ? (int)$input['gunluk_kapasite'] : 0;

if ($poliklinikAdi === '' || $gunlukKapasite <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Poliklinik adi zorunludur ve gunluk kapasite 0 dan buyuk bir tam sayi olmalidir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO poliklinikler (ad, konum, gunluk_kapasite)
        VALUES (:ad, :konum, :gunluk_kapasite)
    ");
    $stmt->execute([
        ':ad'              => $poliklinikAdi,
        ':konum'           => $konum !== '' ? $konum : 'Zemin Kat',
        ':gunluk_kapasite' => $gunlukKapasite,
    ]);

    $yeniId = (int)$pdo->lastInsertId();

    echo json_encode([
        'ok'      => true,
        'message' => 'Yeni poliklinik basariyla eklendi.',
        'data'    => [
            'id'              => $yeniId,
            'ad'              => $poliklinikAdi,
            'konum'           => $konum !== '' ? $konum : 'Zemin Kat',
            'gunluk_kapasite' => $gunlukKapasite,
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Poliklinik eklenirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}