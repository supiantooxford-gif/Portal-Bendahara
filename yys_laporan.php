<?php
/**
 * Bendahara Yayasan — LAPORAN.
 * Empat laporan: tagihan per jenis pembayaran, tagihan per siswa, ketercapaian pembayaran,
 * dan laporan saldo. Tersedia lembar cetak (yys_cetak_laporan.php) dan ekspor CSV.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/yys_laporan.php';

require_fitur('yayasan');

$lapor = (string) ($_GET['lapor'] ?? 'jenis');
if (!yys_laporan_sah($lapor)) {
    $lapor = 'jenis';
}
$f = yys_laporan_filter($lapor);
$data = yys_laporan_data($lapor, $f);

// ---------------- ekspor CSV ----------------
if (isset($_GET['unduh']) && $_GET['unduh'] === 'csv') {
    $baris = [];
    $baris[] = [$data['judul'], $data['periode']];
    $baris[] = [];
    $baris[] = $data['header'];
    foreach ($data['rows'] as $r) {
        $baris[] = $r;
    }
    if ($data['total'] !== null) {
        $baris[] = $data['total'];
    }
    csv_kirim(nama_berkas_aman('laporan-' . $lapor . '-yayasan'), [$data['judul'] . ' - ' . nama_lembaga()], $baris);
}

$qs = 'lapor=' . rawurlencode($lapor);
foreach (['tahun', 'kelas', 'tagihan', 'status', 'cari', 'dari', 'sampai'] as $k) {
    if ((string) ($f[$k] ?? '') !== '' && (string) ($f[$k] ?? '') !== '0') {
        $qs .= '&' . $k . '=' . rawurlencode((string) $f[$k]);
    }
}

page_top('Laporan', $data['judul'] . ' - ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Laporan Bendahara Yayasan</h2>
      <p>Pilih jenis laporan, atur saringan, lalu cetak atau ekspor datanya.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_cetak_laporan.php?<?= e($qs) ?>" target="_blank" rel="noopener"><?= ikon('print', 15) ?> Cetak</a>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?<?= e($qs) ?>&unduh=csv"><?= ikon('download', 15) ?> Ekspor CSV</a>
    </div>
  </div>

  <div class="chip-list mb16">
    <?php foreach (YYS_LAPORAN as $k => $lbl): ?>
      <a class="chip <?= $lapor === $k ? 'on' : '' ?>" href="yys_laporan.php?lapor=<?= e($k) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>

  <form class="filterbar mb16" method="get" action="yys_laporan.php">
    <input type="hidden" name="lapor" value="<?= e($lapor) ?>">
    <?php if ($lapor !== 'saldo'): ?>
      <div>
        <label class="f" for="fTahun">Tahun Ajaran</label>
        <select id="fTahun" name="tahun" data-auto>
          <?php foreach (yys_tahun_list() as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= (int) $f['tahun'] === (int) $t['id'] ? 'selected' : '' ?>>
              <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="f" for="fKelas">Kelas</label>
        <select id="fKelas" name="kelas" data-auto>
          <option value="">Semua kelas</option>
          <?php foreach (yys_kelas_list() as $k): ?>
            <option value="<?= (int) $k['id'] ?>" <?= (int) $f['kelas'] === (int) $k['id'] ? 'selected' : '' ?>><?= e((string) $k['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <?php if ($lapor === 'siswa'): ?>
      <div>
        <label class="f" for="fStatus">Status Pembayaran</label>
        <select id="fStatus" name="status" data-auto>
          <option value="">Semua status</option>
          <?php foreach (YYS_STATUS as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="f" for="fCari">Cari Siswa</label>
        <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="nama / NIS / NISN">
      </div>
    <?php endif; ?>
    <?php if ($lapor === 'belum'): ?>
      <div>
        <label class="f" for="fTagihan">Jenis Pembayaran</label>
        <select id="fTagihan" name="tagihan" data-auto>
          <option value="">Semua jenis pembayaran</option>
          <?php foreach (yys_tagihan_list(true) as $t): ?>
            <option value="<?= (int) $t['id'] ?>" <?= (int) ($f['tagihan'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="f" for="fStatus">Keadaan Pembayaran</label>
        <select id="fStatus" name="status" data-auto>
          <?php foreach (YYS_LAPORAN_BELUM_STATUS as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="f" for="fCari">Cari Siswa</label>
        <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="nama / NIS / NISN">
      </div>
    <?php endif; ?>
    <?php if ($lapor === 'saldo'): ?>
      <div>
        <label class="f" for="fDari">Dari Tanggal</label>
        <input type="date" id="fDari" name="dari" value="<?= e($f['dari']) ?>">
      </div>
      <div>
        <label class="f" for="fSampai">Sampai Tanggal</label>
        <input type="date" id="fSampai" name="sampai" value="<?= e($f['sampai']) ?>">
      </div>
    <?php endif; ?>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($qs !== 'lapor=' . $lapor): ?>
        <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=<?= e($lapor) ?>">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="stat-uang mb16">
    <?php foreach ($data['ringkas'] as $r): ?>
      <div class="kotak sisa">
        <div class="lbl"><?= e((string) $r['label']) ?></div>
        <div class="nilai"><?= e((string) $r['nilai']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <p class="hint"><b><?= e($data['judul']) ?></b> — <?= e($data['periode']) ?></p>

  <?php if (!empty($data['tabel2'])): ?>
    <p class="hint mt16 mb8"><b><?= e((string) $data['tabel2']['judul']) ?></b></p>
    <div class="table-wrap mb16">
      <table class="tbl" id="tblRekapTunggakan">
        <thead>
          <tr>
            <?php foreach ($data['tabel2']['header'] as $i => $h): ?>
              <th class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['tabel2']['rows'] as $r): ?>
            <tr>
              <?php foreach ($r as $i => $sel): ?>
                <td class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if ($data['tabel2']['total'] !== null): ?>
          <tfoot>
            <tr>
              <?php foreach ($data['tabel2']['total'] as $i => $sel): ?>
                <td class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
    <p class="hint mt8 mb16"><b>Rincian siswa yang belum lunas:</b></p>
  <?php endif; ?>

  <?php if (!empty($data['tabel3'])): ?>
    <p class="hint mt16 mb8"><b><?= e((string) $data['tabel3']['judul']) ?></b></p>
    <div class="table-wrap mb16">
      <table class="tbl" id="tblSaldoKelompok">
        <thead>
          <tr>
            <?php foreach ($data['tabel3']['header'] as $i => $h): ?>
              <th class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['tabel3']['rows'] as $r): ?>
            <tr>
              <?php foreach ($r as $i => $sel): ?>
                <td class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if ($data['tabel3']['total'] !== null): ?>
          <tfoot>
            <tr>
              <?php foreach ($data['tabel3']['total'] as $i => $sel): ?>
                <td class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  <?php endif; ?>

  <?php if (!$data['rows']): ?>
    <div class="empty">
      <?= ikon('report', 40) ?>
      <h3>Tidak ada data pada laporan ini</h3>
      <p>Ubah saringan di atas, atau catat pembayaran/tagihan terlebih dahulu.</p>
      <a class="btn btn-primary" href="yys_bayar_form.php"><?= ikon('plus', 15) ?> Catat Pembayaran</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <?php foreach ($data['header'] as $i => $h): ?>
              <th class="<?= in_array($i, $data['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($data['rows'] as $r): ?>
            <tr>
              <?php foreach ($r as $i => $sel): ?>
                <td class="<?= in_array($i, $data['num'], true) ? 'num money' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if ($data['total'] !== null): ?>
          <tfoot>
            <tr>
              <?php foreach ($data['total'] as $i => $sel): ?>
                <td class="<?= in_array($i, $data['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
              <?php endforeach; ?>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($data['catatan']): ?>
    <div class="divider"></div>
    <?php foreach ($data['catatan'] as $c): ?>
      <p class="hint mb0"><?= ikon('alert', 13) ?> <?= e($c) ?></p>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php
page_bottom();
