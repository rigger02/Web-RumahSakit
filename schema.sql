-- ============================================================
-- DATABASE SCHEMA: rs_medika_prima
-- Sistem Booking Janji Dokter RS Medika Prima
-- ============================================================

CREATE DATABASE IF NOT EXISTS rs_medika_prima
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rs_medika_prima;

-- ------------------------------------------------------------
-- Tabel: departemen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS departemen (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    deskripsi   TEXT,
    ikon        VARCHAR(10)  DEFAULT '🏥',
    aktif       TINYINT(1)   DEFAULT 1,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel: dokter
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS dokter (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    departemen_id   INT UNSIGNED NOT NULL,
    nama            VARCHAR(150) NOT NULL,
    gelar           VARCHAR(80),              -- contoh: Sp.JP, Sp.N
    foto            VARCHAR(255) DEFAULT NULL,
    pengalaman_thn  INT UNSIGNED DEFAULT 0,
    rating          DECIMAL(2,1) DEFAULT 5.0,
    bio             TEXT,
    aktif           TINYINT(1)  DEFAULT 1,
    created_at      TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departemen_id) REFERENCES departemen(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel: jadwal_dokter
-- Menyimpan hari & jam praktek per dokter
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS jadwal_dokter (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dokter_id   INT UNSIGNED NOT NULL,
    hari        ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
    jam_mulai   TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    kuota       INT UNSIGNED DEFAULT 20,      -- maks pasien per sesi
    aktif       TINYINT(1)  DEFAULT 1,
    FOREIGN KEY (dokter_id) REFERENCES dokter(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel: pasien
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pasien (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_rm       VARCHAR(20)  UNIQUE,          -- Nomor Rekam Medis
    nama        VARCHAR(150) NOT NULL,
    nik         VARCHAR(16)  UNIQUE,
    tgl_lahir   DATE,
    jenis_kel   ENUM('L','P') DEFAULT 'L',
    telepon     VARCHAR(15)  NOT NULL,
    email       VARCHAR(150),
    alamat      TEXT,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel: booking
-- Inti dari sistem antrian/janji dokter
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_booking    VARCHAR(20)  UNIQUE NOT NULL,     -- contoh: BK-20260427-001
    pasien_id       INT UNSIGNED NOT NULL,
    dokter_id       INT UNSIGNED NOT NULL,
    jadwal_id       INT UNSIGNED NOT NULL,
    tanggal         DATE         NOT NULL,
    no_antrian      INT UNSIGNED DEFAULT 0,
    keluhan         TEXT,
    jenis_kunjungan ENUM('Baru','Kontrol','Darurat') DEFAULT 'Baru',
    metode_bayar    ENUM('BPJS','Umum','Asuransi','Gratis') DEFAULT 'Umum',
    no_asuransi     VARCHAR(50)  DEFAULT NULL,
    status          ENUM('Menunggu','Dikonfirmasi','Selesai','Dibatalkan') DEFAULT 'Menunggu',
    catatan_admin   TEXT,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pasien_id)  REFERENCES pasien(id),
    FOREIGN KEY (dokter_id)  REFERENCES dokter(id),
    FOREIGN KEY (jadwal_id)  REFERENCES jadwal_dokter(id)
) ENGINE=InnoDB;

-- ============================================================
-- DATA AWAL (SEED)
-- ============================================================

INSERT INTO departemen (nama, deskripsi, ikon) VALUES
('Kardiologi',          'Spesialis jantung dan pembuluh darah',     '❤️'),
('Neurologi',           'Spesialis otak, saraf, dan tulang belakang','🧠'),
('Ortopedi',            'Spesialis tulang, sendi, dan otot',         '🦴'),
('Pediatri',            'Spesialis kesehatan anak',                  '👶'),
('Onkologi',            'Spesialis kanker dan tumor',                '🔬'),
('Obstetri & Ginekologi','Spesialis kandungan dan kebidanan',        '🫀'),
('Paru-paru',           'Spesialis pernapasan dan paru',             '🫁'),
('Mata',                'Spesialis kesehatan mata',                  '👁️');

INSERT INTO dokter (departemen_id, nama, gelar, pengalaman_thn, rating, bio) VALUES
(1, 'Ahmad Fauzi',    'Sp.JP',   18, 5.0, 'Lulusan FK UI, fellowship di Cleveland Clinic USA'),
(1, 'Ratna Dewi',     'Sp.JP(K)',12, 4.9, 'Sub-spesialis Intervensi Kardiovaskular'),
(2, 'Siti Rahayu',    'Sp.N',    12, 5.0, 'Spesialis stroke dan epilepsi'),
(3, 'Budi Santoso',   'Sp.OT',   15, 4.8, 'Spesialis bedah lutut dan panggul'),
(4, 'Dewi Kusuma',    'Sp.A',    10, 5.0, 'Spesialis tumbuh kembang anak'),
(5, 'Hendra Wijaya',  'Sp.OnK',   8, 4.7, 'Spesialis kemoterapi dan onkologi medis'),
(6, 'Fitri Handayani','Sp.OG',   11, 5.0, 'Spesialis kehamilan risiko tinggi'),
(7, 'Yoga Pratama',   'Sp.P',     9, 4.8, 'Spesialis asma dan penyakit paru obstruksi');

INSERT INTO jadwal_dokter (dokter_id, hari, jam_mulai, jam_selesai, kuota) VALUES
(1,'Senin',   '08:00','12:00',20),(1,'Rabu',  '08:00','12:00',20),(1,'Kamis','13:00','17:00',15),
(2,'Selasa',  '13:00','17:00',15),(2,'Jumat', '08:00','12:00',20),
(3,'Senin',   '13:00','17:00',20),(3,'Rabu',  '13:00','17:00',20),(3,'Jumat','13:00','17:00',15),
(4,'Selasa',  '08:00','12:00',20),(4,'Kamis', '08:00','12:00',20),(4,'Sabtu','08:00','12:00',15),
(5,'Senin',   '08:00','14:00',25),(5,'Selasa','08:00','14:00',25),(5,'Rabu', '08:00','14:00',25),
(6,'Rabu',    '09:00','13:00',15),(6,'Jumat', '09:00','13:00',15),
(7,'Senin',   '10:00','14:00',20),(7,'Rabu',  '10:00','14:00',20),(7,'Sabtu','09:00','12:00',15),
(8,'Selasa',  '08:00','12:00',20),(8,'Kamis', '08:00','12:00',20);
