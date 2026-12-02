<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['anggota']);
$stmt = $conn->prepare("SELECT p.id_peminjaman,p.tanggal_pinjam,p.tanggal_jatuh_tempo,p.status,GROUP_CONCAT(CONCAT(b.judul,' (',dp.jumlah,')') SEPARATOR ', ') AS buku, COALESCE(d.jumlah_denda,0) AS jumlah_denda,d.status_bayar FROM peminjaman p LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman LEFT JOIN buku b ON b.id_buku=dp.id_buku LEFT JOIN denda d ON d.id_peminjaman=p.id_peminjaman WHERE p.id_anggota=? GROUP BY p.id_peminjaman,p.tanggal_pinjam,p.tanggal_jatuh_tempo,p.status,d.jumlah_denda,d.status_bayar ORDER BY p.id_peminjaman DESC");
$stmt->bind_param('i', $_SESSION['id']);
$stmt->execute();
$data = $stmt->get_result();
header_html('Pinjaman Saya');
?>
<section class="panel"><h2>Riwayat Peminjaman</h2><p class="hint">Halaman ini menampilkan transaksi milik akun anggota yang sedang login. Pencatatan peminjaman dan pengembalian dilakukan oleh petugas perpustakaan.</p><table><thead><tr><th>ID</th><th>Buku</th><th>Tanggal Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Denda</th></tr></thead><tbody>
<?php if($data->num_rows): while($r=$data->fetch_assoc()): ?><tr><td>#<?= (int)$r['id_peminjaman'] ?></td><td><?= e($r['buku']) ?></td><td><?= e($r['tanggal_pinjam']) ?></td><td><?= e($r['tanggal_jatuh_tempo']) ?></td><td><span class="pill <?= $r['status']==='dikembalikan'?'good':'warn' ?>"><?= e($r['status']) ?></span></td><td><?= rupiah($r['jumlah_denda']) ?><?= $r['jumlah_denda']>0?' ('.e($r['status_bayar']).')':'' ?></td></tr><?php endwhile; else: ?><tr><td colspan="6" class="empty">Belum ada riwayat peminjaman.</td></tr><?php endif; ?>
</tbody></table></section>
<?php footer_html(); ?>
