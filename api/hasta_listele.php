<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$arama = trim((string)($_GET['q'] ?? ''));

try {
    if ($arama !== '') {$sql = "
            SELECT
                id,
                tc_no,
                ad,
                soyad,
                dogum_tarihi,
                cinsiyet,
                telefon,
                kan_grubu
            FROM hastalar
            WHERE tc_no LIKE :q_tc
               OR ad LIKE :q_ad
               OR soyad LIKE :q_soyad
               OR CONCAT(ad, ' ', soyad) LIKE :q_tam
            ORDER BY id DESC
        ";
        $stmt =$pdo->prepare($sql);$like = '%' . $arama . '\%';$stmt->execute([
            ':q_tc'    => $like,
            ':q_ad'    => $like,
            ':q_soyad' => $like,
            ':q_tam'   => $like,
        ]);
    } else {
        $sql = "
            SELECT
                id,
                tc_no,
                ad,
                soyad,
                dogum_tarihi,
                cinsiyet,
                telefon,
                kan_grubu
            FROM hastalar
            ORDER BY id DESC
        ";
        $stmt = $pdo->query($sql);
    }

    $hastalar =$stmt->fetchAll();

    echo json_encode([
        'ok'      => true,
        'message' => 'Hasta listesi basariyla getirildi.',
        'data'    => $hastalar
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Hasta listesi alinirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}