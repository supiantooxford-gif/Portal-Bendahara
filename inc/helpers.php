<?php
/**
 * Fungsi bantu aplikasi e-KEUANGAN.
 *
 * Berkas ini TIDAK boleh memanggil db() saat di-include (dipanggil secara lazy).
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// ------------------------------------------------------------------ dasar

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Tanggal valid (YYYY-MM-DD) atau null. */
function tgl_ok($v): ?string
{
    $v = trim((string) $v);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1 ? $v : null;
}

function bulan_id(int $n): string
{
    $b = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $b[$n] ?? '-';
}

function nama_bulan_singkat(int $n): string
{
    $b = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    return $b[$n] ?? '-';
}

function hari_id(?string $ymd): string
{
    if (!$ymd) {
        return '-';
    }
    $ts = strtotime((string) $ymd);
    if ($ts === false) {
        return '-';
    }
    $h = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
          'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    return $h[date('l', $ts)] ?? '-';
}

function tanggal_id(?string $ymd, bool $denganHari = false): string
{
    if (!$ymd) {
        return '-';
    }
    $ts = strtotime((string) $ymd);
    if ($ts === false) {
        return (string) $ymd;
    }
    $t = date('j', $ts) . ' ' . bulan_id((int) date('n', $ts)) . ' ' . date('Y', $ts);
    return $denganHari ? hari_id($ymd) . ', ' . $t : $t;
}

/** Tanggal & jam dari nilai DATETIME ("2026-09-20 09:12:00"). */
function waktu_id(?string $dt, bool $denganTanggal = true): string
{
    $dt = trim((string) $dt);
    if ($dt === '') {
        return '-';
    }
    $ts = strtotime($dt);
    if ($ts === false) {
        return $dt;
    }
    $jam = date('H:i', $ts);
    return $denganTanggal ? tanggal_id(date('Y-m-d', $ts), true) . ', ' . $jam : $jam . ' ' . APP_ZONA_LABEL;
}

/** Angka bulat dengan pemisah ribuan (tanpa mata uang). */
function r0($v): string
{
    return number_format((float) $v, 0, ',', '.');
}

/** Rupiah: "Rp 1.250.000". */
function rp($v): string
{
    return 'Rp ' . r0($v);
}

function num($v): ?float
{
    $s = trim(str_replace(',', '.', (string) $v));
    if ($s === '' || !is_numeric($s)) {
        return null;
    }
    return (float) $s;
}

/** Nilai rupiah dari isian formulir: "1.250.000", "1250000", "Rp 1.250.000" -> 1250000. */
function uang($v): int
{
    $s = trim((string) $v);
    if ($s === '') {
        return 0;
    }
    $s = preg_replace('/[^0-9,.\-]/', '', $s) ?? '';
    $s = str_replace('.', '', $s);   // titik = pemisah ribuan (kebiasaan Indonesia)
    $s = str_replace(',', '.', $s);  // koma = desimal
    if ($s === '' || !is_numeric($s)) {
        return 0;
    }
    return (int) round((float) $s);
}

/** Angka untuk atribut value (WAJIB memakai titik desimal). */
function num_input($v): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $s = number_format((float) $v, 2, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return $s === '' || $s === '-' ? '0' : $s;
}

function int_pos($v, int $default = 0): int
{
    $n = (int) $v;
    return $n >= 0 ? $n : $default;
}

/** Terbilang rupiah dalam bahasa Indonesia (dipakai lembar cetak). */
function terbilang($n): string
{
    $n = (int) round((float) $n);
    if ($n === 0) {
        return 'nol rupiah';
    }
    if ($n < 0) {
        return 'minus ' . terbilang(-$n);
    }
    return trim(kata_bilangan($n)) . ' rupiah';
}

function kata_bilangan(int $n): string
{
    $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    if ($n < 12) {
        return $satuan[$n];
    }
    if ($n < 20) {
        return kata_bilangan($n - 10) . ' belas';
    }
    if ($n < 100) {
        return kata_bilangan(intdiv($n, 10)) . ' puluh' . ($n % 10 !== 0 ? ' ' . kata_bilangan($n % 10) : '');
    }
    if ($n < 200) {
        return 'seratus' . ($n % 100 !== 0 ? ' ' . kata_bilangan($n % 100) : '');
    }
    if ($n < 1000) {
        return kata_bilangan(intdiv($n, 100)) . ' ratus' . ($n % 100 !== 0 ? ' ' . kata_bilangan($n % 100) : '');
    }
    if ($n < 2000) {
        return 'seribu' . ($n % 1000 !== 0 ? ' ' . kata_bilangan($n % 1000) : '');
    }
    if ($n < 1000000) {
        return kata_bilangan(intdiv($n, 1000)) . ' ribu' . ($n % 1000 !== 0 ? ' ' . kata_bilangan($n % 1000) : '');
    }
    if ($n < 1000000000) {
        return kata_bilangan(intdiv($n, 1000000)) . ' juta' . ($n % 1000000 !== 0 ? ' ' . kata_bilangan($n % 1000000) : '');
    }
    if ($n < 1000000000000) {
        return kata_bilangan(intdiv($n, 1000000000)) . ' miliar' . ($n % 1000000000 !== 0 ? ' ' . kata_bilangan($n % 1000000000) : '');
    }
    return kata_bilangan(intdiv($n, 1000000000000)) . ' triliun' . ($n % 1000000000000 !== 0 ? ' ' . kata_bilangan($n % 1000000000000) : '');
}

// ------------------------------------------------------------------ flash & CSRF

function flash(string $pesan, string $tipe = 'ok'): void
{
    $_SESSION['flash'][] = ['pesan' => $pesan, 'tipe' => $tipe];
}

function flash_take(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($f) ? $f : [];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $t = (string) ($_POST['csrf'] ?? $_GET['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    return $t !== '' && hash_equals(csrf_token(), $t);
}

/** Hentikan permintaan yang tidak membawa token CSRF yang sah. */
function csrf_guard(): void
{
    if (csrf_ok()) {
        return;
    }
    http_response_code(419);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>419</title>'
       . '<body style="font-family:system-ui;padding:40px"><h1>419 - Keamanan formulir tidak valid</h1>'
       . '<p>Sesi Anda sudah berakhir atau halaman dibuka terlalu lama. Muat ulang halaman lalu coba lagi.</p></body></html>';
    exit;
}

function tolak403(string $pesan): void
{
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>403</title>'
       . '<body style="font-family:system-ui;padding:40px"><h1>403 - Tidak diizinkan</h1>'
       . '<p>' . e($pesan) . '</p><p><a href="dashboard.php">Kembali ke Dashboard</a></p></body></html>';
    exit;
}

/** Halaman rapi untuk permintaan yang menargetkan data yang tidak ada. */
function tolak404(string $pesan, string $kembali = 'dashboard.php'): void
{
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>404</title>'
       . '<body style="font-family:system-ui;padding:40px"><h1>404 - Data tidak ditemukan</h1>'
       . '<p>' . e($pesan) . '</p><p><a href="' . e($kembali) . '">Kembali</a></p></body></html>';
    exit;
}

// ------------------------------------------------------------------ pengguna & fitur

function current_user(): ?array
{
    static $u = null;
    static $sudah = false;
    if ($sudah) {
        return $u;
    }
    $sudah = true;
    $id = (int) ($_SESSION['uid'] ?? 0);
    if ($id <= 0) {
        return $u = null;
    }
    $row = one('SELECT * FROM users WHERE id = ? AND aktif = 1', [$id]);
    if (!$row) {
        unset($_SESSION['uid']);
        return $u = null;
    }
    return $u = $row;
}

function role_label(?array $u = null): string
{
    $u = $u ?? current_user();
    if ($u === null) {
        return 'Pengguna';
    }
    if ((string) $u['role'] === 'super') {
        return 'Super Admin';
    }
    $f = (string) ($u['fitur'] ?? '');
    return isset(FITUR_LIST[$f]) ? 'Bendahara ' . ($f === 'yayasan' ? 'Yayasan' : 'Madrasah') : 'Bendahara';
}

/**
 * Fitur yang sedang dipakai untuk MEMBACA/MENULIS data:
 *   - bendahara -> fitur akunnya sendiri ('madrasah' / 'yayasan')
 *   - super     -> fitur yang sedang dibukanya ($_SESSION['ctx_fitur'])
 *                  (null = belum memilih fitur / sedang di panel lintas fitur)
 */
function fitur_aktif(): ?string
{
    $u = current_user();
    if ($u === null) {
        return null;
    }
    if ((string) $u['role'] === 'super') {
        $c = (string) ($_SESSION['ctx_fitur'] ?? '');
        return isset(FITUR_LIST[$c]) ? $c : null;
    }
    $f = (string) $u['fitur'];
    return isset(FITUR_LIST[$f]) ? $f : null;
}

function fitur_label(?string $f = null): string
{
    $f = $f ?? fitur_aktif();
    return ($f !== null && isset(FITUR_LIST[$f])) ? FITUR_LIST[$f] : 'Semua Fitur';
}

function apakah_super(?array $u = null): bool
{
    $u = $u ?? current_user();
    return $u !== null && (string) $u['role'] === 'super';
}

/** Super Admin memilih fitur yang dibukanya (pola "masuk konteks" aplikasi lain). */
function set_ctx_fitur(?string $fitur): void
{
    if ($fitur === null || !isset(FITUR_LIST[$fitur])) {
        unset($_SESSION['ctx_fitur']);
        return;
    }
    $_SESSION['ctx_fitur'] = $fitur;
}

/** Semua halaman aplikasi ini hanya untuk pengguna yang sudah masuk. */
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        unset($_SESSION['uid']);
        $tujuan = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        $next = $tujuan !== '' ? $tujuan . ($qs !== '' ? '?' . $qs : '') : 'index.php';
        redirect('login.php?next=' . rawurlencode($next));
    }
    return $u;
}

function require_super(): array
{
    $u = require_login();
    if (!apakah_super($u)) {
        tolak403('Halaman ini khusus Super Admin (pengelola akun & setingan utama aplikasi).');
    }
    return $u;
}

/**
 * Penjaga halaman panel bendahara: hanya bendahara fitur itu (atau Super Admin).
 * Super Admin yang membuka halaman fitur tanpa konteks otomatis masuk ke fitur itu.
 */
function require_fitur(string $fitur): array
{
    $u = require_login();
    if (!isset(FITUR_LIST[$fitur])) {
        tolak403('Fitur tidak dikenal.');
    }
    if (apakah_super($u)) {
        if (fitur_aktif() === null) {
            set_ctx_fitur($fitur);
        }
        return $u;
    }
    if ((string) $u['fitur'] !== $fitur) {
        tolak403('Akun Anda bukan pengelola ' . fitur_label($fitur) . '. Silakan masuk memakai akun fitur tersebut.');
    }
    return $u;
}

// ------------------------------------------------------------------ identitas lembaga (tabel lembaga, PER FITUR)

/** Pemetaan kunci pengaturan -> kolom tabel lembaga. Kunci baru WAJIB didaftarkan di sini. */
function setting_kolom(): array
{
    return [
        'nama_lembaga'   => 'nama',
        'jenis_lembaga'  => 'jenis',
        'alamat'         => 'alamat',
        'desa'           => 'desa',
        'kecamatan'      => 'kecamatan',
        'kabupaten'      => 'kabupaten',
        'provinsi'       => 'provinsi',
        'npsn'           => 'npsn',
        'nsm'            => 'nsm',
        'telepon'        => 'telepon',
        'email'          => 'email',
        'website'        => 'website',
        'kepala'         => 'kepala',
        'nip_kepala'     => 'nip_kepala',
        'bendahara'      => 'bendahara',
        'nip_bendahara'  => 'nip_bendahara',
        'logo'           => 'logo',
    ];
}

function setting_default(): array
{
    $d = array_fill_keys(array_keys(setting_kolom()), '');
    $d['jenis_lembaga'] = 'umum';
    return $d;
}

/** Identitas lembaga untuk satu fitur (null = fitur yang sedang aktif). */
function lembaga_row(?string $fitur = null, bool $fresh = false): ?array
{
    static $cache = [];
    $f = $fitur ?? fitur_aktif();
    if ($f === null) {
        return null;
    }
    if (!$fresh && array_key_exists($f, $cache)) {
        return $cache[$f];
    }
    $row = one('SELECT * FROM lembaga WHERE fitur = ? ORDER BY id LIMIT 1', [$f]);
    return $cache[$f] = ($row ?: null);
}

/** Seluruh pengaturan identitas (dibaca sekali per permintaan, lalu di-cache). */
function settings_all(bool $fresh = false, ?string $fitur = null): array
{
    $s = setting_default();
    if ($fitur === null && !$fresh) {
        $row = lembaga_row();
    } else {
        $row = lembaga_row($fitur, $fresh);
    }
    if ($row) {
        foreach (setting_kolom() as $kunci => $kolom) {
            if (array_key_exists($kolom, $row) && $row[$kolom] !== null && trim((string) $row[$kolom]) !== '') {
                $s[$kunci] = (string) $row[$kolom];
            }
        }
    }
    return $s;
}

function setting(string $kunci, string $default = '', ?string $fitur = null): string
{
    $s = settings_all(false, $fitur);
    $v = (string) ($s[$kunci] ?? '');
    return trim($v) !== '' ? $v : $default;
}

/** Simpan satu kunci identitas (tabel lembaga) untuk fitur tertentu. */
function set_setting(string $kunci, string $nilai, ?string $fitur = null): void
{
    $map = setting_kolom();
    if (!isset($map[$kunci])) {
        return;
    }
    $f = $fitur ?? fitur_aktif();
    if ($f === null) {
        return;
    }
    if (lembaga_row($f, true) === null) {
        q('INSERT INTO lembaga (fitur, nama, jenis, dibuat, diubah) VALUES (?, \'\', ?, ?, ?)',
            [$f, $f === 'yayasan' ? 'yayasan' : 'umum', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
    }
    q('UPDATE lembaga SET ' . $map[$kunci] . ' = ?, diubah = ? WHERE fitur = ?',
        [$nilai, date('Y-m-d H:i:s'), $f]);
    lembaga_row($f, true);
}

/** Simpan banyak kunci sekaligus (dari formulir identitas). */
function set_setting_banyak(array $nilai, ?string $fitur = null): int
{
    $map = setting_kolom();
    $n = 0;
    foreach ($nilai as $kunci => $v) {
        if (isset($map[$kunci])) {
            set_setting((string) $kunci, trim((string) $v), $fitur);
            $n++;
        }
    }
    return $n;
}

function nama_lembaga(bool $denganCadangan = true, ?string $fitur = null): string
{
    $n = trim(setting('nama_lembaga', '', $fitur));
    if ($n !== '') {
        return $n;
    }
    return $denganCadangan ? 'Nama lembaga belum diisi' : '';
}

function logo_lembaga(?string $fitur = null): string
{
    return trim(setting('logo', '', $fitur));
}

function ada_logo(?string $fitur = null): bool
{
    return logo_lembaga($fitur) !== '';
}

function jenis_lembaga(?string $fitur = null): string
{
    $f = $fitur ?? fitur_aktif();
    $j = setting('jenis_lembaga', '', $fitur);
    if ($j === 'madrasah' || $j === 'yayasan' || $j === 'umum') {
        return $j;
    }
    return $f === 'yayasan' ? 'yayasan' : 'umum';
}

function is_madrasah(?string $fitur = null): bool
{
    return jenis_lembaga($fitur) === 'madrasah';
}

/** Sebutan lembaga: "Sekolah" / "Madrasah" / "Yayasan". */
function sebutan_lembaga(?string $fitur = null): string
{
    $j = jenis_lembaga($fitur);
    return $j === 'madrasah' ? 'Madrasah' : ($j === 'yayasan' ? 'Yayasan' : 'Sekolah');
}

/** "Kepala Sekolah" / "Kepala Madrasah" / "Ketua Yayasan" (dipakai kop & tanda tangan). */
function jabatan_kepala(?string $fitur = null): string
{
    $j = jenis_lembaga($fitur);
    return $j === 'yayasan' ? 'Ketua Yayasan' : ('Kepala ' . ($j === 'madrasah' ? 'Madrasah' : 'Sekolah'));
}

/** Label medan pimpinan pada formulir identitas. */
function label_pimpinan(?string $fitur = null): string
{
    return jabatan_kepala($fitur);
}

/** Nilai identitas yang dianggap TERISI ("-"/"–"/"." tidak dicetak). */
function kop_nilai(string $v): string
{
    $v = trim($v);
    return in_array($v, ['', '-', '–', '—', '.', '_'], true) ? '' : $v;
}

function kepala_nama(?string $fitur = null): string
{
    $n = kop_nilai(setting('kepala', '', $fitur));
    return $n !== '' ? $n : '-';
}

function kepala_nip(?string $fitur = null): string
{
    return kop_nilai(setting('nip_kepala', '', $fitur));
}

/** Baris wilayah: "Desa …, Kec. …, Kab. …, Provinsi …" (bagian yang kosong dilewati). */
function alamat_wilayah(?string $fitur = null): string
{
    $bagian = [];
    if (kop_nilai(setting('desa', '', $fitur)) !== '') {
        $bagian[] = 'Desa/Kelurahan ' . kop_nilai(setting('desa', '', $fitur));
    }
    if (kop_nilai(setting('kecamatan', '', $fitur)) !== '') {
        $bagian[] = 'Kec. ' . kop_nilai(setting('kecamatan', '', $fitur));
    }
    if (kop_nilai(setting('kabupaten', '', $fitur)) !== '') {
        $bagian[] = 'Kab. ' . kop_nilai(setting('kabupaten', '', $fitur));
    }
    if (kop_nilai(setting('provinsi', '', $fitur)) !== '') {
        $bagian[] = 'Provinsi ' . kop_nilai(setting('provinsi', '', $fitur));
    }
    return implode(', ', $bagian);
}

/** Nama bendahara pada kop/tanda tangan: dari identitas, kalau kosong diambil akun fitur ini. */
function bendahara_nama(?string $fitur = null): string
{
    $n = kop_nilai(setting('bendahara', '', $fitur));
    if ($n !== '') {
        return $n;
    }
    $f = $fitur ?? fitur_aktif();
    $u = all('SELECT nama FROM users WHERE role = \'bendahara\' AND fitur = ? ORDER BY id LIMIT 1', [$f === null ? '' : $f]);
    if ($u && trim((string) $u[0]['nama']) !== '') {
        return trim((string) $u[0]['nama']);
    }
    return '-';
}

function bendahara_nip(?string $fitur = null): string
{
    return kop_nilai(setting('nip_bendahara', '', $fitur));
}

// ------------------------------------------------------------------ pengaturan tingkat aplikasi (kunci -> nilai)

function app_setting(string $kunci, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (all('SELECT kunci, nilai FROM app_pengaturan') as $r) {
                $cache[(string) $r['kunci']] = (string) $r['nilai'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    $v = trim((string) ($cache[$kunci] ?? ''));
    return $v !== '' ? $v : $default;
}

function app_setting_set(string $kunci, string $nilai): void
{
    q('INSERT INTO app_pengaturan (kunci, nilai, diubah) VALUES (?,?,?)
       ON CONFLICT(kunci) DO UPDATE SET nilai = excluded.nilai, diubah = excluded.diubah',
        [$kunci, $nilai, date('Y-m-d H:i:s')]);
}

/** Apakah akun yang sedang masuk masih memakai kata sandi bawaan? */
function sandi_bawaan(): bool
{
    static $b = null;
    if ($b !== null) {
        return $b;
    }
    $u = current_user();
    if ($u === null) {
        return $b = false;
    }
    foreach (['admin123', 'madrasah123', 'yayasan123'] as $s) {
        if (password_verify($s, (string) $u['password_hash'])) {
            return $b = true;
        }
    }
    return $b = false;
}
// ------------------------------------------------------------------ transaksi

/** Saringan daftar transaksi dari parameter GET. */
function transaksi_filter(): array
{
    $f = [
        'jenis'    => trim((string) ($_GET['jenis'] ?? '')),
        'kategori' => trim((string) ($_GET['kategori'] ?? '')),
        'dari'     => (string) (tgl_ok($_GET['dari'] ?? '') ?? ''),
        'sampai'   => (string) (tgl_ok($_GET['sampai'] ?? '') ?? ''),
        'cari'     => trim((string) ($_GET['cari'] ?? '')),
    ];
    if (!isset(JENIS_TRANSAKSI[$f['jenis']])) {
        $f['jenis'] = '';
    }
    if (!mdr_kategori_sah($f['kategori'])) {
        $f['kategori'] = '';
    }
    if ($f['dari'] !== '' && $f['sampai'] !== '' && $f['dari'] > $f['sampai']) {
        [$f['dari'], $f['sampai']] = [$f['sampai'], $f['dari']];
    }
    return $f;
}

/** Potongan WHERE + parameter untuk saringan transaksi (alias t). */
function transaksi_where(array $f, string $alias = 't'): array
{
    $w = ['1 = 1'];
    $p = [];
    if (($f['jenis'] ?? '') !== '') {
        $w[] = $alias . '.jenis = ?';
        $p[] = $f['jenis'];
    }
    if (mdr_kategori_sah($f['kategori'] ?? '')) {
        $w[] = $alias . '.kategori = ?';
        $p[] = $f['kategori'];
    }
    if (($f['dari'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) >= date(?)';
        $p[] = $f['dari'];
    }
    if (($f['sampai'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) <= date(?)';
        $p[] = $f['sampai'];
    }
    if (($f['cari'] ?? '') !== '') {
        $w[] = 'lower(' . $alias . '.keterangan) LIKE ?';
        $p[] = '%' . strtolower((string) $f['cari']) . '%';
    }
    return [implode(' AND ', $w), $p];
}

function transaksi_list(array $f, int $limit = 0): array
{
    [$w, $p] = transaksi_where($f);
    $sql = 'SELECT t.* FROM mdr_transaksi t WHERE ' . $w . ' ORDER BY t.tanggal DESC, t.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    return all($sql, $p);
}

function transaksi_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM mdr_transaksi WHERE id = ?', [$id]);
}

/** Ringkasan pemasukan/pengeluaran/saldo sesuai saringan. */
function transaksi_ringkas(array $f): array
{
    [$w, $p] = transaksi_where($f);
    $row = one('SELECT
            COALESCE(SUM(CASE WHEN t.jenis = \'pemasukan\' THEN t.jumlah END),0) AS pemasukan,
            COALESCE(SUM(CASE WHEN t.jenis = \'pengeluaran\' THEN t.jumlah END),0) AS pengeluaran,
            COUNT(*) AS baris
        FROM mdr_transaksi t WHERE ' . $w, $p) ?? [];
    $pemasukan = (int) ($row['pemasukan'] ?? 0);
    $pengeluaran = (int) ($row['pengeluaran'] ?? 0);
    return [
        'pemasukan'   => $pemasukan,
        'pengeluaran' => $pengeluaran,
        'saldo'       => $pemasukan - $pengeluaran,
        'baris'       => (int) ($row['baris'] ?? 0),
    ];
}

// ------------------------------------------------------------------ ARUS KAS
//
// DEFINISI TUNGGAL arus kas aplikasi ini (dipakai saldo, buku kas, dashboard, & laporan):
//
//     arus kas = transaksi  +  pelunasan hutang/piutang yang sudah ditandai LUNAS
//
//   Hutang lunas  -> uang KELUAR (mengurangi saldo kas)
//   Piutang lunas -> uang MASUK  (menambah saldo kas)
//
// Pencatatan hutang/piutang itu sendiri BELUM mengubah saldo; barulah saat ditandai LUNAS
// (kolom `lunas_pada` menjadi tanggal arus kasnya). "Batalkan Lunas" mengembalikan saldo.
// JANGAN menghitung saldo di tempat lain dengan cara berbeda — pakai fungsi di blok ini.

/**
 * Potongan SQL sumber arus kas (UNION transaksi + pelunasan hutang/piutang).
 * Kolom hasil: tanggal, jenis, keterangan, pihak, jumlah, sumber, ref_id.
 */
function kas_sql_arus(): string
{
    return "SELECT t.tanggal AS tanggal,
                   t.jenis AS jenis,
                   t.kategori AS kategori,
                   t.keterangan AS keterangan,
                   CAST(NULL AS TEXT) AS pihak,
                   t.jumlah AS jumlah,
                   'transaksi' AS sumber,
                   t.id AS ref_id
            FROM mdr_transaksi t
            UNION ALL
            SELECT COALESCE(NULLIF(substr(h.lunas_pada, 1, 10), ''), h.tanggal) AS tanggal,
                   CASE WHEN h.jenis = 'piutang' THEN 'pemasukan' ELSE 'pengeluaran' END AS jenis,
                   CAST(NULL AS TEXT) AS kategori,
                   IFNULL(h.keterangan, '') AS keterangan,
                   h.pihak AS pihak,
                   h.jumlah AS jumlah,
                   h.jenis AS sumber,
                   h.id AS ref_id
            FROM mdr_hutang h
            WHERE h.status = 'lunas'";
}

/** Potongan WHERE + parameter untuk saringan arus kas (alias k). */
function kas_arus_where(array $f, string $alias = 'k'): array
{
    $w = ['1 = 1'];
    $p = [];
    if (($f['jenis'] ?? '') !== '') {
        $w[] = $alias . '.jenis = ?';
        $p[] = $f['jenis'];
    }
    if (mdr_kategori_sah($f['kategori'] ?? '')) {
        // Penyaringan kategori hanya berlaku untuk TRANSAKSI: hutang/piutang tidak
        // dikategorikan, jadi baris pelunasan tidak ikut saat kategori dipilih.
        $w[] = '(' . $alias . '.sumber = \'transaksi\' AND ' . $alias . '.kategori = ?)';
        $p[] = $f['kategori'];
    }
    if (($f['dari'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) >= date(?)';
        $p[] = $f['dari'];
    }
    if (($f['sampai'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) <= date(?)';
        $p[] = $f['sampai'];
    }
    if (($f['cari'] ?? '') !== '') {
        $like = '%' . strtolower((string) $f['cari']) . '%';
        $w[] = '(lower(' . $alias . '.keterangan) LIKE ? OR lower(IFNULL(' . $alias . '.pihak, \'\')) LIKE ?)';
        $p[] = $like;
        $p[] = $like;
    }
    return [implode(' AND ', $w), $p];
}

/** Daftar baris arus kas sesuai saringan (urut tanggal; ASC dipakai untuk saldo berjalan). */
function kas_arus_list(array $f, string $urut = 'ASC'): array
{
    [$w, $p] = kas_arus_where($f);
    $arah = strtoupper($urut) === 'DESC' ? 'DESC' : 'ASC';
    return all('SELECT k.* FROM (' . kas_sql_arus() . ') k WHERE ' . $w
        . ' ORDER BY k.tanggal ' . $arah
        . ', CASE k.sumber WHEN \'transaksi\' THEN 0 WHEN \'piutang\' THEN 1 ELSE 2 END ASC, k.ref_id ASC', $p);
}

/**
 * Saldo kas.
 *   saldo_kas()           -> SELURUH arus kas (transaksi + pelunasan hutang/piutang)
 *   saldo_kas('bos'|'madrasah') -> hanya transaksi kategori tersebut (hutang/piutang tidak
 *                                 dikategorikan, jadi pelunasan tidak ikut dihitung)
 */
function saldo_kas(?string $kategori = null): int
{
    if (mdr_kategori_sah($kategori)) {
        return (int) val('SELECT COALESCE(SUM(CASE WHEN jenis = \'pemasukan\' THEN jumlah ELSE -jumlah END), 0)
                          FROM mdr_transaksi WHERE kategori = ?', [$kategori], 0);
    }
    $row = one('SELECT
            COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' THEN k.jumlah END),0) AS pemasukan,
            COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' THEN k.jumlah END),0) AS pengeluaran
        FROM (' . kas_sql_arus() . ') k') ?? [];
    return (int) ($row['pemasukan'] ?? 0) - (int) ($row['pengeluaran'] ?? 0);
}

/** Saldo kas SEBELUM sebuah tanggal (dipakai sebagai saldo awal periode buku kas). */
function kas_saldo_sebelum(string $tanggal, ?string $kategori = null): int
{
    if (mdr_kategori_sah($kategori)) {
        return (int) val('SELECT COALESCE(SUM(CASE WHEN jenis = \'pemasukan\' THEN jumlah ELSE -jumlah END), 0)
                          FROM mdr_transaksi WHERE kategori = ? AND date(tanggal) < date(?)', [$kategori, $tanggal], 0);
    }
    $r = one('SELECT
            COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' THEN k.jumlah END),0) AS masuk,
            COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' THEN k.jumlah END),0) AS keluar
        FROM (' . kas_sql_arus() . ') k WHERE date(k.tanggal) < date(?)', [$tanggal]) ?? [];
    return (int) ($r['masuk'] ?? 0) - (int) ($r['keluar'] ?? 0);
}

/** Total pelunasan yang SUDAH mempengaruhi saldo kas (sepanjang waktu). */
function pelunasan_total(): array
{
    $r = one('SELECT
            COALESCE(SUM(CASE WHEN jenis = \'piutang\' AND status = \'lunas\' THEN jumlah END),0) AS piutang_lunas,
            COALESCE(SUM(CASE WHEN jenis = \'hutang\' AND status = \'lunas\' THEN jumlah END),0) AS hutang_lunas,
            COUNT(CASE WHEN status = \'lunas\' THEN 1 END) AS baris_lunas
        FROM mdr_hutang') ?? [];
    return [
        'piutang_lunas' => (int) ($r['piutang_lunas'] ?? 0),
        'hutang_lunas'  => (int) ($r['hutang_lunas'] ?? 0),
        'baris_lunas'   => (int) ($r['baris_lunas'] ?? 0),
    ];
}

/** Label sumber arus kas: Transaksi / Hutang / Piutang. */
function kas_sumber_label(?string $s): string
{
    return $s === 'hutang' ? 'Hutang' : ($s === 'piutang' ? 'Piutang' : 'Transaksi');
}

function kas_sumber_pil(?string $s): string
{
    return $s === 'hutang' ? 'pill-err' : ($s === 'piutang' ? 'pill-ok' : 'pill-gray');
}

/** Apakah baris buku kas berasal dari pelunasan hutang/piutang? */
function kas_baris_pelunasan(array $b): bool
{
    return (string) ($b['sumber'] ?? 'transaksi') !== 'transaksi';
}

/**
 * Teks keterangan baris buku kas.
 * Untuk pelunasan, nama pihak WAJIB disebut supaya catatannya jelas asalnya.
 */
function kas_baris_keterangan(array $b): string
{
    $sumber = (string) ($b['sumber'] ?? 'transaksi');
    if ($sumber === 'transaksi') {
        return (string) ($b['keterangan'] ?? '');
    }
    $pihak = trim((string) ($b['pihak'] ?? ''));
    $kata = $sumber === 'hutang' ? 'Pelunasan hutang kepada' : 'Pelunasan piutang dari';
    $teks = $kata . ($pihak !== '' ? ' ' . $pihak : '');
    $ket = trim((string) ($b['keterangan'] ?? ''));
    return $ket !== '' ? $teks . ' - ' . $ket : $teks;
}

/**
 * Ringkasan dashboard: hari ini, bulan ini, tahun ini, dan seluruhnya.
 * Mengikuti ARUS KAS (termasuk pelunasan hutang/piutang), bulan/tahun dari tanggal server.
 */
function dashboard_ringkas(): array
{
    $hari = date('Y-m-d');
    $bulan = date('Y-m');
    $tahun = date('Y');

    $sql = 'SELECT
        COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' AND k.tanggal = :hari THEN k.jumlah END),0) AS masuk_hari,
        COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' AND k.tanggal = :hari THEN k.jumlah END),0) AS keluar_hari,
        COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' AND substr(k.tanggal,1,7) = :bulan THEN k.jumlah END),0) AS masuk_bulan,
        COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' AND substr(k.tanggal,1,7) = :bulan THEN k.jumlah END),0) AS keluar_bulan,
        COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' AND substr(k.tanggal,1,4) = :tahun THEN k.jumlah END),0) AS masuk_tahun,
        COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' AND substr(k.tanggal,1,4) = :tahun THEN k.jumlah END),0) AS keluar_tahun,
        COALESCE(SUM(CASE WHEN k.jenis = \'pemasukan\' THEN k.jumlah END),0) AS masuk_semua,
        COALESCE(SUM(CASE WHEN k.jenis = \'pengeluaran\' THEN k.jumlah END),0) AS keluar_semua,
        COUNT(*) AS baris
        FROM (' . kas_sql_arus() . ') k';
    $r = one($sql, [':hari' => $hari, ':bulan' => $bulan, ':tahun' => $tahun]) ?? [];

    $keluar = [];
    foreach (['hari' => 'hari', 'bulan' => 'bulan', 'tahun' => 'tahun', 'semua' => 'semua'] as $kunci => $label) {
        $masuk = (int) ($r['masuk_' . $kunci] ?? 0);
        $kelo = (int) ($r['keluar_' . $kunci] ?? 0);
        $keluar[$kunci] = [
            'pemasukan'   => $masuk,
            'pengeluaran' => $kelo,
            'selisih'     => $masuk - $kelo,
        ];
    }
    $keluar['baris'] = (int) ($r['baris'] ?? 0);
    $keluar['saldo'] = $keluar['semua']['selisih'];
    // Informasi tanggal server dipisah pada kunci 'info' supaya TIDAK menimpa
    // ringkasan periode 'bulan' dan 'tahun' di atas.
    $keluar['info'] = ['tanggal' => $hari, 'bulan' => $bulan, 'tahun' => $tahun];
    return $keluar;
}

/**
 * Seri 12 bulan (pemasukan & pengeluaran) satu tahun untuk grafik dashboard.
 *
 * @return array<int,array{pemasukan:int,pengeluaran:int}>
 */
function seri_bulan(int $tahun): array
{
    $seri = [];
    for ($b = 1; $b <= 12; $b++) {
        $seri[$b] = ['pemasukan' => 0, 'pengeluaran' => 0];
    }
    $rows = all('SELECT CAST(substr(tanggal,6,2) AS INTEGER) AS bulan, jenis, COALESCE(SUM(jumlah),0) AS jumlah
                 FROM mdr_transaksi WHERE substr(tanggal,1,4) = ?
                 GROUP BY bulan, jenis', [(string) $tahun]);
    foreach ($rows as $r) {
        $b = (int) $r['bulan'];
        if ($b >= 1 && $b <= 12) {
            $seri[$b][(string) $r['jenis'] === 'pemasukan' ? 'pemasukan' : 'pengeluaran'] = (int) $r['jumlah'];
        }
    }
    return $seri;
}

/** Daftar tahun yang punya transaksi (urut menaik), termasuk tahun berjalan. */
function tahun_daftar(): array
{
    $rows = all('SELECT DISTINCT substr(tanggal,1,4) AS th FROM mdr_transaksi ORDER BY th');
    $keluar = [];
    foreach ($rows as $r) {
        $th = (int) $r['th'];
        if ($th > 1900 && $th < 2200) {
            $keluar[] = $th;
        }
    }
    $kini = (int) date('Y');
    if (!in_array($kini, $keluar, true)) {
        $keluar[] = $kini;
    }
    sort($keluar);
    return $keluar;
}

/** Seri pemasukan & pengeluaran PER TAHUN untuk grafik dashboard. */
function seri_tahun(): array
{
    $rows = all('SELECT substr(tanggal,1,4) AS th, jenis, COALESCE(SUM(jumlah),0) AS jumlah
                 FROM mdr_transaksi GROUP BY th, jenis ORDER BY th');
    $peta = [];
    foreach (tahun_daftar() as $th) {
        $peta[(string) $th] = ['pemasukan' => 0, 'pengeluaran' => 0];
    }
    foreach ($rows as $r) {
        $th = (string) $r['th'];
        if (!isset($peta[$th])) {
            $peta[$th] = ['pemasukan' => 0, 'pengeluaran' => 0];
        }
        $peta[$th][(string) $r['jenis'] === 'pemasukan' ? 'pemasukan' : 'pengeluaran'] = (int) $r['jumlah'];
    }
    ksort($peta);
    return $peta;
}

/** Label jenis transaksi. */
function jenis_transaksi_label(?string $j): string
{
    return JENIS_TRANSAKSI[(string) $j] ?? '-';
}

/** Kelas pil untuk tampilan jenis transaksi. */
function jenis_transaksi_pil(?string $j): string
{
    return (string) $j === 'pemasukan' ? 'pill-ok' : 'pill-err';
}

// ------------------------------------------------------------------ kategori dana (Bendahara Madrasah)

/** Apakah kode kategori dana sah (bos / madrasah)? */
function mdr_kategori_sah(?string $k): bool
{
    return isset(MDR_KATEGORI[(string) $k]);
}

/** Kode kategori yang aman dipakai pada query (tidak sah -> bawaan). */
function mdr_kategori_baku(?string $k): string
{
    $k = (string) $k;
    return mdr_kategori_sah($k) ? $k : MDR_KATEGORI_BAWAAN;
}

function mdr_kategori_label(?string $k): string
{
    return MDR_KATEGORI[(string) $k] ?? MDR_KATEGORI[MDR_KATEGORI_BAWAAN];
}

/** Kelas pil untuk kategori dana (BOS = emas/gold, Madrasah = hijau). */
function mdr_kategori_pil(?string $k): string
{
    return (string) $k === 'bos' ? 'pill-gold' : 'pill-gray';
}

/**
 * Saldo kas TERPISAH per kategori dana + totalnya.
 * Saldo per kategori HANYA dari transaksi (hutang/piutang tidak dikategorikan), sedangkan
 * saldo TOTAL mengikuti arus kas penuh (transaksi + pelunasan hutang/piutang).
 *
 * @return array<string,int> kunci: bos, madrasah, total, total_transaksi, pelunasan
 */
function saldo_kas_kategori(): array
{
    $rows = all('SELECT kategori, COALESCE(SUM(CASE WHEN jenis = \'pemasukan\' THEN jumlah ELSE -jumlah END),0) AS saldo
                 FROM mdr_transaksi GROUP BY kategori');
    $peta = ['bos' => 0, 'madrasah' => 0];
    $jumlahTransaksi = 0;
    foreach ($rows as $r) {
        $k = mdr_kategori_baku((string) $r['kategori']);
        $peta[$k] += (int) $r['saldo'];
        $jumlahTransaksi += (int) $r['saldo'];
    }
    $pl = pelunasan_total();
    $pelunasan = $pl['piutang_lunas'] - $pl['hutang_lunas'];
    return [
        'bos'              => $peta['bos'],
        'madrasah'         => $peta['madrasah'],
        'total_transaksi'  => $jumlahTransaksi,
        'pelunasan'        => $pelunasan,
        'total'            => $jumlahTransaksi + $pelunasan,
    ];
}

/** Ringkasan pemasukan/pengeluaran/saldo per kategori (seluruh waktu atau sesuai saringan). */
function transaksi_ringkas_kategori(array $f = []): array
{
    $punyaSaringan = $f !== [];
    if ($punyaSaringan) {
        [$w, $p] = transaksi_where($f);
        $rows = all('SELECT kategori,
                        COALESCE(SUM(CASE WHEN jenis = \'pemasukan\' THEN jumlah END),0) AS pemasukan,
                        COALESCE(SUM(CASE WHEN jenis = \'pengeluaran\' THEN jumlah END),0) AS pengeluaran,
                        COUNT(*) AS baris
                     FROM mdr_transaksi t WHERE ' . $w . ' GROUP BY kategori', $p);
    } else {
        $rows = all('SELECT kategori,
                        COALESCE(SUM(CASE WHEN jenis = \'pemasukan\' THEN jumlah END),0) AS pemasukan,
                        COALESCE(SUM(CASE WHEN jenis = \'pengeluaran\' THEN jumlah END),0) AS pengeluaran,
                        COUNT(*) AS baris
                     FROM mdr_transaksi GROUP BY kategori');
    }
    $keluar = [];
    foreach (array_keys(MDR_KATEGORI) as $k) {
        $keluar[$k] = ['pemasukan' => 0, 'pengeluaran' => 0, 'saldo' => 0, 'baris' => 0];
    }
    foreach ($rows as $r) {
        $k = mdr_kategori_baku((string) $r['kategori']);
        $masuk = (int) $r['pemasukan'];
        $kelo = (int) $r['pengeluaran'];
        $keluar[$k]['pemasukan'] += $masuk;
        $keluar[$k]['pengeluaran'] += $kelo;
        $keluar[$k]['saldo'] += $masuk - $kelo;
        $keluar[$k]['baris'] += (int) $r['baris'];
    }
    return $keluar;
}

/** Nama berkas CSV periode untuk ekspor. */
function qs_buang(array $f, array $kunci): string
{
    $sisa = $f;
    foreach ($kunci as $k) {
        unset($sisa[$k]);
    }
    $bagian = [];
    foreach ($sisa as $k => $v) {
        if ($v !== '' && $v !== 0 && $v !== '0') {
            $bagian[] = $k . '=' . rawurlencode((string) $v);
        }
    }
    return implode('&', $bagian);
}

// ------------------------------------------------------------------ hutang & piutang

function hutang_filter(): array
{
    $f = [
        'jenis'  => trim((string) ($_GET['jenis'] ?? '')),
        'status' => trim((string) ($_GET['status'] ?? '')),
        'dari'   => (string) (tgl_ok($_GET['dari'] ?? '') ?? ''),
        'sampai' => (string) (tgl_ok($_GET['sampai'] ?? '') ?? ''),
        'cari'   => trim((string) ($_GET['cari'] ?? '')),
    ];
    if (!isset(JENIS_HUTANG[$f['jenis']])) {
        $f['jenis'] = '';
    }
    if (!isset(STATUS_HUTANG[$f['status']])) {
        $f['status'] = '';
    }
    if ($f['dari'] !== '' && $f['sampai'] !== '' && $f['dari'] > $f['sampai']) {
        [$f['dari'], $f['sampai']] = [$f['sampai'], $f['dari']];
    }
    return $f;
}

function hutang_where(array $f, string $alias = 'h'): array
{
    $w = ['1 = 1'];
    $p = [];
    if (($f['jenis'] ?? '') !== '') {
        $w[] = $alias . '.jenis = ?';
        $p[] = $f['jenis'];
    }
    if (($f['status'] ?? '') !== '') {
        $w[] = $alias . '.status = ?';
        $p[] = $f['status'];
    }
    if (($f['dari'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) >= date(?)';
        $p[] = $f['dari'];
    }
    if (($f['sampai'] ?? '') !== '') {
        $w[] = 'date(' . $alias . '.tanggal) <= date(?)';
        $p[] = $f['sampai'];
    }
    if (($f['cari'] ?? '') !== '') {
        $like = '%' . strtolower((string) $f['cari']) . '%';
        $w[] = '(lower(' . $alias . '.pihak) LIKE ? OR lower(IFNULL(' . $alias . '.keterangan, \'\')) LIKE ?)';
        $p[] = $like;
        $p[] = $like;
    }
    return [implode(' AND ', $w), $p];
}

function hutang_list(array $f, int $limit = 0): array
{
    [$w, $p] = hutang_where($f);
    $sql = 'SELECT h.* FROM mdr_hutang h WHERE ' . $w . ' ORDER BY h.tanggal DESC, h.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    return all($sql, $p);
}

function hutang_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM mdr_hutang WHERE id = ?', [$id]);
}

/** Ringkasan hutang/piutang sesuai saringan: total & sisa yang belum lunas. */
function hutang_ringkas(array $f): array
{
    [$w, $p] = hutang_where($f);
    $row = one('SELECT
            COALESCE(SUM(CASE WHEN h.jenis = \'hutang\' THEN h.jumlah END),0) AS hutang,
            COALESCE(SUM(CASE WHEN h.jenis = \'piutang\' THEN h.jumlah END),0) AS piutang,
            COALESCE(SUM(CASE WHEN h.jenis = \'hutang\' AND h.status = \'belum\' THEN h.jumlah END),0) AS hutang_belum,
            COALESCE(SUM(CASE WHEN h.jenis = \'piutang\' AND h.status = \'belum\' THEN h.jumlah END),0) AS piutang_belum,
            COUNT(*) AS baris
        FROM mdr_hutang h WHERE ' . $w, $p) ?? [];
    return [
        'hutang'        => (int) ($row['hutang'] ?? 0),
        'piutang'       => (int) ($row['piutang'] ?? 0),
        'hutang_belum'  => (int) ($row['hutang_belum'] ?? 0),
        'piutang_belum' => (int) ($row['piutang_belum'] ?? 0),
        'baris'         => (int) ($row['baris'] ?? 0),
    ];
}

function jenis_hutang_label(?string $j): string
{
    return JENIS_HUTANG[(string) $j] ?? '-';
}

function status_hutang_label(?string $s): string
{
    return STATUS_HUTANG[(string) $s] ?? '-';
}

function status_hutang_pil(?string $s): string
{
    return (string) $s === 'lunas' ? 'pill-ok' : 'pill-warn';
}

/**
 * Query string saringan (jenis/status/dari/sampai/cari) yang sudah diperiksa di server.
 * Dipakai untuk tautan cetak/ekspor dan pengalihan setelah aksi.
 */
function qs_saring(array $f): string
{
    $aktif = [];
    $jenis = (string) ($f['jenis'] ?? '');
    if (isset(JENIS_TRANSAKSI[$jenis]) || isset(JENIS_HUTANG[$jenis])) {
        $aktif['jenis'] = $jenis;
    }
    $status = (string) ($f['status'] ?? '');
    if (isset(STATUS_HUTANG[$status])) {
        $aktif['status'] = $status;
    }
    $kategori = (string) ($f['kategori'] ?? '');
    if (mdr_kategori_sah($kategori)) {
        $aktif['kategori'] = $kategori;
    }
    foreach (['dari', 'sampai'] as $k) {
        $v = tgl_ok($f[$k] ?? '');
        if ($v !== null) {
            $aktif[$k] = $v;
        }
    }
    $cari = trim((string) ($f['cari'] ?? ''));
    if ($cari !== '') {
        $aktif['cari'] = function_exists('mb_substr') ? mb_substr($cari, 0, 100) : substr($cari, 0, 100);
    }
    return $aktif ? '?' . http_build_query($aktif) : '';
}

/**
 * Query string saringan hutang/piutang dari array (POST/GET).
 * Setiap nilai DIPERIKSA ULANG di server sebelum dipakai pada pengalihan.
 */
function qs_saring_hutang(array $sumber): string
{
    return qs_saring($sumber);
}

/** Hidden input untuk mempertahankan saringan saat mengirim formulir (transaksi/kas). */
function saring_hidden(array $f): string
{
    return saring_hutang_hidden($f);
}

/** Hidden input untuk mempertahankan saringan hutang/piutang saat mengirim formulir. */
function saring_hutang_hidden(array $f): string
{
    $out = '';
    foreach (['jenis', 'kategori', 'status', 'dari', 'sampai', 'cari'] as $k) {
        $v = (string) ($f[$k] ?? '');
        if ($v !== '') {
            $out .= '<input type="hidden" name="' . $k . '" value="' . e($v) . '">';
        }
    }
    return $out;
}

// ------------------------------------------------------------------ Saldo Kas (buku kas)

/**
 * Baris buku kas dengan saldo berjalan: TRANSAKSI + PELUNASAN hutang/piutang.
 * Baris pelunasan ikut tampil sebagai baris tersendiri (kolom `sumber` = hutang|piutang)
 * supaya catatannya terlihat jelas asalnya.
 *
 * $saldoAwal = saldo sebelum baris pertama yang ditampilkan (saat disaring rentang tanggal).
 */
function kas_baris(array $f, int &$saldoAwal = 0): array
{
    $saldoAwal = 0;
    if (($f['dari'] ?? '') !== '') {
        // Saldo sebelum periode dihitung dari SELURUH arus kas (tanpa saringan jenis/kata kunci),
        // karena saldo awal adalah keadaan kas yang sebenarnya.
        $saldoAwal = kas_saldo_sebelum((string) $f['dari'], mdr_kategori_sah($f['kategori'] ?? '') ? $f['kategori'] : null);
    }
    $baris = kas_arus_list($f, 'ASC');
    $saldo = $saldoAwal;
    foreach ($baris as $i => $b) {
        $saldo += (string) $b['jenis'] === 'pemasukan' ? (int) $b['jumlah'] : -(int) $b['jumlah'];
        $baris[$i]['saldo'] = $saldo;
    }
    return $baris;
}

/** Ringkasan baris buku kas yang sedang tampil. */
function kas_ringkas_baris(array $baris, int $saldoAwal = 0): array
{
    $masuk = 0;
    $keluar = 0;
    $pemasukanPelunasan = 0;
    $pengeluaranPelunasan = 0;
    foreach ($baris as $b) {
        $jumlah = (int) $b['jumlah'];
        if ((string) $b['jenis'] === 'pemasukan') {
            $masuk += $jumlah;
            if (kas_baris_pelunasan($b)) {
                $pemasukanPelunasan += $jumlah;
            }
        } else {
            $keluar += $jumlah;
            if (kas_baris_pelunasan($b)) {
                $pengeluaranPelunasan += $jumlah;
            }
        }
    }
    return [
        'masuk'                 => $masuk,
        'keluar'                => $keluar,
        'pelunasan_masuk'       => $pemasukanPelunasan,
        'pelunasan_keluar'      => $pengeluaranPelunasan,
        'transaksi_masuk'       => $masuk - $pemasukanPelunasan,
        'transaksi_keluar'      => $keluar - $pengeluaranPelunasan,
        'saldo_awal'            => $saldoAwal,
        'saldo_akhir'           => kas_saldo_akhir($baris, $saldoAwal),
        'baris'                 => count($baris),
    ];
}

/** Saldo akhir dari daftar baris buku kas. */
function kas_saldo_akhir(array $baris, int $saldoAwal = 0): int
{
    $saldo = $saldoAwal;
    foreach ($baris as $b) {
        $saldo += (string) $b['jenis'] === 'pemasukan' ? (int) $b['jumlah'] : -(int) $b['jumlah'];
    }
    return $saldo;
}

/** Label periode dari saringan tanggal (dipakai judul & kop dokumen cetak). */
function periode_label(array $f, string $bilaKosong = 'Seluruh transaksi yang tercatat'): string
{
    $dari = (string) ($f['dari'] ?? '');
    $sampai = (string) ($f['sampai'] ?? '');
    if ($dari === '' && $sampai === '') {
        return $bilaKosong;
    }
    if ($dari !== '' && $sampai !== '' && $dari === $sampai) {
        return tanggal_id($dari, true);
    }
    return 'Tanggal ' . ($dari !== '' ? tanggal_id($dari) : 'awal') . ' s.d. ' . ($sampai !== '' ? tanggal_id($sampai) : 'akhir');
}

// ------------------------------------------------------------------ media (unggah gambar)

function media_upload(string $bytes, string $filename): array
{
    if ($bytes === '') {
        return ['ok' => false, 'pesan' => 'Berkas kosong.'];
    }
    $tokenFile = dirname(__DIR__) . '/.vibecoder-media-token';
    if (!is_file($tokenFile) || !is_readable($tokenFile)) {
        return ['ok' => false, 'pesan' => 'Layanan penyimpanan berkas belum siap (token unggah tidak ditemukan).'];
    }
    $token = trim((string) @file_get_contents($tokenFile));
    if ($token === '') {
        return ['ok' => false, 'pesan' => 'Layanan penyimpanan berkas belum siap (token unggah kosong).'];
    }

    $endpoint = MEDIA_ENDPOINT . '?filename=' . rawurlencode($filename);
    $body = false;
    $code = 0;
    $err = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $bytes,
            CURLOPT_HTTPHEADER     => ['X-App-Media-Token: ' . $token, 'Content-Type: application/octet-stream'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 180,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string) curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "X-App-Media-Token: " . $token . "\r\nContent-Type: application/octet-stream\r\n",
            'content'       => $bytes,
            'timeout'       => 180,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents($endpoint, false, $ctx);
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $h, $m)) {
                    $code = (int) $m[1];
                }
            }
        }
        if ($body === false) {
            $err = 'tidak dapat menghubungi layanan unggah';
        }
    }

    if ($body === false || $body === null || $body === '') {
        return ['ok' => false, 'pesan' => 'Gagal mengunggah berkas. ' . trim($err)];
    }
    $json = json_decode((string) $body, true);
    if (is_array($json) && !empty($json['ok']) && !empty($json['url'])) {
        return ['ok' => true, 'url' => (string) $json['url']];
    }
    $pesan = (is_array($json) && !empty($json['error'])) ? (string) $json['error'] : '';
    if ($code === 403) {
        return ['ok' => false, 'pesan' => 'Kuota penyimpanan berkas aplikasi sudah penuh' . ($pesan !== '' ? ' (' . $pesan . ')' : '') . '. Hubungi pengelola platform.'];
    }
    if ($code === 401) {
        return ['ok' => false, 'pesan' => 'Izin unggah aplikasi tidak valid. Hubungi pengelola platform.'];
    }
    return ['ok' => false, 'pesan' => 'Unggahan ditolak: ' . ($pesan !== '' ? $pesan : 'HTTP ' . $code)];
}

/** Validasi berkas gambar (logo lembaga / foto profil). */
function validasi_foto(string $namaAsli, int $ukuran, string $tmpPath): array
{
    $ext = strtolower((string) pathinfo($namaAsli, PATHINFO_EXTENSION));
    if (!in_array($ext, FOTO_EKSTENSI, true)) {
        return ['ok' => false, 'pesan' => 'Format gambar harus ' . implode(', ', FOTO_EKSTENSI) . ' (berkas Anda: ' . ($ext !== '' ? $ext : 'tanpa ekstensi') . ').'];
    }
    if ($ukuran <= 0) {
        return ['ok' => false, 'pesan' => 'Berkas gambar kosong atau gagal diunggah.'];
    }
    if ($ukuran > FOTO_MAKS_BYTE) {
        return ['ok' => false, 'pesan' => 'Ukuran gambar maksimal 15 MB (berkas Anda ' . number_format($ukuran / 1048576, 1, ',', '.') . ' MB).'];
    }
    if ($ext !== 'svg') {
        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'pesan' => 'Berkas ini sepertinya bukan gambar yang sah.'];
        }
    }
    return ['ok' => true];
}

function foto_user(?array $u): ?string
{
    $f = $u['foto'] ?? null;
    return ($f !== null && trim((string) $f) !== '') ? trim((string) $f) : null;
}

function avatar_html(string $nama, int $size = 34, string $kelas = 'avatar', ?string $foto = null): string
{
    $nama = trim($nama);
    $style = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . max(11, (int) round($size / 2.6)) . 'px';
    if ($foto !== null && trim($foto) !== '') {
        return '<span class="' . e($kelas) . ' avatar-img" style="' . $style . '">'
            . '<img src="' . e(trim($foto)) . '" alt="Foto ' . e($nama !== '' ? $nama : 'pengguna') . '" loading="lazy">'
            . '</span>';
    }
    $bagian = preg_split('/\s+/', $nama !== '' ? $nama : 'U') ?: ['U'];
    $inisial = '';
    foreach ($bagian as $b) {
        if ($b !== '' && strlen($inisial) < 2) {
            $inisial .= strtoupper(substr($b, 0, 1));
        }
    }
    return '<span class="' . e($kelas) . '" style="' . $style . '">' . e($inisial !== '' ? $inisial : 'U') . '</span>';
}

function avatar_user(?array $u, int $size = 34, string $kelas = 'avatar'): string
{
    return avatar_html((string) ($u['nama'] ?? ''), $size, $kelas, foto_user($u));
}

// ------------------------------------------------------------------ CSV

/**
 * Kirim CSV (pemisah ";" + BOM supaya Excel membaca UTF-8 dengan benar).
 *
 * @param array<int,string>            $header
 * @param array<int,array<int,scalar>> $rows
 */
function csv_kirim(string $namaBerkas, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $namaBerkas . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit;
    }
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';');
    foreach ($rows as $r) {
        fputcsv($out, $r, ';');
    }
    fclose($out);
    exit;
}

/** Nama berkas CSV/Excel yang aman dari sisa saringan. */
function nama_berkas_aman(string $dasar): string
{
    $dasar = preg_replace('/[^A-Za-z0-9_\-]/', '-', $dasar) ?? 'ekspor';
    return trim($dasar, '-') . '-' . date('Ymd-His');
}
