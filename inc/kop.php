<?php
/**
 * Bagian bersama untuk lembar CETAK: kop lembaga, identitas, dan tanda tangan.
 *
 * Fungsi data (kepala_nama(), bendahara_nama(), jabatan_kepala(), kop_nilai(),
 * alamat_wilayah()) tinggal di inc/helpers.php — berkas ini hanya berisi penyusun tampilan.
 */
declare(strict_types=1);

/**
 * Kop dokumen cetak: logo (bila ada) di kiri, nama & identitas di tengah.
 *
 * URUTAN IDENTITAS (baris kosong DILEWATI):
 *   Nama lembaga
 *   Alamat lengkap
 *   Desa/Kelurahan …, Kec. …, Kab. …, Provinsi …
 *   email: …, website: …
 *   NPSN: …, NSM: …, Telepon: …
 * Tanda "·" (middot) TIDAK dipakai pada hasil cetak (pemisah memakai koma).
 *
 * @param array<int,string> $baris baris tambahan di bawah identitas
 */
function kop_cetak(string $judul, array $baris = []): void
{
    $logo = logo_lembaga();
    echo '<div class="sheet-head' . ($logo !== '' ? ' kop-logo' : '') . '">';
    if ($logo !== '') {
        echo '<div class="kop-gambar"><img src="' . e($logo) . '" alt="Logo"></div>';
    }
    echo '<div class="kop-teks">';
    $nama = kop_nilai(nama_lembaga(false));
    if ($nama !== '') {
        echo '<h2 class="kop-nama">' . e($nama) . '</h2>';
    }
    if (trim($judul) !== '') {
        echo '<h2>' . e($judul) . '</h2>';
    }

    $alamat = kop_nilai(setting('alamat', ''));
    if ($alamat !== '') {
        echo '<p style="font-size:.78rem">' . e($alamat) . '</p>';
    }
    $wilayah = alamat_wilayah();
    if ($wilayah !== '') {
        echo '<p style="font-size:.78rem">' . e($wilayah) . '</p>';
    }

    $bagian = [];
    if (kop_nilai(setting('email', '')) !== '') {
        $bagian[] = 'email: ' . kop_nilai(setting('email', ''));
    }
    if (kop_nilai(setting('website', '')) !== '') {
        $bagian[] = 'website: ' . kop_nilai(setting('website', ''));
    }
    if ($bagian) {
        echo '<p style="font-size:.78rem">' . e(implode(', ', $bagian)) . '</p>';
    }

    $bagian2 = [];
    if (kop_nilai(setting('npsn', '')) !== '') {
        $bagian2[] = 'NPSN: ' . kop_nilai(setting('npsn', ''));
    }
    if (kop_nilai(setting('nsm', '')) !== '') {
        $bagian2[] = 'NSM: ' . kop_nilai(setting('nsm', ''));
    }
    if (kop_nilai(setting('telepon', '')) !== '') {
        $bagian2[] = 'Telepon: ' . kop_nilai(setting('telepon', ''));
    }
    if ($bagian2) {
        echo '<p style="font-size:.78rem">' . e(implode(', ', $bagian2)) . '</p>';
    }

    foreach ($baris as $b) {
        if (trim((string) $b) !== '') {
            echo '<p style="font-size:.78rem">' . e((string) $b) . '</p>';
        }
    }
    echo '</div></div>';
}

/** Blok tanda tangan (dipakai di lembar cetak). */
function ttd_blok(string $jabatan, string $nama, string $nip = '', string $kelas = 'sheet-sign'): void
{
    echo '<div class="' . e($kelas) . '">';
    echo '<div>' . nl2br(e($jabatan)) . '</div>';
    echo '<div class="space"></div>';
    echo '<u>' . e($nama !== '' ? $nama : '-') . '</u><br>';
    echo '<span class="sm">NIP. ' . e($nip !== '' ? $nip : '-') . '</span>';
    echo '</div>';
}

/** Baris "tempat, tanggal" di atas nama (kecamatan & tanggal hari ini). */
function ttd_tempat_tanggal(): string
{
    $kec = kop_nilai(setting('kecamatan', ''));
    $tgl = tanggal_id(date('Y-m-d'));
    return $kec !== '' ? $kec . ', ' . $tgl : $tgl;
}

/**
 * Tanda tangan lembar keuangan: pimpinan di KIRI dan "Bendahara" di KANAN.
 * Label pimpinan dua baris supaya nama pimpinan & nama bendahara tercetak sejajar.
 */
function ttd_keuangan(): void
{
    echo '<div class="sheet-foot dua-ttd">';
    ttd_blok("Mengetahui,\n" . jabatan_kepala(), kepala_nama(), kepala_nip(), 'sheet-sign sheet-sign-kiri');
    ttd_blok('Bendahara', bendahara_nama(), bendahara_nip(), 'sheet-sign sheet-sign-kanan');
    echo '</div>';
}

/** Tanda tangan satu blok (hanya bendahara) — dipakai kwitansi. */
function ttd_bendahara(): void
{
    echo '<div class="sheet-foot kanan">';
    echo '<div class="sheet-sign sheet-sign-kanan">';
    echo '<div class="ttd-tempat">' . e(ttd_tempat_tanggal()) . '</div>';
    echo '<div>Bendahara</div>';
    echo '<div class="space"></div>';
    echo '<u>' . e(bendahara_nama()) . '</u><br>';
    echo '<span class="sm">NIP. ' . e(bendahara_nip() !== '' ? bendahara_nip() : '-') . '</span>';
    echo '</div></div>';
}

/** Baris identitas lembar cetak dalam bentuk dua kolom. */
function sheet_meta(array $pasangan): void
{
    echo '<div class="sheet-meta">';
    foreach ($pasangan as $label => $nilai) {
        echo '<div><b>' . e((string) $label) . '</b>: ' . e((string) $nilai) . '</div>';
    }
    echo '</div>';
}
