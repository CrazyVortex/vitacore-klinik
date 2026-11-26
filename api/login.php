<?php
declare(strict_types=1);

session_start();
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

$kullaniciAdi = trim((string)($jsonData['kullanici_adi'] ?? $_POST['kullanici_adi'] ?? ''));
$sifre        = (string)($jsonData['sifre'] ?? $_POST['sifre'] ?? '');
$secilenRol   = trim((string)($jsonData['rol'] ?? $_POST['rol'] ?? ''));

if ($kullaniciAdi === '' || $sifre === '') {
    http_response_code(400);
    echo json_encode([
        'ok'      => false,
        'message' => 'Kullanici adi ve sifre alanlari zorunludur.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            k.id,
            k.kullanici_adi,
            k.sifre_hash,
            k.rol,
            k.doktor_id,
            d.ad_soyad AS doktor_ad_soyad,
            d.unvan AS doktor_unvan,
            p.ad AS poliklinik_adi
        FROM kullanicilar k
        LEFT JOIN doktorlar d ON k.doktor_id = d.id
        LEFT JOIN poliklinikler p ON d.poliklinik_id = p.id
        WHERE k.kullanici_adi = :kullanici_adi
        LIMIT 1
    ");
    $stmt->execute([':kullanici_adi' => $kullaniciAdi]);
    $kullanici = $stmt->fetch();

    if (!$kullanici || !password_verify($sifre, (string)$kullanici['sifre_hash'])) {
        http_response_code(401);
        echo json_encode([
            'ok'      => false,
            'message' => 'Kullanici adi veya sifre hatali.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($secilenRol !== '' && $kullanici['rol'] !== $secilenRol) {
        http_response_code(403);
        echo json_encode([
            'ok'      => false,
            'message' => 'Sectiginiz rol bu hesabin yetkisiyle eslesmiyor.',
            'data'    => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['vitacore_user'] = [
        'id'            => (int)$kullanici['id'],
        'kullanici_adi' => $kullanici['kullanici_adi'],
        'rol'           => $kullanici['rol'],
        'doktor_id'     => $kullanici['doktor_id'] !== null ? (int)$kullanici['doktor_id'] : null,
        'ad_soyad'      => $kullanici['doktor_ad_soyad']
            ? trim($kullanici['doktor_unvan'] . ' ' . $kullanici['doktor_ad_soyad'])
            : strtoupper($kullanici['rol']) . ' Kullanicisi',
        'poliklinik'    => $kullanici['poliklinik_adi'] ?? null
    ];

    echo json_encode([
        'ok'      => true,
        'message' => 'Giris basarili. VitaCore Klinik paneline yonlendiriliyorsunuz.',
        'data'    => $_SESSION['vitacore_user']
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Kimlik dogrulama sirasinda veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}