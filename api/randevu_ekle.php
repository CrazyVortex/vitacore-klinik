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

$hastaId       = isset($input['hasta_id']) ? (int)$input['hasta_id'] : 0;
$doktorId      = isset($input['doktor_id']) ? (int)$input['doktor_id'] : 0;
$randevuTarihi = trim((string)($input['randevu_tarihi'] ?? ''));
$randevuSaati  = trim((string)($input['randevu_saati'] ?? ''));
$notlar        = trim((string)($input['notlar'] ?? ''));

if ($hastaId <= 0 || $doktorId <= 0 || $randevuTarihi === '' || $randevuSaati === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Hasta, doktor, randevu tarihi ve randevu saati zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Saat formatını HH:MM:SS standardına normalize et
if (preg_match('/^\d{2}:\d{2}$/', $randevuSaati)) {
    $randevuSaati .= ':00';
} elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $randevuSaati)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Gecersiz randevu saati formati.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Çakışma kontrolü: aynı doktor, aynı tarih ve saatte iptal dışındaki kayıtlar
    $stmtCakisma = $pdo->prepare("
        SELECT id, durum
        FROM randevular
        WHERE doktor_id = :doktor_id
          AND randevu_tarihi = :randevu_tarihi
          AND randevu_saati = :randevu_saati
          AND durum != 'iptal'
        LIMIT 1
    ");
    $stmtCakisma->execute([
        ':doktor_id'      => $doktorId,
        ':randevu_tarihi' => $randevuTarihi,
        ':randevu_saati'  => $randevuSaati,
    ]);

    if ($stmtCakisma->fetch()) {
        http_response_code(409);
        echo json_encode([
            'ok'      => false,
            'message' => 'Secilen doktor icin bu tarih ve saatte aktif randevu bulunmaktadir. Lutfen baska bir saat veya bosalan slot secin.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtInsert = $pdo->prepare("
        INSERT INTO randevular (hasta_id, doktor_id, randevu_tarihi, randevu_saati, durum, notlar)
        VALUES (:hasta_id, :doktor_id, :randevu_tarihi, :randevu_saati, 'bekliyor', :notlar)
    ");
    $stmtInsert->execute([
        ':hasta_id'       => $hastaId,
        ':doktor_id'      => $doktorId,
        ':randevu_tarihi' => $randevuTarihi,
        ':randevu_saati'  => $randevuSaati,
        ':notlar'         => $notlar !== '' ? $notlar : null,
    ]);

    $yeniId = (int)$pdo->lastInsertId();

    echo json_encode([
        'ok'      => true,
        'message' => 'Randevu basariyla olusturuldu ve siraya alindi.',
        'data'    => [
            'id'             => $yeniId,
            'randevu_tarihi' => $randevuTarihi,
            'randevu_saati'  => substr($randevuSaati, 0, 5),
            'durum'          => 'bekliyor'
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Randevu kaydedilirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}