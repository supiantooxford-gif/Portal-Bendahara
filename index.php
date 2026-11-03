<?php
/**
 * HALAMAN DEPAN (publik) Portal Bendahara: menampilkan TIGA kartu fitur.
 *   1. Bendahara Bos       -> langsung mengarah ke tautan aplikasi e-BOS
 *   2. Bendahara Madrasah  -> masuk memakai akun bendahara madrasah
 *   3. Bendahara Yayasan   -> masuk memakai akun bendahara yayasan
 * Isi kartu (judul, keterangan, tautan e-BOS) diatur Super Admin pada menu
 * "Halaman Depan & Tautan".
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = current_user();
$bosUrl = trim(app_setting('bos_url', ''));
$flashes = flash_take();

$panel = null;
if ($u !== null) {
    $panel = apakah_super($u) ? 'admin.php' : ((string) $u['fitur'] === 'yayasan' ? 'yys_dashboard.php' : 'mdr_dashboard.php');
}

publik_top('Halaman Depan');
?>
  <?php if ($u !== null): ?>
    <div class="alert alert-ok pub-alert">
      <?= ikon('check', 16) ?>
      <span>Anda masuk sebagai <b><?= e((string) $u['nama']) ?></b> (<?= e(role_label($u)) ?>).
        <a href="<?= e((string) $panel) ?>">Buka panel saya</a> &middot;
        <a href="logout.php">Keluar</a></span>
    </div>
  <?php endif; ?>

  <header class="pub-head">
    <div class="pub-brand">
      <div class="pub-logo"><?= ikon('wallet', 30) ?></div>
      <div>
        <h1><?= e(app_setting('portal_judul', APP_NAME)) ?></h1>
        <p><?= e(app_setting('portal_ket', APP_SUB)) ?></p>
      </div>
    </div>
    <?php if ($u === null): ?>
      <a class="btn btn-ghost btn-sm" href="login.php?fitur=super"><?= ikon('key', 15) ?> Masuk Admin</a>
    <?php endif; ?>
  </header>

  <?php foreach ($flashes as $f): ?>
    <div class="alert <?= $f['tipe'] === 'ok' ? 'alert-ok' : ($f['tipe'] === 'warn' ? 'alert-warn' : 'alert-err') ?>">
      <?= ikon($f['tipe'] === 'ok' ? 'check' : 'alert', 16) ?><span><?= e($f['pesan']) ?></span>
    </div>
  <?php endforeach; ?>

  <section class="pub-kartu-grid">
    <!-- 1. BENDahara BOS: langsung menuju tautan aplikasi e-BOS -->
    <article class="pub-kartu kartu-bos">
      <div class="pub-kartu-ikon"><?= ikon('clipboard', 26) ?></div>
      <h2><?= e(app_setting('bos_judul', FITUR_BOS_NAMA)) ?></h2>
      <p><?= e(app_setting('bos_ket', 'Pengelolaan Dana BOS.')) ?></p>
      <div class="pub-kartu-kaki">
        <?php if ($bosUrl !== ''): ?>
          <a class="btn btn-primary full" href="<?= e($bosUrl) ?>" target="_blank" rel="noopener noreferrer">
            <?= ikon('out', 16) ?> Buka Aplikasi e-BOS
          </a>
        <?php else: ?>
          <div class="alert alert-warn mb0">
            <?= ikon('alert', 16) ?><span>Tautan aplikasi e-BOS belum diatur Super Admin.</span>
          </div>
        <?php endif; ?>
      </div>
    </article>

    <!-- 2. Bendahara Madrasah -->
    <article class="pub-kartu kartu-madrasah">
      <div class="pub-kartu-ikon"><?= ikon('wallet', 26) ?></div>
      <h2>Bendahara Madrasah</h2>
      <p><?= e(app_setting('madrasah_ket', 'Pencatatan pemasukan & pengeluaran madrasah.')) ?></p>
      <ul class="pub-cek">
        <li><?= ikon('check', 15) ?> Transaksi pemasukan &amp; pengeluaran</li>
        <li><?= ikon('check', 15) ?> Hutang piutang &amp; saldo kas</li>
        <li><?= ikon('check', 15) ?> Laporan + cetak &amp; ekspor</li>
      </ul>
      <div class="pub-kartu-kaki">
        <a class="btn btn-primary full" href="login.php?fitur=madrasah"><?= ikon('lock', 16) ?> Masuk Bendahara Madrasah</a>
      </div>
    </article>

    <!-- 3. Bendahara Yayasan -->
    <article class="pub-kartu kartu-yayasan">
      <div class="pub-kartu-ikon"><?= ikon('coins', 26) ?></div>
      <h2>Bendahara Yayasan</h2>
      <p><?= e(app_setting('yayasan_ket', 'Tagihan siswa & setoran ke yayasan.')) ?></p>
      <ul class="pub-cek">
        <li><?= ikon('check', 15) ?> Data siswa, kelas &amp; tahun ajaran</li>
        <li><?= ikon('check', 15) ?> Jenis tagihan dengan nominal per kelas</li>
        <li><?= ikon('check', 15) ?> Pembayaran cash/cicilan + kwitansi</li>
        <li><?= ikon('check', 15) ?> Setoran ke yayasan + laporan</li>
      </ul>
      <div class="pub-kartu-kaki">
        <a class="btn btn-primary full" href="login.php?fitur=yayasan"><?= ikon('lock', 16) ?> Masuk Bendahara Yayasan</a>
      </div>
    </article>
  </section>

<?php
publik_bottom();
