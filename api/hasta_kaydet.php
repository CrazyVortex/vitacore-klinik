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

$hastaId     = isset($input['hasta_id']) && $input['hasta_id'] !== '' ? (int)$input['hasta_id'] : null;
$tcNo        = preg_replace('/\D/', '', trim((string)($input['tc_no'] ?? '')));
$ad          = trim((string)($input['ad'] ?? ''));
$soyad       = trim((string)($input['soyad'] ?? ''));
$dogumTarihi = trim((string)($input['dogum_tarihi'] ?? ''));
$cinsiyet    = strtoupper(trim((string)($input['cinsiyet'] ?? '')));
$telefon     = trim((string)($input['telefon'] ?? ''));
$kanGrubu    = trim((string)($input['kan_grubu'] ?? ''));

if ($tcNo === '' || $ad === '' || $soyad === '' || $dogumTarihi === '' || $cinsiyet === '' || $telefon === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'T.C. No, Ad, Soyad, Dogum Tarihi, Cinsiyet ve Telefon alanlari zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!preg_match('/^[1-9][0-9]{10}$/', $tcNo)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'T.C. Kimlik Numarasi 11 haneli ve 0 ile baslamayan sayisal bir deger olmalidir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($cinsiyet, ['K', 'E'], true)) {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Cinsiyet degeri K veya E olmalidir.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Mükerrer T.C. kontrolü (güncellemede kendi kaydı hariç)
    if ($hastaId !== null && $hastaId > 0) {
        $stmtMukerrer = $pdo->prepare("SELECT id FROM hastalar WHERE tc_no = :tc_no AND id != :id LIMIT 1");
        $stmtMukerrer->execute([':tc_no' => $tcNo, ':id' => $hastaId]);
    } else {
        $stmtMukerrer = $pdo->prepare("SELECT id FROM hastalar WHERE tc_no = :tc_no LIMIT 1");
        $stmtMukerrer->execute([':tc_no' => $tcNo]);
    }

    if ($stmtMukerrer->fetch()) {
        http_response_code(409);
        echo json_encode([
            'ok'      => false,
            'message' => 'Bu T.C. Kimlik Numarasi ile zaten kayitli bir hasta bulunmaktadir.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $kanGrubuParam = $kanGrubu !== '' ? $kanGrubu : null;

    if ($hastaId !== null && $hastaId > 0) {
        $stmtUpdate = $pdo->prepare("
            UPDATE hastalar
            SET tc_no = :tc_no,
                ad = :ad,
                soyad = :soyad,
                dogum_tarihi = :dogum_tarihi,
                cinsiyet = :cinsiyet,
                telefon = :telefon,
                kan_grubu = :kan_grubu
            WHERE id = :id
        ");
        $stmtUpdate->execute([
            ':tc_no'        => $tcNo,
            ':ad'           => $ad,
            ':soyad'        => $soyad,
            ':dogum_tarihi' => $dogumTarihi,
            ':cinsiyet'     => $cinsiyet,
            ':telefon'      => $telefon,
            ':kan_grubu'    => $kanGrubuParam,
            ':id'           => $hastaId,
        ]);

        echo json_encode([
            'ok'      => true,
            'message' => 'Hasta kaydi basariyla guncellendi.',
            'data'    => ['id' => $hastaId, 'tc_no' => $tcNo]
        ], JSON_UNESCAPED_UNICODE);
    } else {
        $stmtInsert = $pdo->prepare("
            INSERT INTO hastalar (tc_no, ad, soyad, dogum_tarihi, cinsiyet, telefon, kan_grubu)
            VALUES (:tc_no, :ad, :soyad, :dogum_tarihi, :cinsiyet, :telefon, :kan_grubu)
        ");
        $stmtInsert->execute([
            ':tc_no'        => $tcNo,
            ':ad'           => $ad,
            ':soyad'        => $soyad,
            ':dogum_tarihi' => $dogumTarihi,
            ':cinsiyet'     => $cinsiyet,
            ':telefon'      => $telefon,
            ':kan_grubu'    => $kanGrubuParam,
        ]);

        $yeniId = (int)$pdo->lastInsertId();
        echo json_encode([
            'ok'      => true,
            'message' => 'Yeni hasta kaydi basariyla olusturuldu.',
            'data'    => ['id' => $yeniId, 'tc_no' => $tcNo]
        ], JSON_UNESCAPED_UNICODE);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Hasta kaydedilirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}