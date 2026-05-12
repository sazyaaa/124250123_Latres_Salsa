CREATE DATABASE IF NOT EXISTS sistem_booking_lab;
USE sistem_booking_lab;

CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(20)  NOT NULL UNIQUE,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,          
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS laboratorium (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    kapasitas   INT NOT NULL DEFAULT 30,
    deskripsi   TEXT
);

CREATE TABLE IF NOT EXISTS peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    laboratorium_id INT NOT NULL,
    tanggal         DATE NOT NULL,
    waktu           ENUM('08:00','10:30','13:00','15:30') NOT NULL,
    keperluan       TEXT NOT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)         REFERENCES users(id)         ON DELETE CASCADE,
    FOREIGN KEY (laboratorium_id) REFERENCES laboratorium(id)  ON DELETE CASCADE,

    UNIQUE KEY unique_booking (laboratorium_id, tanggal, waktu)
);

INSERT INTO laboratorium (nama, kapasitas, deskripsi) VALUES
('Lab Jaringan',       32, 'Laboratorium untuk praktikum jaringan komputer'),
('Lab Pemrograman A',  30, 'Laboratorium pemrograman dengan spesifikasi standar'),
('Lab Pemrograman B',  30, 'Laboratorium pemrograman dengan spesifikasi standar'),
('Lab Multimedia',     25, 'Laboratorium untuk desain grafis dan multimedia'),
('Lab Database',       30, 'Laboratorium khusus praktikum basis data'),
('Lab RPL',            28, 'Laboratorium rekayasa perangkat lunak');

INSERT INTO users (username, email, password) VALUES
('admin', 'admin@lab.ac.id', 'admin123');
