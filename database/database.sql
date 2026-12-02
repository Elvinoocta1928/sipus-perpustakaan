CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

CREATE TABLE IF NOT EXISTS petugas (
  id_petugas INT(11) NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  PRIMARY KEY (id_petugas)
) ENGINE=InnoDB;

-- Kelompok akses aplikasi hanya Petugas dan Anggota.
-- Nilai admin lama dinormalisasi menjadi Petugas; definisi ENUM tetap mengikuti kamus data PDF.
UPDATE petugas SET role = 'petugas' WHERE role = 'admin';

CREATE TABLE IF NOT EXISTS anggota (
  id_anggota INT(11) NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  kelas VARCHAR(20) DEFAULT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_anggota)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
  id_kategori INT(11) NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS buku (
  id_buku INT(11) NOT NULL AUTO_INCREMENT,
  id_kategori INT(11) NOT NULL,
  judul VARCHAR(200) NOT NULL,
  penulis VARCHAR(100) DEFAULT NULL,
  penerbit VARCHAR(100) DEFAULT NULL,
  tahun_terbit YEAR DEFAULT NULL,
  stok INT(11) NOT NULL DEFAULT 0,
  lokasi_rak VARCHAR(30) DEFAULT NULL,
  PRIMARY KEY (id_buku),
  KEY idx_buku_kategori (id_kategori),
  CONSTRAINT fk_buku_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peminjaman (
  id_peminjaman INT(11) NOT NULL AUTO_INCREMENT,
  id_anggota INT(11) NOT NULL,
  id_petugas INT(11) NOT NULL,
  tanggal_pinjam DATE NOT NULL,
  tanggal_jatuh_tempo DATE NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'dipinjam',
  PRIMARY KEY (id_peminjaman),
  KEY idx_pinjam_anggota (id_anggota),
  KEY idx_pinjam_petugas (id_petugas),
  CONSTRAINT fk_pinjam_anggota FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota),
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_peminjaman (
  id_detail INT(11) NOT NULL AUTO_INCREMENT,
  id_peminjaman INT(11) NOT NULL,
  id_buku INT(11) NOT NULL,
  jumlah INT(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_detail),
  KEY idx_detail_pinjam (id_peminjaman),
  KEY idx_detail_buku (id_buku),
  CONSTRAINT fk_detail_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman),
  CONSTRAINT fk_detail_buku FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengembalian (
  id_pengembalian INT(11) NOT NULL AUTO_INCREMENT,
  id_peminjaman INT(11) NOT NULL UNIQUE,
  tanggal_kembali DATE NOT NULL,
  kondisi_buku VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (id_pengembalian),
  CONSTRAINT fk_kembali_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS denda (
  id_denda INT(11) NOT NULL AUTO_INCREMENT,
  id_peminjaman INT(11) NOT NULL UNIQUE,
  jumlah_denda INT(11) NOT NULL DEFAULT 0,
  status_bayar ENUM('belum','lunas') NOT NULL DEFAULT 'belum',
  PRIMARY KEY (id_denda),
  CONSTRAINT fk_denda_pinjam FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman)
) ENGINE=InnoDB;

INSERT INTO kategori (id_kategori, nama_kategori) VALUES
(1,'Pelajaran'),(2,'Novel'),(3,'Sejarah')
ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori);


-- Fitur tambahan: anggota mengajukan buku, Petugas memeriksa dan mencatat transaksi.
-- Tabel transaksi utama (peminjaman/detail_peminjaman) tetap mengikuti ERD PDF.
CREATE TABLE IF NOT EXISTS permintaan_peminjaman (
  id_permintaan INT(11) NOT NULL AUTO_INCREMENT,
  id_anggota INT(11) NOT NULL,
  tanggal_permintaan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  id_petugas INT(11) DEFAULT NULL,
  catatan_petugas VARCHAR(255) DEFAULT NULL,
  tanggal_diproses DATETIME DEFAULT NULL,
  PRIMARY KEY (id_permintaan),
  KEY idx_permintaan_anggota (id_anggota),
  KEY idx_permintaan_status (status),
  CONSTRAINT fk_permintaan_anggota FOREIGN KEY (id_anggota)
    REFERENCES anggota(id_anggota),
  CONSTRAINT fk_permintaan_petugas FOREIGN KEY (id_petugas)
    REFERENCES petugas(id_petugas) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_permintaan (
  id_detail_permintaan INT(11) NOT NULL AUTO_INCREMENT,
  id_permintaan INT(11) NOT NULL,
  id_buku INT(11) NOT NULL,
  jumlah INT(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_detail_permintaan),
  KEY idx_detail_permintaan (id_permintaan),
  KEY idx_detail_permintaan_buku (id_buku),
  CONSTRAINT fk_detail_permintaan_header FOREIGN KEY (id_permintaan)
    REFERENCES permintaan_peminjaman(id_permintaan) ON DELETE CASCADE,
  CONSTRAINT fk_detail_permintaan_buku FOREIGN KEY (id_buku)
    REFERENCES buku(id_buku)
) ENGINE=InnoDB;
