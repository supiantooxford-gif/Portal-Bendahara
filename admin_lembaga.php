<?php
/**
 * IDENTITAS LEMBAGA (Super Admin): identitas Bendahara Madrasah & Bendahara Yayasan.
 * Dipakai pada kop dokumen cetak (laporan, kwitansi) dan tanda tangan.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_super();

$fitur = strtolower(trim((string) ($_GET['fitur'] ?? $_POST['fitur'] ?? 'madrasah')));
if (!isset(FITUR_LIST[$fitur])) {
    $fitur = 'madrasah';
}

$galat = [];

/** Daftar medan identitas: kunci pengaturan => [label, jenis isian, petunjuk]. */
function il_medan(string $fitur): array
{
    $sebut = $fitur === 'yayasan' ? 'Yayasan' : 'Madrasah';
    $pimpinan = $fitur === 'yayasan' ? 'Ketua Yayasan' : 'Kepala Madrasah';
    return [
        'nama_lembaga' => ['Nama ' . $sebut, 'text', 'Nama resmi yang tercetak paling atas pada kop dokumen.'],
        'npsn'         => ['NPSN', 'text', ''],
        'nsm'          => ['NSM', 'text', 'Nomor Statistik Madrasah (bila ada).'],
        'alamat'       => ['Alamat (Jalan, Dusun)', 'text', ''],
        'desa'         => ['Desa/Kelurahan', 'text', ''],
        'kecamatan'    => ['Kecamatan', 'text', 'Dipakai juga pada baris "tempat, tanggal" tanda tangan.'],
        'kabupaten'    => ['Kabupaten', 'text', ''],
        'provinsi'     => ['Provinsi', 'text', ''],
        'telepon'      => ['Telepon/HP', 'text', ''],
        'email'        => ['Email', 'text', ''],
        'website'      => ['Situs/Web', 'text', ''],
        'kepala'       => ['Nama ' . $pimpinan, 'text', 'Tercetak pada tanda tangan lembar cetak.'],
        'nip_kepala'   => ['NIP ' . $pimpinan, 'text', ''],
        'bendahara'    => ['Nama Bendahara', 'text', 'Bila dikosongkan, dipakai nama akun bendahara fitur ini.'],
        'nip_bendahara' => ['NIP Bendahara', 'text', ''],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'identitas') {
    csrf_guard();
    $nilai = [];
    foreach (il_medan($fitur) as $kunci => $m) {
        $nilai[$kunci] = trim((string) ($_POST[$kunci] ?? ''));
    }
    // jenis lembaga hanya boleh salah satu nilai sah
    $jenis = (string) ($_POST['jenis_lembaga'] ?? ($fitur === 'yayasan' ? 'yayasan' : 'madrasah'));
    if (!in_array($jenis, ['umum', 'madrasah', 'yayasan'], true)) {
        $jenis = $fitur === 'yayasan' ? 'yayasan' : 'madrasah';
    }
    if ($nilai['nama_lembaga'] === '') {
        $galat[] = 'Nama ' . ($fitur === 'yayasan' ? 'Yayasan' : 'Madrasah') . ' wajib diisi.';
    }
    if (!$galat) {
        set_setting_banyak($nilai, $fitur);
        set_setting('jenis_lembaga', $jenis, $fitur);
        flash('Identitas ' . fitur_label($fitur) . ' berhasil disimpan.', 'ok');
        redirect('admin_lembaga.php?fitur=' . rawurlencode($fitur));
    }
}

$nilai = [];
foreach (il_medan($fitur) as $kunci => $m) {
    $nilai[$kunci] = setting($kunci, '', $fitur);
}
$jenis = jenis_lembaga($fitur);

page_top('Identitas Lembaga', 'Identitas yang tercetak pada kop dokumen tiap fitur');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Pilih Fitur</h2>
      <p>Identitas Bendahara Madrasah dan Bendahara Yayasan disimpan terpisah.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="admin.php"><?= ikon('dashboard', 15) ?> Dashboard</a>
  </div>
  <div class="chip-list">
    <?php foreach (FITUR_LIST as $k => $lbl): ?>
      <a class="chip <?= $fitur === $k ? 'on' : '' ?>" href="admin_lembaga.php?fitur=<?= e($k) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
</div>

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
        <h2>Identitas <?= e(fitur_label($fitur)) ?></h2>
        <p>Baris yang kosong tidak dicetak pada kop dokumen.</p>
      </div>
    </div>
    <form method="post" action="admin_lembaga.php?fitur=<?= e($fitur) ?>" id="formIdentitas">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="identitas">
      <input type="hidden" name="fitur" value="<?= e($fitur) ?>">
      <div class="form-grid">
        <div>
          <label class="f" for="jenis_lembaga">Jenis Lembaga</label>
          <select id="jenis_lembaga" name="jenis_lembaga">
            <option value="madrasah" <?= $jenis === 'madrasah' ? 'selected' : '' ?>>Madrasah (MI/MTs/MA/MAK)</option>
            <option value="umum" <?= $jenis === 'umum' ? 'selected' : '' ?>>Sekolah Umum (SD/SMP/SMA/SMK)</option>
            <option value="yayasan" <?= $jenis === 'yayasan' ? 'selected' : '' ?>>Yayasan</option>
          </select>
          <p class="hint">Menentukan sebutan pada dokumen: "Kepala Madrasah", "Kepala Sekolah", atau "Ketua Yayasan".</p>
        </div>
        <?php foreach (il_medan($fitur) as $kunci => $m): ?>
          <div>
            <label class="f" for="<?= e($kunci) ?>"><?= e($m[0]) ?></label>
            <input type="text" id="<?= e($kunci) ?>" name="<?= e($kunci) ?>" maxlength="180" value="<?= e((string) $nilai[$kunci]) ?>">
            <?php if ($m[2] !== ''): ?><p class="hint"><?= e($m[2]) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Identitas</button>
          <a class="btn btn-ghost" href="admin.php">Kembali</a>
        </div>
      </div>
    </form>
  </div>

  <div>
    <div class="card">
      <div class="card-head">
        <div>
          <h2>Logo Lembaga</h2>
          <p>Dipakai pada kop dokumen cetak (laporan &amp; kwitansi) <?= e(fitur_label($fitur)) ?>.</p>
        </div>
      </div>
      <div class="foto-baris">
        <div class="foto-sisi">
          <?php if (logo_lembaga($fitur) !== ''): ?>
            <div class="logo-kotak" id="logoPreview"><img src="<?= e(logo_lembaga($fitur)) ?>" alt="Logo"></div>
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
            <input type="hidden" name="fitur" value="<?= e($fitur) ?>">
            <label class="f" for="logoBerkas">Unggah / Ganti Logo</label>
            <input type="file" id="logoBerkas" name="logo" accept="image/*">
            <p class="hint">PNG/SVG persegi transparan lebih rapi. Maksimal 15 MB.</p>
            <div class="form-actions">
              <button class="btn btn-primary btn-sm" type="submit"><?= ikon('upload', 15) ?> Unggah Logo</button>
            </div>
          </form>
          <?php if (logo_lembaga($fitur) !== ''): ?>
            <div class="divider"></div>
            <form method="post" action="upload_logo.php" data-confirm="Hapus logo <?= e(fitur_label($fitur)) ?>? Kop dokumen kembali tanpa logo.">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="fitur" value="<?= e($fitur) ?>">
              <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 15) ?> Hapus Logo</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Pratinjau Kop</h2>
          <p>Perkiraan tampilan kepala dokumen cetak.</p>
        </div>
      </div>
      <div class="kop-pratinjau">
        <?php if (logo_lembaga($fitur) !== ''): ?>
          <img class="kop-pratinjau-logo" src="<?= e(logo_lembaga($fitur)) ?>" alt="Logo">
        <?php endif; ?>
        <div>
          <div class="kop-nama"><?= e(nama_lembaga(false, $fitur) !== '' ? nama_lembaga(false, $fitur) : 'Nama lembaga belum diisi') ?></div>
          <?php if (setting('alamat', '', $fitur) !== ''): ?><div class="xs"><?= e(setting('alamat', '', $fitur)) ?></div><?php endif; ?>
          <?php if (alamat_wilayah($fitur) !== ''): ?><div class="xs"><?= e(alamat_wilayah($fitur)) ?></div><?php endif; ?>
          <?php
            $baris = [];
          if (setting('email', '', $fitur) !== '') {
              $baris[] = 'email: ' . setting('email', '', $fitur);
          }
          if (setting('website', '', $fitur) !== '') {
              $baris[] = 'website: ' . setting('website', '', $fitur);
          }
          if ($baris) {
              echo '<div class="xs">' . e(implode(', ', $baris)) . '</div>';
          }
          $baris2 = [];
          if (setting('npsn', '', $fitur) !== '') {
              $baris2[] = 'NPSN: ' . setting('npsn', '', $fitur);
          }
          if (setting('nsm', '', $fitur) !== '') {
              $baris2[] = 'NSM: ' . setting('nsm', '', $fitur);
          }
          if (setting('telepon', '', $fitur) !== '') {
              $baris2[] = 'Telepon: ' . setting('telepon', '', $fitur);
          }
          if ($baris2) {
              echo '<div class="xs">' . e(implode(', ', $baris2)) . '</div>';
          }
          ?>
        </div>
      </div>
      <div class="divider"></div>
      <p class="sm mut mb0">Tanda tangan bendahara: <b><?= e(bendahara_nama($fitur)) ?></b>
        <?= bendahara_nip($fitur) !== '' ? ' (NIP ' . e(bendahara_nip($fitur)) . ')' : '' ?></p>
    </div>
  </div>
</div>
<?php
page_bottom();
