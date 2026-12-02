USE db_perpustakaan;

-- Jalankan file ini HANYA untuk database db_perpustakaan yang sudah ada.
-- Tidak menghapus data buku, anggota, petugas, atau transaksi.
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
