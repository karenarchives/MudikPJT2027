-- Jalankan SATU KALI setelah cadangkan database
USE mudik;
ALTER TABLE peserta MODIFY status ENUM('Menunggu','Disetujui','Ditolak','Batal') NOT NULL DEFAULT 'Menunggu',
  ADD domisili VARCHAR(255) NOT NULL DEFAULT '', ADD kota_domisili VARCHAR(50) NOT NULL DEFAULT '',
  ADD pekerjaan VARCHAR(80) NOT NULL DEFAULT '', ADD usaha VARCHAR(80) NOT NULL DEFAULT '',
  ADD program VARCHAR(30) NOT NULL DEFAULT 'Mudik Gratis 2027',
  ADD alasan_batal VARCHAR(200) NULL, ADD dibatalkan DATETIME NULL, ADD kursi_dilepas VARCHAR(30) NULL,
  DROP INDEX nik;
-- agar NIK yang batal bisa mendaftar lagi (cek ganda dilakukan di index.php)
ALTER TABLE anggota_keluarga DROP INDEX nik;
ALTER TABLE dokumen MODIFY jenis ENUM('KTP','KK','BJB','SKTM') NOT NULL;
