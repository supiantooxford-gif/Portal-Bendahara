<?php
/**
 * Seting Aplikasi: identitas lembaga (dipakai pada kop dokumen cetak & halaman masuk),
 * jenis lembaga (istilah Sekolah/Madrasah), dan logo.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$galat = [];
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');
    if ($aksi === 'simpan') {
        $isian = [];
        foreach (array_keys(setting_kolom()) as $k) {
            if ($k === 'logo') {
                continue;
            }
            $isian[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        if ($isian['nama_lembaga'] === '') {
            $galat[] = 'Nama lembaga wajib diisi (dipakai pada kop dokumen cetak).';
        }
        if (!in_array($isian['jenis_lembaga'], ['umum', 'madrasah'], true)) {
            $galat[] = 'Jenis lembaga wajib dipilih (Sekolah Umum atau Madrasah).';
        }
        if ($isian['email'] !== '' && filter_var($isian['email'], FILTER_VALIDATE_EMAIL) === false) {
            $galat[] = 'Alamat email sepertinya tidak sah.';
        }
        if ($isian['website'] !== '' && preg_match('#^https?://#i', $isian['website']) !== 1) {
            $isian['website'] = 'https://' . ltrim($isian['website'], '/');
        }

        if (!$galat) {
            foreach ($isian as $k => $v) {
                set_setting($k, $v);
            }
            flash('Identitas lembaga berhasil disimpan.', 'ok');
            redirect('mdr_pengaturan.php');
        }
    }
}

$s = settings_all(true);
page_top('Seting Aplikasi', 'Identitas lembaga & pengaturan dasar');
?>
<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Identitas Lembaga</h2>
        <p>Isian ini dipakai pada kop lembar cetak, tanda tangan, dan halaman masuk.</p>
      </div>
    </div>

    <?php if ($galat): ?>
      <div class="alert alert-err">
        <?= ikon('alert', 16) ?>
        <span>
          <b>Periksa isian berikut:</b>
          <ul class="list-ok" style="margin-top:6px">
            <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
          </ul>
        </span>
      </div>
    <?php endif; ?>

    <form method="post" action="mdr_pengaturan.php">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <div class="form-grid">
        <div>
          <label class="f" for="nama_lembaga">Nama Lembaga *</label>
          <input type="text" id="nama_lembaga" name="nama_lembaga" required maxlength="150"
            value="<?= e((string) $s['nama_lembaga']) ?>" placeholder="mis. MA. Sirojuth Tholibiin Mootilango">
        </div>
        <div>
          <label class="f">Jenis Lembaga *</label>
          <div class="radio-baris">
            <label>
              <input type="radio" name="jenis_lembaga" value="umum" <?= (string) $s['jenis_lembaga'] === 'umum' ? 'checked' : '' ?>>
              Sekolah Umum (SD/SMP/SMA/SMK)
            </label>
            <label>
              <input type="radio" name="jenis_lembaga" value="madrasah" <?= (string) $s['jenis_lembaga'] === 'madrasah' ? 'checked' : '' ?>>
              Madrasah (MI/MTs/MA/MAK)
            </label>
          </div>
          <p class="hint">Menentukan sebutan pada dokumen: "Kepala Sekolah" atau "Kepala Madrasah".</p>
        </div>
        <div>
          <label class="f" for="alamat">Alamat</label>
          <textarea id="alamat" name="alamat" maxlength="300"
            placeholder="mis. Jl. Dusun Gandaria, Desa Sidomukti, Kec. Mootilango"><?= e((string) $s['alamat']) ?></textarea>
        </div>
        <div class="grid g2">
          <div>
            <label class="f" for="telepon">Telepon / HP</label>
            <input type="tel" id="telepon" name="telepon" maxlength="40" value="<?= e((string) $s['telepon']) ?>">
          </div>
          <div>
            <label class="f" for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= e((string) $s['email']) ?>">
          </div>
        </div>
        <div>
          <label class="f" for="website">Situs / Website</label>
          <input type="text" id="website" name="website" maxlength="120" value="<?= e((string) $s['website']) ?>"
            placeholder="mis. www.ma.sekolah.sch.id">
        </div>
        <div class="grid g2">
          <div>
            <label class="f" for="kepala">Nama Kepala Sekolah / Madrasah</label>
            <input type="text" id="kepala" name="kepala" maxlength="120" value="<?= e((string) $s['kepala']) ?>">
          </div>
          <div>
            <label class="f" for="nip_kepala">NIP Kepala</label>
            <input type="text" id="nip_kepala" name="nip_kepala" maxlength="40" value="<?= e((string) $s['nip_kepala']) ?>">
          </div>
        </div>
        <div class="grid g2">
          <div>
            <label class="f" for="bendahara">Nama Bendahara / Pengelola Keuangan</label>
            <input type="text" id="bendahara" name="bendahara" maxlength="120" value="<?= e((string) $s['bendahara']) ?>">
          </div>
          <div>
            <label class="f" for="nip_bendahara">NIP Bendahara</label>
            <input type="text" id="nip_bendahara" name="nip_bendahara" maxlength="40" value="<?= e((string) $s['nip_bendahara']) ?>">
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Identitas</button>
        </div>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Logo Lembaga</h2>
        <p>Dipakai pada kop lembar cetak dan halaman masuk. Sebaiknya PNG/SVG persegi transparan.</p>
      </div>
    </div>

    <div class="foto-baris">
      <div class="foto-sisi">
        <?php if (ada_logo()): ?>
          <div class="logo-kotak" id="logoPreview"><img src="<?= e(logo_lembaga()) ?>" alt="Logo lembaga"></div>
        <?php else: ?>
          <div class="logo-kosong" id="logoPreview"><?= ikon('building', 30) ?></div>
        <?php endif; ?>
        <span class="xs mut"><?= ada_logo() ? 'Logo tersimpan' : 'Belum ada logo' ?></span>
      </div>

      <div class="foto-form">
        <form method="post" action="upload_logo.php" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="unggah">
          <label class="f" for="logoBerkas">Unggah / Ganti Logo</label>
          <input type="file" id="logoBerkas" name="logo" accept="image/*">
          <p class="hint">Format JPG, PNG, GIF, WEBP, atau SVG. Maksimal 15 MB.</p>
          <p class="hint" id="logoStatus"></p>
          <div class="form-actions">
            <button class="btn btn-primary btn-sm" type="submit" id="btnLogo"><?= ikon('upload', 15) ?> Unggah Logo</button>
          </div>
        </form>

        <?php if (ada_logo()): ?>
          <div class="divider"></div>
          <form method="post" action="upload_logo.php" data-confirm="Hapus logo lembaga?">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus">
            <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 15) ?> Hapus Logo</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="divider"></div>
    <p class="hint mb0">Aplikasi ini dipakai oleh <b>satu akun pengelola</b>. Ubah nama pengguna dan kata sandi
      pada menu <a href="akun.php">Akun Saya</a>.</p>
  </div>
</div>
<?php
page_bottom();
