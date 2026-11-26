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
$sikayet   = trim((string)($input['sikayet'] ?? ''));
$tani      = trim((string)($input['tani'] ?? ''));
$recete    = trim((string)($input['recete'] ?? ''));

if ($randevuId <= 0 || $sikayet === '' || $tani === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Randevu secimi, sikayet ve tani alanlari zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtRandevu = $pdo->prepare("SELECT id, hasta_id, doktor_id, durum FROM randevular WHERE id = :id LIMIT 1");
    $stmtRandevu->execute([':id' => $randevuId]);
    $randevu = $stmtRandevu->fetch();

    if (!$randevu) {
        http_response_code(404);
        echo json_encode([
            'ok'      => false,
            'message' => 'Secilen randevu kaydi bulunamadi.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->beginTransaction();

    $stmtInsert = $pdo->prepare("
        INSERT INTO muayeneler (randevu_id, hasta_id, doktor_id, sikayet, tani, recete)
        VALUES (:randevu_id, :hasta_id, :doktor_id, :sikayet, :tani, :recete)
    ");
    $stmtInsert->execute([
        ':randevu_id' => $randevuId,
        ':hasta_id'   => (int)$randevu['hasta_id'],
        ':doktor_id'  => (int)$randevu['doktor_id'],
        ':sikayet'    => $sikayet,
        ':tani'       => $tani,
        ':recete'     => $recete !== '' ? $recete : null,
    ]);

    $muayeneId = (int)$pdo->lastInsertId();

    $stmtUpdate = $pdo->prepare("
        UPDATE randevular
        SET durum = 'tamamlandi'
        WHERE id = :randevu_id
    ");
    $stmtUpdate->execute([':randevu_id' => $randevuId]);

    $pdo->commit();

    echo json_encode([
        'ok'      => true,
        'message' => 'Muayene kaydi olusturuldu ve randevu durumu tamamlandi olarak guncellendi.',
        'data'    => [
            'muayene_id' => $muayeneId,
            'randevu_id' => $randevuId,
            'hasta_id'   => (int)$randevu['hasta_id'],
            'doktor_id'  => (int)$randevu['doktor_id'],
            'durum'      => 'tamamlandi'
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Muayene kaydedilirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}