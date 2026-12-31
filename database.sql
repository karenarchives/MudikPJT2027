CREATE DATABASE IF NOT EXISTS mudik CHARACTER SET utf8mb4;
USE mudik;
CREATE TABLE bus (id INT AUTO_INCREMENT PRIMARY KEY, tujuan VARCHAR(80) NOT NULL, kapasitas INT UNSIGNED NOT NULL, sisa INT UNSIGNED NOT NULL);
CREATE TABLE peserta (
  id INT AUTO_INCREMENT PRIMARY KEY, kode CHAR(10) NOT NULL UNIQUE, nik CHAR(16) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL, hp VARCHAR(15) NOT NULL, anggota VARCHAR(400) NOT NULL DEFAULT '',
  kursi TINYINT UNSIGNED NOT NULL, bus_id INT NOT NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (bus_id) REFERENCES bus(id));
CREATE TABLE admin (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL);
CREATE TABLE percobaan (ip VARCHAR(45), aksi VARCHAR(10), waktu INT, KEY (ip,aksi,waktu));
INSERT INTO bus (tujuan,kapasitas,sisa) VALUES ('Semarang',50,50),('Solo',50,50),('Purwokerto',50,50);

-- Jadwal, titik kumpul, dan armada
CREATE TABLE titik_jemput (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, alamat VARCHAR(200) NOT NULL, jam_kumpul TIME NOT NULL);
INSERT INTO titik_jemput (nama,alamat,jam_kumpul) VALUES ('Titik Kumpul A (contoh)','Isi alamat lengkap','06:00'),('Titik Kumpul B (contoh)','Isi alamat lengkap','06:30');
ALTER TABLE bus ADD tanggal_berangkat DATE NULL, ADD jam_berangkat TIME NULL, ADD nomor_polisi VARCHAR(15) NULL,
  ADD nama_sopir VARCHAR(100) NULL, ADD hp_sopir VARCHAR(15) NULL, ADD koordinator VARCHAR(100) NULL;
-- Data lengkap pendaftar
ALTER TABLE peserta ADD jenis_kelamin ENUM('L','P') NOT NULL, ADD tanggal_lahir DATE NOT NULL,
  ADD alamat VARCHAR(255) NOT NULL, ADD no_kk CHAR(16) NOT NULL, ADD titik_id INT NOT NULL,
  ADD darurat_nama VARCHAR(100) NOT NULL, ADD darurat_hp VARCHAR(15) NOT NULL,
  ADD FOREIGN KEY (titik_id) REFERENCES titik_jemput(id);
CREATE TABLE anggota_keluarga (id INT AUTO_INCREMENT PRIMARY KEY, peserta_id INT NOT NULL, nik CHAR(16) NOT NULL UNIQUE, nama VARCHAR(100) NOT NULL,
  FOREIGN KEY (peserta_id) REFERENCES peserta(id) ON DELETE CASCADE);
-- Disiapkan untuk fitur lanjutan (belum dipakai halaman web)
CREATE TABLE dokumen (id INT AUTO_INCREMENT PRIMARY KEY, peserta_id INT NOT NULL, jenis ENUM('KTP','KK') NOT NULL, nama_file VARCHAR(100) NOT NULL,
  diunggah TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (peserta_id) REFERENCES peserta(id) ON DELETE CASCADE);
CREATE TABLE kursi (bus_id INT NOT NULL, nomor TINYINT UNSIGNED NOT NULL, peserta_id INT NULL, PRIMARY KEY (bus_id,nomor),
  FOREIGN KEY (bus_id) REFERENCES bus(id), FOREIGN KEY (peserta_id) REFERENCES peserta(id) ON DELETE SET NULL);
CREATE TABLE kehadiran (peserta_id INT PRIMARY KEY, waktu DATETIME NOT NULL, petugas_id INT NOT NULL,
  FOREIGN KEY (peserta_id) REFERENCES peserta(id) ON DELETE CASCADE, FOREIGN KEY (petugas_id) REFERENCES admin(id));
CREATE TABLE pengumuman (id INT AUTO_INCREMENT PRIMARY KEY, judul VARCHAR(150) NOT NULL, isi TEXT NOT NULL, tayang TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE log_admin (id INT AUTO_INCREMENT PRIMARY KEY, admin_id INT NOT NULL, aksi VARCHAR(100) NOT NULL, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admin(id));
ALTER TABLE peserta ADD no_rekening CHAR(13) NOT NULL DEFAULT '';
ALTER TABLE dokumen MODIFY jenis ENUM('KTP','KK','BJB') NOT NULL;
