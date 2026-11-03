<?php
/**
 * Bendahara Yayasan — BUKTI SETORAN KE YAYASAN (lembar cetak).
 * Dua tanda tangan: bendahara (penyetor) di KIRI dan penerima dari yayasan di KANAN.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('yayasan');

$id = (int) ($_GET['id'] ?? 0);
$s = yys_setor_by_id($id);
if (!$s) {
    flash('Data setoran itu tidak ditemukan.', 'warn');
    redirect('yys_setor.php');
}

$baru = isset($_GET['baru']);
$judul = 'Bukti Setoran ke Yayasan';
cetak_top($judul, 'yys_setor.php', (string) ($_GET['auto'] ?? '') === '1');

kop_cetak('BUKTI SETORAN', ['Setoran hasil tagihan siswa kepada yayasan']);
sheet_meta([
    'No. Bukti'    => yys_no_setor($s),
    'Disetorkan Ke' => yys_kelompok_label((string) ($s['kelompok'] ?? 'yayasan')),
    'Tanggal'      => tanggal_id((string) $s['tanggal'], true),
    'Disetorkan oleh' => (string) ($s['petugas'] ?? '') !== '' ? (string) $s['petugas'] : '-',
    'Dicetak'      => waktu_id(date('Y-m-d H:i:s')) . ' ' . APP_ZONA_LABEL,
]);
?>
<?php if ($baru): ?>
<p class="cetak-ket no-print" style="text-align:center">
  <b>Setoran berhasil dicatat.</b> Tekan tombol <b>Cetak / Simpan PDF</b> untuk mencetak bukti ini.
</p>
<?php endif; ?>

<div class="kwitansi">
  <table class="tbl tbl-kwitansi">
    <tbody>
      <tr>
        <td class="k-label">Jumlah Setoran</td>
        <td class="k-nilai"><b><?= e(rp($s['jumlah'])) ?></b></td>
        <td class="k-label">Terbilang</td>
        <td class="k-nilai"><?= e(terbilang((int) $s['jumlah'])) ?></td>
      </tr>
      <tr>
        <td class="k-label">Disetorkan Ke</td>
        <td class="k-nilai"><b><?= e(yys_kelompok_label((string) ($s['kelompok'] ?? 'yayasan'))) ?></b></td>
        <td class="k-label">Diterima oleh</td>
        <td class="k-nilai"><?= e((string) ($s['penerima'] ?? '') !== '' ? (string) $s['penerima'] : '-') ?></td>
        <td class="k-label">Keterangan</td>
        <td class="k-nilai"><?= e((string) ($s['keterangan'] ?? '') !== '' ? (string) $s['keterangan'] : '-') ?></td>
      </tr>
      <tr>
        <td class="k-label">Penerimaan <?= e(yys_kelompok_label((string) ($s['kelompok'] ?? 'yayasan'))) ?></td>
        <td class="k-nilai"><?= e(rp((int) (yys_dana_kelompok()[yys_kelompok_baku((string) ($s['kelompok'] ?? 'yayasan'))]['penerimaan']))) ?></td>
        <td class="k-label">Saldo Setelah Setoran</td>
        <td class="k-nilai"><b><?= e(rp(yys_saldo((string) ($s['kelompok'] ?? 'yayasan')))) ?></b></td>
      </tr>
    </tbody>
  </table>

  <p class="ket-bayar">
    Uang sejumlah <b><?= e(rp($s['jumlah'])) ?></b> (<i><?= e(terbilang((int) $s['jumlah'])) ?></i>)
    telah disetorkan oleh bendahara sebagai <b><?= e(yys_kelompok_label((string) ($s['kelompok'] ?? 'yayasan'))) ?></b>
    (uang tagihan <?= (string) ($s['kelompok'] ?? 'yayasan') === 'yayasan' ? 'Prota &amp; Infaq' : 'selain Prota &amp; Infaq' ?>).
  </p>
</div>

<div class="sheet-foot dua-ttd">
  <?php
    ttd_blok("Penyetor,\nBendahara", bendahara_nama(), bendahara_nip(), 'sheet-sign sheet-sign-kiri');
  ?>
  <div class="sheet-sign sheet-sign-kanan">
    <div class="ttd-tempat"><?= e(ttd_tempat_tanggal()) ?></div>
    <div>Penerima,<br><?= e(yys_kelompok_label((string) ($s['kelompok'] ?? 'yayasan'))) ?></div>
    <div class="space"></div>
    <u><?= e((string) ($s['penerima'] ?? '') !== '' ? (string) $s['penerima'] : '-') ?></u><br>
    <span class="sm">NIP. -</span>
  </div>
</div>
<?php
cetak_bottom();
