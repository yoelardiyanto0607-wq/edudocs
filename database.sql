-- ============================================================
-- EduDocs - Skema Database Lengkap (instalasi baru)
-- Database: edudocs (MySQL / MariaDB, XAMPP)
-- Catatan: untuk database lama yang sudah berisi data,
--          gunakan file `migrasi.sql` (tanpa menghapus data).
-- ============================================================

CREATE DATABASE IF NOT EXISTS edudocs
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE edudocs;

-- ------------------------------------------------------------
-- Tabel pengguna
-- role: 'admin' atau 'user'
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabel kategori dokumen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabel dokumen
-- kategori      : nama kategori (disinkronkan dengan categories.nama)
-- category_id   : relasi ke categories.id
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nama_asli VARCHAR(255) NOT NULL,
    nama_dokumen VARCHAR(255) NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    category_id INT DEFAULT NULL,
    mata_kuliah VARCHAR(100) DEFAULT NULL,
    deskripsi TEXT DEFAULT NULL,
    tipe_file VARCHAR(100) NOT NULL,
    ukuran BIGINT NOT NULL,
    tanggal_upload TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY nama_file (nama_file),
    KEY fk_files_users (user_id),
    KEY idx_files_category_id (category_id),
    CONSTRAINT fk_files_users FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_files_categories FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabel riwayat aktivitas pengguna
-- aksi: login, logout, upload, download, edit, hapus, kategori, pengguna
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL DEFAULT NULL,
    aksi VARCHAR(30) NOT NULL,
    deskripsi VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_user (user_id),
    KEY idx_activity_created (created_at),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Kategori bawaan
-- ------------------------------------------------------------
INSERT INTO categories (nama, deskripsi) VALUES
    ('Tugas', 'Dokumen tugas mata kuliah'),
    ('Makalah', 'Makalah akademik'),
    ('Laporan Praktikum', 'Laporan kegiatan praktikum'),
    ('Materi Kuliah', 'Materi dan bahan bacaan kuliah'),
    ('Presentasi', 'Bahan presentasi'),
    ('Jurnal', 'Artikel jurnal dan referensi ilmiah'),
    ('Lainnya', 'Dokumen akademik lainnya')
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- Catatan: pengguna pertama yang mendaftar melalui aplikasi otomatis
-- mendapatkan role 'admin'. Pengguna berikutnya mendapat role 'user'.
