<?php
session_start();
if (!empty($_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'anggota' ? '/PerpustakaanElvino/shared/katalog.php' : '/PerpustakaanElvino/admin/dashboard.php'));
    exit;
}
$pesan = $_GET['pesan'] ?? '';
$error = '';
if ($pesan === 'belum_login') $error = 'Silakan login terlebih dahulu untuk membuka halaman.';
elseif ($pesan === 'kosong') $error = 'Username dan password wajib diisi.';
elseif ($pesan === 'gagal') $error = 'Username atau password tidak sesuai.';
$success = ($pesan === 'daftar_berhasil') ? 'Pendaftaran berhasil. Silakan login menggunakan akun anggota.' : '';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Perpustakaan</title><link rel="stylesheet" href="/PerpustakaanElvino/assets/app.css"></head><body class="login-body"><div class="auth-card"><div class="auth-logo">📚</div><h1>Perpustakaan & E-Catalog</h1><div class="auth-sub">Silakan login untuk melanjutkan</div>
<?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($success): ?><div class="notice"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post" action="/PerpustakaanElvino/auth/proses_login.php"><div class="field"><label>Username</label><input name="username" required autocomplete="username" autofocus></div><div class="field"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div><button type="submit">LOGIN</button></form>
<div class="small" style="text-align:center;margin-top:12px">Satu halaman login untuk Petugas dan Anggota</div>
<div class="auth-foot">Belum punya akun anggota? <a href="/PerpustakaanElvino/auth/register.php">Daftar di sini</a></div></div></body></html>
