<?php
/**
 * Modul LAPORAN Bendahara Yayasan.
 * Satu sumber data untuk halaman laporan (yys_laporan.php), lembar cetaknya
 * (yys_cetak_laporan.php), dan ekspor CSV — supaya angka di layar, cetakan, dan
 * berkas ekspor selalu sama.
 */
declare(strict_types=1);

const YYS_LAPORAN = [
    'pos'          => 'Rekap Pos Tagihan & Kelompok Dana',
    'jenis'        => 'Tagihan per Jenis Pembayaran',
    'belum'        => 'Siswa Belum Lunas per Jenis Pembayaran',
    'siswa'        => 'Tagihan per Siswa',
    'ketercapaian' => 'Ketercapaian Pembayaran',
    'saldo'        => 'Laporan Saldo',
];

/** Pilihan saringan status khusus laporan "Siswa Belum Lunas". */
const YYS_LAPORAN_BELUM_STATUS = [
    ''          => 'Semua yang belum lunas',
    'belum'     => 'Belum bayar sama sekali',
    'sebagian'  => 'Sudah bayar sebagian (kurang)',
];

function yys_laporan_sah(string $lapor): bool
{
    return isset(YYS_LAPORAN[$lapor]);
}

/** Saringan laporan dari parameter GET (nilai asing diabaikan, bukan error). */
function yys_laporan_filter(string $lapor): array
{
    $f = [
        'tahun'   => (int) ($_GET['tahun'] ?? 0),
        'kelas'   => (int) ($_GET['kelas'] ?? 0),
        'tagihan' => (int) ($_GET['tagihan'] ?? 0),
        'status'  => trim((string) ($_GET['status'] ?? '')),
        'cari'    => trim((string) ($_GET['cari'] ?? '')),
        'dari'    => (string) (tgl_ok($_GET['dari'] ?? '') ?? ''),
        'sampai'  => (string) (tgl_ok($_GET['sampai'] ?? '') ?? ''),
    ];
    if ($f['tagihan'] > 0 && !yys_tagihan_by_id($f['tagihan'])) {
        $f['tagihan'] = 0;   // id tagihan asing diabaikan, bukan error
    }
    if ($f['tahun'] <= 0 || !yys_tahun_by_id($f['tahun'])) {
        $f['tahun'] = yys_tahun_id_aktif();
    }
    if ($f['kelas'] > 0 && !yys_kelas_by_id($f['kelas'])) {
        $f['kelas'] = 0;
    }
    if ($lapor === 'belum') {
        if (!isset(YYS_LAPORAN_BELUM_STATUS[$f['status']])) {
            $f['status'] = '';
        }
    } elseif (!isset(YYS_STATUS[$f['status']])) {
        $f['status'] = '';
    }
    if ($f['dari'] !== '' && $f['sampai'] !== '' && $f['dari'] > $f['sampai']) {
        [$f['dari'], $f['sampai']] = [$f['sampai'], $f['dari']];
    }
    if (function_exists('mb_substr')) {
        $f['cari'] = mb_substr($f['cari'], 0, 60);
    } else {
        $f['cari'] = substr($f['cari'], 0, 60);
    }
    return $f;
}

/** Keterangan periode untuk kepala laporan. */
function yys_laporan_periode(string $lapor, array $f): string
{
    if ($lapor === 'saldo') {
        if ($f['dari'] !== '' || $f['sampai'] !== '') {
            return 'Periode ' . ($f['dari'] !== '' ? tanggal_id($f['dari']) : 'awal')
                . ' s.d. ' . ($f['sampai'] !== '' ? tanggal_id($f['sampai']) : 'akhir');
        }
        return 'Seluruh transaksi yang tercatat';
    }
    $p = 'Tahun Ajaran ' . yys_tahun_nama($f['tahun']);
    if ($f['kelas'] > 0) {
        $p .= ' · Kelas ' . yys_kelas_nama($f['kelas']);
    }
    if ($lapor === 'belum') {
        if ((int) ($f['tagihan'] ?? 0) > 0) {
            $p .= ' · ' . yys_tagihan_nama((int) $f['tagihan']);
        }
        if ((string) ($f['status'] ?? '') !== '') {
            $p .= ' · ' . YYS_LAPORAN_BELUM_STATUS[(string) $f['status']];
        }
        return $p;
    }
    if ($f['status'] !== '') {
        $p .= ' · Status ' . YYS_STATUS[$f['status']];
    }
    return $p;
}

/**
 * Seluruh data satu laporan.
 *
 * @return array{judul:string,periode:string,header:array<int,string>,rows:array<int,array<int,string>>,
 *               num:array<int,int>,total:?array<int,string>,ringkas:array<int,array<string,string>>,
 *               catatan:array<int,string>,lapor:string}
 */
function yys_laporan_data(string $lapor, array $f): array
{
    $taId = (int) $f['tahun'];
    $judul = YYS_LAPORAN[$lapor] ?? 'Laporan';
    $hasil = [
        'lapor'   => $lapor,
        'judul'   => $judul,
        'periode' => yys_laporan_periode($lapor, $f),
        'header'  => [],
        'rows'    => [],
        'num'     => [],
        'total'   => null,
        'ringkas' => [],
        'catatan' => [],
    ];

    if ($lapor === 'jenis') {
        $rekap = yys_rekap_jenis($taId, (int) $f['kelas']);
        $hasil['header'] = ['No', 'Jenis Tagihan', 'Sasaran', 'Siswa', 'Potensi (Rp)', 'Terbayar (Rp)', 'Sisa (Rp)', 'Capaian'];
        $hasil['num'] = [3, 4, 5, 6];
        $tp = 0;
        $tt = 0;
        foreach ($rekap as $i => $r) {
            if ($r['potensi'] <= 0 && $r['terbayar'] <= 0) {
                continue;
            }
            $tp += (int) $r['potensi'];
            $tt += (int) $r['terbayar'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                (string) $r['nama'],
                (string) ($r['sasaran'] ?? '') !== '' ? (string) $r['sasaran'] : 'Semua siswa',
                (string) (int) $r['siswa'],
                r0($r['potensi']),
                r0($r['terbayar']),
                r0($r['sisa']),
                number_format((float) $r['persen'], 1, ',', '.') . ' %',
            ];
        }
        $hasil['total'] = ['', 'JUMLAH', '', '', r0($tp), r0($tt), r0(max(0, $tp - $tt)),
            ($tp > 0 ? number_format($tt / $tp * 100, 1, ',', '.') : '0,0') . ' %'];
        $hasil['ringkas'] = [
            ['label' => 'Total Potensi Tagihan', 'nilai' => rp($tp)],
            ['label' => 'Sudah Diterima', 'nilai' => rp($tt)],
            ['label' => 'Belum Diterima', 'nilai' => rp(max(0, $tp - $tt))],
        ];
        $hasil['catatan'][] = 'Potensi dihitung dari jumlah siswa aktif YANG SESUAI SASARAN tiap tagihan × '
            . 'nominal tagihan kelasnya pada ' . yys_tahun_nama($taId) . '.';
        $sasKhusus = [];
        foreach (yys_tagihan_list(true) as $t) {
            $r = yys_sasaran_ringkas((int) $t['id'], $taId);
            if ($r !== '') {
                $sasKhusus[] = $t['nama'] . ' (' . $r . ')';
            }
        }
        if ($sasKhusus) {
            $hasil['catatan'][] = 'Sasaran khusus: ' . implode('; ', $sasKhusus) . '.';
        }
        $tanpaJk = yys_siswa_tanpa_jk_jumlah();
        if ($tanpaJk > 0) {
            $hasil['catatan'][] = $tanpaJk . ' siswa aktif belum diisi jenis kelaminnya sehingga TIDAK '
                . 'dihitung pada tagihan bersasaran khusus putra/putri.';
        }
        // Tagihan bersasaran khusus: sisipkan kolom keterangan sasaran pada tabelnya.
        $hasil['sasaran'] = [];
        foreach ($rekap as $r) {
            $hasil['sasaran'][(int) $r['tagihan_id']] = (string) ($r['sasaran'] ?? '');
        }
    }

    if ($lapor === 'belum') {
        $tg = yys_tunggakan($taId, (int) ($f['tagihan'] ?? 0), (int) $f['kelas'], (string) $f['status'], (string) $f['cari']);
        $hasil['header'] = ['No', 'Jenis Pembayaran', 'Nama Siswa', 'NIS', 'Kelas', 'Sasaran', 'Nominal (Rp)', 'Dibayar (Rp)', 'Sisa (Rp)', 'Status'];
        $hasil['num'] = [6, 7, 8];
        $tn = 0;
        $tb = 0;
        foreach ($tg['baris'] as $i => $r) {
            $tn += (int) $r['nominal'];
            $tb += (int) $r['terbayar'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                (string) $r['tagihan'],
                (string) $r['siswa'],
                (string) $r['nis'] !== '' ? (string) $r['nis'] : '-',
                (string) $r['kelas'],
                yys_sasaran_label((string) $r['sasaran']),
                r0($r['nominal']),
                r0($r['terbayar']),
                r0($r['sisa']),
                yys_status_label((string) $r['status']),
            ];
        }
        $hasil['total'] = ['', 'JUMLAH', (string) $tg['siswa'] . ' siswa belum lunas', '', '', '',
            r0($tn), r0($tb), r0($tg['sisa']), ''];
        $hasil['ringkas'] = [
            ['label' => 'Siswa Belum Lunas', 'nilai' => (string) $tg['siswa'] . ' siswa'],
            ['label' => 'Jenis Pembayaran Bermasalah', 'nilai' => (string) $tg['tagihan'] . ' jenis'],
            ['label' => 'Total Tunggakan', 'nilai' => rp($tg['sisa'])],
            ['label' => 'Baris Tunggakan', 'nilai' => (string) count($tg['baris']) . ' tagihan siswa'],
        ];
        // tabel kedua: rekap tunggakan per jenis pembayaran
        if ($tg['per_tagihan']) {
            $hasil['tabel2'] = [
                'judul'  => 'Rekap Tunggakan per Jenis Pembayaran',
                'header' => ['No', 'Jenis Pembayaran', 'Sasaran', 'Siswa Belum Lunas', 'Total Tunggakan (Rp)'],
                'num'    => [3, 4],
                'rows'   => [],
                'total'  => null,
            ];
            $sSiswa = 0;
            $sSisa = 0;
            foreach ($tg['per_tagihan'] as $i => $r) {
                $sSiswa += (int) $r['siswa'];
                $sSisa += (int) $r['sisa'];
                $hasil['tabel2']['rows'][] = [
                    (string) ($i + 1),
                    (string) $r['nama'],
                    yys_sasaran_label((string) $r['sasaran']),
                    (string) (int) $r['siswa'],
                    r0($r['sisa']),
                ];
            }
            $hasil['tabel2']['total'] = ['', 'JUMLAH', '', (string) $sSiswa, r0($sSisa)];
        }
        $hasil['catatan'][] = 'Daftar ini hanya memuat tagihan yang BERLAKU bagi siswa: nominal sudah '
            . 'diatur untuk kelasnya dan sasaran tagihan (Semua siswa / Khusus Putra / Khusus Putri) '
            . 'cocok dengan jenis kelamin siswa.';
        $hasil['catatan'][] = 'Siswa yang sudah lunas tidak ditampilkan. Klik "Seting Nominal" pada '
            . 'menu Jenis Tagihan bila ada tagihan yang sasaran/nominalnya belum diatur.';
        if (yys_siswa_tanpa_jk_jumlah() > 0) {
            $hasil['catatan'][] = yys_siswa_tanpa_jk_jumlah() . ' siswa aktif belum diisi jenis kelaminnya '
                . 'sehingga TIDAK muncul pada tagihan bersasaran khusus putra/putri.';
        }
    }

    if ($lapor === 'pos') {
        $p = yys_pos_ringkas($taId, (int) $f['kelas']);
        // tabel pertama: pos yang diminta pemilik
        $hasil['header'] = ['No', 'Pos Tagihan', 'Kelompok Dana', 'Jenis Tagihan', 'Potensi (Rp)', 'Terbayar (Rp)', 'Sisa (Rp)'];
        $hasil['num'] = [4, 5, 6];
        $tp = 0;
        $tt = 0;
        foreach ($p['pos'] as $i => $r) {
            $tp += (int) $r['potensi'];
            $tt += (int) $r['terbayar'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                (string) $r['label'],
                yys_kelompok_label((string) $r['kelompok']),
                (string) ((int) $r['tagihan'] - 1) . ' jenis tagihan',
                r0($r['potensi']),
                r0($r['terbayar']),
                r0($r['sisa']),
            ];
        }
        $hasil['total'] = ['', 'JUMLAH 6 POS', '', '', r0($tp), r0($tt), r0(max(0, $tp - $tt))];
        $hasil['ringkas'] = [];
        foreach ($p['pos'] as $r) {
            $hasil['ringkas'][] = ['label' => (string) $r['label'], 'nilai' => rp($r['potensi'])];
        }
        // tabel kedua: total per kelompok dana (4 pos madrasah & 2 pos yayasan)
        $hasil['tabel2'] = [
            'judul'  => 'Total per Kelompok Dana',
            'header' => ['No', 'Kelompok Dana', 'Pos Tagihan', 'Potensi (Rp)', 'Terbayar (Rp)', 'Sisa (Rp)'],
            'num'    => [3, 4, 5],
            'rows'   => [],
            'total'  => null,
        ];
        $i = 0;
        $sP = 0;
        $sT = 0;
        foreach ($p['kelompok'] as $k => $r) {
            $daftarPos = [];
            foreach ($p['pos'] as $pos) {
                if (yys_kelompok_baku((string) $pos['kelompok']) === $k) {
                    $daftarPos[] = (string) $pos['label'];
                }
            }
            if (!empty($p['lain'][$k])) {
                $daftarPos[] = 'Lain-lain';
            }
            $hasil['tabel2']['rows'][] = [
                (string) (++$i),
                yys_kelompok_label($k) . ($k === 'yayasan' ? ' (Prota & Infaq)' : ' (dana lainnya)'),
                implode(', ', $daftarPos),
                r0($r['potensi']),
                r0($r['terbayar']),
                r0($r['sisa']),
            ];
            $sP += (int) $r['potensi'];
            $sT += (int) $r['terbayar'];
        }
        $hasil['tabel2']['total'] = ['', 'JUMLAH', '', r0($sP), r0($sT), r0(max(0, $sP - $sT))];
        // tabel ketiga: saldo per kelompok dana (penerimaan - setoran)
        $dana = yys_dana_kelompok();
        $hasil['tabel3'] = [
            'judul'  => 'Saldo per Kelompok Dana (penerimaan dikurangi setoran)',
            'header' => ['No', 'Kelompok Dana', 'Penerimaan (Rp)', 'Sudah Disetor (Rp)', 'Saldo (Rp)'],
            'num'    => [2, 3, 4],
            'rows'   => [],
            'total'  => null,
        ];
        $i = 0;
        $dP = 0;
        $dS = 0;
        foreach ($dana as $k => $r) {
            $hasil['tabel3']['rows'][] = [(string) (++$i), yys_kelompok_label($k),
                r0($r['penerimaan']), r0($r['setor']), r0($r['saldo'])];
            $dP += (int) $r['penerimaan'];
            $dS += (int) $r['setor'];
        }
        $hasil['tabel3']['total'] = ['', 'JUMLAH', r0($dP), r0($dS), r0($dP - $dS)];
        foreach ($p['lain'] as $k => $baris) {
            foreach ($baris as $b) {
                $hasil['catatan'][] = 'Tagihan "' . $b['label'] . '" belum masuk pos mana pun ('
                    . rp($b['potensi']) . ') — ubah namanya agar dikenali pos, atau biarkan pada baris Lain-lain.';
            }
        }
        $hasil['catatan'][] = 'Pos Registrasi, Map Raport, Trening, dan Uang Ujian adalah dana '
            . 'MADRASAH; Prota & Infaq adalah dana yang disetorkan ke YAYASAN.';
        $hasil['catatan'][] = 'Kelompok dana tiap tagihan diatur pada menu Jenis Tagihan '
            . '(kolom Kelompok Dana) — kolom inilah yang menentukan ke mana uangnya disetorkan.';
    }

    if ($lapor === 'siswa') {
        $data = yys_rekap_siswa($taId, (int) $f['kelas'], (string) $f['status'], (string) $f['cari']);
        $hasil['header'] = ['No', 'Nama Siswa', 'NIS', 'Kelas', 'Tagihan (Rp)', 'Dibayar (Rp)', 'Sisa (Rp)', 'Status'];
        $hasil['num'] = [4, 5, 6];
        $tn = 0;
        $tb = 0;
        foreach ($data as $i => $r) {
            $tn += (int) $r['nominal'];
            $tb += (int) $r['terbayar'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                (string) $r['siswa']['nama'],
                (string) ($r['siswa']['nis'] ?? '') !== '' ? (string) $r['siswa']['nis'] : '-',
                (string) $r['kelas'],
                r0($r['nominal']),
                r0($r['terbayar']),
                r0($r['sisa']),
                yys_status_label((string) $r['status']),
            ];
        }
        $hasil['total'] = ['', 'JUMLAH (' . count($hasil['rows']) . ' siswa)', '', '', r0($tn), r0($tb),
            r0(max(0, $tn - $tb)), ''];
        $hasil['ringkas'] = [
            ['label' => 'Jumlah Siswa', 'nilai' => (string) count($hasil['rows'])],
            ['label' => 'Total Tagihan', 'nilai' => rp($tn)],
            ['label' => 'Sudah Dibayar', 'nilai' => rp($tb)],
            ['label' => 'Sisa', 'nilai' => rp(max(0, $tn - $tb))],
        ];
        $hasil['catatan'][] = 'Rincian tagihan tiap siswa dapat dilihat pada menu Data Siswa → tombol Tagihan.';
    }

    if ($lapor === 'ketercapaian') {
        $rekap = yys_rekap_kelas($taId);
        $hasil['header'] = ['No', 'Kelas', 'Siswa', 'Potensi (Rp)', 'Terbayar (Rp)', 'Sisa (Rp)', 'Capaian'];
        $hasil['num'] = [2, 3, 4, 5];
        $tp = 0;
        $tt = 0;
        $ts = 0;
        foreach ($rekap as $i => $r) {
            $tp += (int) $r['potensi'];
            $tt += (int) $r['terbayar'];
            $ts += (int) $r['siswa'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                (string) $r['kelas'],
                (string) (int) $r['siswa'],
                r0($r['potensi']),
                r0($r['terbayar']),
                r0($r['sisa']),
                number_format((float) $r['persen'], 1, ',', '.') . ' %',
            ];
        }
        $hasil['total'] = ['', 'JUMLAH', (string) $ts, r0($tp), r0($tt), r0(max(0, $tp - $tt)),
            ($tp > 0 ? number_format($tt / $tp * 100, 1, ',', '.') : '0,0') . ' %'];
        $hasil['ringkas'] = [
            ['label' => 'Total Potensi', 'nilai' => rp($tp)],
            ['label' => 'Realisasi Penerimaan', 'nilai' => rp($tt)],
            ['label' => 'Ketercapaian', 'nilai' => ($tp > 0 ? number_format($tt / $tp * 100, 1, ',', '.') : '0,0') . ' %'],
            ['label' => 'Setoran ke Yayasan', 'nilai' => rp((int) val('SELECT COALESCE(SUM(jumlah),0) FROM yys_setor'))],
        ];
        $hasil['catatan'][] = 'Ketercapaian = penerimaan tagihan dibagi potensi tagihan seluruh kelas.';
        $hasil['catatan'][] = 'Kelas tanpa potensi tagihan (nominal belum diatur) ditampilkan 0 %.';
    }

    if ($lapor === 'saldo') {
        $masuk = [];
        [$wp, $pp] = yys_pembayaran_where([
            'cari' => '', 'kelas' => 0, 'tagihan' => 0, 'tahun' => 0, 'metode' => '',
            'dari' => $f['dari'], 'sampai' => $f['sampai'],
        ]);
        foreach (all('SELECT * FROM yys_pembayaran p WHERE ' . $wp . ' ORDER BY p.tanggal ASC, p.id ASC', $pp) as $p) {
            $masuk[] = [
                'tanggal' => (string) $p['tanggal'],
                'uraian'  => 'Pembayaran ' . (string) ($p['tagihan_nama'] ?? '-') . ' a/n ' . (string) $p['siswa_nama']
                             . ' (' . yys_metode_label((string) $p['metode']) . ')',
                'masuk'   => (int) $p['jumlah'],
                'keluar'  => 0,
            ];
        }
        $wk = ['1 = 1'];
        $pk = [];
        if ($f['dari'] !== '') {
            $wk[] = 's.tanggal >= ?';
            $pk[] = $f['dari'];
        }
        if ($f['sampai'] !== '') {
            $wk[] = 's.tanggal <= ?';
            $pk[] = $f['sampai'];
        }
        foreach (all('SELECT * FROM yys_setor s WHERE ' . implode(' AND ', $wk) . ' ORDER BY s.tanggal ASC, s.id ASC', $pk) as $s) {
            $masuk[] = [
                'tanggal' => (string) $s['tanggal'],
                'uraian'  => 'Setoran ke yayasan' . ((string) ($s['penerima'] ?? '') !== '' ? ' (diterima ' . (string) $s['penerima'] . ')' : ''),
                'masuk'   => 0,
                'keluar'  => (int) $s['jumlah'],
            ];
        }
        usort($masuk, static function ($a, $b) {
            return $a['tanggal'] === $b['tanggal'] ? 0 : ($a['tanggal'] < $b['tanggal'] ? -1 : 1);
        });

        $hasil['header'] = ['No', 'Tanggal', 'Uraian', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo (Rp)'];
        $hasil['num'] = [3, 4, 5];
        $saldo = 0;
        $tm = 0;
        $tk = 0;
        foreach ($masuk as $i => $b) {
            $saldo += $b['masuk'] - $b['keluar'];
            $tm += $b['masuk'];
            $tk += $b['keluar'];
            $hasil['rows'][] = [
                (string) ($i + 1),
                tanggal_id($b['tanggal']),
                $b['uraian'],
                $b['masuk'] > 0 ? r0($b['masuk']) : '-',
                $b['keluar'] > 0 ? r0($b['keluar']) : '-',
                r0($saldo),
            ];
        }
        $hasil['total'] = ['', '', 'JUMLAH', r0($tm), r0($tk), r0($saldo)];
        $hasil['ringkas'] = [
            ['label' => 'Total Penerimaan Tagihan', 'nilai' => rp($tm)],
            ['label' => 'Total Setoran ke Yayasan', 'nilai' => rp($tk)],
            ['label' => 'Saldo Bendahara', 'nilai' => rp($saldo)],
        ];
        $hasil['catatan'][] = 'Saldo bendahara = seluruh penerimaan tagihan dikurangi seluruh setoran ke yayasan.';
    }

    return $hasil;
}
