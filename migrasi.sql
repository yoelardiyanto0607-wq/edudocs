-- ============================================================
-- EduDocs - Migrasi Database
-- Untuk database `edudocs` yang SUDAH ADA (data lama tetap aman).
-- Jalankan SATU KALI melalui phpMyAdmin atau terminal:
--   C:\xampp\mysql\bin\mysql.exe -u root edudocs < migrasi.sql
--
-- Perubahan:
--   1. users    : + kolom email (opsional, unik) dan role (admin/user)
--   2. categories: tabel baru untuk manajemen kategori
--   3. files    : + kolom category_id (relasi ke categories)
--   4. Mengisi kategori bawaan dan menghubungkan data lama
--   5. Menetapkan pengguna pertama sebagai admin
-- ============================================================

USE edudocs;

-- 1. Tabel users: tambah email dan role
ALTER TABLE users
    ADD COLUMN email VARCHAR(100) NULL DEFAULT NULL AFTER username,
    ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER password,
    ADD UNIQUE KEY uq_users_email (email);

-- 2. Tabel kategori
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Kolom relasi kategori pada files
ALTER TABLE files
    ADD COLUMN category_id INT NULL DEFAULT NULL AFTER kategori,
    ADD KEY idx_files_category_id (category_id),
    ADD CONSTRAINT fk_files_categories FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE;

-- 4. Kategori bawaan
INSERT INTO categories (nama, deskripsi) VALUES
    ('Tugas', 'Dokumen tugas mata kuliah'),
    ('Makalah', 'Makalah akademik'),
    ('Laporan Praktikum', 'Laporan kegiatan praktikum'),
    ('Materi Kuliah', 'Materi dan bahan bacaan kuliah'),
    ('Presentasi', 'Bahan presentasi'),
    ('Jurnal', 'Artikel jurnal dan referensi ilmiah'),
    ('Lainnya', 'Dokumen akademik lainnya');

-- Kategori tambahan yang sudah dipakai dokumen lama
INSERT INTO categories (nama)
SELECT DISTINCT kategori FROM files
WHERE kategori IS NOT NULL AND kategori <> ''
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- Hubungkan dokumen lama ke kategori melalui nama kategori
UPDATE files f
JOIN categories c ON c.nama = f.kategori
SET f.category_id = c.id
WHERE f.category_id IS NULL;

-- 5. Pengguna pertama (tertua) menjadi admin bila belum ada admin
UPDATE users
SET role = 'admin'
WHERE id = (SELECT id FROM (SELECT MIN(id) AS id FROM users) AS pertama)
  AND NOT EXISTS (
      SELECT 1 FROM (SELECT id FROM users WHERE role = 'admin') AS admins
  );

-- 6. Tabel riwayat aktivitas (upload / download / edit / hapus / login, dll.)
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
