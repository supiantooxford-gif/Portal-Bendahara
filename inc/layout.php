<?php
/**
 * Layout aplikasi PORTAL BENDAHARA.
 *   publik_top()/publik_bottom() — halaman depan (3 kartu fitur), tanpa sidebar
 *   masuk_top()/masuk_bottom()   — halaman masuk per fitur
 *   page_top()/page_bottom()     — halaman panel (sidebar menyesuaikan fitur yang dibuka)
 *   cetak_top()/cetak_bottom()   — lembar cetak (tanpa sidebar, ada bilah tombol cetak)
 */
declare(strict_types=1);

function ikon(string $name, int $size = 18): string
{
    $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',
        'wallet'    => '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H18a2 2 0 0 1 2 2v1"/><rect x="3" y="8" width="18" height="11" rx="2.5"/><path d="M16 13.5h2"/>',
        'coins'     => '<ellipse cx="12" cy="6.5" rx="7" ry="3"/><path d="M5 6.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/><path d="M5 11.5v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"/>',
        'swap'      => '<path d="M7 4L3 8l4 4"/><path d="M3 8h13a4 4 0 0 1 0 8H4"/>',
        'in'        => '<path d="M12 19V6"/><path d="M7 11l5-5 5 5"/><path d="M4 20h16"/>',
        'out'       => '<path d="M12 5v13"/><path d="M7 13l5 5 5-5"/><path d="M4 20h16"/>',
        'chart'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'report'    => '<path d="M4 4h11l5 5v11H4z"/><path d="M8 14h8M8 17h5M8 11h3"/>',
        'doc'       => '<path d="M14 3v5h5"/><path d="M19 8.5V19a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7z"/><path d="M9 13h6M9 17h4"/>',
        'print'     => '<path d="M7 9V4h10v5"/><rect x="3" y="9" width="18" height="7" rx="2"/><path d="M7 16h10v4H7z"/>',
        'download'  => '<path d="M12 4v12"/><path d="M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'upload'    => '<path d="M12 16V4"/><path d="M7 9l5-5 5 5"/><path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M4 20h4l10-10-4-4L4 16z"/><path d="M14 5l4 4"/>',
        'trash'     => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'logout'    => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'filter'    => '<path d="M3 5h18l-7 8v6l-4-2v-4z"/>',
        'check'     => '<path d="M4 12.5l5 5L20 6.5"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5S20 17 20 21"/>',
        'users'     => '<circle cx="9" cy="8" r="3.4"/><path d="M3 20c0-3.4 2.7-5.6 6-5.6s6 2.2 6 5.6"/><path d="M16 5.2a3.2 3.2 0 0 1 0 6.2M17 20c0-2.3-.7-4-2-5.2 3-.4 6 1.4 6 5.2"/>',
        'key'       => '<circle cx="8" cy="15" r="4"/><path d="M11 12l8-8M17 6l2 2M15 8l2 2"/>',
        'building'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/><path d="M10 21v-3h4v3"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'save'      => '<path d="M5 3h11l3 3v15H5z"/><path d="M9 3v6h6V3"/><path d="M8 21v-6h8v6"/>',
        'lock'      => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'eye'       => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="2.5"/>',
        'alert'     => '<path d="M12 3.5l9 16H3z"/><path d="M12 9v5M12 17.2v.1"/>',
        'slider'    => '<path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="17" r="2"/>',
        'up'        => '<path d="M12 19V5"/><path d="M6 11l6-6 6 6"/>',
        'down'      => '<path d="M12 5v14"/><path d="M6 13l6 6 6-6"/>',
        'box'       => '<path d="M3 7.5L12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5L12 12l9-4.5M12 12v9"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.8h6V4"/><path d="M9 11h6M9 15h4"/>',
        'scale'     => '<path d="M12 4v16"/><path d="M6 8h12"/><path d="M6 8l-3 7h6z"/><path d="M18 8l-3 7h6z"/>',
        'receipt'   => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'tag'       => '<path d="M3 12l9-9 9 9-9 9z"/><circle cx="12" cy="12" r="2.4"/>',
        'send'      => '<path d="M4 12l16-8-6 16-3-6z"/><path d="M11 14l9-10"/>',
        'home'      => '<path d="M4 11l8-7 8 7"/><path d="M6 10v10h12V10"/><path d="M10 20v-5h4v5"/>',
        'grid'      => '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>',
        'school'    => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M6 10v6c0 1.7 2.7 3 6 3s6-1.3 6-3v-6"/>',
        'wa'        => '<path d="M4 20l1.3-4A8 8 0 1 1 8 19z"/><path d="M8.6 9.2c.4 2 2.2 3.8 4.2 4.2"/>',
    ];
    $d = $p[$name] ?? $p['doc'];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** Ikon tab (favicon) — bentuk SVG murni tanpa emoji. */
function favicon_datauri(): string
{
    return "data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'>"
        . "<rect width='64' height='64' rx='14' fill='%230b4a33'/>"
        . "<rect x='15' y='26' width='34' height='21' rx='4' fill='%23c9a227'/>"
        . "<path d='M15 31h34' stroke='%230b4a33' stroke-width='3'/>"
        . "<path d='M26 37h10' stroke='%230b4a33' stroke-width='4' stroke-linecap='round'/></svg>";
}

// ------------------------------------------------------------------ menu sidebar

function menu_sidebar(): array
{
    $fitur = fitur_aktif();

    if (apakah_super() && $fitur === null) {
        return [
            'Utama' => [
                ['admin.php', 'Dashboard', 'dashboard', ['admin.php']],
            ],
            'Setingan Utama' => [
                ['admin_akun.php', 'Akun Bendahara', 'key', ['admin_akun.php']],
                ['admin_lembaga.php', 'Identitas Lembaga', 'building', ['admin_lembaga.php']],
                ['admin_kartu.php', 'Halaman Depan & Tautan', 'slider', ['admin_kartu.php']],
            ],
            'Panel Bendahara' => [
                ['mdr_dashboard.php', 'Bendahara Madrasah', 'wallet', ['mdr_dashboard.php']],
                ['yys_dashboard.php', 'Bendahara Yayasan', 'coins', ['yys_dashboard.php']],
            ],
            'Akun' => [
                ['akun.php', 'Akun Saya', 'user', ['akun.php']],
                ['index.php', 'Halaman Depan', 'home', ['index.php']],
            ],
        ];
    }

    if ($fitur === 'yayasan') {
        return [
            'Utama' => [
                ['yys_dashboard.php', 'Dashboard', 'dashboard', ['yys_dashboard.php']],
            ],
            'Data' => [
                ['yys_lembaga.php', 'Data Lembaga', 'building', ['yys_lembaga.php']],
                ['yys_tagihan.php', 'Jenis Tagihan', 'tag', ['yys_tagihan.php', 'yys_tagihan_nominal.php']],
                ['yys_kelas.php', 'Kelas', 'box', ['yys_kelas.php']],
                ['yys_tahun.php', 'Tahun Ajaran', 'calendar', ['yys_tahun.php']],
                ['yys_siswa.php', 'Data Siswa', 'users', ['yys_siswa.php', 'yys_siswa_edit.php', 'yys_siswa_import.php']],
            ],
            'Transaksi' => [
                ['yys_bayar.php', 'Transaksi Pembayaran', 'receipt', ['yys_bayar.php', 'yys_bayar_form.php']],
                ['yys_setor.php', 'Setor ke Yayasan', 'send', ['yys_setor.php', 'yys_setor_form.php']],
            ],
            'Laporan' => [
                ['yys_laporan.php', 'Laporan', 'report', ['yys_laporan.php']],
            ],
            'Akun' => [
                ['akun.php', 'Akun Saya', 'user', ['akun.php']],
                ['index.php', 'Halaman Depan', 'home', ['index.php']],
            ],
        ];
    }

    // bawaan: Bendahara Madrasah
    return [
        'Utama' => [
            ['mdr_dashboard.php', 'Dashboard', 'dashboard', ['mdr_dashboard.php']],
        ],
        'Keuangan' => [
            ['mdr_transaksi.php', 'Transaksi', 'swap', ['mdr_transaksi.php', 'mdr_transaksi_form.php']],
            ['mdr_hutang.php', 'Hutang Piutang', 'scale', ['mdr_hutang.php', 'mdr_hutang_form.php']],
            ['mdr_kas.php', 'Saldo Kas', 'coins', ['mdr_kas.php']],
        ],
        'Laporan' => [
            ['mdr_laporan.php', 'Laporan', 'report', ['mdr_laporan.php']],
        ],
        'Seting' => [
            ['mdr_pengaturan.php', 'Seting Aplikasi', 'building', ['mdr_pengaturan.php']],
        ],
        'Akun' => [
            ['akun.php', 'Akun Saya', 'user', ['akun.php']],
            ['index.php', 'Halaman Depan', 'home', ['index.php']],
        ],
    ];
}

/** Keterangan ringkas pada kotak konteks sidebar. */
function ctx_keterangan(): string
{
    $fitur = fitur_aktif();
    if ($fitur === 'madrasah') {
        $k = saldo_kas_kategori();
        return 'Saldo BOS ' . rp($k['bos']) . ' - Madrasah ' . rp($k['madrasah']);
    }
    if ($fitur === 'yayasan') {
        return 'Saldo Yayasan ' . rp(yys_saldo('yayasan')) . ' - Madrasah ' . rp(yys_saldo('madrasah'));
    }
    $n = trim(nama_lembaga(false, 'madrasah'));
    return $n !== '' ? $n : 'Belum ada lembaga terisi';
}

function subjudul_app(): string
{
    $fitur = fitur_aktif();
    if ($fitur === null) {
        return 'Pengelolaan akun & setingan utama aplikasi';
    }
    $n = trim(nama_lembaga(false));
    $bagian = $n !== '' ? $n . ', ' : '';
    return $bagian . tanggal_id(date('Y-m-d'), true);
}

function page_top(string $judul, string $sub = ''): void
{
    $u = current_user();
    $here = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $flashes = flash_take();
    $fitur = fitur_aktif();
    $logo = $fitur !== null ? logo_lembaga() : '';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= e(APP_VERSION) ?>">
<link rel="icon" href="<?= favicon_datauri() ?>">
</head>
<body>
<div class="bg-deco" aria-hidden="true"><span class="b1"></span><span class="b2"></span><span class="b3"></span></div>

<button class="nav-toggle" id="navToggle" aria-label="Buka menu"><?= ikon('slider', 20) ?></button>
<div class="scrim" id="scrim"></div>

<aside class="sidebar" id="sidebar">
  <div class="brand">
    <div class="brand-logo"><?php if ($logo !== ''): ?><img src="<?= e($logo) ?>" alt="Logo"><?php else: ?><?= ikon('wallet', 24) ?><?php endif; ?></div>
    <div>
      <div class="brand-name"><?= e(APP_NAME) ?></div>
      <div class="brand-sub"><?= e($fitur !== null ? fitur_label() : APP_SUB) ?></div>
    </div>
  </div>

  <div class="ctx-box">
    <div class="ctx-nama"><?= e($fitur !== null ? nama_lembaga() : 'Super Admin') ?></div>
    <div class="ctx-ket"><?= e(ctx_keterangan()) ?></div>
    <?php if (apakah_super($u)): ?>
      <div class="ctx-ket">
        <?php if ($fitur !== null): ?>
          Membuka panel <b><?= e(fitur_label()) ?></b>
        <?php else: ?>
          Pilih panel bendahara dari menu
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <nav class="nav">
    <?php foreach (menu_sidebar() as $seksi => $items): ?>
      <div class="nav-sec"><?= e($seksi) ?></div>
      <?php foreach ($items as $it): ?>
        <?php $aktif = in_array($here, $it[3] ?? [$it[0]], true); ?>
        <a class="nav-item <?= $aktif ? 'on' : '' ?>" href="<?= e($it[0]) ?>"><?= ikon($it[2]) ?><span><?= e($it[1]) ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if (apakah_super($u) && $fitur !== null): ?>
      <div class="nav-sec">Konteks Panel</div>
      <a class="nav-item" href="admin.php?keluar_ctx=1"><?= ikon('grid', 18) ?><span>Keluar dari Panel <?= e(fitur_label()) ?></span></a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-foot">
    <div class="who">
      <?= avatar_user($u, 36) ?>
      <div class="who-txt">
        <strong><?= e((string) ($u['nama'] ?? '')) ?></strong>
        <small><?= e(role_label($u)) ?></small>
      </div>
    </div>
    <a class="btn btn-ghost btn-sm full" href="logout.php"><?= ikon('logout', 16) ?> Keluar</a>
  </div>
</aside>

<main class="main">
  <header class="topbar">
    <div>
      <h1><?= e($judul) ?></h1>
      <p class="topbar-sub"><?= $sub !== '' ? $sub : e(subjudul_app()) ?></p>
    </div>
    <div class="topbar-actions">
      <?php if ($fitur === 'madrasah'): ?>
        <?php $katPil = saldo_kas_kategori(); ?>
        <span class="pill <?= e(mdr_kategori_pil('bos')) ?>"><?= ikon('coins', 13) ?> BOS <?= e(rp($katPil['bos'])) ?></span>
        <span class="pill <?= e(mdr_kategori_pil('madrasah')) ?>"><?= ikon('coins', 13) ?> Madrasah <?= e(rp($katPil['madrasah'])) ?></span>
      <?php elseif ($fitur === 'yayasan'): ?>
        <span class="pill <?= e(yys_kelompok_pil('yayasan')) ?>"><?= ikon('send', 13) ?> Yayasan <?= e(rp(yys_saldo('yayasan'))) ?></span>
        <span class="pill <?= e(yys_kelompok_pil('madrasah')) ?>"><?= ikon('coins', 13) ?> Madrasah <?= e(rp(yys_saldo('madrasah'))) ?></span>
      <?php elseif (apakah_super($u)): ?>
        <span class="pill pill-gray"><?= ikon('key', 13) ?> Super Admin</span>
      <?php endif; ?>
      <a class="btn btn-ghost btn-sm" href="akun.php"><?= ikon('user', 16) ?> <?= e((string) ($u['nama'] ?? '')) ?></a>
    </div>
  </header>

  <?php if (sandi_bawaan()): ?>
    <div class="alert alert-warn">
      <?= ikon('alert', 16) ?>
      <span>Akun ini masih memakai <b>kata sandi bawaan</b>. Segera ganti kata sandinya di
      <a href="akun.php">Akun Saya</a> supaya keuangan lembaga tetap aman.</span>
    </div>
  <?php endif; ?>

  <?php if ($fitur !== null && trim(nama_lembaga(false)) === ''): ?>
    <div class="alert alert-warn">
      <?= ikon('alert', 16) ?>
      <span>Identitas <?= e(sebutan_lembaga()) ?> belum diisi. Lengkapi lewat
      <a href="<?= $fitur === 'yayasan' ? 'yys_lembaga.php' : 'mdr_pengaturan.php' ?>"><?= $fitur === 'yayasan' ? 'Data Lembaga' : 'Seting Aplikasi' ?></a>
      supaya kop dokumen cetak terisi lengkap.</span>
    </div>
  <?php endif; ?>

  <?php foreach ($flashes as $f): ?>
    <div class="alert <?= $f['tipe'] === 'ok' ? 'alert-ok' : ($f['tipe'] === 'warn' ? 'alert-warn' : 'alert-err') ?>">
      <?= ikon($f['tipe'] === 'ok' ? 'check' : 'alert', 16) ?><span><?= e($f['pesan']) ?></span>
    </div>
  <?php endforeach; ?>

  <div class="content">
<?php
}

function page_bottom(): void
{
    ?>
  </div>
  <footer class="foot">
    <span><?= e(APP_NAME) ?> - <?= e(APP_SUB) ?> v<?= e(APP_VERSION) ?></span>
    <span>Dikembangkan oleh <?= e(APP_AUTHOR) ?> (<?= e(APP_AUTHOR_JABATAN) ?>)</span>
  </footer>
</main>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}

// ------------------------------------------------------------------ halaman depan (publik)

function publik_top(string $judul): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= e(APP_VERSION) ?>">
<link rel="icon" href="<?= favicon_datauri() ?>">
</head>
<body class="publik">
<div class="bg-deco" aria-hidden="true"><span class="b1"></span><span class="b2"></span><span class="b3"></span></div>
<div class="pub-wrap">
<?php
}

function publik_bottom(): void
{
    ?>
  <footer class="pub-foot">
    <div><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> - <?= e(APP_SUB) ?></div>
    <div>Dikembangkan oleh <?= e(APP_AUTHOR) ?> (<?= e(APP_AUTHOR_JABATAN) ?>)</div>
  </footer>
</div>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}

// ------------------------------------------------------------------ halaman masuk (per fitur)

function masuk_top(string $judul, string $fitur = ''): void
{
    $logo = $fitur !== '' ? logo_lembaga($fitur) : '';
    $nama = $fitur !== '' ? nama_lembaga(false, $fitur) : '';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= e(APP_VERSION) ?>">
<link rel="icon" href="<?= favicon_datauri() ?>">
</head>
<body class="publik">
<div class="bg-deco" aria-hidden="true"><span class="b1"></span><span class="b2"></span><span class="b3"></span></div>

<div class="login-wrap">
  <div class="login-kartu">
    <div class="login-brand">
      <div class="pub-logo"><?php if ($logo !== ''): ?><img src="<?= e($logo) ?>" alt="Logo"><?php else: ?><?= ikon('wallet', 28) ?><?php endif; ?></div>
      <div>
        <div class="pub-nama" style="color:var(--hijau-tua)"><?= e($judul) ?></div>
        <div class="pub-sub" style="color:var(--muted)"><?= e($nama !== '' ? $nama : APP_NAME) ?></div>
      </div>
    </div>
<?php
}

function masuk_bottom(string $fitur = ''): void
{
    ?>
    <p class="xs mut center mt16">
      <a href="index.php">&larr; Kembali ke halaman depan</a>
      <?= $fitur !== '' ? ' | ' . e(fitur_label($fitur)) : '' ?>
    </p>
    <p class="xs mut center mt8"><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?></p>
  </div>
</div>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}

// ------------------------------------------------------------------ lembar cetak

/**
 * Kepala lembar cetak (mandiri, tanpa sidebar).
 * $kembali = alamat halaman pengelola yang menjadi tujuan tombol "Kembali".
 */
function cetak_top(string $judul, string $kembali = 'index.php', bool $auto = false): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= e(APP_VERSION) ?>">
<link rel="icon" href="<?= favicon_datauri() ?>">
</head>
<body class="halaman-cetak">
<div class="cetak-bar no-print">
  <a class="btn btn-ghost btn-sm" href="<?= e($kembali) ?>"><?= ikon('dashboard', 16) ?> Kembali</a>
  <div class="cetak-bar-kanan">
    <span class="cetak-bar-judul"><?= e($judul) ?></span>
    <button class="btn btn-primary btn-sm" type="button" data-print><?= ikon('print', 16) ?> Cetak / Simpan PDF</button>
  </div>
</div>
<?php if ($auto): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
<div class="print-sheet">
<?php
}

function cetak_bottom(): void
{
    ?>
  <p class="cetak-ket no-print">Dicetak dari <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> pada <?= e(waktu_id(date('Y-m-d H:i:s'))) ?> <?= e(APP_ZONA_LABEL) ?>.</p>
</div>
<script src="assets/app.js?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}
