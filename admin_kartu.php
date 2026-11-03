<?php
/**
 * HALAMAN DEPAN & TAUTAN (Super Admin): mengatur tiga kartu halaman depan —
 * judul/keterangan kartu, tautan aplikasi e-BOS (kartu Bendahara Bos), dan
 * keterangan kedua kartu bendahara.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_super();
$galat = [];

/** Daftar isian: kunci => [label, jenis, petunjuk]. */
function hd_medan(): array
{
    return [
        'portal_judul'  => ['Judul Halaman Depan', 'text', 'Tulisan besar pada kepala halaman depan.'],
        'portal_ket'    => ['Keterangan Halaman Depan', 'text', 'Kalimat singkat di bawah judul.'],
        'bos_judul'     => ['Judul Kartu Bendahara Bos', 'text', 'Biasanya "Bendahara Bos".'],
        'bos_ket'       => ['Keterangan Kartu Bendahara Bos', 'area', 'Penjelasan singkat kartu pertama.'],
        'bos_url'       => ['Tautan Aplikasi e-BOS', 'url', 'Kartu Bendahara Bos langsung membuka tautan ini (tab baru).'],
        'madrasah_ket'  => ['Keterangan Kartu Bendahara Madrasah', 'area', ''],
        'yayasan_ket'   => ['Keterangan Kartu Bendahara Yayasan', 'area', ''],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nilai = [];
    foreach (hd_medan() as $kunci => $m) {
        $v = trim((string) ($_POST[$kunci] ?? ''));
        if (function_exists('mb_substr')) {
            $v = mb_substr($v, 0, $m[1] === 'area' ? 400 : 200);
        } else {
            $v = substr($v, 0, $m[1] === 'area' ? 400 : 200);
        }
        $nilai[$kunci] = $v;
    }
    if ($nilai['portal_judul'] === '') {
        $galat[] = 'Judul halaman depan wajib diisi.';
    }
    if ($nilai['bos_url'] !== '' && !preg_match('#^https?://#i', $nilai['bos_url'])) {
        $galat[] = 'Tautan aplikasi e-BOS harus berupa alamat http/https yang lengkap (mis. https://…).';
    }
    if (!$galat) {
        foreach ($nilai as $k => $v) {
            app_setting_set($k, $v);
        }
        flash('Halaman depan & tautan aplikasi berhasil disimpan.', 'ok');
        redirect('admin_kartu.php');
    }
}

$nilai = [];
foreach (hd_medan() as $kunci => $m) {
    $nilai[$kunci] = app_setting($kunci, '');
}
$bawaan = [
    'bos_url'      => 'https://supianto.vibecoder.co.id/e-bos',
    'bos_judul'    => FITUR_BOS_NAMA,
    'bos_ket'      => 'Pengelolaan Dana BOS (Bantuan Operasional Sekolah) — membuka aplikasi e-BOS.',
    'madrasah_ket' => 'Pencatatan pemasukan & pengeluaran madrasah, hutang piutang, dan saldo kas.',
    'yayasan_ket'  => 'Tagihan siswa, transaksi pembayaran (cash/cicilan), setoran ke yayasan, dan laporan.',
    'portal_judul' => 'Portal Bendahara',
    'portal_ket'   => 'Satu pintu pengelolaan keuangan madrasah dan yayasan.',
];

page_top('Halaman Depan & Tautan', 'Kartu halaman depan tiga fitur & tautan aplikasi e-BOS');
?>
<?php if ($galat): ?>
  <div class="alert alert-err">
    <?= ikon('alert', 16) ?>
    <span><ul class="list-ok" style="margin:0">
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
    </ul></span>
  </div>
<?php endif; ?>

<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Isi Halaman Depan</h2>
        <p>Perubahan langsung tampil pada halaman depan aplikasi.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="index.php" target="_blank" rel="noopener"><?= ikon('eye', 15) ?> Lihat Halaman Depan</a>
    </div>
    <form method="post" action="admin_kartu.php" id="formKartu">
      <?= csrf_field() ?>
      <div class="form-grid">
        <?php foreach (hd_medan() as $kunci => $m): ?>
          <div>
            <label class="f" for="<?= e($kunci) ?>"><?= e($m[0]) ?></label>
            <?php if ($m[1] === 'area'): ?>
              <textarea id="<?= e($kunci) ?>" name="<?= e($kunci) ?>" rows="3" maxlength="400"><?= e((string) $nilai[$kunci]) ?></textarea>
            <?php else: ?>
              <input type="<?= $m[1] === 'url' ? 'url' : 'text' ?>" id="<?= e($kunci) ?>" name="<?= e($kunci) ?>" maxlength="200" value="<?= e((string) $nilai[$kunci]) ?>">
            <?php endif; ?>
            <?php if ($m[2] !== ''): ?><p class="hint"><?= e($m[2]) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan</button>
          <a class="btn btn-ghost" href="admin.php">Kembali</a>
        </div>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Pratinjau Tiga Kartu</h2>
        <p>Tampilan kartu pada halaman depan.</p>
      </div>
    </div>

    <div class="kartu-contoh">
      <b><?= e($nilai['bos_judul'] !== '' ? $nilai['bos_judul'] : 'Bendahara Bos') ?></b>
      <p><?= e((string) $nilai['bos_ket']) ?></p>
      <?php if ($nilai['bos_url'] !== ''): ?>
        <a class="btn btn-primary btn-sm full" href="<?= e((string) $nilai['bos_url']) ?>" target="_blank" rel="noopener noreferrer"><?= ikon('out', 15) ?> Buka Aplikasi e-BOS</a>
        <p class="xs mut mb0 mt8"><?= e((string) $nilai['bos_url']) ?></p>
      <?php else: ?>
        <div class="alert alert-warn mb0"><?= ikon('alert', 15) ?><span>Tautan e-BOS belum diisi.</span></div>
      <?php endif; ?>
    </div>

    <div class="divider"></div>

    <div class="kartu-contoh">
      <b>Bendahara Madrasah</b>
      <p><?= e((string) $nilai['madrasah_ket']) ?></p>
      <p class="xs mut mb0">Masuk memakai akun bendahara madrasah.</p>
    </div>

    <div class="divider"></div>

    <div class="kartu-contoh">
      <b>Bendahara Yayasan</b>
      <p><?= e((string) $nilai['yayasan_ket']) ?></p>
      <p class="xs mut mb0">Masuk memakai akun bendahara yayasan.</p>
    </div>

    <div class="divider"></div>
    <form method="post" action="admin_kartu.php" data-confirm="Kembalikan seluruh isi halaman depan ke teks bawaan?">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi_bawaan" value="1">
      <?php foreach ($bawaan as $k => $v): ?>
        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
      <?php endforeach; ?>
      <input type="hidden" name="portal_judul" value="<?= e($bawaan['portal_judul']) ?>">
      <input type="hidden" name="portal_ket" value="<?= e($bawaan['portal_ket']) ?>">
      <button class="btn btn-ghost btn-sm full" type="submit"><?= ikon('swap', 15) ?> Kembalikan ke Teks Bawaan</button>
    </form>
  </div>
</div>
<?php
page_bottom();
