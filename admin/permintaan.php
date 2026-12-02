<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas']);

$error = '';
$today = date('Y-m-d');
$dueDate = date('Y-m-d', strtotime('+7 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $requestId = filter_var($_POST['id_permintaan'] ?? null, FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';
        $note = trim((string)($_POST['catatan_petugas'] ?? ''));
        if (!$requestId || $requestId < 1 || !in_array($action, ['approve', 'reject'], true)) {
            $error = 'Data permintaan tidak valid.';
        } elseif (strlen($note) > 255) {
            $error = 'Catatan maksimal 255 karakter.';
        } elseif ($action === 'reject') {
            $staffId = (int)$_SESSION['id'];
            $stmt = $conn->prepare("UPDATE permintaan_peminjaman SET status='ditolak', id_petugas=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_permintaan=? AND status='menunggu'");
            $stmt->bind_param('isi', $staffId, $note, $requestId);
            $stmt->execute();
            if ($stmt->affected_rows === 1) {
                header('Location: /PerpustakaanElvino/admin/permintaan.php?msg=' . urlencode('Permintaan berhasil ditolak.'));
                exit;
            }
            $error = 'Permintaan tidak ditemukan atau sudah diproses.';
        } else {
            $started = false;
            try {
                $conn->begin_transaction();
                $started = true;

                $getRequest = $conn->prepare("SELECT id_permintaan, id_anggota, status FROM permintaan_peminjaman WHERE id_permintaan=? FOR UPDATE");
                $getRequest->bind_param('i', $requestId);
                $getRequest->execute();
                $request = $getRequest->get_result()->fetch_assoc();
                if (!$request || $request['status'] !== 'menunggu') {
                    throw new RuntimeException('Permintaan tidak ditemukan atau sudah diproses.');
                }

                $detailStmt = $conn->prepare('SELECT id_buku, jumlah FROM detail_permintaan WHERE id_permintaan=? ORDER BY id_buku');
                $detailStmt->bind_param('i', $requestId);
                $detailStmt->execute();
                $details = $detailStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                if (!$details) {
                    throw new RuntimeException('Permintaan tidak memiliki detail buku.');
                }

                // Kunci dan periksa ulang stok; stok mungkin berubah sejak anggota mengajukan.
                $checkBook = $conn->prepare('SELECT judul, stok FROM buku WHERE id_buku=? FOR UPDATE');
                foreach ($details as $detail) {
                    $bookId = (int)$detail['id_buku'];
                    $quantity = (int)$detail['jumlah'];
                    $checkBook->bind_param('i', $bookId);
                    $checkBook->execute();
                    $book = $checkBook->get_result()->fetch_assoc();
                    if (!$book || (int)$book['stok'] < $quantity) {
                        $title = $book['judul'] ?? 'Buku yang diminta';
                        throw new RuntimeException('Stok ' . $title . ' tidak lagi mencukupi. Permintaan belum disetujui.');
                    }
                }

                $memberId = (int)$request['id_anggota'];
                $staffId = (int)$_SESSION['id'];
                $statusLoan = 'dipinjam';
                $insertLoan = $conn->prepare('INSERT INTO peminjaman (id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo, status) VALUES (?, ?, ?, ?, ?)');
                $insertLoan->bind_param('iisss', $memberId, $staffId, $today, $dueDate, $statusLoan);
                $insertLoan->execute();
                $loanId = (int)$conn->insert_id;

                $insertLoanDetail = $conn->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_buku, jumlah) VALUES (?, ?, ?)');
                $updateStock = $conn->prepare('UPDATE buku SET stok=stok-? WHERE id_buku=? AND stok>=?');
                foreach ($details as $detail) {
                    $bookId = (int)$detail['id_buku'];
                    $quantity = (int)$detail['jumlah'];
                    $insertLoanDetail->bind_param('iii', $loanId, $bookId, $quantity);
                    $insertLoanDetail->execute();
                    $updateStock->bind_param('iii', $quantity, $bookId, $quantity);
                    $updateStock->execute();
                    if ($updateStock->affected_rows !== 1) {
                        throw new RuntimeException('Stok gagal diperbarui. Permintaan belum disetujui.');
                    }
                }

                $updateRequest = $conn->prepare("UPDATE permintaan_peminjaman SET status='disetujui', id_petugas=?, catatan_petugas=?, tanggal_diproses=NOW() WHERE id_permintaan=?");
                $updateRequest->bind_param('isi', $staffId, $note, $requestId);
                $updateRequest->execute();

                $conn->commit();
                header('Location: /PerpustakaanElvino/admin/permintaan.php?msg=' . urlencode('Permintaan disetujui. Transaksi peminjaman #' . $loanId . ' sudah dicatat dan stok diperbarui.'));
                exit;
            } catch (Throwable $exception) {
                if ($started) {
                    $conn->rollback();
                }
                $error = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Permintaan gagal disetujui. Periksa tabel database dan data transaksi.';
            }
        }
    }
}

$requests = $conn->query(
    "SELECT r.id_permintaan, r.tanggal_permintaan, r.status, r.catatan_petugas,
            a.nama AS nama_anggota, a.kelas,
            GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, ')') ORDER BY b.judul SEPARATOR ', ') AS daftar_buku
     FROM permintaan_peminjaman r
     INNER JOIN anggota a ON a.id_anggota=r.id_anggota
     LEFT JOIN detail_permintaan d ON d.id_permintaan=r.id_permintaan
     LEFT JOIN buku b ON b.id_buku=d.id_buku
     GROUP BY r.id_permintaan, r.tanggal_permintaan, r.status, r.catatan_petugas, a.nama, a.kelas
     ORDER BY CASE WHEN r.status='menunggu' THEN 0 ELSE 1 END, r.id_permintaan DESC"
);

header_html('Permintaan Peminjaman');
notice_from_query();
if ($error !== '') echo '<div class="notice error">' . e($error) . '</div>';
?>
<section class="panel">
    <h2>Alur Pemeriksaan Petugas</h2>
    <p class="hint">Anggota memilih buku dari E-Catalog dan mengirim permintaan. Stok belum dikurangi. Setelah Petugas menyetujui, sistem membuat transaksi peminjaman, menyimpan detail buku, dan mengurangi stok secara otomatis.</p>
    <div class="notice">Tanggal pinjam saat disetujui: <?= e($today) ?> · Jatuh tempo: <?= e($dueDate) ?> (7 hari)</div>
</section>
<section class="panel">
    <h2>Daftar Permintaan Anggota</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>No.</th><th>Anggota</th><th>Buku yang diminta</th><th>Tanggal</th><th>Status</th><th>Catatan / Tindakan</th></tr></thead>
        <tbody>
        <?php if ($requests->num_rows): while ($r = $requests->fetch_assoc()): ?>
            <tr>
                <td>#<?= (int)$r['id_permintaan'] ?></td>
                <td><?= e($r['nama_anggota']) ?><br><span class="small"><?= e($r['kelas'] ?: '-') ?></span></td>
                <td><?= e($r['daftar_buku'] ?: '-') ?></td>
                <td><?= e($r['tanggal_permintaan']) ?></td>
                <td><span class="pill <?= $r['status']==='disetujui'?'good':($r['status']==='ditolak'?'bad':'warn') ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td>
                <?php if ($r['status'] === 'menunggu'): ?>
                    <form method="post" class="request-action-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_permintaan" value="<?= (int)$r['id_permintaan'] ?>">
                        <input name="catatan_petugas" maxlength="255" placeholder="Catatan (opsional)" class="search-input">
                        <div class="actions" style="margin-top:7px">
                            <button class="success" name="action" value="approve" onclick="return confirm('Setujui permintaan ini dan catat peminjaman?')">Setujui & Catat</button>
                            <button class="danger" name="action" value="reject" onclick="return confirm('Tolak permintaan ini?')">Tolak</button>
                        </div>
                    </form>
                <?php else: ?>
                    <?= e($r['catatan_petugas'] ?: '-') ?>
                <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="6" class="empty">Belum ada permintaan peminjaman dari anggota.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php footer_html(); ?>
