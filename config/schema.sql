-- LebaranFest.id Database Schema
-- MySQL 8.0+ / MariaDB 10.4+
-- Jalankan: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS lebaranfest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lebaranfest;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama            VARCHAR(150) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    no_hp           VARCHAR(20)  DEFAULT NULL,
    password        VARCHAR(255) NOT NULL,
    tanggal_lahir   DATE         DEFAULT NULL,
    jenis_kelamin   ENUM('L','P') DEFAULT NULL,
    alamat          TEXT         DEFAULT NULL,
    role            ENUM('admin','user') DEFAULT 'user',
    status          ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- KATEGORI LOMBA
-- ============================================================
CREATE TABLE IF NOT EXISTS kategori_lomba (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    deskripsi   TEXT         DEFAULT NULL,
    icon        VARCHAR(100) DEFAULT 'mdi:trophy',
    warna       VARCHAR(20)  DEFAULT '#6419fa',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- LOMBA
-- ============================================================
CREATE TABLE IF NOT EXISTS lomba (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id          INT NOT NULL,
    nama                 VARCHAR(200) NOT NULL,
    deskripsi            TEXT DEFAULT NULL,
    syarat               TEXT DEFAULT NULL,
    hadiah               TEXT DEFAULT NULL,
    biaya_pendaftaran    DECIMAL(12,2) DEFAULT 0,
    kuota                INT DEFAULT 0,
    min_usia             INT DEFAULT 0,
    max_usia             INT DEFAULT 99,
    tanggal_mulai        DATE DEFAULT NULL,
    tanggal_selesai      DATE DEFAULT NULL,
    tanggal_pelaksanaan  DATE DEFAULT NULL,
    lokasi               VARCHAR(255) DEFAULT NULL,
    status               ENUM('aktif','nonaktif','selesai') DEFAULT 'aktif',
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_lomba(id) ON DELETE RESTRICT
);

-- ============================================================
-- PENDAFTARAN
-- ============================================================
CREATE TABLE IF NOT EXISTS pendaftaran (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    lomba_id            INT NOT NULL,
    kode_pendaftaran    VARCHAR(30) NOT NULL UNIQUE,
    catatan             TEXT DEFAULT NULL,
    status              ENUM('menunggu','diterima','ditolak','dibatalkan') DEFAULT 'menunggu',
    alasan_penolakan    TEXT DEFAULT NULL,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lomba_id) REFERENCES lomba(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_lomba (user_id, lomba_id)
);

-- ============================================================
-- PENGUMUMAN
-- ============================================================
CREATE TABLE IF NOT EXISTS pengumuman (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    judul       VARCHAR(255) NOT NULL,
    konten      TEXT NOT NULL,
    tipe        ENUM('info','penting','peringatan') DEFAULT 'info',
    status      ENUM('aktif','nonaktif') DEFAULT 'aktif',
    author_id   INT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- DEFAULT ADMIN ACCOUNT
-- Password: password
-- ============================================================
INSERT IGNORE INTO users (nama, email, no_hp, password, role, status) VALUES
('Administrator', 'admin@lebaranfest.id', '081234567890',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin', 'aktif');

-- ============================================================
-- SAMPLE KATEGORI
-- ============================================================
INSERT IGNORE INTO kategori_lomba (nama, deskripsi, icon, warna) VALUES
('Perlombaan Anak',      'Berbagai perlombaan seru untuk anak-anak usia 5-12 tahun', 'mdi:account-child', '#f59e0b'),
('Olahraga Tradisional', 'Olahraga dan permainan tradisional khas Lebaran',           'mdi:run',            '#10b981'),
('Seni dan Budaya',      'Lomba seni islami dan budaya nusantara',                     'mdi:palette',        '#3b82f6'),
('Kuliner',              'Lomba masak dan kreasi kuliner Lebaran',                     'mdi:chef-hat',       '#ef4444'),
('Keagamaan',            'Lomba keagamaan islami untuk semua usia',                   'mdi:star-crescent',  '#8b5cf6');

-- ============================================================
-- SAMPLE LOMBA  (mengacu id kategori 1-5 berurutan)
-- ============================================================
INSERT IGNORE INTO lomba (kategori_id, nama, deskripsi, syarat, hadiah, biaya_pendaftaran, kuota, min_usia, max_usia, tanggal_mulai, tanggal_selesai, tanggal_pelaksanaan, lokasi, status) VALUES
(1, 'Lomba Mewarnai Islami',
 'Lomba mewarnai dengan tema islami untuk anak-anak. Tunjukkan kreativitas terbaikmu!',
 'Usia 5–10 tahun | Membawa alat mewarnai sendiri | Didampingi orang tua',
 'Juara 1: Rp 500.000 + Trofi | Juara 2: Rp 300.000 | Juara 3: Rp 200.000',
 0, 50, 5, 10,
 '2025-03-01','2025-04-15','2025-04-20', 'Lapangan Utama LebaranFest', 'aktif'),

(2, 'Lomba Balap Karung',
 'Lomba balap karung seru untuk semua kategori umur. Ayo buktikan kegesitanmu!',
 'Pakaian sopan dan nyaman | Hadir 30 menit sebelum mulai',
 'Juara 1: Rp 1.000.000 | Juara 2: Rp 750.000 | Juara 3: Rp 500.000',
 0, 100, 8, 50,
 '2025-03-01','2025-04-16','2025-04-21', 'Lapangan Olahraga LebaranFest', 'aktif'),

(5, 'Lomba Adzan',
 'Lomba adzan untuk santri dan pelajar dengan langgam yang merdu dan fasih',
 'Usia 10–20 tahun | Pria | Hafal bacaan adzan',
 'Juara 1: Rp 2.000.000 + Al-Quran | Juara 2: Rp 1.500.000 | Juara 3: Rp 1.000.000',
 0, 30, 10, 20,
 '2025-03-01','2025-04-17','2025-04-22', 'Masjid Al-Ikhlas LebaranFest', 'aktif'),

(3, 'Lomba Kaligrafi',
 'Lomba seni kaligrafi Arab tingkat umum. Tampilkan indahnya tulisan Arab!',
 'Usia minimal 12 tahun | Membawa alat kaligrafi sendiri | Kertas disediakan panitia',
 'Juara 1: Rp 3.000.000 + Trofi | Juara 2: Rp 2.000.000 | Juara 3: Rp 1.000.000',
 25000, 40, 12, 99,
 '2025-03-01','2025-04-18','2025-04-23', 'Aula Utama LebaranFest', 'aktif'),

(4, 'Lomba Masak Opor Ayam',
 'Lomba memasak opor ayam terlezat dengan resep andalan keluarga',
 'Usia 17 tahun ke atas | Boleh 2 orang per tim | Bahan masak disediakan panitia',
 'Juara 1: Rp 5.000.000 + Piala | Juara 2: Rp 3.000.000 | Juara 3: Rp 2.000.000',
 50000, 20, 17, 99,
 '2025-03-01','2025-04-19','2025-04-24', 'Dapur LebaranFest', 'aktif');

-- ============================================================
-- SAMPLE PENGUMUMAN
-- ============================================================
INSERT IGNORE INTO pengumuman (judul, konten, tipe, status, author_id) VALUES
('Selamat Datang di LebaranFest.id!',
 'Assalamu alaikum warahmatullahi wabarakatuh. Selamat datang di platform pendaftaran lomba LebaranFest.id! Daftarkan dirimu dan ikuti berbagai perlombaan seru di momen Lebaran ini.',
 'info', 'aktif', 1),
('Pendaftaran Lomba Kaligrafi Ditutup 18 April',
 'Perhatian! Pendaftaran Lomba Kaligrafi akan ditutup pada 18 April 2025. Segera daftarkan dirimu sebelum kuota penuh. Biaya pendaftaran Rp 25.000 dibayar saat hari pelaksanaan.',
 'penting', 'aktif', 1);
