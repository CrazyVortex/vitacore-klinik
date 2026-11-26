CREATE DATABASE IF NOT EXISTS vitacore_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE vitacore_db;

CREATE TABLE IF NOT EXISTS poliklinikler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL,
    konum VARCHAR(100) NOT NULL DEFAULT 'Zemin Kat',
    gunluk_kapasite INT NOT NULL DEFAULT 20
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doktorlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poliklinik_id INT NOT NULL,
    ad_soyad VARCHAR(120) NOT NULL,
    unvan VARCHAR(60) NOT NULL DEFAULT 'Uzm. Dr.',
    CONSTRAINT fk_doktor_poliklinik
        FOREIGN KEY (poliklinik_id) REFERENCES poliklinikler(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(60) NOT NULL UNIQUE,
    sifre_hash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'doktor', 'danisma') NOT NULL DEFAULT 'danisma',
    doktor_id INT NULL,
    CONSTRAINT fk_kullanici_doktor
        FOREIGN KEY (doktor_id) REFERENCES doktorlar(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hastalar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tc_no CHAR(11) NOT NULL UNIQUE,
    ad VARCHAR(60) NOT NULL,
    soyad VARCHAR(60) NOT NULL,
    dogum_tarihi DATE NOT NULL,
    cinsiyet ENUM('K', 'E') NOT NULL,
    telefon VARCHAR(20) NOT NULL,
    kan_grubu VARCHAR(10) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS randevular (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hasta_id INT NOT NULL,
    doktor_id INT NOT NULL,
    randevu_tarihi DATE NOT NULL,
    randevu_saati TIME NOT NULL,
    durum ENUM('bekliyor', 'muayenede', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'bekliyor',
    notlar VARCHAR(255) NULL,
    CONSTRAINT fk_randevu_hasta
        FOREIGN KEY (hasta_id) REFERENCES hastalar(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_randevu_doktor
        FOREIGN KEY (doktor_id) REFERENCES doktorlar(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS muayeneler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    randevu_id INT NOT NULL,
    sikayet TEXT NOT NULL,
    tani TEXT NOT NULL,
    recete TEXT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_muayene_randevu
        FOREIGN KEY (randevu_id) REFERENCES randevular(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Başlangıç Poliklinikleri
INSERT IGNORE INTO poliklinikler (id, ad, konum, gunluk_kapasite) VALUES
(1, 'Dahiliye', 'Zemin Kat - A Blok', 20),
(2, 'Kardiyoloji', '1. Kat - B Blok', 15),
(3, 'Göz Hastalıkları', '2. Kat - A Blok', 20);

-- Başlangıç Doktorları
INSERT IGNORE INTO doktorlar (id, poliklinik_id, ad_soyad, unvan) VALUES
(1, 1, 'Elif Yılmaz', 'Uzm. Dr.'),
(2, 2, 'Mert Demir', 'Doç. Dr.'),
(3, 3, 'Selin Kaya', 'Op. Dr.');

-- Başlangıç Kullanıcıları (Şifrelerin tamamı: 123456)
-- Not: Aşağıdaki hash değerleri '123456' içindir.
INSERT IGNORE INTO kullanicilar (id, kullanici_adi, sifre_hash, rol, doktor_id) VALUES
(1, 'bashekim', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL),
(2, 'danisma1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'danisma', NULL),
(3, 'dr.elif', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doktor', 1);

-- Örnek Hastalar
INSERT IGNORE INTO hastalar (id, tc_no, ad, soyad, dogum_tarihi, cinsiyet, telefon, kan_grubu) VALUES
(1, '10000000146', 'Ayşe', 'Yıldız', '1998-04-12', 'K', '05321112233', 'A Rh+'),
(2, '20000000238', 'Can', 'Öztürk', '1992-09-25', 'E', '05334445566', '0 Rh+');