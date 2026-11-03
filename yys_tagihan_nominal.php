<?php
/**
 * Bendahara Yayasan — SETING NOMINAL TAGIHAN PER KELAS.
 * Satu tagihan boleh berbeda nominalnya untuk setiap kelas, dan pengaturan ini berlaku
 * per TAHUN AJARAN. Nominal 0 (dikosongkan) berarti tagihan itu tidak dikenakan pada kelas tersebut.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$tagihanId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$tagihan = yys_tagihan_by_id($tagihanId);
if (!$tagihan) {
    flash('Jenis tagihan itu tidak ditemukan. Pilih tagihan dari daftar terlebih dahulu.', 'warn');
    redirect('yys_tagihan.php');
}

$tahunSemua = yys_tahun_list();
if (!$tahunSemua) {
    flash('Tambahkan tahun ajaran terlebih dahulu sebelum mengatur nominal tagihan.', 'warn');
    redirect('yys_tahun.php');
}
$taId = (int) ($_GET['ta'] ?? $_POST['ta'] ?? 0);
if ($taId <= 0 || !yys_tahun_by_id($taId)) {
    $taId = yys_tahun_id_aktif();
}
if ($taId <= 0) {
    $taId = (int) $tahunSemua[0]['id'];
}

$kelasSemua = yys_kelas_list();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'simpan') {
    csrf_guard();
    $taPost = (int) ($_POST['ta'] ?? 0);
    if (!yys_tahun_by_id($taPost)) {
        flash('Tahun ajaran yang dipilih tidak sah.', 'err');
        redirect('yys_tagihan_nominal.php?id=' . $tagihanId);
    }
    $nominal = $_POST['nominal'] ?? [];
    $sasaranPost = $_POST['sasaran'] ?? [];
    $jumlahDiisi = 0;
    $jumlahKhusus = 0;
    foreach (yys_kelas_list() as $k) {
        $kid = (int) $k['id'];
        $v = is_array($nominal) ? (int) uang($nominal[$kid] ?? 0) : 0;
        if ($v < 0) {
            $v = 0;
        }
        $sas = yys_sasaran_baku(is_array($sasaranPost) ? (string) ($sasaranPost[$kid] ?? 'semua') : 'semua');
        yys_nominal_simpan($tagihanId, $kid, $taPost, $v, $sas);
        if ($v > 0) {
            $jumlahDiisi++;
            if ($sas !== 'semua') {
                $jumlahKhusus++;
            }
        }
    }
    flash('Nominal & sasaran tagihan ' . (string) $tagihan['nama'] . ' untuk T.A. ' . yys_tahun_nama($taPost)
        . ' berhasil disimpan (' . $jumlahDiisi . ' kelas berisi nominal'
        . ($jumlahKhusus > 0 ? ', ' . $jumlahKhusus . ' kelas bersasaran khusus (putra/putri)' : '') . ').', 'ok');
    redirect('yys_tagihan_nominal.php?id=' . $tagihanId . '&ta=' . $taPost);
}

// ---------------- data tampilan ----------------
$nominalKelas = [];
$sasaranKelas = [];
$totalPerKelas = [];       // seluruh siswa aktif kelas (untuk informasi)
$sasaranPerKelas = [];     // jumlah siswa aktif SESUAI sasaran tagihan ini (dipakai potensi)
foreach ($kelasSemua as $k) {
    $kid = (int) $k['id'];
    $nominalKelas[$kid] = yys_nominal($tagihanId, $kid, $taId);
    $sasaranKelas[$kid] = yys_sasaran($tagihanId, $kid, $taId);
    $totalPerKelas[$kid] = (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\'', [$kid]);
    $sasaranPerKelas[$kid] = yys_siswa_sasaran_jumlah($kid, $sasaranKelas[$kid]);
}
$potensi = 0;
foreach ($kelasSemua as $k) {
    $kid = (int) $k['id'];
    $potensi += $nominalKelas[$kid] * $sasaranPerKelas[$kid];
}

// Peringatan: siswa tanpa jenis kelamin TIDAK dihitung pada tagihan khusus putra/putri.
$tanpaJk = yys_siswa_tanpa_jk();
$tanpaJkJumlah = 0;
foreach ($tanpaJk as $t) {
    $tanpaJkJumlah += (int) $t['jumlah'];
}
$adaKhusus = 0;
foreach ($sasaranKelas as $ss) {
    if ($ss !== 'semua') {
        $adaKhusus++;
    }
}

// Rekap matriks seluruh tagihan aktif × kelas untuk tahun ajaran terpilih.
$tagihanAktif = yys_tagihan_list(true);
$matriks = [];
foreach ($tagihanAktif as $t) {
    foreach ($kelasSemua as $k) {
        $matriks[(int) $t['id']][(int) $k['id']] = yys_nominal((int) $t['id'], (int) $k['id'], $taId);
    }
}
$totalMatriks = [];
foreach ($kelasSemua as $k) {
    $s = 0;
    foreach ($tagihanAktif as $t) {
        $s += (int) ($matriks[(int) $t['id']][(int) $k['id']] ?? 0);
    }
    $totalMatriks[(int) $k['id']] = $s;
}

page_top('Seting Nominal Tagihan', 'Nominal per kelas untuk ' . (string) $tagihan['nama']);
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Nominal: <?= e((string) $tagihan['nama']) ?></h2>
      <p>Isi nominal (Rupiah) untuk setiap kelas. Kosongkan (0) bila kelas itu tidak dikenakan tagihan ini.
        Setingan berlaku untuk tahun ajaran yang dipilih.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_tagihan.php"><?= ikon('tag', 15) ?> Daftar Tagihan</a>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=jenis&tahun=<?= $taId ?>"><?= ikon('report', 15) ?> Laporan</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="yys_tagihan_nominal.php">
    <input type="hidden" name="id" value="<?= $tagihanId ?>">
    <div>
      <label class="f" for="ta">Tahun Ajaran</label>
      <select id="ta" name="ta" data-auto>
        <?php foreach ($tahunSemua as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= $taId === (int) $t['id'] ? 'selected' : '' ?>>
            <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
    </div>
  </form>

  <?php if (!$kelasSemua): ?>
    <div class="empty">
      <?= ikon('box', 40) ?>
      <h3>Belum ada kelas</h3>
      <p>Tambahkan kelas terlebih dahulu (mis. Kelas X, XI, XII) supaya nominal tagihan dapat diatur.</p>
      <a class="btn btn-primary" href="yys_kelas.php"><?= ikon('plus', 15) ?> Tambah Kelas</a>
    </div>
  <?php else: ?>
    <form method="post" action="yys_tagihan_nominal.php" id="formNominalSimpan">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= $tagihanId ?>">
      <input type="hidden" name="ta" value="<?= $taId ?>">

      <div class="table-wrap">
        <table class="tbl" id="tblNominal">
          <thead>
            <tr>
              <th style="width:52px">No</th>
              <th>Kelas</th>
              <th class="num">Siswa Aktif</th>
              <th style="width:190px">Sasaran (Target)</th>
              <th class="num">Siswa Sesuai Sasaran</th>
              <th style="width:210px">Nominal per Siswa (Rp)</th>
              <th class="num">Potensi Tagihan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($kelasSemua as $i => $k): ?>
              <?php $kid = (int) $k['id']; ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <b><?= e((string) $k['nama']) ?></b>
                  <?php if ((int) $k['aktif'] !== 1): ?><span class="pill pill-gray">nonaktif</span><?php endif; ?>
                </td>
                <td class="num"><?= (int) $totalPerKelas[$kid] ?>
                  <span class="tbl-sub"><?= (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\' AND upper(jenis_kelamin) = \'L\'', [$kid]) ?> putra ·
                    <?= (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\' AND upper(jenis_kelamin) = \'P\'', [$kid]) ?> putri</span></td>
                <td>
                  <select name="sasaran[<?= $kid ?>]" class="pilih-sasaran" data-kid="<?= $kid ?>"
                    data-potensi="#potensi<?= $kid ?>" data-putra="<?= (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\' AND upper(jenis_kelamin) = \'L\'', [$kid]) ?>"
                    data-putri="<?= (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\' AND upper(jenis_kelamin) = \'P\'', [$kid]) ?>"
                    data-semua="<?= (int) $totalPerKelas[$kid] ?>">
                    <?php foreach (YYS_SASARAN as $sk => $slbl): ?>
                      <option value="<?= e($sk) ?>" <?= $sasaranKelas[$kid] === $sk ? 'selected' : '' ?>><?= e($slbl) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ($sasaranKelas[$kid] !== 'semua'): ?>
                    <span class="tbl-sub">hanya mengikuti <b><?= e(yys_sasaran_label($sasaranKelas[$kid])) ?></b></span>
                  <?php endif; ?>
                </td>
                <td class="num" id="sesuai<?= $kid ?>"><?= (int) $sasaranPerKelas[$kid] ?>
                  <?php if ($sasaranPerKelas[$kid] !== $totalPerKelas[$kid]): ?>
                    <span class="tbl-sub">dari <?= (int) $totalPerKelas[$kid] ?></span>
                  <?php endif; ?></td>
                <td>
                  <input type="number" class="input-uang" name="nominal[<?= $kid ?>]" min="0" step="500"
                    value="<?= (int) $nominalKelas[$kid] > 0 ? (int) $nominalKelas[$kid] : '' ?>"
                    placeholder="0" data-siswa="<?= (int) $sasaranPerKelas[$kid] ?>" data-potensi="#potensi<?= $kid ?>">
                </td>
                <td class="num money"><span id="potensi<?= $kid ?>"><?= e(rp($nominalKelas[$kid] * $sasaranPerKelas[$kid])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="6">JUMLAH POTENSI TAGIHAN</td>
              <td class="num"><?= e(rp($potensi)) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="form-actions mt16">
        <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Nominal</button>
        <a class="btn btn-ghost" href="yys_tagihan.php">Batal</a>
        <span class="pill pill-gold">Total potensi: <?= e(rp($potensi)) ?></span>
      </div>
      <p class="hint">Potensi dihitung dari <b>jumlah siswa AKTIF kelas itu yang memenuhi sasaran</b>
        × nominal yang Anda isi (belum memperhitungkan siswa yang sudah membayar). Sasaran dipakai untuk
        tagihan seperti <b>Trening Putra</b> (Khusus Putra) dan <b>Trening Putri</b> (Khusus Putri).</p>
    </form>
  <?php endif; ?>
</div>

<?php if ($tanpaJkJumlah > 0): ?>
  <div class="card card-tight">
    <div class="alert alert-warn mb0">
      <?= ikon('alert', 16) ?>
      <span><b><?= $tanpaJkJumlah ?> siswa aktif belum diisi jenis kelaminnya</b> —
        <?php $bag = []; foreach ($tanpaJk as $t) { $bag[] = $t['kelas'] . ' (' . (int) $t['jumlah'] . ')'; } ?>
        <?= e(implode(', ', $bag)) ?>.
        Siswa tersebut <b>tidak dihitung</b> pada tagihan bersasaran <b>Khusus Putra</b> atau
        <b>Khusus Putri</b>, sehingga potensi &amp; laporannya lebih kecil dari jumlah siswa yang tampil.
        Lengkapi jenis kelaminnya di <a href="yys_siswa.php">Data Siswa</a> (atau ubah sasaran tagihan
        menjadi "Semua siswa").</span>
    </div>
  </div>
<?php endif; ?>

<?php if ($adaKhusus > 0): ?>
  <div class="card card-tight">
    <div class="alert alert-ok mb0">
      <?= ikon('check', 16) ?>
      <span>Tagihan <b><?= e((string) $tagihan['nama']) ?></b> memakai sasaran khusus pada
        <b><?= $adaKhusus ?> kelas</b>, jadi potensi &amp; laporan tagihan ini mengikuti jumlah siswa
        yang sesuai sasaran tersebut.</span>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Rekap Nominal Seluruh Tagihan</h2>
      <p>T.A. <?= e(yys_tahun_nama($taId)) ?> — satu tampilan untuk memeriksa nominal tiap kelas.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=jenis&tahun=<?= $taId ?>"><?= ikon('report', 15) ?> Ketercapaian</a>
  </div>
  <?php if (!$tagihanAktif || !$kelasSemua): ?>
    <p class="hint mb0">Belum ada tagihan aktif atau kelas yang dapat direkap.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl tbl-rapat">
        <thead>
          <tr>
            <th>Kelas</th>
            <?php foreach ($tagihanAktif as $t): ?>
              <th class="num"><?= e((string) $t['nama']) ?></th>
            <?php endforeach; ?>
            <th class="num">Jumlah per Kelas</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kelasSemua as $k): ?>
            <?php $kid = (int) $k['id']; ?>
            <tr>
              <td><b><?= e((string) $k['nama']) ?></b></td>
              <?php foreach ($tagihanAktif as $t): ?>
                <?php $n = (int) ($matriks[(int) $t['id']][$kid] ?? 0);
                      $sas = yys_sasaran((int) $t['id'], $kid, $taId); ?>
                <td class="num money"><?= $n > 0 ? e(r0($n)) : '-' ?>
                  <?php if ($n > 0 && $sas !== 'semua'): ?>
                    <span class="tbl-sub"><?= $sas === 'L' ? 'putra' : 'putri' ?></span>
                  <?php endif; ?></td>
              <?php endforeach; ?>
              <td class="num money"><b><?= e(r0($totalMatriks[$kid] ?? 0)) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td>JUMLAH</td>
            <?php foreach ($tagihanAktif as $t): ?>
              <?php
                $s = 0;
                foreach ($kelasSemua as $k) {
                    $s += (int) ($matriks[(int) $t['id']][(int) $k['id']] ?? 0);
                }
              ?>
              <td class="num"><?= e(r0($s)) ?></td>
            <?php endforeach; ?>
            <td class="num"><?= e(r0(array_sum($totalMatriks))) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
