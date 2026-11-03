<?php
/**
 * Handler unggah / hapus FOTO PROFIL pengguna (semua peran).
 * Menerima form multipart (field `foto`) maupun raw body + header X-CSRF-Token.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_login();

$aksi = (string) ($_POST['aksi'] ?? $_GET['aksi'] ?? 'unggah');
csrf_guard();

if ($aksi === 'hapus') {
    q('UPDATE users SET foto = NULL WHERE id = ?', [(int) $u['id']]);
    flash('Foto profil sudah dihapus.', 'ok');
    redirect('akun.php');
}

if ($aksi !== 'unggah') {
    flash('Aksi unggah foto tidak dikenal.', 'err');
    redirect('akun.php');
}

$namaAsli = '';
$ukuran = 0;
$tmp = '';
$adaBerkas = false;

if (isset($_FILES['foto']) && is_array($_FILES['foto'])) {
    $namaAsli = (string) ($_FILES['foto']['name'] ?? '');
    $ukuran = (int) ($_FILES['foto']['size'] ?? 0);
    $tmp = (string) ($_FILES['foto']['tmp_name'] ?? '');
    $adaBerkas = (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && $tmp !== '';
} else {
    $namaAsli = trim((string) ($_POST['nama_berkas'] ?? $_GET['nama_berkas'] ?? ''));
    $raw = (string) file_get_contents('php://input');
    if ($raw !== '' && $namaAsli !== '') {
        $ukuran = strlen($raw);
        $tmp = tempnam(sys_get_temp_dir(), 'foto');
        if ($tmp !== false) {
            file_put_contents($tmp, $raw);
            $adaBerkas = true;
        }
    }
}

if (!$adaBerkas) {
    flash('Berkas foto belum dipilih atau gagal diunggah.', 'err');
    redirect('akun.php');
}

$cek = validasi_foto($namaAsli, $ukuran, $tmp);
if (!$cek['ok']) {
    flash($cek['pesan'], 'err');
    redirect('akun.php');
}

$hasil = media_upload((string) @file_get_contents($tmp), $namaAsli);
if (!$hasil['ok']) {
    flash($hasil['pesan'], 'err');
    redirect('akun.php');
}

q('UPDATE users SET foto = ? WHERE id = ?', [(string) $hasil['url'], (int) $u['id']]);
flash('Foto profil berhasil diperbarui.', 'ok');
redirect('akun.php');
