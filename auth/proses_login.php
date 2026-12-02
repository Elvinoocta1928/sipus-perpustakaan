<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /PerpustakaanElvino/auth/login.php'); exit;
}
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if ($username === '' || $password === '') {
    header('Location: /PerpustakaanElvino/auth/login.php?pesan=kosong'); exit;
}

// 1. Periksa akun Petugas pada tabel petugas.
$stmt = $conn->prepare('SELECT id_petugas AS id,nama,username,password_hash,role FROM petugas WHERE username=? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$petugas = $stmt->get_result()->fetch_assoc();
if ($petugas) {
    if (!password_verify($password, $petugas['password_hash'])) {
        header('Location: /PerpustakaanElvino/auth/login.php?pesan=gagal'); exit;
    }
    session_regenerate_id(true);
    $_SESSION['id'] = (int)$petugas['id'];
    $_SESSION['nama'] = $petugas['nama'];
    $_SESSION['username'] = $petugas['username'];
    // 'admin' adalah nilai lama/teknis pada kolom role di PDF;
    // dari sisi pengguna, akun ini tetap masuk sebagai Petugas.
    $_SESSION['role'] = 'petugas';
    header('Location: /PerpustakaanElvino/admin/dashboard.php'); exit;
}

// 2. Jika bukan akun petugas, periksa akun anggota.
$stmt = $conn->prepare('SELECT id_anggota AS id,nama,username,password_hash FROM anggota WHERE username=? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$anggota = $stmt->get_result()->fetch_assoc();
if ($anggota && password_verify($password, $anggota['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['id'] = (int)$anggota['id'];
    $_SESSION['nama'] = $anggota['nama'];
    $_SESSION['username'] = $anggota['username'];
    $_SESSION['role'] = 'anggota';
    header('Location: /PerpustakaanElvino/shared/katalog.php'); exit;
}
header('Location: /PerpustakaanElvino/auth/login.php?pesan=gagal');
exit;
