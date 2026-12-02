<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kategori'])) {
    $id = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim((string)($_POST['nama_kategori'] ?? ''));

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        $duplicate = $conn->prepare(
            'SELECT id_kategori FROM kategori WHERE nama_kategori = ? AND id_kategori <> ? LIMIT 1'
        );
        $duplicate->bind_param('si', $nama, $id);
        $duplicate->execute();

        if ($duplicate->get_result()->fetch_assoc()) {
            $error = 'Nama kategori sudah tersedia. Gunakan nama kategori yang berbeda.';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?');
                    $stmt->bind_param('si', $nama, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
                    $stmt->bind_param('s', $nama);
                }
                $stmt->execute();
                header('Location: /PerpustakaanElvino/admin/kategori_rak.php?msg=' . urlencode('Kategori berhasil disimpan.'));
                exit;
            } catch (mysqli_sql_exception $exception) {
                $error = 'Kategori gagal disimpan. Periksa kembali data database.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_kategori'])) {
    $id = (int)($_POST['id_kategori'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM kategori WHERE id_kategori = ?');
    $stmt->bind_param('i', $id);

    try {
        $stmt->execute();
        $message = $stmt->affected_rows > 0
            ? 'Kategori berhasil dihapus.'
            : 'Kategori tidak ditemukan.';
    } catch (mysqli_sql_exception $exception) {
        $message = 'Kategori tidak dapat dihapus karena masih digunakan oleh data buku.';
    }

    header('Location: /PerpustakaanElvino/admin/kategori_rak.php?msg=' . urlencode($message));
    exit;
}

$edit = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$total = (int)$conn->query('SELECT COUNT(*) AS total FROM kategori')->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $conn->prepare(
    'SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
     FROM kategori k
     LEFT JOIN buku b ON b.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY k.nama_kategori
     LIMIT ? OFFSET ?'
);
$stmt->bind_param('ii', $perPage, $offset);
$stmt->execute();
$categories = $stmt->get_result();

$rackLocations = $conn->query(
    "SELECT TRIM(lokasi_rak) AS lokasi_rak, COUNT(*) AS jumlah_buku
     FROM buku
     WHERE lokasi_rak IS NOT NULL AND TRIM(lokasi_rak) <> ''
     GROUP BY TRIM(lokasi_rak)
     ORDER BY TRIM(lokasi_rak)"
);

header_html('Kategori & Lokasi Rak');
notice_from_query();
if ($error !== '') {
    echo '<div class="notice error">' . e($error) . '</div>';
}
?>

<section class="panel">
    <h2><?= $edit ? 'Edit Kategori Buku' : 'Tambah Kategori Buku' ?></h2>
    <form method="post" class="category-form">
        <input type="hidden" name="id_kategori" value="<?= (int)($edit['id_kategori'] ?? 0) ?>">
        <div class="toolbar">
            <input class="search-input" name="nama_kategori" maxlength="100" placeholder="Contoh: Novel, Pelajaran, Sejarah" value="<?= e($edit['nama_kategori'] ?? '') ?>" required>
            <button type="submit" name="simpan_kategori">Simpan Kategori</button>
            <?php if ($edit): ?>
                <a class="btn secondary" href="/PerpustakaanElvino/admin/kategori_rak.php">Batal</a>
            <?php endif; ?>
        </div>
    </form>
    <p class="hint">Kategori digunakan untuk mengelompokkan buku pada halaman Data Buku dan E-Catalog.</p>
</section>

<section class="panel">
    <h2>Daftar Kategori Buku</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama Kategori</th><th>Jumlah Buku</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php if ($categories->num_rows): ?>
                    <?php while ($row = $categories->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$row['id_kategori'] ?></td>
                            <td><?= e($row['nama_kategori']) ?></td>
                            <td><?= (int)$row['jumlah_buku'] ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn light" href="/PerpustakaanElvino/admin/kategori_rak.php?edit=<?= (int)$row['id_kategori'] ?>">Edit</a>
                                    <form method="post" class="inline" onsubmit="return confirm('Hapus kategori ini?')">
                                        <input type="hidden" name="id_kategori" value="<?= (int)$row['id_kategori'] ?>">
                                        <button type="submit" class="danger" name="hapus_kategori">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="empty">Belum ada kategori buku.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_links($page, $totalPages, '/PerpustakaanElvino/admin/kategori_rak.php'); ?>
</section>

<section class="panel">
    <h2>Lokasi Rak yang Digunakan</h2>
    <p class="hint">Sesuai ERD pada laporan, lokasi rak disimpan pada kolom <code>buku.lokasi_rak</code>, bukan pada tabel rak terpisah. Untuk menambah atau mengubah lokasi, buka menu Data Buku lalu isi kolom Lokasi Rak.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Lokasi Rak</th><th>Jumlah Buku</th><th>Pengaturan</th></tr></thead>
            <tbody>
                <?php if ($rackLocations->num_rows): ?>
                    <?php while ($rack = $rackLocations->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($rack['lokasi_rak']) ?></td>
                            <td><?= (int)$rack['jumlah_buku'] ?></td>
                            <td><a class="btn light" href="/PerpustakaanElvino/shared/katalog.php">Buka Data Buku</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="empty">Belum ada lokasi rak. Isi lokasi rak saat menambahkan atau mengedit buku.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php footer_html(); ?>
