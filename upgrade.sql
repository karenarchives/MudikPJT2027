USE mudik;
ALTER TABLE peserta ADD no_rekening CHAR(13) NOT NULL DEFAULT '';
ALTER TABLE dokumen MODIFY jenis ENUM('KTP','KK','BJB') NOT NULL;
