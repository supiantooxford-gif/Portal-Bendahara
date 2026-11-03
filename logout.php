<?php
/**
 * Keluar dari aplikasi: hapus sesi, kembali ke halaman depan.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
}
session_destroy();

session_start();
flash('Anda telah keluar dari aplikasi. Terima kasih.', 'ok');
redirect('index.php?keluar=1');
