<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['anggota']);

$stmt = $conn->prepare(
    "SELECT r.id_permintaan, r.tanggal_permintaan, r.status, r.catatan_petugas,
            r.tanggal_diproses,
            GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, ')') ORDER BY b.judul SEPARATOR ', ') AS daftar_buku
     FROM permintaan_peminjaman r
     LEFT JOIN detail_permintaan d ON d.id_permintaan=r.id_permintaan
     LEFT JOIN buku b ON b.id_buku=d.id_buku
     WHERE r.id_anggota=?
     GROUP BY r.id_permintaan, r.tanggal_permintaan, r.status, r.catatan_petugas, r.tanggal_diproses
     ORDER BY r.id_permintaan DESC"
);
$stmt->bind_param('i', $_SESSION['id']);
$stmt->execute();
$requests = $stmt->get_result();
header_html('Permintaan Saya');
notice_from_query();
?>
<section class="panel">
    <h2>Status Permintaan Peminjaman</h2>
    <p class="hint">Permintaan yang kamu kirim akan diperiksa Petugas. Status Menunggu berarti belum diproses. Jika disetujui, transaksi akan masuk ke halaman Pinjaman Saya.</p>
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Buku yang dipilih</th><th>Tanggal Pengajuan</th><th>Status</th><th>Catatan Petugas</th></tr></thead>
        <tbody>
        <?php if ($requests->num_rows): while ($r = $requests->fetch_assoc()): ?>
            <tr>
                <td>#<?= (int)$r['id_permintaan'] ?></td>
                <td><?= e($r['daftar_buku'] ?: '-') ?></td>
                <td><?= e($r['tanggal_permintaan']) ?></td>
                <td><span class="pill <?= $r['status']==='disetujui'?'good':($r['status']==='ditolak'?'bad':'warn') ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td><?= e($r['catatan_petugas'] ?: '-') ?></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5" class="empty">Kamu belum pernah mengajukan peminjaman. Buka E-Catalog untuk memilih buku.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
    <div class="actions" style="margin-top:15px"><a class="btn" href="/PerpustakaanElvino/shared/katalog.php">Pilih Buku di E-Catalog</a><a class="btn secondary" href="/PerpustakaanElvino/member/pinjaman_saya.php">Lihat Pinjaman Saya</a></div>
</section>
<?php footer_html(); ?>
