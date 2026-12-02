<?php
// Zona waktu aplikasi disamakan dengan waktu Indonesia Barat.
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/koneksi.php';

// Di aplikasi ini hanya ada dua kelompok akses: Petugas dan Anggota.
// Nilai 'admin' lama pada database diperlakukan sebagai Petugas.
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['role'] = 'petugas';
}

// Tarif contoh. PDF belum menetapkan nominal denda; konfirmasikan kepada guru.
if (!defined('TARIF_DENDA_PER_HARI')) {
    define('TARIF_DENDA_PER_HARI', 1000);
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_valid($token): bool
{
    return is_string($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function notice_from_query(): void
{
    if (!empty($_GET['msg'])) {
        echo '<div class="notice">' . e($_GET['msg']) . '</div>';
    }
}

/**
 * Memeriksa benturan username lintas tabel akun.
 * Nama tabel dibatasi pada daftar yang diizinkan agar tidak bisa dimanipulasi.
 */
function username_terpakai_di_tabel(string $table, string $username): bool
{
    global $conn;
    $allowedTables = ['petugas', 'anggota'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Tabel akun tidak dikenal.');
    }

    $stmt = $conn->prepare("SELECT 1 FROM `{$table}` WHERE username = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/** Ikat parameter dinamis mysqli sebagai referensi, termasuk array pencarian katalog. */
function bind_stmt_params(mysqli_stmt $stmt, string $types, array &$params): void
{
    if ($types === '' || count($params) === 0) {
        return;
    }

    $references = [];
    foreach ($params as $key => &$value) {
        $references[$key] = &$value;
    }
    unset($value);
    $stmt->bind_param($types, ...$references);
}

function pagination_links(int $page, int $pages, string $baseUrl): void
{
    if ($pages <= 1) {
        return;
    }

    echo '<nav class="pagination" aria-label="Navigasi halaman">';
    for ($i = 1; $i <= $pages; $i++) {
        $url = $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'page=' . $i;
        if ($i === $page) {
            echo '<span class="current" aria-current="page">' . $i . '</span>';
        } else {
            echo '<a href="' . e($url) . '">' . $i . '</a>';
        }
    }
    echo '</nav>';
}

function header_html(string $title = 'Perpustakaan'): void
{
    $role = $_SESSION['role'] ?? '';
    $namaAsli = (string)($_SESSION['nama'] ?? 'Pengguna');
    $nama = e($namaAsli);
    $inisial = e(strtoupper(substr($namaAsli, 0, 1)));
    $menu = [];

    if ($role === 'petugas') {
        $menu[] = ['/PerpustakaanElvino/admin/dashboard.php', 'Dashboard', '⌂'];
        $menu[] = ['/PerpustakaanElvino/shared/katalog.php', 'Data Buku', '▤'];
        $menu[] = ['/PerpustakaanElvino/admin/kategori_rak.php', 'Kategori & Lokasi Rak', '▦'];
        $menu[] = ['/PerpustakaanElvino/admin/anggota.php', 'Data Anggota', '♙'];
        $menu[] = ['/PerpustakaanElvino/admin/permintaan.php', 'Permintaan Peminjaman', '✉'];
        $menu[] = ['/PerpustakaanElvino/admin/sirkulasi.php', 'Peminjaman & Pengembalian', '↔'];
        $menu[] = ['/PerpustakaanElvino/admin/laporan.php', 'Laporan & Denda', '▥'];
    } else {
        $menu[] = ['/PerpustakaanElvino/shared/katalog.php', 'E-Catalog Buku', '▤'];
        $menu[] = ['/PerpustakaanElvino/member/permintaan_saya.php', 'Permintaan Saya', '✉'];
        $menu[] = ['/PerpustakaanElvino/member/pinjaman_saya.php', 'Pinjaman Saya', '↗'];
    }

    $current = $_SERVER['REQUEST_URI'] ?? ($_SERVER['PHP_SELF'] ?? '');
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="theme-color" content="#173b31"><title>' . e($title) . ' | SiPUS</title>';
    echo '<link rel="stylesheet" href="/PerpustakaanElvino/assets/app.css"></head><body>';
    echo '<aside class="sidebar"><a class="brand" href="' . ($role === 'anggota' ? '/PerpustakaanElvino/shared/katalog.php' : '/PerpustakaanElvino/admin/dashboard.php') . '"><span class="brand-mark">📚</span><span>SiPUS</span></a>';
    echo '<div class="brand-sub">Sistem Manajemen Perpustakaan & E-Catalog Buku Digital</div><div class="nav-label">MENU UTAMA</div><nav class="nav">';
    foreach ($menu as $item) {
        $active = str_contains($current, $item[0]) ? 'active' : '';
        echo '<a class="' . $active . '" href="' . e($item[0]) . '"><span class="nav-icon">' . $item[2] . '</span><span>' . e($item[1]) . '</span></a>';
    }
    echo '</nav><div class="sidebar-bottom"><div class="sidebar-user"><span class="avatar">' . $inisial . '</span><span><b>' . $nama . '</b><small>' . e(ucfirst($role)) . '</small></span></div>';
    echo '<a class="logout-link" href="/PerpustakaanElvino/auth/logout.php">↪ <span>Keluar</span></a></div></aside>';
    echo '<main class="main"><header class="top"><div><div class="eyebrow">SISTEM INFORMASI PERPUSTAKAAN</div><h1>' . e($title) . '</h1><div class="muted">Kelola informasi dan layanan perpustakaan sekolah.</div></div>';
    echo '<div class="user-chip"><span class="online-dot"></span><span>Halo, <b>' . $nama . '</b><small>' . e(ucfirst($role)) . '</small></span></div></header>';
}

function footer_html(): void
{
    echo '<footer class="page-footer">SiPUS · Sistem Manajemen Perpustakaan & E-Catalog Buku Digital</footer></main></body></html>';
}
