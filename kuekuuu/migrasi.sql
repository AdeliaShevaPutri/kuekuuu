-- Jalankan SATU KALI di phpMyAdmin (database kueku) supaya jam titipan ikut tersimpan.
-- Data lama tetap aman (jamnya jadi 00:00).
ALTER TABLE titip MODIFY tanggal DATETIME NOT NULL;

-- Tambahkan kolom aktif pada tabel mitra (1 = aktif, 0 = nonaktif / arsip)
ALTER TABLE mitra ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1;
