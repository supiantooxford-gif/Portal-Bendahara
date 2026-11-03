<?php
/**
 * CETAK KWITANSI MASSAL — beberapa kwitansi sekaligus, otomatis 4 kwitansi per lembar A4 potrait.
 * Dipakai oleh centang pada daftar Transaksi Pembayaran (yys_bayar.php).
 *
 * Parameter: ?ids=<id pembayaran / nomor kwitansi dipisah koma>&auto=1
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kwitansi.php';

require_fitur('yayasan');

// Menerima DUA bentuk supaya cocok dengan semua pemanggil:
//   - ids[]=KW/2026/00008&ids[]=KW/2026/00009   (form centang di daftar pembayaran)
//   - ids=KW%2F2026%2F00008,KW%2F2026%2F00009   (tautan/skrip uji, dipisah koma)
$ids = $_GET['ids'] ?? $_GET['grup'] ?? '';
$daftar = [];
if (is_array($ids)) {
    foreach ($ids as $satu) {
        foreach (explode(',', (string) $satu) as $bagian) {
            $bagian = trim($bagian);
            if ($bagian !== '') {
                $daftar[] = $bagian;
            }
        }
    }
} else {
    foreach (explode(',', (string) $ids) as $bagian) {
        $bagian = trim($bagian);
        if ($bagian !== '') {
            $daftar[] = $bagian;
        }
    }
}
$nomor = yys_kwitansi_nomor_dari_ids($daftar);
$kwitansi = [];
foreach ($nomor as $no) {
    $k = kwitansi_siapkan(yys_kwitansi_baris($no));
    if ($k !== null) {
        $kwitansi[] = $k;
    }
}
if (!$kwitansi) {
    flash('Tidak ada kwitansi yang dipilih untuk dicetak.', 'warn');
    redirect('yys_bayar.php');
}

$perLembar = 4;   // 2 kolom x 2 baris pada A4 potrait
cetak_top('Cetak Kwitansi (' . count($kwitansi) . ')', 'yys_bayar.php', (string) ($_GET['auto'] ?? '') === '1');
?>
<style>
/* Halaman PORTRAIT; slip disusun BERTUMPUK 4 baris = 4 kwitansi per lembar (hemat kertas). */
@page { size: A4 portrait; margin: 8mm; }
</style>

<p class="cetak-ket no-print" style="text-align:center">
  <b><?= count($kwitansi) ?> kwitansi</b> — halaman <b>A4 potrait</b>, disusun <b>bertumpuk</b>:
  otomatis <b>4 kwitansi per lembar</b> (<?= (int) ceil(count($kwitansi) / $perLembar) ?> lembar).
</p>

<div class="slip-wrap">
  <?php foreach ($kwitansi as $k): ?>
    <?= kwitansi_kartu($k) ?>
  <?php endforeach; ?>
</div>
<?php
cetak_bottom();
