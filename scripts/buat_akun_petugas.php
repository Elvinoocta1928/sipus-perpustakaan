<?php
require_once __DIR__ . '/../config/helpers.php';

// Setup hanya untuk membuat akun Petugas pertama. Tidak ada role Admin terpisah
// pada antarmuka aplikasi; kelompok akses hanya Petugas dan Anggota.
$count = (int)$conn->query("SELECT COUNT(*) AS total FROM petugas")->fetch_assoc()['total'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    $nama = trim((string)($_POST['nama'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{4,50}$/', $username)) {
        $error = 'Username harus 4–50 karakter dan hanya menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 8) {
        $error = 'Password Petugas minimal 8 karakter.';
    } elseif (username_terpakai_di_tabel('anggota', $username)) {
        $error = 'Username sudah digunakan oleh akun anggota. Pilih username lain.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO petugas (nama, username, password_hash, role) VALUES (?, ?, ?, 'petugas')"
        );
        $stmt->bind_param('sss', $nama, $username, $hash);

        try {
            $stmt->execute();
            $success = 'Akun Petugas berhasil dibuat. Silakan login.';
            $count = 1;
        } catch (mysqli_sql_exception $exception) {
            $error = $exception->getCode() === 1062
                ? 'Username sudah digunakan. Pilih username lain.'
                : 'Akun Petugas gagal dibuat. Periksa koneksi database.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Akun Petugas Pertama | SiPUS</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="login-body">
    <main class="auth-card">
        <div class="auth-logo">📚</div>
        <h1>Buat Akun Petugas</h1>
        <p class="auth-sub">Halaman ini hanya digunakan untuk membuat akun Petugas pertama.</p>

        <?php if ($count > 0 && $success === ''): ?>
            <div class="notice">Akun Petugas sudah tersedia. Silakan masuk melalui halaman login.</div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="notice"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($count === 0): ?>
            <form method="post">
                <div class="field">
                    <label for="nama">Nama Petugas</label>
                    <input id="nama" name="nama" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" maxlength="50" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">Password (minimal 8 karakter)</label>
                    <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
                </div>
                <button type="submit">BUAT AKUN PETUGAS</button>
            </form>
        <?php endif; ?>
        <div class="auth-foot"><a href="/PerpustakaanElvino/auth/login.php">Ke halaman login</a></div>
    </main>
</body>
</html>
