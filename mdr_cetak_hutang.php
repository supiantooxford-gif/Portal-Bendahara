<?php
/**
 * Lembar cetak Hutang & Piutang (A4 potrait) — mengikuti saringan yang sedang aktif.
 * Parameter: ?jenis=hutang|piutang & status=belum|lunas & dari= & sampai= & cari= & auto=1
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('madrasah');

$f = hutang_filter();
$baris = hutang_list($f, 1000);
$ringkas = hutang_ringkas($f);

if (!$baris) {
    flash('Tidak ada catatan hutang/piutang yang cocok dengan saringan itu, jadi lembar cetak tidak dibuat.', 'warn');
    redirect('mdr_hutang.php' . qs_saring_hutang($f));
}

$judul = 'Laporan Hutang & Piutang';
if ($f['jenis'] !== '') {
    $judul = 'Laporan ' . jenis_hutang_label($f['jenis']);
}

cetak_top($judul, 'mdr_hutang.php' . qs_saring_hutang($f), (string) ($_GET['auto'] ?? '') === '1');

kop_cetak($judul);
sheet_meta([
    'Periode'       => periode_label($f),
    'Jenis'         => $f['jenis'] !== '' ? jenis_hutang_label($f['jenis']) : 'Hutang & Piutang',
    'Status'        => $f['status'] !== '' ? status_hutang_label($f['status']) : 'Semua status',
    'Kata Kunci'    => $f['cari'] !== '' ? $f['cari'] : '-',
    'Jumlah Catatan'=> (string) count($baris) . ' catatan',
    'Dicetak'       => waktu_id(date('Y-m-d H:i:s')),
]);
?>
<div class="info-chip">
  <div><b><?= e(rp($ringkas['hutang'])) ?></b><span>Total Hutang</span></div>
  <div><b><?= e(rp($ringkas['hutang_belum'])) ?></b><span>Hutang Belum Lunas</span></div>
  <div><b><?= e(rp($ringkas['piutang'])) ?></b><span>Total Piutang</span></div>
  <div><b><?= e(rp($ringkas['piutang_belum'])) ?></b><span>Piutang Belum Lunas</span></div>
</div>

<div class="sheet-scroll">
<table class="sheet">
  <thead>
    <tr>
      <th class="ctr" style="width:34px">No</th>
      <th style="width:78px">Tanggal</th>
      <th style="width:64px">Jenis</th>
      <th>Nama Pihak</th>
      <th>Keterangan</th>
      <th class="num" style="width:96px">Jumlah</th>
      <th style="width:86px">Status</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($baris as $i => $h): ?>
      <tr>
        <td class="ctr"><?= $i + 1 ?></td>
        <td><?= e(tanggal_id((string) $h['tanggal'])) ?></td>
        <td><?= e(jenis_hutang_label((string) $h['jenis'])) ?></td>
        <td><?= e((string) $h['pihak']) ?></td>
        <td><?= e((string) ($h['keterangan'] ?? '')) !== '' ? e((string) $h['keterangan']) : '-' ?></td>
        <td class="num"><?= e(r0($h['jumlah'])) ?></td>
        <td><?= e(status_hutang_label((string) $h['status'])) ?><?php
          if ((string) $h['status'] === 'lunas' && trim((string) ($h['lunas_pada'] ?? '')) !== '') {
              echo '<br><span style="font-size:.68rem">' . e(tanggal_id(substr((string) $h['lunas_pada'], 0, 10))) . '</span>';
          }
        ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="5">JUMLAH (hutang <?= e(r0($ringkas['hutang'])) ?> + piutang <?= e(r0($ringkas['piutang'])) ?>)</td>
      <td class="num"><?= e(r0($ringkas['hutang'] + $ringkas['piutang'])) ?></td>
      <td></td>
    </tr>
  </tfoot>
</table>
</div>

<p class="mt16 sm">Catatan: hutang &amp; piutang tidak mengubah Saldo Kas sampai benar-benar dicatat sebagai
transaksi pemasukan atau pengeluaran pada menu Transaksi.</p>
<?php
ttd_keuangan();
cetak_bottom();
