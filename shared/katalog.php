<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas','anggota']);
$staff = ($_SESSION['role'] === 'petugas');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_buku'])) {
    wajib_login(['petugas']);
    $id = (int)($_POST['id_buku'] ?? 0);
    $kategori = (int)($_POST['id_kategori'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahunRaw = trim($_POST['tahun_terbit'] ?? '');
    $tahun = ($tahunRaw === '') ? null : (int)$tahunRaw;
    $stok = (int)($_POST['stok'] ?? 0);
    $rak = trim($_POST['lokasi_rak'] ?? '');
    if ($judul === '' || $kategori < 1 || $stok < 0 || ($tahun !== null && ($tahun < 1901 || $tahun > 2155))) {
        $error = 'Periksa kembali judul, kategori, tahun terbit, dan stok buku.';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE buku SET id_kategori=?,judul=?,penulis=?,penerbit=?,tahun_terbit=?,stok=?,lokasi_rak=? WHERE id_buku=?');
            $stmt->bind_param('isssiisi', $kategori, $judul, $penulis, $penerbit, $tahun, $stok, $rak, $id);
        } else {
            $stmt = $conn->prepare('INSERT INTO buku(id_kategori,judul,penulis,penerbit,tahun_terbit,stok,lokasi_rak) VALUES(?,?,?,?,?,?,?)');
            $stmt->bind_param('isssiis', $kategori, $judul, $penulis, $penerbit, $tahun, $stok, $rak);
        }
        try { $stmt->execute(); header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode('Data buku berhasil disimpan.')); exit; }
        catch (mysqli_sql_exception $e) { $error = 'Data buku gagal disimpan. Periksa relasi kategori atau data yang dimasukkan.'; }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_buku'])) {
    wajib_login(['petugas']);
    $id = (int)($_POST['id_buku'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM buku WHERE id_buku=?');
    $stmt->bind_param('i', $id);
    try { $stmt->execute(); $msg = 'Data buku berhasil dihapus.'; }
    catch (mysqli_sql_exception $e) { $msg = 'Buku tidak dapat dihapus karena sudah tercatat dalam transaksi.'; }
    header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode($msg)); exit;
}

$edit = null;
if ($staff && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM buku WHERE id_buku=?');
    $stmt->bind_param('i', $id); $stmt->execute(); $edit = $stmt->get_result()->fetch_assoc();
}
$categories = $conn->query('SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['kategori'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$where = ' WHERE (b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ?)';
$params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
$types = 'sss';
if ($cat > 0) { $where .= ' AND b.id_kategori=?'; $params[] = $cat; $types .= 'i'; }
$countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM buku b' . $where);
bind_stmt_params($countStmt, $types, $params); $countStmt->execute();
$totalRows = (int)$countStmt->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = 'SELECT b.*,k.nama_kategori FROM buku b LEFT JOIN kategori k ON k.id_kategori=b.id_kategori' . $where . ' ORDER BY b.judul LIMIT ? OFFSET ?';
$paramsData = $params; $paramsData[] = $perPage; $paramsData[] = $offset; $typesData = $types . 'ii';
$stmt = $conn->prepare($sql); bind_stmt_params($stmt, $typesData, $paramsData); $stmt->execute();
$books = $stmt->get_result();
$baseUrl = '/PerpustakaanElvino/shared/katalog.php?' . http_build_query(['q'=>$q, 'kategori'=>$cat]);
header_html($staff ? 'Data Buku / Katalog' : 'E-Catalog Buku');
notice_from_query();
if ($error) echo '<div class="notice error">' . e($error) . '</div>';
if ($staff): ?>
<section class="panel"><h2><?= $edit ? 'Edit Data Buku' : 'Tambah Data Buku' ?></h2>
<?php if (!$categories): ?><div class="notice error">Buat kategori terlebih dahulu pada menu Kategori & Rak.</div><?php else: ?>
<form method="post"><input type="hidden" name="id_buku" value="<?= (int)($edit['id_buku'] ?? 0) ?>"><div class="form-grid">
<div class="field"><label>Judul Buku *</label><input name="judul" required value="<?= e($edit['judul'] ?? '') ?>"></div>
<div class="field"><label>Kategori *</label><select name="id_kategori" required><option value="">Pilih kategori</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= (int)($edit['id_kategori'] ?? 0)===(int)$c['id_kategori']?'selected':'' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label>Penulis</label><input name="penulis" value="<?= e($edit['penulis'] ?? '') ?>"></div>
<div class="field"><label>Penerbit</label><input name="penerbit" value="<?= e($edit['penerbit'] ?? '') ?>"></div>
<div class="field"><label>Tahun Terbit</label><input type="number" name="tahun_terbit" min="1901" max="2155" value="<?= e($edit['tahun_terbit'] ?? '') ?>"></div>
<div class="field"><label>Stok</label><input type="number" name="stok" min="0" required value="<?= e($edit['stok'] ?? 0) ?>"></div>
<div class="field"><label>Lokasi Rak</label><input name="lokasi_rak" value="<?= e($edit['lokasi_rak'] ?? '') ?>"></div>
</div><div class="actions"><button name="simpan_buku">Simpan Buku</button><?php if($edit): ?><a class="btn secondary" href="/PerpustakaanElvino/shared/katalog.php">Batal Edit</a><?php endif; ?></div></form><?php endif; ?></section>
<?php endif; ?>
<section class="panel"><h2><?= $staff ? 'Daftar Buku' : 'Temukan Buku di Perpustakaan' ?></h2>
<form method="get" class="toolbar"><input class="search-input" name="q" placeholder="Cari judul / penulis / penerbit" value="<?= e($q) ?>"><select class="search-input" name="kategori" style="max-width:220px"><option value="0">Semua Kategori</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= $cat===(int)$c['id_kategori']?'selected':'' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select><button type="submit">Cari</button><a class="btn secondary" href="/PerpustakaanElvino/shared/katalog.php">Reset</a></form>
<?php if (!$staff): ?>
<form method="post" action="/PerpustakaanElvino/member/ajukan_peminjaman.php" id="requestBooksForm">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="notice">Pilih satu atau beberapa buku, atur jumlahnya, lalu klik <b>Ajukan Peminjaman</b>. Permintaan akan diperiksa Petugas. Stok baru berkurang setelah Petugas menyetujui.</div>
<div class="book-grid">
<?php if($books->num_rows): while($b=$books->fetch_assoc()): ?>
<article class="book-card">
<div class="cover">📖</div>
<h3><?= e($b['judul']) ?></h3>
<p>Penulis: <?= e($b['penulis'] ?: '-') ?></p>
<p>Kategori: <?= e($b['nama_kategori'] ?: '-') ?></p>
<p>Penerbit: <?= e($b['penerbit'] ?: '-') ?></p>
<p>Lokasi: <?= e($b['lokasi_rak'] ?: '-') ?></p>
<div class="stock">Stok tersedia: <?= (int)$b['stok'] ?></div>
<label class="select-book"><input type="checkbox" name="id_buku[]" value="<?= (int)$b['id_buku'] ?>" <?= (int)$b['stok'] < 1 ? 'disabled' : '' ?>> Pilih buku ini</label>
<div class="field quantity-field"><label for="jumlah_<?= (int)$b['id_buku'] ?>">Jumlah</label><input id="jumlah_<?= (int)$b['id_buku'] ?>" type="number" name="jumlah[<?= (int)$b['id_buku'] ?>]" min="1" max="<?= min(20, max(1, (int)$b['stok'])) ?>" value="1" <?= (int)$b['stok'] < 1 ? 'disabled' : '' ?>></div>
</article>
<?php endwhile; else: ?><div class="empty">Buku yang dicari belum ditemukan.</div><?php endif; ?>
</div>
<?php if ($books->num_rows): ?><div class="actions" style="margin-top:18px"><button type="submit">Ajukan Peminjaman Buku Terpilih</button></div><?php endif; ?>
</form>
<?php else: ?>
<table><thead><tr><th>Judul Buku</th><th>Kategori</th><th>Penulis</th><th>Penerbit</th><th>Tahun</th><th>Stok</th><th>Lokasi Rak</th><th>Aksi</th></tr></thead><tbody>
<?php if($books->num_rows): while($b=$books->fetch_assoc()): ?><tr><td><?= e($b['judul']) ?></td><td><?= e($b['nama_kategori']) ?></td><td><?= e($b['penulis']) ?></td><td><?= e($b['penerbit']) ?></td><td><?= e($b['tahun_terbit']) ?></td><td><?= (int)$b['stok'] ?></td><td><?= e($b['lokasi_rak']) ?></td><td><div class="actions"><a class="btn light" href="/PerpustakaanElvino/shared/katalog.php?edit=<?= (int)$b['id_buku'] ?>">Edit</a><form method="post" class="inline" onsubmit="return confirm('Hapus data buku ini?')"><input type="hidden" name="id_buku" value="<?= (int)$b['id_buku'] ?>"><button class="danger" name="hapus_buku">Hapus</button></form></div></td></tr><?php endwhile; else: ?><tr><td colspan="8" class="empty">Belum ada data buku.</td></tr><?php endif; ?>
</tbody></table>
<?php endif; ?>
<?php pagination_links($page, $totalPages, $baseUrl); ?>
</section>
<?php footer_html(); ?>
