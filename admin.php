<?php
/**
 * DASHBOARD SUPER ADMIN (setingan utama aplikasi).
 * Super Admin mengelola akun bendahara tiap fitur, identitas lembaga, tautan e-BOS,
 * dan teks halaman depan. Halaman ini juga menjadi pintu masuk ke kedua panel bendahara.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_super();

// Keluar dari konteks panel bendahara.
if (isset($_GET['keluar_ctx'])) {
    set_ctx_fitur(null);
    flash('Anda kembali ke panel Super Admin.', 'ok');
    redirect('admin.php');
}

// Buka panel bendahara (opsional lewat ?panel=madrasah|yayasan).
$panel = (string) ($_GET['panel'] ?? '');
if (isset(FITUR_LIST[$panel])) {
    set_ctx_fitur($panel);
    flash('Anda membuka panel ' . fitur_label($panel) . ' sebagai Super Admin.', 'ok');
    redirect($panel === 'yayasan' ? 'yys_dashboard.php' : 'mdr_dashboard.php');
}

$bosUrl = trim(app_setting('bos_url', ''));

// ---------------- ringkasan ----------------
$statAkun = [];
foreach (array_merge([FITUR_SUPER => 'Super Admin'], FITUR_LIST) as $k => $lbl) {
    $statAkun[$k] = [
        'label' => $lbl,
        'total' => (int) val('SELECT COUNT(*) FROM users WHERE fitur = ?', [$k]),
        'aktif' => (int) val('SELECT COUNT(*) FROM users WHERE fitur = ? AND aktif = 1', [$k]),
    ];
}
$ringkas = [
    'trx'      => (int) val('SELECT COUNT(*) FROM mdr_transaksi'),
    'hutang'   => (int) val('SELECT COUNT(*) FROM mdr_hutang'),
    'saldo'    => saldo_kas(),
    'siswa'    => (int) val('SELECT COUNT(*) FROM yys_siswa'),
    'bayar'    => (int) val('SELECT COUNT(*) FROM yys_pembayaran'),
    'tagihan'  => (int) val('SELECT COUNT(*) FROM yys_tagihan WHERE aktif = 1'),
    'setor'    => (int) val('SELECT COUNT(*) FROM yys_setor'),
    'saldoYys' => yys_saldo(),
];

page_top('Dashboard Super Admin', 'Setingan utama: akun bendahara, identitas lembaga & tautan aplikasi');
?>
<div class="grid g4">
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic g"><?= ikon('key', 22) ?></div>
      <div>
        <div class="stat-num"><?= $statAkun[FITUR_SUPER]['aktif'] ?> akun</div>
        <div class="stat-lbl">Super Admin aktif</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('wallet', 22) ?></div>
      <div>
        <div class="stat-num"><?= $statAkun['madrasah']['aktif'] ?> akun</div>
        <div class="stat-lbl">Bendahara Madrasah aktif</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic p"><?= ikon('coins', 22) ?></div>
      <div>
        <div class="stat-num"><?= $statAkun['yayasan']['aktif'] ?> akun</div>
        <div class="stat-lbl">Bendahara Yayasan aktif</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('clipboard', 22) ?></div>
      <div>
        <div class="stat-num"><?= $bosUrl !== '' ? 'Siap' : 'Belum diatur' ?></div>
        <div class="stat-lbl">Tautan aplikasi e-BOS</div>
      </div>
    </div>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Panel Bendahara Madrasah</h2>
        <p>Pencatatan pemasukan &amp; pengeluaran, hutang piutang, dan saldo kas madrasah.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="admin.php?panel=madrasah"><?= ikon('eye', 15) ?> Buka Panel</a>
    </div>
    <div class="stat-mini">
      <div><b><?= $ringkas['trx'] ?></b><span>Transaksi</span></div>
      <div><b><?= $ringkas['hutang'] ?></b><span>Hutang &amp; Piutang</span></div>
      <div><b><?= e(rp($ringkas['saldo'])) ?></b><span>Saldo kas</span></div>
    </div>
    <p class="hint mb0">Lembaga: <b><?= e(nama_lembaga(false, 'madrasah') !== '' ? nama_lembaga(false, 'madrasah') : 'belum diisi') ?></b>
      &middot; <a href="admin_lembaga.php?fitur=madrasah">Ubah identitas</a></p>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Panel Bendahara Yayasan</h2>
        <p>Tagihan siswa, transaksi pembayaran (cash/cicilan), setoran ke yayasan, dan laporan.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="admin.php?panel=yayasan"><?= ikon('eye', 15) ?> Buka Panel</a>
    </div>
    <div class="stat-mini">
      <div><b><?= $ringkas['siswa'] ?></b><span>Siswa</span></div>
      <div><b><?= $ringkas['bayar'] ?></b><span>Transaksi pembayaran</span></div>
      <div><b><?= e(rp($ringkas['saldoYys'])) ?></b><span>Saldo bendahara</span></div>
    </div>
    <p class="hint mb0">Lembaga: <b><?= e(nama_lembaga(false, 'yayasan') !== '' ? nama_lembaga(false, 'yayasan') : 'belum diisi') ?></b>
      &middot; <a href="admin_lembaga.php?fitur=yayasan">Ubah identitas</a></p>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Kartu Halaman Depan</h2>
      <p>Tampilan tiga kartu pada halaman depan beserta tautan aplikasi e-BOS.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="admin_kartu.php"><?= ikon('slider', 15) ?> Atur Kartu &amp; Tautan</a>
  </div>
  <div class="grid g3">
    <div class="kartu-contoh">
      <b><?= e(app_setting('bos_judul', FITUR_BOS_NAMA)) ?></b>
      <p><?= e(app_setting('bos_ket', '')) ?></p>
      <?php if ($bosUrl !== ''): ?>
        <p class="xs mut mb0">Tautan: <?= e($bosUrl) ?></p>
      <?php else: ?>
        <p class="xs mut mb0">Tautan e-BOS belum diatur.</p>
      <?php endif; ?>
    </div>
    <div class="kartu-contoh">
      <b>Bendahara Madrasah</b>
      <p><?= e(app_setting('madrasah_ket', '')) ?></p>
      <p class="xs mut mb0"><?= $statAkun['madrasah']['aktif'] ?> akun aktif &middot; <?= $ringkas['trx'] ?> transaksi</p>
    </div>
    <div class="kartu-contoh">
      <b>Bendahara Yayasan</b>
      <p><?= e(app_setting('yayasan_ket', '')) ?></p>
      <p class="xs mut mb0"><?= $statAkun['yayasan']['aktif'] ?> akun aktif &middot; <?= $ringkas['siswa'] ?> siswa</p>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Akun Pengguna</h2>
      <p>Tambahkan akun bendahara untuk tiap fitur, ganti kata sandi, atau nonaktifkan akun.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="admin_akun.php"><?= ikon('key', 15) ?> Kelola Akun</a>
  </div>
  <div class="table-wrap">
    <table class="tbl">
      <thead>
        <tr><th>Fitur / Peran</th><th class="num">Akun</th><th class="num">Aktif</th><th>Keterangan</th></tr>
      </thead>
      <tbody>
        <?php foreach ($statAkun as $k => $s): ?>
          <tr>
            <td><b><?= e($s['label']) ?></b></td>
            <td class="num"><?= $s['total'] ?></td>
            <td class="num"><?= $s['aktif'] ?></td>
            <td>
              <?php if ($k === FITUR_SUPER): ?>
                Mengelola akun bendahara &amp; setingan utama aplikasi.
              <?php elseif ($k === 'madrasah'): ?>
                Mengisi transaksi &amp; laporan keuangan madrasah.
              <?php else: ?>
                Mengisi tagihan, pembayaran siswa, dan setoran ke yayasan.
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
page_bottom();
