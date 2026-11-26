<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$tarih        = trim((string)($_GET['tarih'] ?? ''));
$poliklinikId = isset($_GET['poliklinik_id']) && $_GET['poliklinik_id'] !== '' ? (int)$_GET['poliklinik_id'] : null;
$doktorId     = isset($_GET['doktor_id']) && $_GET['doktor_id'] !== '' ? (int)$_GET['doktor_id'] : null;
$durum        = trim((string)($_GET['durum'] ?? ''));
$ortalamaDk   = 12;

try {
    $where = [];
    $params = [];

    if ($tarih !== '') {
        $where[] = "r.randevu_tarihi = :tarih";
        $params[':tarih'] = $tarih;
    }
    if ($poliklinikId !== null && $poliklinikId > 0) {
        $where[] = "p.id = :poliklinik_id";
        $params[':poliklinik_id'] = $poliklinikId;
    }
    if ($doktorId !== null && $doktorId > 0) {
        $where[] = "r.doktor_id = :doktor_id";
        $params[':doktor_id'] = $doktorId;
    }
    if ($durum !== '' && $durum !== 'tumu') {
        $where[] = "r.durum = :durum";
        $params[':durum'] = $durum;
    }

    $sql = "
        SELECT
            r.id,
            r.hasta_id,
            r.doktor_id,
            r.randevu_tarihi,
            r.randevu_saati,
            r.durum,
            r.notlar,
            h.tc_no,
            CONCAT(h.ad, ' ', h.soyad) AS hasta_adi,
            d.poliklinik_id,
            CONCAT(d.unvan, ' ', d.ad_soyad) AS doktor_adi,
            p.ad AS poliklinik_adi
        FROM randevular r
        INNER JOIN hastalar h ON h.id = r.hasta_id
        INNER JOIN doktorlar d ON d.id = r.doktor_id
        INNER JOIN poliklinikler p ON p.id = d.poliklinik_id
    ";

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY r.randevu_tarihi DESC, r.randevu_saati ASC, r.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $randevular = $stmt->fetchAll();

    // İptal edilmiş ve şu an aktif (durum != 'iptal') randevusu olmayan saatleri boş slot olarak çıkar
    $bosSlotlar = [];
    $bekleyenSayisi = 0;

    if ($doktorId !== null && $doktorId > 0) {
        $slotTarih = $tarih !== '' ? $tarih : date('Y-m-d');

        $stmtBekleyen = $pdo->prepare("
            SELECT COUNT(*) AS cnt
            FROM randevular
            WHERE doktor_id = :doktor_id
              AND randevu_tarihi = :tarih
              AND durum = 'bekliyor'
        ");
        $stmtBekleyen->execute([
            ':doktor_id' => $doktorId,
            ':tarih'     => $slotTarih
        ]);
        $bekleyenSayisi = (int)$stmtBekleyen->fetch()['cnt'];

        $stmtIptalSaatler = $pdo->prepare("
            SELECT DISTINCT randevu_saati
            FROM randevular r1
            WHERE r1.doktor_id = :doktor_id
              AND r1.randevu_tarihi = :tarih
              AND r1.durum = 'iptal'
              AND NOT EXISTS (
                  SELECT 1
                  FROM randevular r2
                  WHERE r2.doktor_id = r1.doktor_id
                    AND r2.randevu_tarihi = r1.randevu_tarihi
                    AND r2.randevu_saati = r1.randevu_saati
                    AND r2.durum != 'iptal'
              )
            ORDER BY r1.randevu_saati ASC
        ");
        $stmtIptalSaatler->execute([
            ':doktor_id' => $doktorId,
            ':tarih'     => $slotTarih
        ]);

        foreach ($stmtIptalSaatler->fetchAll() as $s) {
            $bosSlotlar[] = substr((string)$s['randevu_saati'], 0, 5);
        }
    }

    echo json_encode([
        'ok'      => true,
        'message' => 'Randevu listesi hazirlandi.',
        'data'    => [
            'randevular'         => $randevular,
            'bekleyen_sayisi'    => $bekleyenSayisi,
            'tahmini_bekleme_dk' => $bekleyenSayisi * $ortalamaDk,
            'bos_slotlar'        => $bosSlotlar
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Randevular listelenirken veritabani hatasi olustu.',
        'data'    => null
    ], JSON_UNESCAPED_UNICODE);
}