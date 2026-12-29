-- SQL Rollback untuk Plugin Usulan Buku
-- Peringatan: Jalankan hanya jika ingin menghapus seluruh data usulan buku secara permanen.
-- Pastikan sudah melakukan backup database terlebih dahulu.

DROP TABLE IF EXISTS `book_suggestion`;
