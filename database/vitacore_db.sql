CREATE DATABASE IF NOT EXISTS `vitacore_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `vitacore_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `muayeneler`;
DROP TABLE IF EXISTS `randevular`;
DROP TABLE IF EXISTS `doktorlar`;
DROP TABLE IF EXISTS `poliklinikler`;
DROP TABLE IF EXISTS `hastalar`;
DROP TABLE IF EXISTS `kullanicilar`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Kullanıcılar ve Yetki Rolleri
CREATE TABLE `kullanicilar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kullanici_adi` VARCHAR(60) NOT NULL,
  `sifre_hash` VARCHAR(255) NOT NULL,
  `ad_soyad` VARCHAR(120) NOT NULL,
  `rol` VARCHAR(20) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `olusturulma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kullanici_adi` (`kullanici_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Hastalar
CREATE TABLE `hastalar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tc_no` CHAR(11) NOT NULL,
  `ad` VARCHAR(80) NOT NULL,
  `soyad` VARCHAR(80) NOT NULL,
  `dogum_tarihi` DATE NOT NULL,
  `cinsiyet` ENUM('K', 'E') NOT NULL,
  `telefon` VARCHAR(30) NOT NULL,
  `kan_grubu` VARCHAR(15) DEFAULT NULL,
  `alerji_durumu` VARCHAR(255) DEFAULT NULL,
  `acil_durum` VARCHAR(20) NOT NULL DEFAULT 'Standart',
  `kronik_not` VARCHAR(255) DEFAULT NULL,
  `kayit_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tc_no` (`tc_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Poliklinikler
CREATE TABLE `poliklinikler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad` VARCHAR(120) NOT NULL,
  `konum` VARCHAR(120) NOT NULL DEFAULT 'Zemin Kat',
  `gunluk_kapasite` INT UNSIGNED NOT NULL DEFAULT 20,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Doktorlar
CREATE TABLE `doktorlar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `poliklinik_id` INT UNSIGNED NOT NULL,
  `unvan` VARCHAR(40) NOT NULL DEFAULT 'Uzm. Dr.',
  `ad_soyad` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_doktor_poliklinik` (`poliklinik_id`),
  CONSTRAINT `fk_doktor_poliklinik`
    FOREIGN KEY (`poliklinik_id`) REFERENCES `poliklinikler` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Randevular
CREATE TABLE `randevular` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hasta_id` INT UNSIGNED NOT NULL,
  `doktor_id` INT UNSIGNED NOT NULL,
  `randevu_tarihi` DATE NOT NULL,
  `randevu_saati` TIME NOT NULL,
  `durum` ENUM('bekliyor', 'muayenede', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'bekliyor',
  `notlar` VARCHAR(255) DEFAULT NULL,
  `olusturulma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_randevu_hasta` (`hasta_id`),
  KEY `idx_randevu_doktor_tarih` (`doktor_id`, `randevu_tarihi`, `randevu_saati`),
  CONSTRAINT `fk_randevu_hasta`
    FOREIGN KEY (`hasta_id`) REFERENCES `hastalar` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_randevu_doktor`
    FOREIGN KEY (`doktor_id`) REFERENCES `doktorlar` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Muayeneler
CREATE TABLE `muayeneler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `randevu_id` INT UNSIGNED NOT NULL,
  `hasta_id` INT UNSIGNED NOT NULL,
  `doktor_id` INT UNSIGNED NOT NULL,
  `sikayet` TEXT NOT NULL,
  `tani` TEXT NOT NULL,
  `recete` TEXT DEFAULT NULL,
  `muayene_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_muayene_randevu` (`randevu_id`),
  KEY `idx_muayene_hasta` (`hasta_id`),
  CONSTRAINT `fk_muayene_randevu`
    FOREIGN KEY (`randevu_id`) REFERENCES `randevular` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_muayene_hasta`
    FOREIGN KEY (`hasta_id`) REFERENCES `hastalar` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_muayene_doktor`
    FOREIGN KEY (`doktor_id`) REFERENCES `doktorlar` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hazır Kullanıcılar (Hepsinin şifresi: 123456)
INSERT INTO `kullanicilar` (`kullanici_adi`, `sifre_hash`, `ad_soyad`, `rol`, `aktif`) VALUES
('bashekim', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Başhekim Admin', 'admin', 1),
('danisma1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hemşire Kayıt', 'danisma', 1),
('dr.elif',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Uzm. Dr. Elif Kaya', 'doktor', 1),
('dr.kerem',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Doç. Dr. Kerem Demir', 'doktor', 1),
('dr.selin',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Op. Dr. Selin Arslan', 'doktor', 1),
('hasta1',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Hasta Kullanıcısı', 'hasta', 1);

-- Poliklinikler
INSERT INTO `poliklinikler` (`ad`, `konum`, `gunluk_kapasite`) VALUES
('Dahiliye', '1. Kat - A Blok', 12),
('Kardiyoloji', '2. Kat - A Blok', 8),
('Göz Hastalıkları', '1. Kat - B Blok', 10);

-- Doktorlar
INSERT INTO `doktorlar` (`poliklinik_id`, `unvan`, `ad_soyad`) VALUES
(1, 'Uzm. Dr.', 'Elif Kaya'),
(2, 'Doç. Dr.', 'Kerem Demir'),
(3, 'Op. Dr.', 'Selin Arslan');

-- Örnek Hastalar
INSERT INTO `hastalar` (`tc_no`, `ad`, `soyad`, `dogum_tarihi`, `cinsiyet`, `telefon`, `kan_grubu`, `alerji_durumu`, `acil_durum`, `kronik_not`) VALUES
('10000000001', 'Ayşe', 'Yılmaz', '1995-04-12', 'K', '05321112233', 'A Rh+', 'Yok', 'Standart', NULL),
('10000000002', 'Mehmet', 'Demir', '1958-09-21', 'E', '05334445566', '0 Rh+', 'Penisilin', 'Standart', 'Hipertansiyon'),
('10000000003', 'Ece', 'Kaya', '2018-02-10', 'K', '05357778899', 'B Rh+', 'Yok', 'Standart', NULL);

-- Bugüne Ait Örnek Randevular
INSERT INTO `randevular` (`hasta_id`, `doktor_id`, `randevu_tarihi`, `randevu_saati`, `durum`, `notlar`) VALUES
(1, 1, CURDATE(), '09:00:00', 'bekliyor', 'Genel kontrol'),
(2, 2, CURDATE(), '09:30:00', 'bekliyor', 'Tansiyon takibi');

-- Örnek Geçmiş Muayene
INSERT INTO `muayeneler` (`randevu_id`, `hasta_id`, `doktor_id`, `sikayet`, `tani`, `recete`) VALUES
(1, 1, 1, 'Halsizlik ve mevsimsel yorgunluk', 'D Vitamini Eksikliği', 'Kolekalsiferol damla - haftada 1');

USE `vitacore_db`;

CREATE TABLE IF NOT EXISTS `tahliller` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hasta_id` INT UNSIGNED NOT NULL,
  `doktor_id` INT UNSIGNED DEFAULT NULL,
  `tahlil_adi` VARCHAR(150) NOT NULL,
  `sonuc_degeri` VARCHAR(100) NOT NULL,
  `referans_araligi` VARCHAR(100) DEFAULT NULL,
  `durum` ENUM('Normal', 'Yüksek', 'Düşük', 'Beklemede') NOT NULL DEFAULT 'Normal',
  `notlar` VARCHAR(255) DEFAULT NULL,
  `tarih` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tahlil_hasta` (`hasta_id`),
  KEY `idx_tahlil_doktor` (`doktor_id`),
  CONSTRAINT `fk_tahlil_hasta`
    FOREIGN KEY (`hasta_id`) REFERENCES `hastalar` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tahlil_doktor`
    FOREIGN KEY (`doktor_id`) REFERENCES `doktorlar` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tahliller` (`hasta_id`, `doktor_id`, `tahlil_adi`, `sonuc_degeri`, `referans_araligi`, `durum`, `notlar`) VALUES
(1, 1, 'Tam Kan Sayımı (Hemogram)', '13.8 g/dL', '12.0 - 16.0 g/dL', 'Normal', 'Genel değerler uyumlu.'),
(1, 1, '25-OH Vitamin D', '16 ng/mL', '30 - 100 ng/mL', 'Düşük', 'Takviye planı hekimle değerlendirilmeli.'),
(2, 2, 'Açlık Kan Şekeri', '118 mg/dL', '70 - 100 mg/dL', 'Yüksek', 'Açlık kontrolü ve kardiyoloji takibi önerilir.');