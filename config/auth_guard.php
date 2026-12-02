<?php
// Session guard: lindungi seluruh halaman internal dari akses tanpa login.
require_once __DIR__ . '/helpers.php';

function wajib_login(array $roles = []): void {
    if (empty($_SESSION['id']) || empty($_SESSION['role'])) {
        header('Location: /PerpustakaanElvino/auth/login.php?pesan=belum_login');
        exit;
    }
    if ($roles && !in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        $back = ($_SESSION['role'] === 'anggota') ? '/PerpustakaanElvino/shared/katalog.php' : '/PerpustakaanElvino/admin/dashboard.php';
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Akses Ditolak</title><body style="font-family:Arial;padding:35px"><h2>Akses ditolak</h2><p>Akun kamu tidak memiliki izin membuka halaman ini.</p><a href="' . e($back) . '">Kembali</a></body></html>';
        exit;
    }
}
