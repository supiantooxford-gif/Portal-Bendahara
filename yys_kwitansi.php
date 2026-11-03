<?php
/**
 * KWITANSI PEMBAYARAN (boleh berisi BEBERAPA jenis tagihan dalam SATU kwitansi).
 *
 * Permintaan pemilik (v1.4.0):
 *   1. "Ketika siswa membayar lebih dari satu jenis tagihan pastikan jadi satu kwitansi."
 *   2. "Hasil cetak kwitansi dibuat simple, Kertas ukuran A4 bisa untuk 4 kwitansi (hemat kertas)."
 *
 * Kwitansi dikenali dari NOMOR KWITANSI (`yys_pembayaran.grup`). Alamat lama `?id=<pembayaran>`
 * tetap didukung: nomor kwitansi diambil dari baris itu, sehingga seluruh tagihan yang dibayar
 * bersamaan ikut tercetak pada satu kwitansi.
 * Untuk mencetak BEBERAPA kwitansi sekaligus (4 per lembar A4) pakai `yys_kwitansi_cetak.php?ids=…`.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kwitansi.php';

require_fitur('yayasan');

// ---------------- tentukan nomor kwitansi ----------------
$grup = trim((string) ($_GET['grup'] ?? ''));
if ($grup === '' && isset($_GET['id'])) {
    $p = yys_pembayaran_by_id((int) $_GET['id']);
    if ($p) {
        $grup = yys_no_kwitansi($p);
    }
}
$baris = $grup !== '' ? yys_kwitansi_baris($grup) : [];
$kw = kwitansi_siapkan($baris);
if ($kw === null) {
    flash('Kwitansi itu tidak ditemukan (nomor kwitansi ' . ($grup !== '' ? $grup : '-') . ').', 'warn');
    redirect('yys_bayar.php');
}
$baru = isset($_GET['baru']);
$jmlJenis = count($kw['baris']);

cetak_top('Kwitansi Pembayaran', 'yys_bayar.php', false);
?>
<?php $jmlWaktu = kwitansi_bercampur($kw['baris']); ?>
<?php if ($jmlWaktu > 1): ?>
<div class="alert alert-warn no-print">
  <?= ikon('alert', 16) ?>
  <span><b>Perhatian:</b> kwitansi ini memuat <b><?= count($kw['baris']) ?> baris pembayaran dari
    <?= $jmlWaktu ?> waktu pencatatan berbeda</b>. Sebelumnya ada gangguan penomoran kwitansi
    (nomor yang sama dipakai berulang) sehingga beberapa pembayaran terpisah menumpuk di satu nomor.
    Pembayaran-pembayaran <b>tetap tercatat dan sah</b>; bila ingin dirapikan, minta admin memisahkan
    kwitansi ini sesuai tanggal pencatatannya.</span>
</div>
<?php endif; ?>

<?php if ($baru): ?>
<p class="cetak-ket no-print" style="text-align:center">
  <b>Pembayaran berhasil dicatat<?= $jmlJenis > 1 ? ' (' . $jmlJenis . ' jenis tagihan dalam satu kwitansi)' : '' ?>.</b>
  Tekan tombol <b>Cetak / Simpan PDF</b> untuk mencetak kwitansi ini.
</p>
<?php endif; ?>

<p class="cetak-ket no-print" style="text-align:center">
  Cetakan ini <b>simple</b> — satu lembar A4 potrait muat <b>4 kwitansi bertumpuk</b>.
  Untuk mencetak beberapa kwitansi sekaligus, pilih beberapa pembayaran pada menu
  <a href="yys_bayar.php">Transaksi Pembayaran → tombol <b>Cetak Kwitansi Terpilih</b></a>.
</p>

<div class="slip-wrap satu">
  <?= kwitansi_kartu($kw) ?>
</div>

<?php if ($jmlJenis > 1): ?>
  <p class="cetak-ket no-print" style="text-align:center">
    Kwitansi ini memuat <b><?= $jmlJenis ?> jenis tagihan</b>: <?= e(implode(', ', array_map(
        static fn($b) => (string) ($b['tagihan_nama'] ?? '-'), $kw['baris']))) ?>.
  </p>
<?php endif; ?>
<?php
cetak_bottom();
