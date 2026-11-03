<?php
/**
 * Lembar cetak Laporan (Pemasukan / Pengeluaran / Hutang / Piutang) — A4 potrait.
 * Parameter: ?lapor=pemasukan|pengeluaran|hutang|piutang & status= & dari= & sampai= & cari= & auto=1
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('madrasah');

$jenisLaporan = (string) ($_GET['lapor'] ?? 'pemasukan');
if (!in_array($jenisLaporan, ['pemasukan', 'pengeluaran', 'hutang', 'piutang'], true)) {
    $jenisLaporan = 'pemasukan';
}
$isHutang = in_array($jenisLaporan, ['hutang', 'piutang'], true);

$f = $isHutang ? hutang_filter() : transaksi_filter();
$f['jenis'] = $jenisLaporan;
$f['status'] = $isHutang && isset(STATUS_HUTANG[(string) ($_GET['status'] ?? '')]) ? (string) $_GET['status'] : '';

$judulLaporan = [
    'pemasukan'   => 'Laporan Pemasukan',
    'pengeluaran' => 'Laporan Pengeluaran',
    'hutang'      => 'Laporan Hutang',
    'piutang'     => 'Laporan Piutang',
][$jenisLaporan];

if ($isHutang) {
    [$w, $p] = hutang_where($f);
    $data = all('SELECT h.* FROM mdr_hutang h WHERE ' . $w . ' ORDER BY h.tanggal ASC, h.id ASC', $p);
} else {
    // Laporan pemasukan/pengeluaran = ARUS KAS (transaksi + pelunasan hutang/piutang).
    $data = kas_arus_list($f, 'ASC');
}

$total = 0;
$belum = 0;
foreach ($data as $d) {
    $total += (int) $d['jumlah'];
    if ($isHutang && (string) $d['status'] === 'belum') {
        $belum += (int) $d['jumlah'];
    }
}

$qs = 'lapor=' . rawurlencode($jenisLaporan);
foreach (['status', 'kategori', 'dari', 'sampai', 'cari'] as $k) {
    if ((string) ($f[$k] ?? '') !== '') {
        $qs .= '&' . $k . '=' . rawurlencode((string) $f[$k]);
    }
}

cetak_top($judulLaporan, 'mdr_laporan.php?' . $qs, (string) ($_GET['auto'] ?? '') === '1');

kop_cetak($judulLaporan, [periode_label($f)]);
sheet_meta([
    'Periode'     => periode_label($f),
    'Jenis'       => $judulLaporan,
    'Status'      => $isHutang ? ($f['status'] !== '' ? status_hutang_label($f['status']) : 'Semua status') : '-',
    'Kategori Dana' => $isHutang ? '-' : (mdr_kategori_sah($f['kategori'] ?? '') ? mdr_kategori_label($f['kategori']) : 'Semua kategori (BOS & Madrasah)'),
    'Kata Kunci'  => (string) $f['cari'] !== '' ? (string) $f['cari'] : '-',
    'Jumlah Baris'=> count($data) . ' baris',
    'Dicetak'     => waktu_id(date('Y-m-d H:i:s')),
]);
?>
<div class="info-chip">
  <div><b><?= e(rp($total)) ?></b><span>Total <?= e(str_replace('Laporan ', '', $judulLaporan)) ?></span></div>
  <div><b><?= count($data) ?></b><span>Jumlah Baris</span></div>
  <?php if ($isHutang): ?>
    <div><b><?= e(rp($belum)) ?></b><span>Belum Lunas</span></div>
  <?php else: ?>
    <div><b><?= e(rp(count($data) > 0 ? $total / count($data) : 0)) ?></b><span>Rata-rata per Baris</span></div>
  <?php endif; ?>
</div>

<div class="sheet-scroll">
<table class="sheet">
  <thead>
    <tr>
      <th class="ctr" style="width:34px">No</th>
      <th style="width:80px">Tanggal</th>
      <?php if ($isHutang): ?><th style="width:130px">Nama Pihak</th><?php endif; ?>
      <?php if (!$isHutang): ?>
        <th style="width:72px">Kategori</th>
        <th style="width:70px">Sumber</th>
      <?php endif; ?>
      <th>Keterangan</th>
      <th class="num" style="width:96px">Jumlah (Rp)</th>
      <?php if ($isHutang): ?><th style="width:86px">Status</th><?php endif; ?>
    </tr>
  </thead>
  <tbody>
    <?php if (!$data): ?>
      <tr><td colspan="<?= $isHutang ? 6 : 7 ?>" class="ctr">Tidak ada data pada periode ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($data as $i => $d): ?>
      <tr>
        <td class="ctr"><?= $i + 1 ?></td>
        <td><?= e(tanggal_id((string) $d['tanggal'])) ?></td>
        <?php if ($isHutang): ?><td><?= e((string) $d['pihak']) ?></td><?php endif; ?>
        <?php if (!$isHutang): ?>
          <td><?= (string) $d['sumber'] === 'transaksi' ? e(mdr_kategori_label((string) ($d['kategori'] ?? ''))) : '-' ?></td>
          <td><?= e(kas_sumber_label((string) $d['sumber'])) ?></td>
        <?php endif; ?>
        <td><?= $isHutang
              ? (e((string) ($d['keterangan'] ?? '')) !== '' ? e((string) $d['keterangan']) : '-')
              : e(kas_baris_keterangan($d)) ?></td>
        <td class="num"><?= e(r0($d['jumlah'])) ?></td>
        <?php if ($isHutang): ?><td><?= e(status_hutang_label((string) $d['status'])) ?></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="<?= $isHutang ? 4 : 5 ?>">JUMLAH</td>
      <td class="num"><?= e(r0($total)) ?></td>
      <?php if ($isHutang): ?><td></td><?php endif; ?>
    </tr>
  </tfoot>
</table>
</div>

<p class="mt16 sm">Terbilang: <b><?= e(terbilang($total)) ?></b>.</p>
<?php if (!$isHutang): ?>
  <p class="sm">Catatan: kolom <b>Sumber</b> menandai asal catatan. <b>Transaksi</b> = catatan pada menu
    Transaksi; <b>Piutang</b> = pelunasan piutang (uang masuk); <b>Hutang</b> = pelunasan hutang
    (uang keluar). Saldo kas saat ini <?= e(rp(saldo_kas())) ?>.</p>
<?php endif; ?>
<?php
ttd_keuangan();
cetak_bottom();
