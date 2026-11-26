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

$rol = strtolower(trim((string)($input['rol'] ?? '')));
if (!in_array($rol, ['doktor', 'admin', 'danisma'], true)) {
    http_response_code(403);
    echo json_encode([
        'ok'      => false,
        'message' => 'Tahlil sonucu ekleme yetkisi sadece yetkili personele aittir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$hastaId         = isset($input['hasta_id']) ? (int)$input['hasta_id'] : 0;
$doktorId        = isset($input['doktor_id']) && $input['doktor_id'] !== '' ? (int)$input['doktor_id'] : null;
$tahlilAdi       = trim((string)($input['tahlil_adi'] ?? ''));
$sonucDegeri     = trim((string)($input['sonuc_degeri'] ?? ''));
$referansAraligi = trim((string)($input['referans_araligi'] ?? ''));
$durum           = trim((string)($input['durum'] ?? 'Normal'));
$notlar          = trim((string)($input['notlar'] ?? ''));

if ($hastaId <= 0 || $tahlilAdi === '' || $sonucDegeri === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Hasta secimi, tahlil adi ve sonuc degeri zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($durum, ['Normal', 'Yüksek', 'Düşük', 'Beklemede'], true)) {
    $durum = 'Normal';
}

try {
    $stmtHasta = $pdo->prepare("SELECT id FROM hastalar WHERE id = :id LIMIT 1");
    $stmtHasta->execute([':id' => $hastaId]);
    if (!$stmtHasta->fetch()) {
        http_response_code(404);
        echo json_encode([
            'ok'      => false,
            'message' => 'Secilen hasta bulunamadi.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($doktorId !== null && $doktorId > 0) {
        $stmtDoktor = $pdo->prepare("SELECT id FROM doktorlar WHERE id = :id LIMIT 1");
        $stmtDoktor->execute([':id' => $doktorId]);
        if (!$stmtDoktor->fetch()) {
            $doktorId = null;
        }
    } else {
        $doktorId = null;
    }

    $stmt = $pdo->prepare("
        INSERT INTO tahliller (hasta_id, doktor_id, tahlil_adi, sonuc_degeri, referans_araligi, durum, notlar)
        VALUES (:hasta_id, :doktor_id, :tahlil_adi, :sonuc_degeri, :referans_araligi, :durum, :notlar)
    ");
    $stmt->execute([
        ':hasta_id'         => $hastaId,
        ':doktor_id'        => $doktorId,
        ':tahlil_adi'       => $tahlilAdi,
        ':sonuc_degeri'     => $sonucDegeri,
        ':referans_araligi' => $referansAraligi !== '' ? $referansAraligi : null,
        ':durum'            => $durum,
        ':notlar'           => $notlar !== '' ? $notlar : null,
    ]);

    $yeniId = (int)$pdo->lastInsertId();

    echo json_encode([
        'ok'      => true,
        'message' => 'Tahlil sonucu basariyla kaydedildi.',
        'data'    => ['id' => $yeniId]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Tahlil kaydedilirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}