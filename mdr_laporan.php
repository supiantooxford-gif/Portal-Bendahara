<?php
/**
 * Laporan: Pemasukan, Pengeluaran, Hutang, Piutang.
 * Dilengkapi saringan periode, lembar cetak (mdr_cetak_laporan.php), dan ekspor (Excel & CSV).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$jenisLaporan = (string) ($_GET['lapor'] ?? 'pemasukan');
if (!in_array($jenisLaporan, ['pemasukan', 'pengeluaran', 'hutang', 'piutang'], true)) {
    $jenisLaporan = 'pemasukan';
}
$isHutang = in_array($jenisLaporan, ['hutang', 'piutang'], true);

// ---------------- saringan ----------------
$f = $isHutang ? hutang_filter() : transaksi_filter();
$f['jenis'] = $isHutang ? $jenisLaporan : $jenisLaporan;   // jenis laporan menentukan datanya
if ($isHutang) {
    // Saringan status hanya berlaku untuk laporan hutang/piutang.
    $f['jenis'] = $jenisLaporan;
    $f['status'] = isset(STATUS_HUTANG[(string) ($_GET['status'] ?? '')]) ? (string) $_GET['status'] : '';
} else {
    $f['jenis'] = $jenisLaporan;
}

// ---------------- data ----------------
$header = [];
$rows = [];
$total = 0;
$kolomJumlah = 4;

if (!$isHutang) {
    // Laporan pemasukan/pengeluaran memakai ARUS KAS: transaksi + pelunasan hutang/piutang
    // (kolom "Sumber" membuat asal tiap baris terlihat jelas).
    $barisArus = kas_arus_list($f, 'ASC');
    $header = ['No', 'Tanggal', 'Kategori', 'Sumber', 'Keterangan', 'Jumlah (Rp)'];
    $kolomJumlah = 5;
    foreach ($barisArus as $i => $a) {
        $rows[] = [
            $i + 1,
            tanggal_id((string) $a['tanggal']),
            (string) $a['sumber'] === 'transaksi' ? mdr_kategori_label((string) ($a['kategori'] ?? '')) : '-',
            kas_sumber_label((string) $a['sumber']),
            kas_baris_keterangan($a),
            (int) $a['jumlah'],
        ];
        $total += (int) $a['jumlah'];
    }
    $ringkas = [
        'utama'  => $total,
        'baris'  => count($barisArus),
        'rerata' => count($barisArus) > 0 ? (int) round($total / count($barisArus)) : 0,
        'transaksi' => count(array_filter($barisArus, static fn($a) => !kas_baris_pelunasan($a))),
    ];
} else {
    $f['status'] = $f['status'] ?? '';
    [$w, $p] = hutang_where($f);
    $data = all('SELECT h.* FROM mdr_hutang h WHERE ' . $w . ' ORDER BY h.tanggal ASC, h.id ASC', $p);
    $header = ['No', 'Tanggal', 'Nama Pihak', 'Keterangan', 'Jumlah (Rp)', 'Status'];
    $kolomJumlah = 4;
    $belum = 0;
    foreach ($data as $i => $h) {
        $rows[] = [
            $i + 1,
            tanggal_id((string) $h['tanggal']),
            (string) $h['pihak'],
            (string) ($h['keterangan'] ?? ''),
            (int) $h['jumlah'],
            status_hutang_label((string) $h['status']),
        ];
        $total += (int) $h['jumlah'];
        if ((string) $h['status'] === 'belum') {
            $belum += (int) $h['jumlah'];
        }
    }
    $ringkas = [
        'utama'  => $total,
        'baris'  => count($data),
        'belum'  => $belum,
    ];
}

$judulLaporan = [
    'pemasukan'   => 'Laporan Pemasukan',
    'pengeluaran' => 'Laporan Pengeluaran',
    'hutang'      => 'Laporan Hutang',
    'piutang'     => 'Laporan Piutang',
][$jenisLaporan];

$qs = 'lapor=' . rawurlencode($jenisLaporan);
foreach (['status', 'kategori', 'dari', 'sampai', 'cari'] as $k) {
    if ((string) ($f[$k] ?? '') !== '') {
        $qs .= '&' . $k . '=' . rawurlencode((string) $f[$k]);
    }
}
$tautan = 'mdr_laporan.php?' . $qs;

$namaBerkas = nama_berkas_aman('laporan-' . $jenisLaporan);
$ekspor = ['nama' => $namaBerkas, 'judul' => $judulLaporan, 'periode' => periode_label($f), 'header' => $header, 'rows' => $rows];

page_top('Laporan', $judulLaporan . ' - ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Laporan Keuangan</h2>
      <p>Pilih jenis laporan, atur periode, lalu cetak atau ekspor datanya.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="mdr_cetak_laporan.php?<?= e($qs) ?>" target="_blank" rel="noopener"><?= ikon('print', 15) ?> Cetak</a>
      <button class="btn btn-ghost btn-sm" type="button" id="btnExcel"><?= ikon('download', 15) ?> Ekspor Excel</button>
      <a class="btn btn-ghost btn-sm" href="mdr_laporan_export.php?<?= e($qs) ?>&unduh=csv"><?= ikon('download', 15) ?> Ekspor CSV</a>
    </div>
  </div>

  <div class="chip-list mb16">
    <?php foreach (['pemasukan' => 'Pemasukan', 'pengeluaran' => 'Pengeluaran', 'hutang' => 'Hutang', 'piutang' => 'Piutang'] as $k => $lbl): ?>
      <a class="chip <?= $jenisLaporan === $k ? 'on' : '' ?>" href="mdr_laporan.php?lapor=<?= e($k) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>

  <form class="filterbar mb16" method="get" action="mdr_laporan.php">
    <input type="hidden" name="lapor" value="<?= e($jenisLaporan) ?>">
    <?php if (!$isHutang): ?>
      <div>
        <label class="f" for="fKategori">Kategori Dana</label>
        <select id="fKategori" name="kategori" data-auto>
          <option value="">Semua kategori</option>
          <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= (string) ($f['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div>
      <label class="f" for="fDari">Dari Tanggal</label>
      <input type="date" id="fDari" name="dari" value="<?= e((string) $f['dari']) ?>">
    </div>
    <div>
      <label class="f" for="fSampai">Sampai Tanggal</label>
      <input type="date" id="fSampai" name="sampai" value="<?= e((string) $f['sampai']) ?>">
    </div>
    <?php if ($isHutang): ?>
      <div>
        <label class="f" for="fStatus">Status</label>
        <select id="fStatus" name="status" data-auto>
          <option value="">Semua status</option>
          <?php foreach (STATUS_HUTANG as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= (string) $f['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div>
      <label class="f" for="fCari">Cari</label>
      <input type="search" id="fCari" name="cari" value="<?= e((string) $f['cari']) ?>"
        placeholder="<?= $isHutang ? 'nama pihak / keterangan' : 'keterangan transaksi' ?>">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ((string) $f['dari'] !== '' || (string) $f['sampai'] !== '' || (string) $f['cari'] !== '' || (string) ($f['status'] ?? '') !== '' || (string) ($f['kategori'] ?? '') !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="mdr_laporan.php?lapor=<?= e($jenisLaporan) ?>">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="stat-uang mb16">
    <div class="kotak <?= $jenisLaporan === 'pengeluaran' || $jenisLaporan === 'hutang' ? 'keluar' : 'masuk' ?>">
      <div class="lbl">Total <?= e($judulLaporan) ?></div>
      <div class="nilai"><?= e(rp($ringkas['utama'])) ?></div>
      <div class="sub"><?= e(terbilang($ringkas['utama'])) ?></div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Jumlah Baris</div>
      <div class="nilai"><?= (int) $ringkas['baris'] ?> baris</div>
      <div class="sub"><?= e(periode_label($f)) ?></div>
    </div>
    <?php if ($isHutang): ?>
      <div class="kotak keluar">
        <div class="lbl">Belum Lunas</div>
        <div class="nilai"><?= e(rp($ringkas['belum'])) ?></div>
        <div class="sub">Sisa yang belum selesai</div>
      </div>
    <?php else: ?>
      <div class="kotak sisa">
        <div class="lbl">Rata-rata per Baris</div>
        <div class="nilai"><?= e(rp($ringkas['rerata'])) ?></div>
        <div class="sub"><?= (int) $ringkas['transaksi'] ?> dari transaksi, sisanya pelunasan</div>
      </div>
    <?php endif; ?>
    <div class="kotak sisa">
      <div class="lbl">Saldo Kas Saat Ini</div>
      <div class="nilai"><?= e(rp(saldo_kas())) ?></div>
      <div class="sub">Seluruh arus kas (termasuk pelunasan)</div>
    </div>
  </div>

  <?php if (!$isHutang): ?>
    <?php $katLap = transaksi_ringkas_kategori($f); ?>
    <div class="stat-uang mb16">
      <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
        <div class="kotak sisa">
          <div class="lbl"><?= e($lbl) ?> yang tampil</div>
          <div class="nilai"><?= e(rp($katLap[$k][$jenisLaporan === 'pengeluaran' ? 'pengeluaran' : 'pemasukan'])) ?></div>
          <div class="sub"><?= (int) $katLap[$k]['baris'] ?> transaksi kategori ini</div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="hint mb16">Laporan ini mengikuti <b>arus kas</b>: selain transaksi, ikut dihitung
      <b>pelunasan piutang</b> (uang masuk) dan <b>pelunasan hutang</b> (uang keluar) yang sudah
      ditandai Lunas pada menu Hutang Piutang. Kolom <b>Sumber</b> menandai asal setiap baris.</p>
  <?php endif; ?>

  <?php if (!$rows): ?>
    <div class="empty">
      <?= ikon('report', 40) ?>
      <h3>Tidak ada data pada laporan ini</h3>
      <p>Ubah periode atau saringan, atau catat transaksi lebih dahulu.</p>
      <?php if (!$isHutang): ?>
        <a class="btn btn-primary" href="mdr_transaksi_form.php?jenis=<?= e($jenisLaporan) ?>"><?= ikon('plus', 15) ?> Catat <?= e(ucfirst($jenisLaporan)) ?></a>
      <?php else: ?>
        <a class="btn btn-primary" href="mdr_hutang_form.php?jenis=<?= e($jenisLaporan) ?>"><?= ikon('plus', 15) ?> Catat <?= e(ucfirst($jenisLaporan)) ?></a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <?php foreach ($header as $i => $h): ?>
              <th class="<?= $i === $kolomJumlah ? 'num' : ($i === 0 ? '' : '') ?>"><?= e($h) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <?php foreach ($r as $i => $sel): ?>
                <?php if ($i === $kolomJumlah): ?>
                  <td class="num money"><?= e(r0($sel)) ?></td>
                <?php elseif (!$isHutang && $i === 2): ?>
                  <td><?php if ((string) $sel === '-'): ?><span class="xs mut">—</span><?php else: ?>
                    <span class="pill <?= e(mdr_kategori_pil((string) $sel === MDR_KATEGORI['bos'] ? 'bos' : 'madrasah')) ?>"><?= e((string) $sel) ?></span>
                  <?php endif; ?></td>
                <?php elseif (!$isHutang && $i === 3): ?>
                  <?php $sumber = (string) $sel === 'Hutang' ? 'hutang' : ((string) $sel === 'Piutang' ? 'piutang' : 'transaksi'); ?>
                  <td><span class="pill <?= e(kas_sumber_pil($sumber)) ?>"><?= e((string) $sel) ?></span></td>
                <?php else: ?>
                  <td><?= e((string) $sel) ?></td>
                <?php endif; ?>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="<?= max(1, count($header) - 1 - ($isHutang ? 1 : 0)) ?>">JUMLAH</td>
            <td class="num"><?= e(r0($total)) ?></td>
            <?php if ($isHutang): ?><td></td><?php endif; ?>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>

<script id="dataEkspor" type="application/json"><?= json_encode($ekspor, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="assets/vendor/xlsx.full.min.js?v=<?= e(APP_VERSION) ?>"></script>
<?php
page_bottom();
