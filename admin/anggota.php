<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas']);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$total = (int)$conn->query('SELECT COUNT(*) AS total FROM anggota')->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $conn->prepare(
    'SELECT id_anggota, nama, kelas, username FROM anggota ORDER BY nama LIMIT ? OFFSET ?'
);
$stmt->bind_param('ii', $perPage, $offset);
$stmt->execute();
$members = $stmt->get_result();

header_html('Data Anggota');
notice_from_query();
?>

<section class="panel">
    <h2>Daftar Anggota Perpustakaan</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Username Login</th></tr></thead>
            <tbody>
                <?php if ($members->num_rows): ?>
                    <?php while ($member = $members->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$member['id_anggota'] ?></td>
                            <td><?= e($member['nama']) ?></td>
                            <td><?= e($member['kelas']) ?></td>
                            <td><?= e($member['username']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="empty">Belum ada data anggota.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($page, $totalPages, '/PerpustakaanElvino/admin/anggota.php'); ?>
</section>

<?php footer_html(); ?>
