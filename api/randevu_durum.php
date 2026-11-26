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

$randevuId = isset($input['randevu_id']) ? (int)$input['randevu_id'] : 0;
$yeniDurum = trim((string)($input['durum'] ?? ''));

$gecerliDurumlar = ['bekliyor', 'muayenede', 'tamamlandi', 'iptal'];

if ($randevuId <= 0 || !in_array($yeniDurum, $gecerliDurumlar, true)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gecerli bir randevu_id ve durum (bekliyor, muayenede, tamamlandi, iptal) gereklidir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtCheck = $pdo->prepare("SELECT id, randevu_saati FROM randevular WHERE id = :id LIMIT 1");
    $stmtCheck->execute([':id' => $randevuId]);
    $mevcut = $stmtCheck->fetch();

    if (!$mevcut) {
        http_response_code(404);
        echo json_encode([
            'ok'      => false,
            'message' => 'Belirtilen randevu kaydi bulunamadi.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtUpdate = $pdo->prepare("UPDATE randevular SET durum = :durum WHERE id = :id");
    $stmtUpdate->execute([
        ':durum' => $yeniDurum,
        ':id'    => $randevuId
    ]);

    $ekMesaj = $yeniDurum === 'iptal'
        ? ' (' . substr((string)$mevcut['randevu_saati'], 0, 5) . ' saati bos slot havuzuna aktarildi.)'
        : '';

    echo json_encode([
        'ok'      => true,
        'message' => "Randevu durumu '{$yeniDurum}' olarak guncellendi." . $ekMesaj,
        'data'    => [
            'id'    => $randevuId,
            'durum' => $yeniDurum
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Randevu durumu guncellenirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}