<?php
require_once __DIR__ . '/../config/koneksi.php';
$tables = ['petugas','anggota','kategori','buku','peminjaman','detail_peminjaman','pengembalian','denda','permintaan_peminjaman','detail_permintaan'];
$missing = [];
foreach ($tables as $table) {
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '$safe'");
    if (!$result || $result->num_rows === 0) $missing[] = $table;
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tes Koneksi Database</title><link rel="stylesheet" href="assets/app.css"></head><body class="login-body"><main class="auth-card"><h1>Tes Koneksi PHP - MySQL</h1>
<?php if (!$missing): ?><div class="notice">Koneksi berhasil. Database <b>db_perpustakaan</b> ditemukan dan seluruh tabel utama dan tabel pengajuan peminjaman tersedia.</div><?php else: ?><div class="notice error">Koneksi berhasil, tetapi ada tabel yang belum ditemukan: <?= htmlspecialchars(implode(', ',$missing),ENT_QUOTES,'UTF-8') ?>. Import database.sql (instalasi baru) atau upgrade_permintaan.sql (database lama).</div><?php endif; ?>
<p><b>Database:</b> db_perpustakaan</p><p><b>Server:</b> localhost</p><p><b>Encoding:</b> utf8mb4</p><a class="btn" href="/PerpustakaanElvino/auth/login.php">Ke halaman login</a></main></body></html>
