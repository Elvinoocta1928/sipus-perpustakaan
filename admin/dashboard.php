<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas']);
$totalBuku = (int)$conn->query('SELECT COUNT(*) AS n FROM buku')->fetch_assoc()['n'];
$totalAnggota = (int)$conn->query('SELECT COUNT(*) AS n FROM anggota')->fetch_assoc()['n'];
$sedang = (int)$conn->query("SELECT COUNT(*) AS n FROM peminjaman WHERE status='dipinjam'")->fetch_assoc()['n'];
$dendaAktif = (int)$conn->query("SELECT COUNT(*) AS n FROM denda WHERE status_bayar='belum' AND jumlah_denda>0")->fetch_assoc()['n'];
$permintaanMenunggu = (int)$conn->query("SELECT COUNT(*) AS n FROM permintaan_peminjaman WHERE status='menunggu'")->fetch_assoc()['n'];
$terbaru = $conn->query("SELECT p.id_peminjaman,a.nama AS anggota,GROUP_CONCAT(b.judul SEPARATOR ', ') AS judul,p.tanggal_jatuh_tempo,p.status FROM peminjaman p JOIN anggota a ON a.id_anggota=p.id_anggota LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman LEFT JOIN buku b ON b.id_buku=dp.id_buku GROUP BY p.id_peminjaman,a.nama,p.tanggal_jatuh_tempo,p.status ORDER BY p.id_peminjaman DESC LIMIT 6");
header_html('Dashboard Petugas');
?>
<section class="cards">
  <div class="stat"><div class="label">Total Buku</div><div class="num"><?= number_format($totalBuku) ?></div></div>
  <div class="stat"><div class="label">Anggota</div><div class="num"><?= number_format($totalAnggota) ?></div></div>
  <div class="stat"><div class="label">Sedang Dipinjam</div><div class="num"><?= number_format($sedang) ?></div></div>
  <div class="stat"><div class="label">Denda Aktif</div><div class="num"><?= number_format($dendaAktif) ?></div></div>
  <div class="stat"><div class="label">Permintaan Menunggu</div><div class="num"><?= number_format($permintaanMenunggu) ?></div></div>
</section>
<section class="panel"><h2>Peminjaman Terbaru</h2><table><thead><tr><th>ID</th><th>Anggota</th><th>Judul Buku</th><th>Jatuh Tempo</th><th>Status</th></tr></thead><tbody>
<?php if($terbaru->num_rows): while($r=$terbaru->fetch_assoc()): ?><tr><td>#<?= (int)$r['id_peminjaman'] ?></td><td><?= e($r['anggota']) ?></td><td><?= e($r['judul']) ?></td><td><?= e($r['tanggal_jatuh_tempo']) ?></td><td><span class="pill <?= $r['status']==='dikembalikan'?'good':'warn' ?>"><?= e($r['status']) ?></span></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="empty">Belum ada transaksi peminjaman.</td></tr><?php endif; ?>
</tbody></table></section>
<section class="panel"><h2>Akses Cepat</h2><div class="actions"><a class="btn" href="/PerpustakaanElvino/shared/katalog.php">Data Buku</a><a class="btn success" href="/PerpustakaanElvino/admin/permintaan.php">Periksa Permintaan (<?= number_format($permintaanMenunggu) ?>)</a><a class="btn secondary" href="/PerpustakaanElvino/admin/sirkulasi.php">Peminjaman Manual</a><a class="btn secondary" href="/PerpustakaanElvino/admin/laporan.php">Lihat Laporan / Denda</a></div></section>
<?php footer_html(); ?>
