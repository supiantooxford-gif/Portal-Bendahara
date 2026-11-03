<?php
/**
 * Konfigurasi dasar aplikasi PORTAL BENDAHARA.
 *
 * Satu aplikasi yang memuat TIGA fitur bendahara:
 *   1. Bendahara Bos       -> tautan langsung ke aplikasi e-BOS (tautan diatur Super Admin)
 *   2. Bendahara Madrasah  -> pencatatan pemasukan & pengeluaran (sama seperti e-KEUANGAN)
 *   3. Bendahara Yayasan   -> tagihan siswa, transaksi pembayaran (cash/cicilan),
 *                             setoran ke yayasan + laporan
 *
 * Seluruh data (akun, identitas lembaga, transaksi) disimpan pada SATU berkas SQLite
 * di dalam folder aplikasi (data/bendahara.sqlite).
 *
 * Unggahan berkas (logo lembaga, foto profil) lewat media proxy platform; token dibaca
 * server-side dari berkas .vibecoder-media-token dan TIDAK pernah dikirim ke browser.
 */
declare(strict_types=1);

define('APP_NAME', 'Portal Bendahara');
define('APP_SUB', 'Bendahara Bos, Madrasah & Yayasan');
define('APP_VERSION', '1.6.1');

// Unggahan berkas (logo, foto profil) lewat media proxy platform.
define('MEDIA_ENDPOINT', 'http://127.0.0.1:4310/api/app-media/upload');
define('FOTO_MAKS_BYTE', 15 * 1024 * 1024); // 15 MB (batas platform untuk gambar)
define('FOTO_EKSTENSI', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);

// ------------------------------------------------------------------ FITUR (bendahara)
// 'bos' tidak punya panel (hanya tautan ke e-BOS); 'madrasah' & 'yayasan' punya panel sendiri.
define('FITUR_LIST', [
    'madrasah' => 'Bendahara Madrasah',
    'yayasan'  => 'Bendahara Yayasan',
]);
define('FITUR_BOS', 'bos');
define('FITUR_BOS_NAMA', 'Bendahara Bos');
define('FITUR_SUPER', 'super');

/** Seluruh kartu pada halaman depan (kunci => label). */
function fitur_kartu(): array
{
    return [
        FITUR_BOS  => FITUR_BOS_NAMA,
        'madrasah' => 'Bendahara Madrasah',
        'yayasan'  => 'Bendahara Yayasan',
    ];
}

// ------------------------------------------------------------------ Bendahara Madrasah
define('JENIS_TRANSAKSI', ['pemasukan' => 'Pemasukan', 'pengeluaran' => 'Pengeluaran']);

/**
 * KATEGORI DANA pada Bendahara Madrasah (permintaan pemilik): setiap transaksi pemasukan/
 * pengeluaran WAJIB memakai salah satu kategori, sehingga laporan & saldo kas terpisah
 * antara Dana BOS dan Dana Madrasah.
 * Catatan: hutang/piutang TIDAK dikategorikan (keputusan pemilik) — pelunasan hutang/piutang
 * masuk ke saldo TOTAL, bukan ke saldo per kategori.
 */
define('MDR_KATEGORI', ['bos' => 'Dana BOS', 'madrasah' => 'Dana Madrasah']);
define('MDR_KATEGORI_BAWAAN', 'madrasah');
define('JENIS_HUTANG', ['hutang' => 'Hutang', 'piutang' => 'Piutang']);
define('STATUS_HUTANG', ['belum' => 'Belum Lunas', 'lunas' => 'Lunas']);

// ------------------------------------------------------------------ Bendahara Yayasan
// Metode pembayaran tagihan siswa.
define('YYS_METODE', ['cash' => 'Cash (Bayar Penuh)', 'cicilan' => 'Cicilan (Bayar Sebagian)']);
/**
 * SASARAN (target) sebuah tagihan PER KELAS — permintaan pemilik: "jenis tagihan trening putra dan
 * putri targetnya berbeda: Trening Putra untuk siswa berjenis kelamin putra dan sebaliknya.
 * Target ditentukan manual oleh bendahara yayasan, sehingga berpengaruh dengan total laporannya."
 *
 * Nilai: 'semua' (semua siswa kelas itu) | 'L' (khusus putra) | 'P' (khusus putri).
 * Setelan disimpan pada baris `yys_tagihan_kelas` (tagihan × kelas × tahun ajaran), jadi tiap kelas
 * boleh berbeda. Siswa yang jenis kelaminnya BELUM diisi TIDAK dihitung pada tagihan khusus
 * putra/putri (keputusan pemilik) dan jumlahnya diperingatkan pada halaman setelan nominal.
 */
define('YYS_SASARAN', ['semua' => 'Semua siswa', 'L' => 'Khusus Putra', 'P' => 'Khusus Putri']);

/**
 * KELOMPOK DANA sebuah jenis tagihan — permintaan pemilik:
 *   "Uang yang di setor ke Yayasan Adalah prota dan infaq, selain itu sebagai saldo madrasah
 *    untuk di setor ke madrasah."
 * Nilai: 'yayasan' (uangnya disetor ke yayasan) | 'madrasah' (menjadi saldo madrasah).
 * Diatur per jenis tagihan pada menu Jenis Tagihan (kolom Kelompok Dana); Prota & Infaq diisi
 * otomatis 'yayasan' saat migrasi, selebihnya 'madrasah' — semuanya tetap dapat diubah bendahara.
 */
define('YYS_KELOMPOK', [
    'madrasah' => 'Saldo Madrasah',
    'yayasan'  => 'Setoran ke Yayasan',
]);
define('YYS_KELOMPOK_BAWAAN', 'madrasah');

/**
 * POS LAPORAN yang diminta pemilik pada ringkasan tagihan:
 *   "Khusus tagihan Registrasi, Map Raport, Trening, uang ujian dibuat total masing-masing dan ada
 *    totalnya 4 jenis ini. Tagihan Prota dan Infaq juga dibuat masing-masing dan ada total keduanya."
 * Setiap pos dicocokkan dari NAMA jenis tagihan (huruf kecil, sebagian kata juga cocok) sehingga
 * tetap bekerja walau nama tagihan ditulis sedikit berbeda ("Map Rapor", "Infak", "Program Tahunan").
 * Kolom 'kelompok' pada pos ini hanya untuk pengelompokan tampilan — kelompok UANGnya tetap
 * mengikuti kolom Kelompok Dana tiap tagihan.
 */
define('YYS_POS_LAPORAN', [
    'registrasi' => ['label' => 'Registrasi',              'kelompok' => 'madrasah', 'cocok' => ['registrasi', 'registrasi ulang', 'pendaftaran']],
    'map_raport' => ['label' => 'Map Raport',              'kelompok' => 'madrasah', 'cocok' => ['map raport', 'map rapor', 'raport', 'rapor']],
    'trening'    => ['label' => 'Trening (Putra & Putri)', 'kelompok' => 'madrasah', 'cocok' => ['trening', 'training']],
    'ujian'      => ['label' => 'Uang Ujian',              'kelompok' => 'madrasah', 'cocok' => ['ujian']],
    'prota'      => ['label' => 'Prota (Program Tahunan)', 'kelompok' => 'yayasan',  'cocok' => ['prota', 'program tahunan']],
    'infaq'      => ['label' => 'Infaq',                   'kelompok' => 'yayasan',  'cocok' => ['infaq', 'infak']],
]);

// Status pelunasan sebuah tagihan siswa (dihitung dari jumlah pembayaran vs nominal).
define('YYS_STATUS', [
    'lunas'     => 'Lunas',
    'sebagian'  => 'Sebagian',
    'belum'     => 'Belum Bayar',
]);
// Status siswa (sama seperti e-GURU supaya impor/ekspor cocok).
define('YYS_STATUS_SISWA', ['aktif' => 'Aktif', 'lulus' => 'Lulus', 'keluar' => 'Keluar']);
define('YYS_JK', ['L' => 'Laki-laki', 'P' => 'Perempuan']);
define('YYS_IMPOR_MAKS_BARIS', 3000);

// Pembuat aplikasi (tampil pada footer & halaman masuk).
define('APP_AUTHOR', 'Supianto');
define('APP_AUTHOR_JABATAN', 'Kepala MA. Sirojuth Tholibiin Mootilango');

// Zona waktu lembaga: WITA (Asia/Makassar, UTC+8) — dipakai pada jam & cap waktu cetak.
define('APP_ZONA', 'Asia/Makassar');
define('APP_ZONA_LABEL', 'WITA');

// Berkas database SQLite (di dalam folder aplikasi).
define('DB_FILE', __DIR__ . '/../data/bendahara.sqlite');

// Aplikasi diakses di bawah subfolder-nya sendiri (https://.../portal-bendahara/),
// jadi SEMUA tautan memakai path relatif (tanpa leading slash).
define('BASE', '');

date_default_timezone_set(APP_ZONA);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Simpan berkas sesi di dalam folder aplikasi (folder sesi sistem bisa tidak writable).
    $sessDir = __DIR__ . '/../data/sessions';
    if (!is_dir($sessDir)) {
        @mkdir($sessDir, 0775, true);
    }
    if (is_dir($sessDir) && is_writable($sessDir)) {
        session_save_path($sessDir);
    }
    session_start();
}
