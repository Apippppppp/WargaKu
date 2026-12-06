-- ============================================================================
-- Patch 001: memperbaiki data contoh pada wargaku_database.sql
-- Jalankan SEKALI, setelah wargaku_database.sql diimpor:
--   mysql -u root wargaku < database/sql/patch_001_perbaiki_data_contoh.sql
-- ============================================================================
-- Masalah: tagihan contoh di-INSERT dengan kolom `dibayar` sudah terisi, lalu
-- pembayaran berstatus DIKONFIRMASI di-INSERT sesudahnya. Trigger
-- trg_pembayaran_setelah_insert menambahkan nominalnya LAGI, sehingga
-- tagihan 1-3 jadi terbayar 2x (Rp150.000 dari tagihan Rp75.000, dst.).
-- Selain itu tagihan #4 sudah "dibayar 55rb" tanpa pembayaran terkonfirmasi,
-- padahal antrean verifikasi berisi pembayaran 55rb (pada demo frontend: 45rb),
-- sehingga mengonfirmasinya akan melampaui total tagihan.
-- ============================================================================
USE wargaku;

-- 1) Tagihan 1-3: kembalikan ke nominal yang benar (trigger BEFORE UPDATE
--    otomatis menetapkan status LUNAS).
UPDATE tagihan SET dibayar = total WHERE id IN (1, 2, 3);

-- 2) Tagihan 4 (keamanan Nov B-14): sudah dibayar 55rb (terkonfirmasi),
--    sisa 45rb sedang menunggu verifikasi (sama dengan demo frontend).
UPDATE tagihan SET dibayar = 0, status = 'BELUM_DIBAYAR' WHERE id = 4;
INSERT INTO pembayaran (tagihan_id, pembayar_id, nominal, metode, referensi_metode, status, catatan, dibayar_pada, dikonfirmasi_oleh, dikonfirmasi_pada)
VALUES (4, 1, 55000.00, 'TRANSFER', 'Transfer BCA', 'DIKONFIRMASI', 'Pembayaran pertama', '2026-11-01 09:00:00', 3, '2026-11-01 09:30:00');
UPDATE pembayaran SET nominal = 45000.00 WHERE id = 4;
