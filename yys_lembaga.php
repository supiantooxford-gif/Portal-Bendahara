<?php
/**
 * Bendahara Yayasan — DATA LEMBAGA.
 * Identitas yayasan yang dipakai pada kop kwitansi/laporan & tanda tangan,
 * termasuk logo lembaga.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('yayasan');

$galat = [];

/** Medan identitas yayasan: kunci pengaturan => [label, petunjuk]. */
function yl_medan(): array
{
    return [
        'nama_lembaga'  => ['Nama Yayasan', 'Tercetak paling atas pada kop kwitansi & laporan.'],
        'npsn'          => ['NPSN', ''],
        'nsm'           => ['NSM', ''],
        'alamat'        => ['Alamat (Jalan, Dusun)', ''],
        'desa'          => ['Desa/Kelurahan', ''],
        'kecamatan'     => ['Kecamatan', 'Dipakai pada baris "tempat, tanggal" tanda tangan kwitansi.'],
        'kabupaten'     => ['Kabupaten', ''],
        'provinsi'      => ['Provinsi', ''],
        'telepon'       => ['Telepon/HP', ''],
        'email'         => ['Email', ''],
        'website'       => ['Situs/Web', ''],
        'kepala'        => ['Nama Ketua Yayasan', 'Tercetak pada tanda tangan lembar laporan.'],
        'nip_kepala'    => ['NIP Ketua Yayasan', ''],
        'bendahara'     => ['Nama Bendahara', 'Bila dikosongkan, dipakai nama akun bendahara Yayasan.'],
        'nip_bendahara' => ['NIP Bendahara', ''],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'identitas') {
    csrf_guard();
    $nilai = [];
    foreach (yl_medan() as $kunci => $m) {
        $v = trim((string) ($_POST[$kunci] ?? ''));
        if (function_exists('mb_substr')) {
            $v = mb_substr($v, 0, 180);
        } else {
            $v = substr($v, 0, 180);
        }
        $nilai[$kunci] = $v;
    }
    if ($nilai['nama_lembaga'] === '') {
        $galat[] = 'Nama Yayasan wajib diisi.';
    }
    if (!$galat) {
        set_setting_banyak($nilai, 'yayasan');
        set_setting('jenis_lembaga', 'yayasan', 'yayasan');
        flash('Data lembaga yayasan berhasil disimpan.', 'ok');
        redirect('yys_lembaga.php');
    }
}

$nilai = [];
foreach (yl_medan() as $kunci => $m) {
    $nilai[$kunci] = setting($kunci, '', 'yayasan');
}

page_top('Data Lembaga', 'Identitas yayasan untuk kop kwitansi & laporan');
?>
<?php if ($galat): ?>
  <div class="alert alert-err">
    <?= ikon('alert', 16) ?>
    <span><ul class="list-ok" style="margin:0">
      <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
    </ul></span>
  </div>
<?php endif; ?>

<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Identitas Yayasan</h2>
        <p>Baris yang kosong tidak dicetak pada kop dokumen.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_dashboard.php"><?= ikon('dashboard', 15) ?> Dashboard</a>
    </div>
    <form method="post" action="yys_lembaga.php" id="formLembaga">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="identitas">
      <div class="form-grid">
        <?php foreach (yl_medan() as $kunci => $m): ?>
          <div>
            <label class="f" for="<?= e($kunci) ?>"><?= e($m[0]) ?></label>
            <input type="text" id="<?= e($kunci) ?>" name="<?= e($kunci) ?>" maxlength="180" value="<?= e((string) $nilai[$kunci]) ?>">
            <?php if ($m[1] !== ''): ?><p class="hint"><?= e($m[1]) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Data Lembaga</button>
        </div>
      </div>
    </form>
  </div>

  <div>
    <div class="card">
      <div class="card-head">
        <div>
          <h2>Logo Yayasan</h2>
          <p>Tampil pada kop kwitansi pembayaran, bukti setoran, dan lembar laporan.</p>
        </div>
      </div>
      <div class="foto-baris">
        <div class="foto-sisi">
          <?php if (logo_lembaga('yayasan') !== ''): ?>
            <div class="logo-kotak" id="logoPreview"><img src="<?= e(logo_lembaga('yayasan')) ?>" alt="Logo Yayasan"></div>
            <span class="xs mut">Logo tersimpan</span>
          <?php else: ?>
            <div class="logo-kosong" id="logoPreview"><?= ikon('building', 30) ?></div>
            <span class="xs mut">Belum ada logo</span>
          <?php endif; ?>
        </div>
        <div class="foto-form">
          <form method="post" action="upload_logo.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="unggah">
            <input type="hidden" name="fitur" value="yayasan">
            <label class="f" for="logoBerkas">Unggah / Ganti Logo</label>
            <input type="file" id="logoBerkas" name="logo" accept="image/*">
            <p class="hint">PNG/SVG persegi transparan lebih rapi. Maksimal 15 MB.</p>
            <p class="hint" id="logoStatus"></p>
            <div class="form-actions">
              <button class="btn btn-primary btn-sm" type="submit" id="btnLogo"><?= ikon('upload', 15) ?> Unggah Logo</button>
            </div>
          </form>
          <?php if (logo_lembaga('yayasan') !== ''): ?>
            <div class="divider"></div>
            <form method="post" action="upload_logo.php" data-confirm="Hapus logo yayasan? Kop dokumen kembali tanpa logo.">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="fitur" value="yayasan">
              <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 15) ?> Hapus Logo</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Pratinjau Tanda Tangan</h2>
          <p>Bentuk tanda tangan pada kwitansi pembayaran & bukti setoran.</p>
        </div>
      </div>
      <div class="kop-pratinjau kolom">
        <div><b>Bendahara</b><br><?= e(bendahara_nama('yayasan')) ?>
          <?= bendahara_nip('yayasan') !== '' ? ' (NIP ' . e(bendahara_nip('yayasan')) . ')' : '' ?></div>
        <div class="mt8"><b>Ketua Yayasan</b><br><?= e(kepala_nama('yayasan')) ?>
          <?= kepala_nip('yayasan') !== '' ? ' (NIP ' . e(kepala_nip('yayasan')) . ')' : '' ?></div>
      </div>
    </div>
  </div>
</div>
<?php
page_bottom();
