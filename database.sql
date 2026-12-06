-- Membuat database 'tanyain' jika belum ada dengan dukungan karakter Unicode lengkap (utf8mb4)
CREATE DATABASE IF NOT EXISTS tanyain
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Menggunakan database 'tanyain' untuk perintah selanjutnya
USE tanyain;

-- Tabel pengguna (menyimpan data akun, peran, dan waktu pendaftaran)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,                                  -- ID unik pengguna
    name VARCHAR(80) NOT NULL,                                          -- Nama lengkap pengguna
    email VARCHAR(120) NOT NULL UNIQUE,                                 -- Email unik untuk login
    password VARCHAR(255) NOT NULL,                                     -- Hash password pengguna
    role ENUM('developer', 'member') NOT NULL DEFAULT 'member',         -- Peran pengguna (default: member)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP                      -- Waktu pembuatan akun
) ENGINE=InnoDB;

-- Tabel pertanyaan (menyimpan pertanyaan yang diajukan oleh pengguna)
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,                                  -- ID unik pertanyaan
    user_id INT NOT NULL,                                               -- ID pengguna pembuat pertanyaan
    title VARCHAR(180) NOT NULL,                                        -- Judul pertanyaan
    body TEXT NOT NULL,                                                 -- Isi/detail pertanyaan
    category VARCHAR(60) NOT NULL,                                      -- Kategori pertanyaan
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,                      -- Waktu pertanyaan dibuat
    updated_at TIMESTAMP NULL DEFAULT NULL,                             -- Waktu terakhir pertanyaan diperbarui
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE        -- Hapus pertanyaan jika user dihapus
) ENGINE=InnoDB;

-- Tabel jawaban (menyimpan balasan/jawaban utama maupun balasan bertingkat)
CREATE TABLE IF NOT EXISTS answers (
    id INT AUTO_INCREMENT PRIMARY KEY,                                  -- ID unik jawaban/balasan
    question_id INT NOT NULL,                                           -- ID pertanyaan yang dijawab
    parent_id INT NULL DEFAULT NULL,                                    -- ID jawaban induk (NULL = jawaban utama, terisi = balasan)
    user_id INT NOT NULL,                                               -- ID pengguna pemberi jawaban/balasan
    body TEXT NOT NULL,                                                 -- Isi jawaban/balasan
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,                      -- Waktu jawaban dibuat
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE, -- Hapus jawaban jika pertanyaan dihapus
    FOREIGN KEY (parent_id) REFERENCES answers(id) ON DELETE CASCADE,     -- Hapus balasan jika jawaban induk dihapus
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE        -- Hapus jawaban jika user dihapus
) ENGINE=InnoDB;