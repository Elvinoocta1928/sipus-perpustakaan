<?php
session_start();
if (!empty($_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'anggota' ? '/PerpustakaanElvino/shared/katalog.php' : '/PerpustakaanElvino/admin/dashboard.php'));
} else {
    header('Location: /PerpustakaanElvino/auth/login.php');
}
exit;
