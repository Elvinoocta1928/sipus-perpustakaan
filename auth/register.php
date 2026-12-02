<?php
require_once __DIR__ . '/../config/helpers.php';

if (!empty($_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'anggota' ? '/PerpustakaanElvino/shared/katalog.php' : '/PerpustakaanElvino/admin/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim((string)($_POST['nama'] ?? ''));
    $kelas = trim((string)($_POST['kelas'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $konfirmasi = (string)($_POST['konfirmasi'] ?? '');

    if ($nama === '' || $kelas === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{4,50}$/', $username)) {
        $error = 'Username harus 4–50 karakter dan hanya menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (username_terpakai_di_tabel('petugas', $username)) {
        $error = 'Username sudah digunakan oleh akun Petugas. Pilih username lain.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            'INSERT INTO anggota (nama, kelas, username, password_hash) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('ssss', $nama, $kelas, $username, $hash);

        try {
            $stmt->execute();
            header('Location: /PerpustakaanElvino/auth/login.php?pesan=daftar_berhasil');
            exit;
        } catch (mysqli_sql_exception $exception) {
            $error = $exception->getCode() === 1062
                ? 'Username sudah digunakan. Pilih username lain.'
                : 'Pendaftaran gagal. Periksa data dan koneksi database.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Anggota | SiPUS</title>
    <link rel="stylesheet" href="/PerpustakaanElvino/assets/app.css">
</head>
<body class="login-body">
    <main class="auth-card">
        <div class="auth-logo">📚</div>
        <h1>Daftar Anggota</h1>
        <p class="auth-sub">Buat akun untuk menggunakan E-Catalog perpustakaan.</p>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="field">
                <label for="nama">Nama Lengkap</label>
                <input id="nama" name="nama" maxlength="100" required value="<?= e($_POST['nama'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="kelas">Kelas</label>
                <input id="kelas" name="kelas" maxlength="20" placeholder="Contoh: XI PPLG 1" required value="<?= e($_POST['kelas'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" maxlength="50" autocomplete="username" required value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="password">Password (minimal 8 karakter)</label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="konfirmasi">Konfirmasi Password</label>
                <input id="konfirmasi" type="password" name="konfirmasi" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit">DAFTAR ANGGOTA</button>
        </form>
        <div class="auth-foot"><a href="/PerpustakaanElvino/auth/login.php">Kembali ke halaman login</a></div>
    </main>
</body>
</html>
