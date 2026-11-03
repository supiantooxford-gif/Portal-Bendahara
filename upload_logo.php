<?php
/**
 * Handler unggah / hapus LOGO LEMBAGA pada fitur yang sedang dibuka
 * (dipakai pada kop dokumen cetak). Menerima form multipart (field `logo`)
 * maupun raw body + header X-CSRF-Token.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_login();

// Fitur yang logonya diubah: bawaan = fitur yang sedang dibuka. Super Admin boleh
// menentukan fitur lain lewat parameter `fitur` (dipakai pada menu Identitas Lembaga).
$fitur = fitur_aktif();
if (apakah_super()) {
    $pilih = strtolower(trim((string) ($_POST['fitur'] ?? $_GET['fitur'] ?? '')));
    if (isset(FITUR_LIST[$pilih])) {
        $fitur = $pilih;
    }
}
if ($fitur === null) {
    tolak403('Buka panel bendahara terlebih dahulu untuk mengubah logo lembaga.');
}
$kembali = apakah_super() ? 'admin_lembaga.php?fitur=' . rawurlencode($fitur)
    : ($fitur === 'yayasan' ? 'yys_lembaga.php' : 'mdr_pengaturan.php');

$aksi = (string) ($_POST['aksi'] ?? $_GET['aksi'] ?? 'unggah');
csrf_guard();

if ($aksi === 'hapus') {
    set_setting('logo', '', $fitur);
    flash('Logo lembaga sudah dihapus. Kop dokumen kembali tanpa logo.', 'ok');
    redirect($kembali);
}

if ($aksi !== 'unggah') {
    flash('Aksi unggah logo tidak dikenal.', 'err');
    redirect($kembali);
}

$namaAsli = '';
$ukuran = 0;
$tmp = '';
$adaBerkas = false;

if (isset($_FILES['logo']) && is_array($_FILES['logo'])) {
    $namaAsli = (string) ($_FILES['logo']['name'] ?? '');
    $ukuran = (int) ($_FILES['logo']['size'] ?? 0);
    $tmp = (string) ($_FILES['logo']['tmp_name'] ?? '');
    $adaBerkas = (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && $tmp !== '';
} else {
    // Jalur raw body (klien tanpa form multipart): nama berkas dari POST/GET + X-CSRF-Token.
    $namaAsli = trim((string) ($_POST['nama_berkas'] ?? $_GET['nama_berkas'] ?? ''));
    $raw = (string) file_get_contents('php://input');
    if ($raw !== '' && $namaAsli !== '') {
        $ukuran = strlen($raw);
        $tmp = tempnam(sys_get_temp_dir(), 'logo');
        if ($tmp !== false) {
            file_put_contents($tmp, $raw);
            $adaBerkas = true;
        }
    }
}

if (!$adaBerkas) {
    flash('Berkas logo belum dipilih atau gagal diunggah.', 'err');
    redirect($kembali);
}

$cek = validasi_foto($namaAsli, $ukuran, $tmp);
if (!$cek['ok']) {
    flash($cek['pesan'], 'err');
    redirect($kembali);
}

$bytes = (string) @file_get_contents($tmp);
$hasil = media_upload($bytes, $namaAsli);
if (!$hasil['ok']) {
    flash($hasil['pesan'], 'err');
    redirect($kembali);
}

set_setting('logo', (string) $hasil['url'], $fitur);
flash('Logo lembaga berhasil diunggah dan dipakai pada kop dokumen cetak.', 'ok');
redirect($kembali);
