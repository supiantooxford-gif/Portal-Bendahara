<?php
/**
 * KARTU KWITANSI PEMBAYARAN — satu fungsi untuk satu kwitansi (boleh berisi beberapa jenis tagihan).
 *
 * Permintaan pemilik: kwitansi harus SIMPLE dan satu lembar A4 bisa memuat 4 kwitansi (hemat kertas).
 * Karena itu bentuknya "slip" ringkas berukuran setengah A4: DUA kolom x DUA baris = 4 slip per A4.
 * Dipakai oleh:
 *   - yys_kwitansi.php        (satu kwitansi)
 *   - yys_kwitansi_cetak.php  (banyak kwitansi sekaligus; otomatis 4 per lembar)
 */
declare(strict_types=1);

/**
 * Siapkan data satu kwitansi dari baris-baris pembayaran yang berbagi nomor kwitansi.
 *
 * @param array<int,array<string,mixed>> $baris
 * @return array<string,mixed>|null
 */
function kwitansi_siapkan(array $baris): ?array
{
    if (!$baris) {
        return null;
    }
    $p0 = $baris[0];
    $siswa = yys_siswa_by_id((int) ($p0['siswa_id'] ?? 0));
    $total = 0;
    foreach ($baris as $b) {
        $total += (int) $b['jumlah'];
    }
    return [
        'nomor'   => yys_no_kwitansi($p0),
        'tanggal' => (string) $p0['tanggal'],
        'metode'  => yys_metode_label((string) $p0['metode']),
        'petugas' => (string) ($p0['petugas'] ?? ''),
        'siswa'   => (string) ($p0['siswa_nama'] ?? ''),
        'nis'     => (string) ($siswa['nis'] ?? ''),
        'nisn'    => (string) ($siswa['nisn'] ?? ''),
        'kelas'   => (string) ($p0['kelas_nama'] ?? ''),
        'wali'    => (string) ($siswa['nama_wali'] ?? ''),
        'tahun'   => (string) ($p0['tahun_nama'] ?? yys_tahun_nama((int) ($p0['tahun_id'] ?? 0))),
        'baris'   => $baris,
        'total'   => $total,
    ];
}

/**
 * Apakah satu kwitansi memuat pembayaran dari WAKTU BERBEDA (dibuat berbeda)?
 * Keadaan ini menandakan nomor kwitansi lama tertukar (bug v1.4.0–v1.5.1) sehingga beberapa
 * pembayaran terpisah menumpuk pada satu nomor — perlu diketahui pemilik, bukan disembunyikan.
 */
function kwitansi_bercampur(array $baris): int
{
    $waktu = [];
    foreach ($baris as $b) {
        $w = trim((string) ($b['dibuat'] ?? ''));
        if ($w !== '') {
            $waktu[$w] = true;
        }
    }
    return count($waktu);
}

/** HTML satu slip kwitansi (tanpa <html>; dipakai di dalam wadah grid). */
function kwitansi_kartu(array $k): string
{
    $logo = logo_lembaga();
    $nama = trim(nama_lembaga(false)) !== '' ? nama_lembaga(false) : 'Nama lembaga belum diisi';
    $o = '<div class="slip">';
    // kepala slip: nama lembaga + judul
    $o .= '<div class="slip-head">';
    if ($logo !== '') {
        $o .= '<img class="slip-logo" src="' . e($logo) . '" alt="Logo">';
    }
    $o .= '<div class="slip-head-teks">';
    $o .= '<div class="slip-lembaga">' . e($nama) . '</div>';
    $o .= '<div class="slip-judul">KWITANSI PEMBAYARAN</div>';
    if (nama_lembaga(false) !== '') {
        $kec = kop_nilai(setting('kecamatan', ''));
        $o .= '<div class="slip-ket">' . e(trim($kec !== '' ? 'Kec. ' . $kec : '')) . '</div>';
    }
    $o .= '</div></div>';

    // Identitas RINGKAS: 2 baris saja supaya 4 kwitansi muat dalam satu lembar A4 potrait
    // (permintaan pemilik). Rincian lengkap tetap ada pada tabel di bawahnya.
    $o .= '<div class="slip-id">';
    $o .= '<div><span>No.</span> <b>' . e((string) $k['nomor']) . '</b> &middot; '
        . e(tanggal_id((string) $k['tanggal'])) . ' &middot; ' . e((string) $k['metode'])
        . (trim((string) $k['petugas']) !== '' ? ' &middot; Petugas: ' . e((string) $k['petugas']) : '') . '</div>';
    $o .= '<div><span>Nama</span> <b>' . e((string) $k['siswa']) . '</b> &middot; <span>Kelas</span> '
        . e((string) ($k['kelas'] !== '' ? $k['kelas'] : '-')) . ' &middot; <span>NIS</span> '
        . e((string) ($k['nis'] !== '' ? $k['nis'] : '-')) . '</div>';
    $o .= '</div>';

    // rincian tagihan (boleh beberapa baris = satu kwitansi)
    $jmlJenis = count($k['baris']);
    if ($jmlJenis > 1) {
        $o .= '<div class="slip-jenis">Rincian tagihan yang dibayar (' . $jmlJenis . ' jenis):</div>';
    }
    // TANPA baris tajuk (thead): kolomnya sudah jelas dan baris ini memakan ~22px per slip —
    // tanpa itu hanya 3 kwitansi yang muat per lembar A4 (permintaan pemilik: 4 per lembar).
    $o .= '<table class="slip-tbl"><tbody>';
    foreach ($k['baris'] as $b) {
        $o .= '<tr><td>' . e((string) ($b['tagihan_nama'] ?? '-')) . '</td>'
            . '<td class="num">' . e(r0($b['jumlah'])) . '</td></tr>';
    }
    $o .= '</tbody><tfoot><tr><td>JUMLAH DIBAYAR</td><td class="num">' . e(r0($k['total'])) . '</td></tr></tfoot></table>';

    // Terbilang + sisa tagihan siswa digabung SATU baris (hemat ruang: 4 kwitansi per lembar A4).
    $siswaRow = yys_siswa_by_id((int) ($k['baris'][0]['siswa_id'] ?? 0));
    $sisaTeks = '';
    if ($siswaRow) {
        $r = yys_siswa_tagihan_ringkas($siswaRow, (int) ($k['baris'][0]['tahun_id'] ?? 0));
        $sisaTeks = ' &middot; total ' . e(rp($r['nominal'])) . ' &middot; dibayar '
            . e(rp($r['terbayar'])) . ' &middot; <b>sisa ' . e(rp($r['sisa'])) . '</b>';
    }
    $o .= '<div class="slip-terbilang">Terbilang: <b>' . e(terbilang((int) $k['total'])) . '</b>'
        . $sisaTeks . '</div>';
    // TANDA TANGAN: BENDAHARA (permintaan pemilik: "Pastikan semua kwitansi yang menandatangani
    // bendahara bukan ketua Yayasan") — JANGAN memakai jabatan_kepala() di kwitansi.
    $o .= '<div class="slip-ttd">';
    $o .= '<div class="slip-ttd-teks">' . e(ttd_tempat_tanggal()) . '</div>';
    $o .= '<div class="slip-ttd-teks">Bendahara</div>';
    $o .= '<div class="slip-ttd-ruang"></div>';
    $o .= '<div class="slip-ttd-nama">' . e(bendahara_nama()) . '</div>';
    $nipBendahara = bendahara_nip();
    if ($nipBendahara !== '') {
        $o .= '<div class="slip-ttd-nip">NIP. ' . e($nipBendahara) . '</div>';
    }
    $o .= '</div>';
    $o .= '</div>';
    return $o;
}
