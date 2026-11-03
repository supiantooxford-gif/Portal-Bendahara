<?php
/**
 * Lembar cetak Buku Kas / Saldo Kas (A4 potrait).
 * Memuat TRANSAKSI + PELUNASAN hutang/piutang (baris bertanda HUTANG/PIUTANG + nama pihak).
 * Parameter: ?jenis= & dari= & sampai= & cari= & auto=1
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('madrasah');

$f = transaksi_filter();
$saldoAwal = 0;
$baris = kas_baris($f, $saldoAwal);
$rk = kas_ringkas_baris($baris, $saldoAwal);
$pl = pelunasan_total();

$judul = 'Buku Kas';
cetak_top($judul, 'mdr_kas.php' . qs_saring($f), (string) ($_GET['auto'] ?? '') === '1');

kop_cetak($judul, [periode_label($f)]);
sheet_meta([
    'Periode'      => periode_label($f),
    'Kategori Dana' => mdr_kategori_sah($f['kategori']) ? mdr_kategori_label($f['kategori']) : 'Semua kategori (BOS & Madrasah)',
    'Jenis'        => $f['jenis'] !== '' ? jenis_transaksi_label($f['jenis']) : 'Semua jenis',
    'Kata Kunci'   => $f['cari'] !== '' ? $f['cari'] : '-',
    'Jumlah Baris' => count($baris) . ' baris catatan kas',
    'Saldo Awal'   => rp($saldoAwal) . ($f['dari'] !== '' ? ' (sebelum ' . tanggal_id($f['dari']) . ')' : ''),
    'Saldo Akhir'  => rp($rk['saldo_akhir']),
    'Dicetak'      => waktu_id(date('Y-m-d H:i:s')),
]);
?>
<?php $katRe = transaksi_ringkas_kategori($f); ?>
<div class="info-chip">
  <div><b><?= e(rp($katRe['bos']['saldo'])) ?></b><span>Saldo Dana BOS</span></div>
  <div><b><?= e(rp($katRe['madrasah']['saldo'])) ?></b><span>Saldo Dana Madrasah</span></div>
  <div><b><?= e(rp($rk['transaksi_masuk'])) ?></b><span>Pemasukan Transaksi</span></div>
  <div><b><?= e(rp($rk['pelunasan_masuk'])) ?></b><span>Pelunasan Piutang (Masuk)</span></div>
  <div><b><?= e(rp($rk['transaksi_keluar'])) ?></b><span>Pengeluaran Transaksi</span></div>
  <div><b><?= e(rp($rk['pelunasan_keluar'])) ?></b><span>Pelunasan Hutang (Keluar)</span></div>
  <div><b><?= e(rp($rk['saldo_akhir'])) ?></b><span>Saldo Akhir</span></div>
</div>

<div class="sheet-scroll">
<table class="sheet">
  <thead>
    <tr>
      <th class="ctr" style="width:32px">No</th>
      <th style="width:76px">Tanggal</th>
      <th style="width:86px">Kategori</th>
      <th style="width:64px">Asal</th>
      <th>Keterangan</th>
      <th class="num" style="width:86px">Masuk</th>
      <th class="num" style="width:86px">Keluar</th>
      <th class="num" style="width:86px">Saldo</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($f['dari'] !== '' && $saldoAwal !== 0): ?>
      <tr>
        <td class="ctr"></td>
        <td><?= e(tanggal_id($f['dari'])) ?></td>
        <td><?= mdr_kategori_sah($f['kategori']) ? e(mdr_kategori_label($f['kategori'])) : '-' ?></td>
        <td>Saldo awal</td>
        <td>Saldo awal periode (catatan sebelum tanggal ini)</td>
        <td class="num">-</td>
        <td class="num">-</td>
        <td class="num"><?= e(r0($saldoAwal)) ?></td>
      </tr>
    <?php endif; ?>
    <?php foreach ($baris as $i => $b): ?>
      <tr>
        <td class="ctr"><?= $i + 1 ?></td>
        <td><?= e(tanggal_id((string) $b['tanggal'])) ?></td>
        <td><?= (string) $b['sumber'] === 'transaksi' ? e(mdr_kategori_label((string) ($b['kategori'] ?? ''))) : '-' ?></td>
        <td><?= e(kas_sumber_label((string) $b['sumber'])) ?></td>
        <td><?= e(kas_baris_keterangan($b)) ?></td>
        <td class="num"><?= (string) $b['jenis'] === 'pemasukan' ? e(r0($b['jumlah'])) : '-' ?></td>
        <td class="num"><?= (string) $b['jenis'] === 'pengeluaran' ? e(r0($b['jumlah'])) : '-' ?></td>
        <td class="num"><?= e(r0($b['saldo'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$baris): ?>
      <tr><td colspan="8" class="ctr">Belum ada catatan kas pada periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="4">JUMLAH</td>
      <td class="num"><?= e(r0($rk['masuk'])) ?></td>
      <td class="num"><?= e(r0($rk['keluar'])) ?></td>
      <td class="num"><?= e(r0($rk['saldo_akhir'])) ?></td>
    </tr>
  </tfoot>
</table>
</div>

<p class="mt16 sm">Saldo akhir buku kas: <b><?= e(rp($rk['saldo_akhir'])) ?></b> (<?= e(terbilang($rk['saldo_akhir'])) ?>).</p>
<p class="sm">Catatan: baris ber-Asal <b>Hutang</b> adalah pelunasan hutang (uang keluar / mengurangi saldo),
sedangkan baris ber-Asal <b>Piutang</b> adalah pelunasan piutang (uang masuk / menambah saldo).
Sepanjang waktu: piutang lunas <?= e(rp($pl['piutang_lunas'])) ?>, hutang lunas <?= e(rp($pl['hutang_lunas'])) ?>.</p>
<?php
ttd_keuangan();
cetak_bottom();
