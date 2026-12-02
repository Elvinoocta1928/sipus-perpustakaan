<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['petugas']);

$error = '';
$today = date('Y-m-d');
$defaultDueDate = date('Y-m-d', strtotime('+7 days'));

/** Validasi tanggal dengan format YYYY-MM-DD. */
function tanggal_valid(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

// Membuat satu transaksi yang dapat berisi beberapa jenis buku.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_peminjaman'])) {
    $idAnggota = filter_var($_POST['id_anggota'] ?? null, FILTER_VALIDATE_INT);
    $tanggalPinjam = trim((string)($_POST['tanggal_pinjam'] ?? ''));
    $jatuhTempo = trim((string)($_POST['tanggal_jatuh_tempo'] ?? ''));
    $rawBookIds = $_POST['id_buku'] ?? [];
    $rawQuantities = $_POST['jumlah'] ?? [];
    $idPetugas = (int)$_SESSION['id'];
    $items = [];

    if (!is_array($rawBookIds) || !is_array($rawQuantities) || count($rawBookIds) !== count($rawQuantities)) {
        $error = 'Daftar buku tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        foreach ($rawBookIds as $index => $rawBookId) {
            $rawQty = $rawQuantities[$index] ?? null;
            $bookIdText = trim((string)$rawBookId);
            $qtyText = trim((string)$rawQty);

            // Baris tambahan yang belum diisi boleh dilewati.
            if ($bookIdText === '' && $qtyText === '') {
                continue;
            }

            $bookId = filter_var($bookIdText, FILTER_VALIDATE_INT);
            $quantity = filter_var($qtyText, FILTER_VALIDATE_INT);
            if ($bookId === false || $bookId === null || $bookId < 1 ||
                $quantity === false || $quantity === null || $quantity < 1) {
                $error = 'Pilih buku dan isi jumlah dengan angka minimal 1 pada setiap baris.';
                break;
            }

            // Jika buku yang sama dipilih dua kali, jumlahnya digabung.
            $items[$bookId] = ($items[$bookId] ?? 0) + $quantity;
        }
    }

    if ($error === '' && (!$idAnggota || $idAnggota < 1 || !$items)) {
        $error = 'Pilih anggota dan minimal satu buku yang akan dipinjam.';
    } elseif ($error === '' && (!tanggal_valid($tanggalPinjam) || !tanggal_valid($jatuhTempo))) {
        $error = 'Format tanggal tidak valid.';
    } elseif ($error === '' && ($tanggalPinjam > $today || $jatuhTempo < $tanggalPinjam)) {
        $error = 'Tanggal pinjam tidak boleh di masa depan dan jatuh tempo tidak boleh sebelum tanggal pinjam.';
    }

    if ($error === '') {
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            $checkMember = $conn->prepare('SELECT id_anggota FROM anggota WHERE id_anggota = ?');
            $checkMember->bind_param('i', $idAnggota);
            $checkMember->execute();
            if (!$checkMember->get_result()->fetch_assoc()) {
                throw new RuntimeException('Anggota tidak ditemukan. Periksa kembali data anggota.');
            }

            // Kunci seluruh baris buku agar stok tidak dipakai dua transaksi sekaligus.
            ksort($items, SORT_NUMERIC);
            $checkBook = $conn->prepare('SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE');
            foreach ($items as $bookId => $quantity) {
                $bookId = (int)$bookId;
                $checkBook->bind_param('i', $bookId);
                $checkBook->execute();
                $book = $checkBook->get_result()->fetch_assoc();

                if (!$book) {
                    throw new RuntimeException('Salah satu buku tidak ditemukan. Periksa pilihan buku.');
                }
                if ((int)$book['stok'] < $quantity) {
                    throw new RuntimeException(
                        'Stok buku "' . $book['judul'] . '" tidak mencukupi. Stok tersedia: ' . (int)$book['stok'] . '.'
                    );
                }
            }

            $status = 'dipinjam';
            $insertLoan = $conn->prepare(
                'INSERT INTO peminjaman (id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo, status) VALUES (?, ?, ?, ?, ?)'
            );
            $insertLoan->bind_param('iisss', $idAnggota, $idPetugas, $tanggalPinjam, $jatuhTempo, $status);
            $insertLoan->execute();
            $idPeminjaman = (int)$conn->insert_id;

            $insertDetail = $conn->prepare(
                'INSERT INTO detail_peminjaman (id_peminjaman, id_buku, jumlah) VALUES (?, ?, ?)'
            );
            $updateStock = $conn->prepare(
                'UPDATE buku SET stok = stok - ? WHERE id_buku = ? AND stok >= ?'
            );

            foreach ($items as $bookId => $quantity) {
                $bookId = (int)$bookId;
                $quantity = (int)$quantity;

                $insertDetail->bind_param('iii', $idPeminjaman, $bookId, $quantity);
                $insertDetail->execute();

                $updateStock->bind_param('iii', $quantity, $bookId, $quantity);
                $updateStock->execute();
                if ($updateStock->affected_rows !== 1) {
                    throw new RuntimeException('Stok buku gagal diperbarui. Silakan ulangi transaksi.');
                }
            }

            $conn->commit();
            header('Location: /PerpustakaanElvino/admin/sirkulasi.php?msg=' . urlencode('Peminjaman berhasil dicatat. Semua detail buku tersimpan dan stok diperbarui.'));
            exit;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Peminjaman gagal diproses. Periksa data dan struktur database.';
        }
    }
}

// Proses pengembalian seluruh buku dalam satu nomor transaksi.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_pengembalian'])) {
    $idPeminjaman = filter_var($_POST['id_peminjaman'] ?? null, FILTER_VALIDATE_INT);
    $kondisi = trim((string)($_POST['kondisi_buku'] ?? 'Baik'));
    $allowedConditions = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

    if (!$idPeminjaman || $idPeminjaman < 1 || !in_array($kondisi, $allowedConditions, true)) {
        $error = 'Data pengembalian tidak valid.';
    } else {
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            $getLoan = $conn->prepare(
                'SELECT tanggal_jatuh_tempo, status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE'
            );
            $getLoan->bind_param('i', $idPeminjaman);
            $getLoan->execute();
            $loan = $getLoan->get_result()->fetch_assoc();

            if (!$loan || $loan['status'] !== 'dipinjam') {
                throw new RuntimeException('Transaksi tidak ditemukan atau sudah dikembalikan.');
            }

            $detailStmt = $conn->prepare(
                'SELECT id_buku, jumlah FROM detail_peminjaman WHERE id_peminjaman = ?'
            );
            $detailStmt->bind_param('i', $idPeminjaman);
            $detailStmt->execute();
            $details = $detailStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            if (!$details) {
                throw new RuntimeException('Detail buku pada transaksi ini tidak ditemukan.');
            }

            $tanggalKembali = date('Y-m-d');
            $insertReturn = $conn->prepare(
                'INSERT INTO pengembalian (id_peminjaman, tanggal_kembali, kondisi_buku) VALUES (?, ?, ?)'
            );
            $insertReturn->bind_param('iss', $idPeminjaman, $tanggalKembali, $kondisi);
            $insertReturn->execute();

            $restoreStock = $conn->prepare('UPDATE buku SET stok = stok + ? WHERE id_buku = ?');
            foreach ($details as $detail) {
                $quantity = (int)$detail['jumlah'];
                $bookId = (int)$detail['id_buku'];
                $restoreStock->bind_param('ii', $quantity, $bookId);
                $restoreStock->execute();
            }

            $updateLoan = $conn->prepare("UPDATE peminjaman SET status = 'dikembalikan' WHERE id_peminjaman = ?");
            $updateLoan->bind_param('i', $idPeminjaman);
            $updateLoan->execute();

            $dueDate = new DateTimeImmutable($loan['tanggal_jatuh_tempo']);
            $returnDate = new DateTimeImmutable($tanggalKembali);
            $lateDays = max(0, (int)$dueDate->diff($returnDate)->format('%r%a'));
            $fineAmount = $lateDays * TARIF_DENDA_PER_HARI;
            $paymentStatus = $fineAmount > 0 ? 'belum' : 'lunas';

            $fineStmt = $conn->prepare(
                'INSERT INTO denda (id_peminjaman, jumlah_denda, status_bayar) VALUES (?, ?, ?) '
                . 'ON DUPLICATE KEY UPDATE jumlah_denda = VALUES(jumlah_denda), status_bayar = VALUES(status_bayar)'
            );
            $fineStmt->bind_param('iis', $idPeminjaman, $fineAmount, $paymentStatus);
            $fineStmt->execute();

            $conn->commit();
            $message = 'Pengembalian berhasil. ' . ($lateDays > 0
                ? 'Terlambat ' . $lateDays . ' hari; denda tercatat ' . rupiah($fineAmount) . '.'
                : 'Tidak ada denda keterlambatan.');
            header('Location: /PerpustakaanElvino/admin/sirkulasi.php?msg=' . urlencode($message));
            exit;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Pengembalian gagal diproses. Periksa data transaksi dan database.';
        }
    }
}

$members = $conn->query('SELECT id_anggota, nama, kelas FROM anggota ORDER BY nama')->fetch_all(MYSQLI_ASSOC);
$books = $conn->query('SELECT id_buku, judul, stok FROM buku WHERE stok > 0 ORDER BY judul')->fetch_all(MYSQLI_ASSOC);
$transactions = $conn->query(
    "SELECT p.id_peminjaman, a.nama AS anggota,
            GROUP_CONCAT(CONCAT(b.judul, ' (', dp.jumlah, ')') ORDER BY b.judul SEPARATOR ', ') AS daftar_buku,
            p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.status,
            COALESCE(d.jumlah_denda, 0) AS jumlah_denda,
            COALESCE(d.status_bayar, '-') AS status_bayar
     FROM peminjaman p
     INNER JOIN anggota a ON a.id_anggota = p.id_anggota
     LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
     LEFT JOIN buku b ON b.id_buku = dp.id_buku
     LEFT JOIN denda d ON d.id_peminjaman = p.id_peminjaman
     GROUP BY p.id_peminjaman, a.nama, p.tanggal_pinjam,
              p.tanggal_jatuh_tempo, p.status, d.jumlah_denda, d.status_bayar
     ORDER BY p.id_peminjaman DESC"
);

header_html('Peminjaman & Pengembalian');
notice_from_query();
if ($error !== '') {
    echo '<div class="notice error">' . e($error) . '</div>';
}
?>

<section class="panel">
    <div class="section-heading">
        <div>
            <h2>Form Peminjaman Buku</h2>
            <p class="hint">Satu transaksi dapat berisi beberapa judul buku. Stok akan diperiksa dan dikurangi otomatis.</p>
        </div>
    </div>

    <?php if (!$members): ?>
        <div class="notice error">Belum ada anggota. Tambahkan data anggota terlebih dahulu.</div>
    <?php elseif (!$books): ?>
        <div class="notice error">Belum ada buku dengan stok tersedia. Tambahkan buku atau perbarui stok terlebih dahulu.</div>
    <?php else: ?>
        <form method="post" id="borrowForm">
            <div class="form-grid">
                <div class="field">
                    <label for="id_anggota">Anggota</label>
                    <select id="id_anggota" name="id_anggota" required>
                        <option value="">Pilih anggota</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int)$member['id_anggota'] ?>"><?= e($member['nama']) ?> — <?= e($member['kelas'] ?: 'Kelas belum diisi') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tanggal_pinjam">Tanggal Pinjam</label>
                    <input id="tanggal_pinjam" type="date" name="tanggal_pinjam" max="<?= e($today) ?>" value="<?= e($today) ?>" required>
                </div>
                <div class="field">
                    <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo</label>
                    <input id="tanggal_jatuh_tempo" type="date" name="tanggal_jatuh_tempo" min="<?= e($today) ?>" value="<?= e($defaultDueDate) ?>" required>
                </div>
            </div>

            <div class="book-entry-heading">
                <div>
                    <h3>Daftar Buku yang Dipinjam</h3>
                    <p class="hint">Tambahkan baris untuk memasukkan lebih dari satu judul buku.</p>
                </div>
                <button type="button" class="btn secondary" id="addBookRow">+ Tambah Buku</button>
            </div>

            <div id="bookRows" class="book-rows">
                <div class="book-row">
                    <div class="field">
                        <label>Buku</label>
                        <select name="id_buku[]" required>
                            <option value="">Pilih buku</option>
                            <?php foreach ($books as $book): ?>
                                <option value="<?= (int)$book['id_buku'] ?>"><?= e($book['judul']) ?> — stok <?= (int)$book['stok'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field quantity-field">
                        <label>Jumlah</label>
                        <input type="number" name="jumlah[]" min="1" step="1" value="1" required>
                    </div>
                    <button type="button" class="btn danger remove-book-row" aria-label="Hapus baris buku" disabled>Hapus</button>
                </div>
            </div>

            <div class="actions form-actions">
                <button type="submit" name="buat_peminjaman">Simpan Peminjaman</button>
            </div>
        </form>

        <template id="bookRowTemplate">
            <div class="book-row">
                <div class="field">
                    <label>Buku</label>
                    <select name="id_buku[]" required>
                        <option value="">Pilih buku</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?= (int)$book['id_buku'] ?>"><?= e($book['judul']) ?> — stok <?= (int)$book['stok'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field quantity-field">
                    <label>Jumlah</label>
                    <input type="number" name="jumlah[]" min="1" step="1" value="1" required>
                </div>
                <button type="button" class="btn danger remove-book-row">Hapus</button>
            </div>
        </template>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Daftar Transaksi Peminjaman</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Anggota</th><th>Buku</th><th>Tanggal Pinjam</th>
                    <th>Jatuh Tempo</th><th>Status</th><th>Denda</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions->num_rows): ?>
                    <?php while ($row = $transactions->fetch_assoc()): ?>
                        <?php
                            $displayStatus = $row['status'];
                            if ($displayStatus === 'dipinjam' && $row['tanggal_jatuh_tempo'] < $today) {
                                $displayStatus = 'terlambat';
                            }
                        ?>
                        <tr>
                            <td>#<?= (int)$row['id_peminjaman'] ?></td>
                            <td><?= e($row['anggota']) ?></td>
                            <td><?= e($row['daftar_buku'] ?: '-') ?></td>
                            <td><?= e($row['tanggal_pinjam']) ?></td>
                            <td><?= e($row['tanggal_jatuh_tempo']) ?></td>
                            <td><span class="pill <?= $displayStatus === 'dikembalikan' ? 'good' : ($displayStatus === 'terlambat' ? 'bad' : 'warn') ?>"><?= e(ucfirst($displayStatus)) ?></span></td>
                            <td><?= rupiah($row['jumlah_denda']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'dipinjam'): ?>
                                    <form method="post" class="return-form" onsubmit="return confirm('Proses pengembalian semua buku pada transaksi ini?')">
                                        <input type="hidden" name="id_peminjaman" value="<?= (int)$row['id_peminjaman'] ?>">
                                        <select name="kondisi_buku" aria-label="Kondisi buku">
                                            <option value="Baik">Baik</option>
                                            <option value="Rusak Ringan">Rusak Ringan</option>
                                            <option value="Rusak Berat">Rusak Berat</option>
                                        </select>
                                        <button type="submit" class="success" name="proses_pengembalian">Kembalikan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="empty">Belum ada transaksi peminjaman.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel fine-note">
    <h2>Catatan Ketentuan Denda</h2>
    <p>PDF Requirement & Problem Analysis belum menetapkan tarif denda. Kode saat ini memakai <b><?= rupiah(TARIF_DENDA_PER_HARI) ?> per hari sebagai nilai contoh</b>. Pastikan tarif ini dikonfirmasi kepada guru sebelum dipakai sebagai ketentuan resmi. Nilainya dapat diubah pada konstanta <code>TARIF_DENDA_PER_HARI</code> di <code>helpers.php</code>.</p>
</section>

<script>
(() => {
    const rows = document.getElementById('bookRows');
    const template = document.getElementById('bookRowTemplate');
    const addButton = document.getElementById('addBookRow');
    if (!rows || !template || !addButton) return;

    const updateRemoveButtons = () => {
        const buttons = rows.querySelectorAll('.remove-book-row');
        buttons.forEach((button) => {
            button.disabled = buttons.length === 1;
        });
    };

    addButton.addEventListener('click', () => {
        rows.appendChild(template.content.cloneNode(true));
        updateRemoveButtons();
    });

    rows.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-book-row');
        if (!button || rows.querySelectorAll('.book-row').length === 1) return;
        button.closest('.book-row').remove();
        updateRemoveButtons();
    });
})();
</script>

<?php footer_html(); ?>
