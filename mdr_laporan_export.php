<?php
/**
 * Ekspor data laporan ke CSV (pemisah ";" + BOM supaya Excel membaca UTF-8 dengan benar).
 * Parameter sama dengan mdr_laporan.php: ?unduh=csv&lapor=…&status=…&dari=…&sampai=…&cari=…
 *
 * Ekspor Excel (.xlsx) dibuat di PERAMBAN dari halaman mdr_laporan.php (SheetJS) sehingga
 * tidak memerlukan ekstensi zip di server; berkas CSV ini menjadi jalur cadangannya.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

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

$header = [];
$rows = [];
$total = 0;

$header[] = $judulLaporan . ' - ' . nama_lembaga();
$rows[] = ['Periode', periode_label($f)];
if ($isHutang) {
    $rows[] = ['Status', $f['status'] !== '' ? status_hutang_label($f['status']) : 'Semua status'];
} else {
    $rows[] = ['Kategori Dana', mdr_kategori_sah($f['kategori'] ?? '') ? mdr_kategori_label($f['kategori']) : 'Semua kategori (BOS & Madrasah)'];
}
$rows[] = ['Dicetak', waktu_id(date('Y-m-d H:i:s')) . ' ' . APP_ZONA_LABEL];
if (!$isHutang) {
    $rows[] = ['Catatan', 'Laporan arus kas: termasuk pelunasan piutang (uang masuk) dan pelunasan hutang (uang keluar) yang sudah ditandai Lunas'];
}
$rows[] = [];

if ($isHutang) {
    [$w, $p] = hutang_where($f);
    $data = all('SELECT h.* FROM mdr_hutang h WHERE ' . $w . ' ORDER BY h.tanggal ASC, h.id ASC', $p);
    $rows[] = ['No', 'Tanggal', 'Nama Pihak', 'Keterangan', 'Jumlah', 'Status'];
    foreach ($data as $i => $h) {
        $total += (int) $h['jumlah'];
        $rows[] = [$i + 1, (string) $h['tanggal'], (string) $h['pihak'], (string) ($h['keterangan'] ?? ''),
                   (int) $h['jumlah'], status_hutang_label((string) $h['status'])];
    }
    $rows[] = ['', '', '', 'JUMLAH', $total, ''];
} else {
    // Laporan pemasukan/pengeluaran = arus kas (transaksi + pelunasan hutang/piutang).
    $data = kas_arus_list($f, 'ASC');
    $rows[] = ['No', 'Tanggal', 'Kategori', 'Sumber', 'Keterangan', 'Jumlah'];
    foreach ($data as $i => $a) {
        $total += (int) $a['jumlah'];
        $rows[] = [
            $i + 1,
            (string) $a['tanggal'],
            (string) $a['sumber'] === 'transaksi' ? mdr_kategori_label((string) ($a['kategori'] ?? '')) : '-',
            kas_sumber_label((string) $a['sumber']),
            kas_baris_keterangan($a),
            (int) $a['jumlah'],
        ];
    }
    $rows[] = ['', '', '', '', 'JUMLAH', $total];
}

csv_kirim(nama_berkas_aman('laporan-' . $jenisLaporan) . '.csv', $header, $rows);
