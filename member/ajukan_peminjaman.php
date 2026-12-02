<?php
require_once __DIR__ . '/../config/auth_guard.php';
wajib_login(['anggota']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf_token'] ?? null)) {
    header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode('Permintaan tidak valid. Silakan pilih buku kembali.'));
    exit;
}

$rawIds = $_POST['id_buku'] ?? [];
$rawQty = $_POST['jumlah'] ?? [];
if (!is_array($rawIds) || !is_array($rawQty) || !$rawIds) {
    header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode('Pilih minimal satu buku terlebih dahulu.'));
    exit;
}

$items = [];
foreach ($rawIds as $rawId) {
    $bookId = filter_var($rawId, FILTER_VALIDATE_INT);
    if (!$bookId || $bookId < 1) {
        header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode('Pilihan buku tidak valid.'));
        exit;
    }
    $quantity = filter_var($rawQty[$bookId] ?? null, FILTER_VALIDATE_INT);
    if (!$quantity || $quantity < 1 || $quantity > 20) {
        header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode('Jumlah setiap buku harus antara 1 sampai 20.'));
        exit;
    }
    $items[$bookId] = $quantity;
}

$started = false;
try {
    $conn->begin_transaction();
    $started = true;
    ksort($items, SORT_NUMERIC);

    // Periksa stok pada saat pengajuan, tetapi jangan mengurangi stok dulu.
    $checkBook = $conn->prepare('SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE');
    foreach ($items as $bookId => $quantity) {
        $bookId = (int)$bookId;
        $checkBook->bind_param('i', $bookId);
        $checkBook->execute();
        $book = $checkBook->get_result()->fetch_assoc();
        if (!$book) {
            throw new RuntimeException('Salah satu buku tidak ditemukan. Muat ulang katalog.');
        }
        if ((int)$book['stok'] < $quantity) {
            throw new RuntimeException('Stok buku "' . $book['judul'] . '" tidak cukup untuk jumlah yang dipilih.');
        }
    }

    $memberId = (int)$_SESSION['id'];
    $insertRequest = $conn->prepare("INSERT INTO permintaan_peminjaman (id_anggota, status) VALUES (?, 'menunggu')");
    $insertRequest->bind_param('i', $memberId);
    $insertRequest->execute();
    $requestId = (int)$conn->insert_id;

    $insertDetail = $conn->prepare('INSERT INTO detail_permintaan (id_permintaan, id_buku, jumlah) VALUES (?, ?, ?)');
    foreach ($items as $bookId => $quantity) {
        $bookId = (int)$bookId;
        $quantity = (int)$quantity;
        $insertDetail->bind_param('iii', $requestId, $bookId, $quantity);
        $insertDetail->execute();
    }

    $conn->commit();
    header('Location: /PerpustakaanElvino/member/permintaan_saya.php?msg=' . urlencode('Permintaan berhasil dikirim. Tunggu pemeriksaan Petugas.'));
    exit;
} catch (Throwable $exception) {
    if ($started) {
        $conn->rollback();
    }
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'Permintaan gagal disimpan. Pastikan tabel permintaan sudah dibuat dari database.sql.';
    header('Location: /PerpustakaanElvino/shared/katalog.php?msg=' . urlencode($message));
    exit;
}
