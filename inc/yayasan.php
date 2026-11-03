<?php
/**
 * Fungsi bantu modul BENDAHARA YAYASAN (tagihan siswa, pembayaran, setoran, laporan).
 *
 * Seluruh data modul ini bersifat SATU lembaga (yayasan) sehingga tidak perlu kolom pemisah
 * sekolah. Berkas ini TIDAK boleh memanggil db() saat di-include (dipanggil secara lazy).
 */
declare(strict_types=1);

// ------------------------------------------------------------------ tahun ajaran

function yys_tahun_list(bool $aktifSaja = false): array
{
    $w = $aktifSaja ? ' WHERE aktif = 1' : '';
    return all('SELECT * FROM yys_tahun' . $w . ' ORDER BY urutan ASC, nama ASC, id ASC');
}

function yys_tahun_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_tahun WHERE id = ?', [$id]);
}

/** Tahun ajaran yang dipakai sebagai bawaan: yang aktif, kalau tidak ada -> yang terbaru. */
function yys_tahun_aktif(): ?array
{
    $t = one('SELECT * FROM yys_tahun WHERE aktif = 1 ORDER BY urutan ASC, id ASC LIMIT 1');
    if ($t) {
        return $t;
    }
    return one('SELECT * FROM yys_tahun ORDER BY urutan DESC, id DESC LIMIT 1');
}

function yys_tahun_id_aktif(): int
{
    $t = yys_tahun_aktif();
    return $t ? (int) $t['id'] : 0;
}

function yys_tahun_nama(?int $id): string
{
    static $c = [];
    $id = (int) $id;
    if ($id <= 0) {
        return '-';
    }
    if (!array_key_exists($id, $c)) {
        $t = yys_tahun_by_id($id);
        $c[$id] = $t ? (string) $t['nama'] : '-';
    }
    return $c[$id];
}

// ------------------------------------------------------------------ kelas

function yys_kelas_list(bool $aktifSaja = false): array
{
    $w = $aktifSaja ? ' WHERE aktif = 1' : '';
    return all('SELECT * FROM yys_kelas' . $w . ' ORDER BY urutan ASC, nama ASC, id ASC');
}

function yys_kelas_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_kelas WHERE id = ?', [$id]);
}

function yys_kelas_nama(?int $id): string
{
    static $c = [];
    $id = (int) $id;
    if ($id <= 0) {
        return '-';
    }
    if (!array_key_exists($id, $c)) {
        $k = yys_kelas_by_id($id);
        $c[$id] = $k ? (string) $k['nama'] : '-';
    }
    return $c[$id];
}

/** Urutan baru = paling akhir (kelipatan 10). */
function yys_urutan_baru(string $tabel): int
{
    $t = $tabel === 'yys_kelas' ? 'yys_kelas' : ($tabel === 'yys_tagihan' ? 'yys_tagihan' : 'yys_tahun');
    $maks = (int) val('SELECT COALESCE(MAX(urutan), 0) FROM ' . $t);
    return $maks + 10;
}

/** Naik/turunkan urutan dengan cara menukar posisi dua baris (dipakai tombol ▲▼). */
function yys_geser(string $tabel, int $id, string $arah): bool
{
    $t = in_array($tabel, ['yys_kelas', 'yys_tagihan', 'yys_tahun'], true) ? $tabel : 'yys_kelas';
    $baris = one('SELECT * FROM ' . $t . ' WHERE id = ?', [$id]);
    if (!$baris) {
        return false;
    }
    $op = $arah === 'naik' ? '<' : '>';
    $ord = $arah === 'naik' ? 'DESC' : 'ASC';
    $tetangga = one('SELECT * FROM ' . $t . ' WHERE (urutan ' . $op . ' ? OR (urutan = ? AND id ' . $op . ' ?))
                     ORDER BY urutan ' . $ord . ', id ' . $ord . ' LIMIT 1',
        [(int) $baris['urutan'], (int) $baris['urutan'], (int) $baris['id']]);
    if (!$tetangga) {
        return false;
    }
    $u1 = (int) $baris['urutan'];
    $u2 = (int) $tetangga['urutan'];
    if ($u1 === $u2) {
        // urutan kembar: rapikan dulu seluruh tabel, lalu ulangi sekali
        yys_rapikan_urutan($t);
        $baris = one('SELECT * FROM ' . $t . ' WHERE id = ?', [$id]);
        $tetangga = one('SELECT * FROM ' . $t . ' WHERE (urutan ' . $op . ' ? OR (urutan = ? AND id ' . $op . ' ?))
                         ORDER BY urutan ' . $ord . ', id ' . $ord . ' LIMIT 1',
            [(int) $baris['urutan'], (int) $baris['urutan'], (int) $baris['id']]);
        if (!$tetangga) {
            return false;
        }
        $u1 = (int) $baris['urutan'];
        $u2 = (int) $tetangga['urutan'];
    }
    q('UPDATE ' . $t . ' SET urutan = ? WHERE id = ?', [$u2, (int) $baris['id']]);
    q('UPDATE ' . $t . ' SET urutan = ? WHERE id = ?', [$u1, (int) $tetangga['id']]);
    return true;
}

/** Tulis ulang seluruh urutan menjadi 10, 20, 30, … sesuai urutan tampil. */
function yys_rapikan_urutan(string $tabel): void
{
    $t = in_array($tabel, ['yys_kelas', 'yys_tagihan', 'yys_tahun'], true) ? $tabel : 'yys_kelas';
    $u = 10;
    foreach (all('SELECT id FROM ' . $t . ' ORDER BY urutan ASC, id ASC') as $r) {
        $u += 0;
        q('UPDATE ' . $t . ' SET urutan = ? WHERE id = ?', [$u, (int) $r['id']]);
        $u = $u + 10;
    }
}

// ------------------------------------------------------------------ siswa

function yys_siswa_filter(): array
{
    $f = [
        'cari'     => trim((string) ($_GET['cari'] ?? $_POST['cari'] ?? '')),
        'kelas'    => (int) ($_GET['kelas'] ?? $_POST['kelas'] ?? 0),
        'status'   => trim((string) ($_GET['status'] ?? $_POST['status'] ?? '')),
        'tagihan'  => (int) ($_GET['tagihan'] ?? $_POST['tagihan'] ?? 0),
    ];
    if (!isset(YYS_STATUS_SISWA[$f['status']])) {
        $f['status'] = '';
    }
    if ($f['kelas'] > 0 && !yys_kelas_by_id($f['kelas'])) {
        $f['kelas'] = 0;   // id kelas asing diabaikan (bukan 403)
    }
    if ($f['tagihan'] > 0 && !yys_tagihan_by_id($f['tagihan'])) {
        $f['tagihan'] = 0;
    }
    if (function_exists('mb_substr')) {
        $f['cari'] = mb_substr($f['cari'], 0, 60);
    } else {
        $f['cari'] = substr($f['cari'], 0, 60);
    }
    return $f;
}

function yys_siswa_where(array $f, string $alias = 's'): array
{
    $w = ['1 = 1'];
    $p = [];
    if ($f['cari'] !== '') {
        $w[] = '(' . $alias . '.nama LIKE ? OR ' . $alias . '.nis LIKE ? OR ' . $alias . '.nisn LIKE ? OR ' . $alias . '.nama_wali LIKE ?)';
        $k = '%' . $f['cari'] . '%';
        array_push($p, $k, $k, $k, $k);
    }
    if ((int) $f['kelas'] > 0) {
        $w[] = $alias . '.kelas_id = ?';
        $p[] = (int) $f['kelas'];
    }
    if ($f['status'] !== '') {
        $w[] = $alias . '.status = ?';
        $p[] = $f['status'];
    }
    return [implode(' AND ', $w), $p];
}

function yys_siswa_list(array $f, int $limit = 0): array
{
    [$w, $p] = yys_siswa_where($f);
    $sql = 'SELECT s.*, k.nama AS kelas_nama FROM yys_siswa s
            LEFT JOIN yys_kelas k ON k.id = s.kelas_id
            WHERE ' . $w . ' ORDER BY k.urutan ASC, k.nama ASC, s.nama ASC, s.id ASC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return all($sql, $p);
}

function yys_siswa_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_siswa WHERE id = ?', [$id]);
}

function yys_siswa_ringkas(array $f): array
{
    [$w, $p] = yys_siswa_where($f);
    $r = one('SELECT COUNT(*) AS baris,
                     SUM(CASE WHEN s.aktif = 1 AND s.status = \'aktif\' THEN 1 ELSE 0 END) AS aktif,
                     SUM(CASE WHEN s.jenis_kelamin = \'L\' THEN 1 ELSE 0 END) AS laki,
                     SUM(CASE WHEN s.jenis_kelamin = \'P\' THEN 1 ELSE 0 END) AS perempuan
              FROM yys_siswa s WHERE ' . $w, $p);
    return [
        'baris'     => (int) ($r['baris'] ?? 0),
        'aktif'     => (int) ($r['aktif'] ?? 0),
        'laki'      => (int) ($r['laki'] ?? 0),
        'perempuan' => (int) ($r['perempuan'] ?? 0),
    ];
}

function yys_siswa_aktif_jumlah(): int
{
    return (int) val('SELECT COUNT(*) FROM yys_siswa WHERE aktif = 1 AND status = ?', ['aktif']);
}

/** NIS wajib unik bila diisi; kembalikan id siswa lain yang memakainya. */
function yys_nis_terpakai(string $nis, int $kecuali = 0): ?int
{
    $nis = trim($nis);
    if ($nis === '') {
        return null;
    }
    $r = one('SELECT id FROM yys_siswa WHERE nis = ? AND id <> ? LIMIT 1', [$nis, $kecuali]);
    return $r ? (int) $r['id'] : null;
}

// ------------------------------------------------------------------ jenis tagihan

function yys_tagihan_list(bool $aktifSaja = false): array
{
    $w = $aktifSaja ? ' WHERE aktif = 1' : '';
    return all('SELECT * FROM yys_tagihan' . $w . ' ORDER BY urutan ASC, nama ASC, id ASC');
}

function yys_tagihan_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_tagihan WHERE id = ?', [$id]);
}

function yys_tagihan_nama(?int $id): string
{
    static $c = [];
    $id = (int) $id;
    if ($id <= 0) {
        return '-';
    }
    if (!array_key_exists($id, $c)) {
        $t = yys_tagihan_by_id($id);
        $c[$id] = $t ? (string) $t['nama'] : '-';
    }
    return $c[$id];
}

function yys_tagihan_ganda(string $nama, int $kecuali = 0): bool
{
    $r = one('SELECT id FROM yys_tagihan WHERE lower(nama) = lower(?) AND id <> ? LIMIT 1', [trim($nama), $kecuali]);
    return $r !== null;
}

// ------------------------------------------------------------------ kelompok dana tagihan

function yys_kelompok_sah(?string $k): bool
{
    return isset(YYS_KELOMPOK[(string) $k]);
}

function yys_kelompok_baku(?string $k): string
{
    $k = (string) $k;
    return yys_kelompok_sah($k) ? $k : YYS_KELOMPOK_BAWAAN;
}

function yys_kelompok_label(?string $k): string
{
    return YYS_KELOMPOK[yys_kelompok_baku($k)];
}

function yys_kelompok_pil(?string $k): string
{
    return (string) $k === 'yayasan' ? 'pill-gold' : 'pill-gray';
}

/** Kelompok dana sebuah jenis tagihan (dibaca dari barisnya bila tidak diberikan). */
function yys_tagihan_kelompok($tagihan): string
{
    if (is_array($tagihan)) {
        return yys_kelompok_baku($tagihan['kelompok'] ?? YYS_KELOMPOK_BAWAAN);
    }
    $t = yys_tagihan_by_id((int) $tagihan);
    return yys_kelompok_baku($t['kelompok'] ?? YYS_KELOMPOK_BAWAAN);
}

/**
 * Penerimaan & saldo PER KELOMPOK DANA.
 *   penerimaan = Σ pembayaran pada tagihan berkelompok itu (nama tagihan disnapshot pada pembayaran,
 *                jadi tetap terbaca walau jenis tagihannya kelak dihapus)
 *   saldo      = penerimaan - setoran kelompok itu
 *
 * @return array<string,array{penerimaan:int,setor:int,saldo:int}>
 */
function yys_dana_kelompok(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $c = [];
    foreach (array_keys(YYS_KELOMPOK) as $k) {
        $c[$k] = ['penerimaan' => 0, 'setor' => 0, 'saldo' => 0];
    }
    // peta nama tagihan -> kelompok (untuk pembayaran yang tagihannya sudah dihapus dipakai nama snapshot)
    $peta = [];
    foreach (all('SELECT id, nama, kelompok FROM yys_tagihan') as $t) {
        $peta[(int) $t['id']] = yys_kelompok_baku($t['kelompok']);
        $peta['n:' . strtolower(trim((string) $t['nama']))] = yys_kelompok_baku($t['kelompok']);
    }
    foreach (all('SELECT tagihan_id, tagihan_nama, COALESCE(SUM(jumlah),0) AS jml FROM yys_pembayaran
                  GROUP BY tagihan_id, tagihan_nama') as $r) {
        $k = $peta[(int) $r['tagihan_id']] ?? ($peta['n:' . strtolower(trim((string) $r['tagihan_nama']))] ?? YYS_KELOMPOK_BAWAAN);
        $c[$k]['penerimaan'] += (int) $r['jml'];
    }
    foreach (all('SELECT kelompok, COALESCE(SUM(jumlah),0) AS jml FROM yys_setor GROUP BY kelompok') as $r) {
        $k = yys_kelompok_baku($r['kelompok']);
        $c[$k]['setor'] += (int) $r['jml'];
    }
    foreach ($c as $k => $v) {
        $c[$k]['saldo'] = $v['penerimaan'] - $v['setor'];
    }
    return $c;
}

// ------------------------------------------------------------------ POS LAPORAN (Registrasi/Map Raport/Trening/Ujian & Prota/Infaq)

/** Kunci pos untuk sebuah nama tagihan ('' bila tidak cocok pos mana pun). */
function yys_pos_kunci(string $nama): string
{
    $n = strtolower(trim($nama));
    foreach (YYS_POS_LAPORAN as $kunci => $pos) {
        foreach ($pos['cocok'] as $cocok) {
            if ($cocok !== '' && strpos($n, $cocok) !== false) {
                return $kunci;
            }
        }
    }
    return '';
}

/**
 * Ringkasan tagihan per POS (permintaan pemilik) untuk satu tahun ajaran:
 * pos Registrasi, Map Raport, Trening, Uang Ujian (total masing-masing + jumlah 4 pos) dan
 * Prota, Infaq (total masing-masing + jumlah keduanya). Tagihan yang tidak masuk pos mana pun
 * dikumpulkan pada baris "Lain-lain" per kelompok agar totalnya tetap utuh.
 *
 * @return array{pos:array<int,array<string,mixed>>,kelompok:array<string,array<string,mixed>>,lain:array<int,array<string,mixed>>,total:int}
 */
function yys_pos_ringkas(int $tahunId, int $kelasId = 0): array
{
    $pos = [];
    foreach (YYS_POS_LAPORAN as $kunci => $p) {
        $pos[$kunci] = [
            'kunci' => $kunci, 'label' => (string) $p['label'], 'kelompok' => (string) $p['kelompok'],
            'potensi' => 0, 'terbayar' => 0, 'sisa' => 0, 'tagihan' => 0,
        ];
    }
    $lain = [];
    $wK = $kelasId > 0 ? ' AND tk.kelas_id = ' . (int) $kelasId : '';
    foreach (yys_tagihan_list() as $t) {
        $tid = (int) $t['id'];
        $kel = yys_tagihan_kelompok($t);
        // potensi & terbayar mengikuti sasaran (fungsi yang sama dengan laporan lain)
        $potensi = 0;
        foreach (all('SELECT tk.kelas_id, tk.nominal, tk.sasaran FROM yys_tagihan_kelas tk
                      WHERE tk.tagihan_id = ? AND tk.tahun_id = ? AND tk.nominal > 0' . $wK, [$tid, $tahunId]) as $tk) {
            $potensi += (int) $tk['nominal'] * yys_siswa_sasaran_jumlah((int) $tk['kelas_id'], (string) $tk['sasaran']);
        }
        $wSiswa = $kelasId > 0 ? ' AND s.kelas_id = ' . (int) $kelasId : '';
        $terbayar = (int) val('SELECT COALESCE(SUM(p.jumlah),0) FROM yys_pembayaran p
                               JOIN yys_siswa s ON s.id = p.siswa_id
                               WHERE p.tagihan_id = ? AND p.tahun_id = ?' . $wSiswa, [$tid, $tahunId]);
        $kunci = yys_pos_kunci((string) $t['nama']);
        $baris = [
            'kunci' => $kunci, 'label' => (string) $t['nama'], 'kelompok' => $kel,
            'potensi' => $potensi, 'terbayar' => $terbayar, 'sisa' => max(0, $potensi - $terbayar), 'tagihan' => 1,
        ];
        if ($kunci !== '' && $t['aktif'] != 0) {
            $pos[$kunci]['potensi'] += $potensi;
            $pos[$kunci]['terbayar'] += $terbayar;
            $pos[$kunci]['sisa'] += max(0, $potensi - $terbayar);
            $pos[$kunci]['tagihan']++;
        } elseif ($potensi > 0 || $terbayar > 0) {
            $lain[$kel][] = $baris;
        }
    }
    // subtotal per kelompok: dari POS (agar konsisten dengan tampilan) + lain-lain
    $kelompok = [];
    foreach (array_keys(YYS_KELOMPOK) as $k) {
        $kelompok[$k] = ['kelompok' => $k, 'label' => yys_kelompok_label($k), 'potensi' => 0, 'terbayar' => 0, 'sisa' => 0];
    }
    foreach ($pos as $p) {
        $k = yys_kelompok_baku((string) $p['kelompok']);
        $kelompok[$k]['potensi'] += (int) $p['potensi'];
        $kelompok[$k]['terbayar'] += (int) $p['terbayar'];
        $kelompok[$k]['sisa'] += (int) $p['sisa'];
    }
    foreach ($lain as $k => $baris) {
        foreach ($baris as $b) {
            $kelompok[$k]['potensi'] += (int) $b['potensi'];
            $kelompok[$k]['terbayar'] += (int) $b['terbayar'];
            $kelompok[$k]['sisa'] += (int) $b['sisa'];
        }
    }
    $total = 0;
    foreach ($pos as $p) {
        $total += (int) $p['potensi'];
    }
    foreach ($lain as $baris) {
        foreach ($baris as $b) {
            $total += (int) $b['potensi'];
        }
    }
    return ['pos' => array_values($pos), 'kelompok' => $kelompok, 'lain' => $lain, 'total' => $total];
}

// ------------------------------------------------------------------ sasaran tagihan (per kelas)

/** Apakah kode sasaran sah (semua / L / P)? */
function yys_sasaran_sah(?string $s): bool
{
    return isset(YYS_SASARAN[(string) $s]);
}

function yys_sasaran_baku(?string $s): string
{
    $s = (string) $s;
    return yys_sasaran_sah($s) ? $s : 'semua';
}

function yys_sasaran_label(?string $s): string
{
    return YYS_SASARAN[yys_sasaran_baku($s)];
}

function yys_sasaran_pil(?string $s): string
{
    return ['semua' => 'pill-gray', 'L' => 'pill-ok', 'P' => 'pill-warn'][yys_sasaran_baku($s)];
}

function yys_jk_label(?string $jk): string
{
    return YYS_JK[(string) $jk] ?? 'Belum diisi';
}

/**
 * Apakah seorang siswa memenuhi sasaran sebuah tagihan?
 * 'semua' -> selalu cocok; 'L'/'P' -> hanya bila jenis kelaminnya SAMA.
 * Jenis kelamin kosong TIDAK dihitung pada tagihan khusus putra/putri (keputusan pemilik).
 */
function yys_sasaran_cocok(?string $sasaran, ?string $jk): bool
{
    $s = yys_sasaran_baku($sasaran);
    if ($s === 'semua') {
        return true;
    }
    return strtoupper(trim((string) $jk)) === $s;
}

/** Jumlah siswa AKTIF pada satu kelas yang memenuhi sasaran. */
function yys_siswa_sasaran_jumlah(int $kelasId, ?string $sasaran): int
{
    static $c = [];
    $s = yys_sasaran_baku($sasaran);
    $kunci = $kelasId . ':' . $s;
    if (array_key_exists($kunci, $c)) {
        return $c[$kunci];
    }
    if ($s === 'semua') {
        $n = (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\'', [$kelasId]);
    } else {
        $n = (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\' AND upper(jenis_kelamin) = ?',
            [$kelasId, $s]);
    }
    return $c[$kunci] = $n;
}

/**
 * Daftar siswa aktif yang jenis kelaminnya BELUM diisi — mereka TIDAK dihitung pada tagihan
 * khusus putra/putri, jadi jumlahnya perlu diperingatkan pada halaman setelan nominal.
 *
 * @return array<int,array{kelas:string,jumlah:int}>
 */
function yys_siswa_tanpa_jk(): array
{
    $rows = all("SELECT COALESCE(k.nama, '(kelas belum ditentukan)') AS kelas, COUNT(*) AS jumlah
                 FROM yys_siswa s LEFT JOIN yys_kelas k ON k.id = s.kelas_id
                 WHERE s.aktif = 1 AND s.status = 'aktif'
                   AND (s.jenis_kelamin IS NULL OR trim(s.jenis_kelamin) = '')
                 GROUP BY s.kelas_id ORDER BY k.urutan, kelas");
    $keluar = [];
    foreach ($rows as $r) {
        $keluar[] = ['kelas' => (string) $r['kelas'], 'jumlah' => (int) $r['jumlah']];
    }
    return $keluar;
}

function yys_siswa_tanpa_jk_jumlah(): int
{
    return (int) val("SELECT COUNT(*) FROM yys_siswa
                      WHERE aktif = 1 AND status = 'aktif'
                        AND (jenis_kelamin IS NULL OR trim(jenis_kelamin) = '')");
}

/** Berapa kelas yang memakai sasaran tertentu untuk sebuah tagihan pada satu tahun ajaran. */
function yys_sasaran_terpakai(int $tagihanId, int $tahunId, string $sasaran): int
{
    return (int) val('SELECT COUNT(*) FROM yys_tagihan_kelas
                      WHERE tagihan_id = ? AND tahun_id = ? AND nominal > 0 AND sasaran = ?',
        [$tagihanId, $tahunId, yys_sasaran_baku($sasaran)]);
}

/** Ringkasan sasaran sebuah tagihan (dipakai daftar jenis tagihan). */
function yys_sasaran_ringkas(int $tagihanId, int $tahunId): string
{
    $bagian = [];
    foreach (array_keys(YYS_SASARAN) as $s) {
        $n = yys_sasaran_terpakai($tagihanId, $tahunId, $s);
        if ($n > 0) {
            $bagian[] = yys_sasaran_label($s) . ' (' . $n . ' kelas)';
        }
    }
    return $bagian ? implode(', ', $bagian) : '';
}

// ------------------------------------------------------------------ nominal tagihan per kelas

/** Nominal tagihan untuk satu kelas pada satu tahun ajaran (0 = belum diatur). */
function yys_nominal(int $tagihanId, int $kelasId, int $tahunId): int
{
    $r = yys_tk_row($tagihanId, $kelasId, $tahunId);
    return (int) ($r['nominal'] ?? 0);
}

/**
 * BARIS setelan satu tagihan × kelas × tahun ajaran (nominal + sasaran). Inilah satu-satunya
 * pembaca tabel `yys_tagihan_kelas`, supaya nominal & sasarannya tidak pernah terbaca terpisah.
 *
 * @return array{nominal:int,sasaran:string}
 */
function yys_tk_row(int $tagihanId, int $kelasId, int $tahunId): array
{
    static $c = [];
    $kunci = $tagihanId . ':' . $kelasId . ':' . $tahunId;
    if (!array_key_exists($kunci, $c)) {
        $r = one('SELECT nominal, sasaran FROM yys_tagihan_kelas
                  WHERE tagihan_id = ? AND kelas_id = ? AND tahun_id = ?', [$tagihanId, $kelasId, $tahunId]);
        $c[$kunci] = [
            'nominal' => (int) ($r['nominal'] ?? 0),
            'sasaran' => yys_sasaran_baku($r['sasaran'] ?? 'semua'),
        ];
    }
    return $c[$kunci];
}

/** Sasaran sebuah tagihan untuk satu kelas. */
function yys_sasaran(int $tagihanId, int $kelasId, int $tahunId): string
{
    return (string) yys_tk_row($tagihanId, $kelasId, $tahunId)['sasaran'];
}

/** Sasaran yang berlaku bagi seorang siswa untuk sebuah tagihan ('' bila kelas belum ditentukan). */
function yys_sasaran_siswa(int $tagihanId, array $siswa, int $tahunId): string
{
    $kelasId = (int) ($siswa['kelas_id'] ?? 0);
    if ($kelasId <= 0) {
        return '';
    }
    return yys_sasaran($tagihanId, $kelasId, $tahunId);
}

/** Apakah sebuah tagihan memang berlaku untuk seorang siswa (nominal diatur & sasarannya cocok)? */
function yys_tagihan_berlaku(int $tagihanId, array $siswa, int $tahunId): bool
{
    $kelasId = (int) ($siswa['kelas_id'] ?? 0);
    if ($kelasId <= 0) {
        return false;
    }
    $r = yys_tk_row($tagihanId, $kelasId, $tahunId);
    return $r['nominal'] > 0 && yys_sasaran_cocok($r['sasaran'], (string) ($siswa['jenis_kelamin'] ?? ''));
}

function yys_nominal_simpan(int $tagihanId, int $kelasId, int $tahunId, int $nominal, string $sasaran = 'semua'): void
{
    $sasaran = yys_sasaran_baku($sasaran);
    if ($nominal <= 0) {
        q('DELETE FROM yys_tagihan_kelas WHERE tagihan_id = ? AND kelas_id = ? AND tahun_id = ?',
            [$tagihanId, $kelasId, $tahunId]);
        return;
    }
    q('INSERT INTO yys_tagihan_kelas (tagihan_id, kelas_id, tahun_id, nominal, sasaran, diubah) VALUES (?,?,?,?,?,?)
       ON CONFLICT(tagihan_id, kelas_id, tahun_id) DO UPDATE SET nominal = excluded.nominal,
           sasaran = excluded.sasaran, diubah = excluded.diubah',
        [$tagihanId, $kelasId, $tahunId, $nominal, $sasaran, date('Y-m-d H:i:s')]);
}

/** Berapa kelas yang sudah punya nominal untuk satu tagihan pada satu tahun ajaran. */
function yys_nominal_terisi(int $tagihanId, int $tahunId): int
{
    return (int) val('SELECT COUNT(*) FROM yys_tagihan_kelas WHERE tagihan_id = ? AND tahun_id = ? AND nominal > 0',
        [$tagihanId, $tahunId]);
}

/**
 * Total tagihan yang seharusnya diterima pada satu tahun ajaran:
 * Σ (nominal tagihan × kelas) × jumlah siswa aktif kelas itu YANG MEMENUHI SASARAN tagihan tersebut.
 * Tagihan khusus putra/putri hanya menghitung siswa bergender sesuai (siswa tanpa jenis kelamin
 * tidak dihitung).
 */
function yys_tagihan_potensi(int $tahunId): int
{
    $total = 0;
    $rows = all('SELECT tk.tagihan_id, tk.kelas_id, tk.nominal, tk.sasaran
                 FROM yys_tagihan_kelas tk
                 JOIN yys_tagihan t ON t.id = tk.tagihan_id AND t.aktif = 1
                 WHERE tk.tahun_id = ? AND tk.nominal > 0', [$tahunId]);
    foreach ($rows as $r) {
        $total += (int) $r['nominal'] * yys_siswa_sasaran_jumlah((int) $r['kelas_id'], (string) $r['sasaran']);
    }
    return $total;
}

// ------------------------------------------------------------------ tagihan seorang siswa

/**
 * Daftar tagihan seorang siswa pada satu tahun ajaran, lengkap dengan nominal, terbayar, sisa,
 * dan status pelunasannya. Inilah satu-satunya sumber perhitungan status pembayaran.
 *
 * @return array<int,array<string,mixed>>
 */
function yys_tagihan_siswa(array $siswa, int $tahunId): array
{
    $kelasId = (int) ($siswa['kelas_id'] ?? 0);
    if ($kelasId <= 0) {
        return [];
    }
    $tagihan = yys_tagihan_list(true);
    if (!$tagihan) {
        return [];
    }
    $bayar = [];
    foreach (all('SELECT tagihan_id, COALESCE(SUM(jumlah),0) AS jml, COUNT(*) AS kali
                  FROM yys_pembayaran WHERE siswa_id = ? AND tahun_id = ?
                  GROUP BY tagihan_id', [(int) $siswa['id'], $tahunId]) as $b) {
        $bayar[(int) $b['tagihan_id']] = ['jml' => (int) $b['jml'], 'kali' => (int) $b['kali']];
    }
    $keluar = [];
    foreach ($tagihan as $t) {
        $id = (int) $t['id'];
        $tk = yys_tk_row($id, $kelasId, $tahunId);
        // Tagihan khusus putra/putri hanya berlaku bagi siswa yang sesuai sasarannya.
        $cocok = yys_sasaran_cocok($tk['sasaran'], (string) ($siswa['jenis_kelamin'] ?? ''));
        $nominal = $cocok ? (int) $tk['nominal'] : 0;
        $terbayar = (int) ($bayar[$id]['jml'] ?? 0);
        $sisa = max(0, $nominal - $terbayar);
        $status = $nominal <= 0 ? 'belum' : ($sisa <= 0 ? 'lunas' : ($terbayar > 0 ? 'sebagian' : 'belum'));
        $keluar[] = [
            'tagihan_id' => $id,
            'nama'       => (string) $t['nama'],
            'nominal'    => $nominal,
            'terbayar'   => $terbayar,
            'sisa'       => $sisa,
            'kali'       => (int) ($bayar[$id]['kali'] ?? 0),
            'status'     => $status,
            'ada'        => $nominal > 0,
            'sasaran'    => (string) $tk['sasaran'],
            'nominal_aturan' => (int) $tk['nominal'],
            // diatur tapi TIDAK berlaku bagi siswa ini (mis. tagihan putri untuk siswa putra)
            'tidak_berlaku' => $tk['nominal'] > 0 && !$cocok,
        ];
    }
    return $keluar;
}

/** Ringkasan tagihan seorang siswa (dipakai kwitansi & halaman pembayaran). */
function yys_siswa_tagihan_ringkas(array $siswa, int $tahunId): array
{
    $r = ['nominal' => 0, 'terbayar' => 0, 'sisa' => 0, 'lunas' => 0, 'baris' => 0];
    foreach (yys_tagihan_siswa($siswa, $tahunId) as $t) {
        if (!$t['ada']) {
            continue;
        }
        $r['nominal']   += (int) $t['nominal'];
        $r['terbayar']  += (int) $t['terbayar'];
        $r['sisa']      += (int) $t['sisa'];
        $r['baris']++;
        if ($t['status'] === 'lunas') {
            $r['lunas']++;
        }
    }
    return $r;
}

/** Jumlah terbayar seorang siswa untuk satu tagihan pada satu tahun ajaran. */
function yys_terbayar(int $siswaId, int $tagihanId, int $tahunId): int
{
    return (int) val('SELECT COALESCE(SUM(jumlah), 0) FROM yys_pembayaran
                      WHERE siswa_id = ? AND tagihan_id = ? AND tahun_id = ?', [$siswaId, $tagihanId, $tahunId]);
}

// ------------------------------------------------------------------ transaksi pembayaran

function yys_pembayaran_filter(): array
{
    $f = [
        'cari'    => trim((string) ($_GET['cari'] ?? '')),
        'kelas'   => (int) ($_GET['kelas'] ?? 0),
        'tagihan' => (int) ($_GET['tagihan'] ?? 0),
        'tahun'   => (int) ($_GET['tahun'] ?? 0),
        'metode'  => trim((string) ($_GET['metode'] ?? '')),
        'dari'    => (string) (tgl_ok($_GET['dari'] ?? '') ?? ''),
        'sampai'  => (string) (tgl_ok($_GET['sampai'] ?? '') ?? ''),
    ];
    if (!isset(YYS_METODE[$f['metode']])) {
        $f['metode'] = '';
    }
    if ($f['kelas'] > 0 && !yys_kelas_by_id($f['kelas'])) {
        $f['kelas'] = 0;
    }
    if ($f['tagihan'] > 0 && !yys_tagihan_by_id($f['tagihan'])) {
        $f['tagihan'] = 0;
    }
    if ($f['tahun'] > 0 && !yys_tahun_by_id($f['tahun'])) {
        $f['tahun'] = 0;
    }
    if ($f['dari'] !== '' && $f['sampai'] !== '' && $f['dari'] > $f['sampai']) {
        [$f['dari'], $f['sampai']] = [$f['sampai'], $f['dari']];
    }
    return $f;
}

function yys_pembayaran_where(array $f, string $alias = 'p'): array
{
    $w = ['1 = 1'];
    $p = [];
    if ($f['cari'] !== '') {
        $w[] = '(' . $alias . '.siswa_nama LIKE ? OR ' . $alias . '.keterangan LIKE ? OR ' . $alias . '.tagihan_nama LIKE ?)';
        $k = '%' . $f['cari'] . '%';
        array_push($p, $k, $k, $k);
    }
    if ((int) $f['kelas'] > 0) {
        $w[] = $alias . '.kelas_id = ?';
        $p[] = (int) $f['kelas'];
    }
    if ((int) $f['tagihan'] > 0) {
        $w[] = $alias . '.tagihan_id = ?';
        $p[] = (int) $f['tagihan'];
    }
    if ((int) $f['tahun'] > 0) {
        $w[] = $alias . '.tahun_id = ?';
        $p[] = (int) $f['tahun'];
    }
    if ($f['metode'] !== '') {
        $w[] = $alias . '.metode = ?';
        $p[] = $f['metode'];
    }
    if ($f['dari'] !== '') {
        $w[] = $alias . '.tanggal >= ?';
        $p[] = $f['dari'];
    }
    if ($f['sampai'] !== '') {
        $w[] = $alias . '.tanggal <= ?';
        $p[] = $f['sampai'];
    }
    return [implode(' AND ', $w), $p];
}

function yys_pembayaran_list(array $f, int $limit = 0): array
{
    [$w, $p] = yys_pembayaran_where($f);
    $sql = 'SELECT p.* FROM yys_pembayaran p WHERE ' . $w . ' ORDER BY p.tanggal DESC, p.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return all($sql, $p);
}

function yys_pembayaran_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_pembayaran WHERE id = ?', [$id]);
}

function yys_pembayaran_ringkas(array $f): array
{
    [$w, $p] = yys_pembayaran_where($f);
    $r = one('SELECT COUNT(*) AS baris, COALESCE(SUM(p.jumlah),0) AS total,
                     SUM(CASE WHEN p.metode = \'cash\' THEN 1 ELSE 0 END) AS cash,
                     SUM(CASE WHEN p.metode = \'cicilan\' THEN 1 ELSE 0 END) AS cicilan,
                     COUNT(DISTINCT p.siswa_id) AS siswa
              FROM yys_pembayaran p WHERE ' . $w, $p);
    return [
        'baris'   => (int) ($r['baris'] ?? 0),
        'total'   => (int) ($r['total'] ?? 0),
        'cash'    => (int) ($r['cash'] ?? 0),
        'cicilan' => (int) ($r['cicilan'] ?? 0),
        'siswa'   => (int) ($r['siswa'] ?? 0),
    ];
}

/** Nomor kwitansi pembayaran (deterministik dari id & tanggal). */
/**
 * Nomor kwitansi sebuah pembayaran.
 * Sejak v1.4.0 nomor disimpan pada kolom `grup` sehingga BEBERAPA tagihan yang dibayar bersamaan
 * memakai SATU nomor (satu kwitansi). Baris lama (tanpa grup) tetap memakai penomoran dari id.
 */
function yys_no_kwitansi(array $p): string
{
    $g = trim((string) ($p['grup'] ?? ''));
    if ($g !== '') {
        return $g;
    }
    $ts = strtotime((string) $p['tanggal']);
    return 'KW/' . ($ts ? date('Y', $ts) : date('Y')) . '/' . str_pad((string) (int) $p['id'], 5, '0', STR_PAD_LEFT);
}

/** Nomor kwitansi BARU untuk sebuah tanggal (urut per tahun, 5 digit). */
function yys_kwitansi_nomor_baru(string $tanggal): string
{
    $ts = strtotime($tanggal);
    $tahun = $ts ? date('Y', $ts) : date('Y');
    $prefix = 'KW/' . $tahun . '/';
    $awal = strlen($prefix) + 1;          // posisi awal nomor urut (1-indexed pada SQLite)
    $panjang = 5;                          // nomor urut 5 digit: 00001
    // 🚨 JEBAKAN YANG SUDAH MENGGIGIT (v1.4.0–v1.5.1): nomor berikutnya dihitung dari
    // COUNT(DISTINCT grup) + 1. Karena nomor yang dihasilkan BENTROK dengan nomor yang sudah ada,
    // baris baru ikut masuk ke grup LAMA sehingga jumlah grup tidak pernah bertambah — akibatnya
    // SEMUA pembayaran berikutnya memakai nomor yang sama (di aplikasi live: 18 baris menumpuk
    // pada satu kwitansi KW/2026/00011). Sekarang nomor diambil dari NOMOR TERBESAR yang sudah ada.
    // ⚠️ JANGAN menambah syarat `length(grup) = ?` di sini: PDO mengikat angkanya sebagai TEKS
    // sehingga SQLite membandingkan INTEGER (hasil length) dengan TEXT dan hasilnya SELALU salah
    // (perbandingan INTEGER vs TEXT tidak dikonversi) — akibatnya MAX selalu 0 dan nomor kembali
    // dari awal. Pola LIKE 'KW/<tahun>/_____' SUDAH menjamin panjangnya 5 digit, jadi cukup itu.
    $maks = (int) val('SELECT COALESCE(MAX(CAST(substr(grup, ?) AS INTEGER)), 0)
                       FROM yys_pembayaran
                       WHERE grup LIKE ?',
        [$awal, $prefix . str_repeat('_', $panjang)]);

    $nomor = $prefix . str_pad((string) ($maks + 1), $panjang, '0', STR_PAD_LEFT);
    // Jaring pengaman: lewati nomor yang sudah terpakai (mis. format nomor lama yang bukan 5 digit).
    $coba = 0;
    while ($coba < 5000 && yys_kwitansi_baris($nomor)) {
        $maks++;
        $nomor = $prefix . str_pad((string) ($maks + 1), $panjang, '0', STR_PAD_LEFT);
        $coba++;
    }
    return $nomor;
}

/**
 * Seluruh pembayaran pada SATU kwitansi (satu grup).
 *
 * @return array<int,array<string,mixed>>
 */
function yys_kwitansi_baris(string $grup): array
{
    $g = trim($grup);
    if ($g === '') {
        return [];
    }
    return all('SELECT * FROM yys_pembayaran WHERE grup = ? ORDER BY id ASC', [$g]);
}

/**
 * Nomor kwitansi yang dipakai beberapa baris sekaligus (untuk cetak massal).
 *
 * @param array<int,int|string> $ids id pembayaran ATAU nomor kwitansi
 * @return array<int,string> nomor kwitansi unik, urut sesuai permintaan
 */
function yys_kwitansi_nomor_dari_ids(array $ids): array
{
    $keluar = [];
    foreach ($ids as $id) {
        $id = trim((string) $id);
        if ($id === '') {
            continue;
        }
        if (preg_match('/^\d+$/', $id) === 1) {
            $p = yys_pembayaran_by_id((int) $id);
            if ($p) {
                $no = yys_no_kwitansi($p);
            } else {
                continue;
            }
        } else {
            $no = $id;   // sudah berupa nomor kwitansi
        }
        if (!in_array($no, $keluar, true) && yys_kwitansi_baris($no)) {
            $keluar[] = $no;
        }
    }
    return $keluar;
}

// ------------------------------------------------------------------ setoran ke yayasan

function yys_setor_filter(): array
{
    $f = [
        'cari'     => trim((string) ($_GET['cari'] ?? '')),
        'kelompok' => trim((string) ($_GET['kelompok'] ?? '')),
        'dari'     => (string) (tgl_ok($_GET['dari'] ?? '') ?? ''),
        'sampai'   => (string) (tgl_ok($_GET['sampai'] ?? '') ?? ''),
    ];
    if (!yys_kelompok_sah($f['kelompok'])) {
        $f['kelompok'] = '';
    }
    if ($f['dari'] !== '' && $f['sampai'] !== '' && $f['dari'] > $f['sampai']) {
        [$f['dari'], $f['sampai']] = [$f['sampai'], $f['dari']];
    }
    return $f;
}

function yys_setor_where(array $f, string $alias = 's'): array
{
    $w = ['1 = 1'];
    $p = [];
    if (yys_kelompok_sah($f['kelompok'] ?? '')) {
        $w[] = $alias . '.kelompok = ?';
        $p[] = $f['kelompok'];
    }
    if ($f['cari'] !== '') {
        $w[] = '(' . $alias . '.keterangan LIKE ? OR ' . $alias . '.penerima LIKE ? OR ' . $alias . '.petugas LIKE ?)';
        $k = '%' . $f['cari'] . '%';
        array_push($p, $k, $k, $k);
    }
    if ($f['dari'] !== '') {
        $w[] = $alias . '.tanggal >= ?';
        $p[] = $f['dari'];
    }
    if ($f['sampai'] !== '') {
        $w[] = $alias . '.tanggal <= ?';
        $p[] = $f['sampai'];
    }
    return [implode(' AND ', $w), $p];
}

function yys_setor_list(array $f, int $limit = 0): array
{
    [$w, $p] = yys_setor_where($f);
    $sql = 'SELECT s.* FROM yys_setor s WHERE ' . $w . ' ORDER BY s.tanggal DESC, s.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return all($sql, $p);
}

function yys_setor_by_id(?int $id): ?array
{
    if ($id === null || $id <= 0) {
        return null;
    }
    return one('SELECT * FROM yys_setor WHERE id = ?', [$id]);
}

function yys_setor_ringkas(array $f = []): array
{
    $f = $f ?: ['cari' => '', 'kelompok' => '', 'dari' => '', 'sampai' => ''];
    [$w, $p] = yys_setor_where($f);
    $r = one('SELECT COUNT(*) AS baris, COALESCE(SUM(s.jumlah),0) AS total FROM yys_setor s WHERE ' . $w, $p);
    return ['baris' => (int) ($r['baris'] ?? 0), 'total' => (int) ($r['total'] ?? 0)];
}

/** Nomor bukti setoran. */
function yys_no_setor(array $s): string
{
    $ts = strtotime((string) $s['tanggal']);
    return 'ST/' . ($ts ? date('Y', $ts) : date('Y')) . '/' . str_pad((string) (int) $s['id'], 5, '0', STR_PAD_LEFT);
}

// ------------------------------------------------------------------ saldo & rekap

/** Saldo kas bendahara yayasan = seluruh penerimaan tagihan - setoran ke yayasan. */
/**
 * Saldo bendahara.
 *   yys_saldo()            -> SELURUH dana (semua kelompok) — dipakai ringkasan total
 *   yys_saldo('yayasan')   -> penerimaan kelompok yayasan dikurangi setorannya
 *   yys_saldo('madrasah')  -> penerimaan kelompok madrasah dikurangi setorannya
 */
function yys_saldo(?string $kelompok = null): int
{
    $d = yys_dana_kelompok();
    if ($kelompok !== null && yys_kelompok_sah($kelompok)) {
        return (int) $d[$kelompok]['saldo'];
    }
    $total = 0;
    foreach ($d as $v) {
        $total += (int) $v['saldo'];
    }
    return $total;
}

/** Saldo yang tersedia untuk disetorkan pada satu kelompok dana. */
function yys_saldo_kelompok(string $kelompok): int
{
    return yys_saldo($kelompok);
}

function yys_total_penerimaan(array $f = []): int
{
    if (!$f) {
        return (int) val('SELECT COALESCE(SUM(jumlah), 0) FROM yys_pembayaran');
    }
    [$w, $p] = yys_pembayaran_where($f);
    return (int) val('SELECT COALESCE(SUM(p.jumlah),0) FROM yys_pembayaran p WHERE ' . $w, $p);
}

/**
 * Rekap ketercapaian pembayaran per JENIS TAGIHAN.
 * @return array<int,array<string,mixed>>
 */
function yys_rekap_jenis(int $tahunId, int $kelasId = 0): array
{
    $wKelas = $kelasId > 0 ? ' AND s.kelas_id = ' . (int) $kelasId : '';
    $keluar = [];
    foreach (yys_tagihan_list(true) as $t) {
        $tid = (int) $t['id'];
        // Potensi = Σ (nominal × jumlah siswa aktif kelas itu yang memenuhi sasaran).
        $wK = $kelasId > 0 ? ' AND tk.kelas_id = ' . (int) $kelasId : '';
        $potensi = 0;
        foreach (all('SELECT tk.kelas_id, tk.nominal, tk.sasaran FROM yys_tagihan_kelas tk
                      WHERE tk.tagihan_id = ? AND tk.tahun_id = ? AND tk.nominal > 0' . $wK, [$tid, $tahunId]) as $tk) {
            $potensi += (int) $tk['nominal'] * yys_siswa_sasaran_jumlah((int) $tk['kelas_id'], (string) $tk['sasaran']);
        }
        $terbayar = (int) val('SELECT COALESCE(SUM(p.jumlah), 0) FROM yys_pembayaran p
                               JOIN yys_siswa s ON s.id = p.siswa_id
                               WHERE p.tagihan_id = ? AND p.tahun_id = ? AND s.aktif = 1 AND s.status = \'aktif\'' . $wKelas,
            [$tid, $tahunId]);
        $siswaBayar = (int) val('SELECT COUNT(DISTINCT p.siswa_id) FROM yys_pembayaran p
                                 JOIN yys_siswa s ON s.id = p.siswa_id
                                 WHERE p.tagihan_id = ? AND p.tahun_id = ? AND s.aktif = 1 AND s.status = \'aktif\'' . $wKelas,
            [$tid, $tahunId]);
        // Jumlah siswa yang SESUAI SASARAN untuk tagihan ini (per kelas, lalu dijumlahkan).
        $siswaAda = 0;
        foreach (all('SELECT tk.kelas_id, tk.sasaran FROM yys_tagihan_kelas tk
                      WHERE tk.tagihan_id = ? AND tk.tahun_id = ? AND tk.nominal > 0' . $wK, [$tid, $tahunId]) as $tk) {
            $siswaAda += yys_siswa_sasaran_jumlah((int) $tk['kelas_id'], (string) $tk['sasaran']);
        }
        $keluar[] = [
            'tagihan_id' => $tid,
            'nama'       => (string) $t['nama'],
            'potensi'    => $potensi,
            'terbayar'   => $terbayar,
            'sisa'       => max(0, $potensi - $terbayar),
            'persen'     => $potensi > 0 ? (float) round($terbayar / $potensi * 100, 1) : 0.0,
            'siswa'      => $siswaAda,
            'siswa_bayar' => $siswaBayar,
            'sasaran'    => yys_sasaran_ringkas($tid, $tahunId),
        ];
    }
    return $keluar;
}

/**
 * Rekap tagihan PER SISWA (seluruh tagihan aktif pada satu tahun ajaran).
 * @return array<int,array<string,mixed>>
 */
function yys_rekap_siswa(int $tahunId, int $kelasId = 0, string $status = '', string $cari = ''): array
{
    $w = ['s.aktif = 1', 's.status = \'aktif\''];
    $p = [];
    if ($kelasId > 0) {
        $w[] = 's.kelas_id = ?';
        $p[] = $kelasId;
    }
    if ($cari !== '') {
        $w[] = '(s.nama LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ?)';
        $k = '%' . $cari . '%';
        array_push($p, $k, $k, $k);
    }
    $siswa = all('SELECT s.* FROM yys_siswa s WHERE ' . implode(' AND ', $w) . '
                  ORDER BY (SELECT k.urutan FROM yys_kelas k WHERE k.id = s.kelas_id) ASC, s.nama ASC, s.id ASC', $p);

    $keluar = [];
    foreach ($siswa as $s) {
        $baris = yys_tagihan_siswa($s, $tahunId);
        $nominal = 0;
        $terbayar = 0;
        $rinci = [];
        foreach ($baris as $b) {
            if (!$b['ada']) {
                continue;
            }
            $nominal += (int) $b['nominal'];
            $terbayar += (int) $b['terbayar'];
            $rinci[] = $b;
        }
        $sisa = max(0, $nominal - $terbayar);
        $st = $nominal <= 0 ? 'belum' : ($sisa <= 0 ? 'lunas' : ($terbayar > 0 ? 'sebagian' : 'belum'));
        if ($status !== '' && $st !== $status) {
            continue;
        }
        $keluar[] = [
            'siswa'     => $s,
            'kelas_id'  => (int) $s['kelas_id'],
            'kelas'     => yys_kelas_nama((int) $s['kelas_id']),
            'nominal'   => $nominal,
            'terbayar'  => $terbayar,
            'sisa'      => $sisa,
            'status'    => $st,
            'rinci'     => $rinci,
        ];
    }
    return $keluar;
}

/** Rekap ketercapaian per KELAS pada satu tahun ajaran. */
function yys_rekap_kelas(int $tahunId): array
{
    $keluar = [];
    foreach (yys_kelas_list() as $k) {
        $kid = (int) $k['id'];
        // Potensi kelas ini = Σ (nominal × jumlah siswa aktif kelas ini yang memenuhi sasaran tagihan).
        $potensi = 0;
        foreach (all('SELECT tk.nominal, tk.sasaran FROM yys_tagihan_kelas tk
                      JOIN yys_tagihan t ON t.id = tk.tagihan_id AND t.aktif = 1
                      WHERE tk.kelas_id = ? AND tk.tahun_id = ? AND tk.nominal > 0', [$kid, $tahunId]) as $tk) {
            $potensi += (int) $tk['nominal'] * yys_siswa_sasaran_jumlah($kid, (string) $tk['sasaran']);
        }
        $terbayar = (int) val('SELECT COALESCE(SUM(p.jumlah), 0) FROM yys_pembayaran p
                               JOIN yys_siswa s ON s.id = p.siswa_id
                               WHERE s.kelas_id = ? AND p.tahun_id = ? AND s.aktif = 1 AND s.status = \'aktif\'',
            [$kid, $tahunId]);
        $siswa = (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ? AND aktif = 1 AND status = \'aktif\'', [$kid]);
        if ($siswa === 0 && $potensi === 0) {
            continue;
        }
        $keluar[] = [
            'kelas_id' => $kid,
            'kelas'    => (string) $k['nama'],
            'siswa'    => $siswa,
            'potensi'  => $potensi,
            'terbayar' => $terbayar,
            'sisa'     => max(0, $potensi - $terbayar),
            'persen'   => $potensi > 0 ? (float) round($terbayar / $potensi * 100, 1) : 0.0,
        ];
    }
    return $keluar;
}

/**
 * TUNGGAKAN: daftar siswa yang BELUM LUNAS pada tiap jenis pembayaran (tagihan) — permintaan pemilik
 * ("mendeteksi tagihan per jenis pembayaran dengan menampilkan nama siswa yang belum lunas pada
 * setiap jenis pembayaran sesuai target yang telah diseting").
 *
 * Hanya tagihan yang BERLAKU bagi siswa yang dihitung (nominal diatur untuk kelasnya DAN sasaran
 * tagihan cocok dengan jenis kelamin siswa) — memakai `yys_tagihan_siswa()` sebagai satu-satunya
 * sumber perhitungan, sehingga hasilnya sama dengan kartu tagihan & kwitansi siswa.
 *
 * @param string $status '' = semua yang belum lunas | 'belum' (belum bayar sama sekali) | 'sebagian'
 * @return array{baris:array<int,array<string,mixed>>,per_tagihan:array<int,array<string,mixed>>,
 *               siswa:int,sisa:int,tagihan:int,siswa_bermasalah:int}
 */
function yys_tunggakan(int $tahunId, int $tagihanId = 0, int $kelasId = 0, string $status = '', string $cari = ''): array
{
    if (!in_array($status, ['belum', 'sebagian'], true)) {
        $status = '';   // nilai lain (termasuk 'lunas') = semua yang belum lunas
    }
    $tagihanPilih = $tagihanId > 0 ? yys_tagihan_by_id($tagihanId) : null;

    $w = ['s.aktif = 1', 's.status = \'aktif\''];
    $p = [];
    if ($kelasId > 0) {
        $w[] = 's.kelas_id = ?';
        $p[] = $kelasId;
    }
    if (trim($cari) !== '') {
        $w[] = '(s.nama LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ?)';
        $k = '%' . trim($cari) . '%';
        array_push($p, $k, $k, $k);
    }
    $siswaList = all('SELECT s.*, k.nama AS kelas_nama, k.urutan AS kelas_urutan
                      FROM yys_siswa s LEFT JOIN yys_kelas k ON k.id = s.kelas_id
                      WHERE ' . implode(' AND ', $w) . '
                      ORDER BY k.urutan ASC, k.nama ASC, s.nama ASC, s.id ASC', $p);

    $baris = [];
    $perTagihan = [];
    $siswaBelum = [];
    $sisaTotal = 0;
    $siswaBermasalah = 0;

    foreach ($siswaList as $s) {
        $punyaTunggakan = false;
        foreach (yys_tagihan_siswa($s, $tahunId) as $t) {
            if (!$t['ada'] || (int) $t['sisa'] <= 0) {
                continue;   // tidak berlaku / sudah lunas
            }
            if ($tagihanPilih && (int) $t['tagihan_id'] !== (int) $tagihanPilih['id']) {
                continue;
            }
            $st = (string) $t['status'];   // 'belum' | 'sebagian'
            if ($status !== '' && $st !== $status) {
                continue;
            }
            $tid = (int) $t['tagihan_id'];
            $baris[] = [
                'tagihan_id'   => $tid,
                'tagihan'      => (string) $t['nama'],
                'siswa_id'     => (int) $s['id'],
                'siswa'        => (string) $s['nama'],
                'nis'          => (string) ($s['nis'] ?? ''),
                'nisn'         => (string) ($s['nisn'] ?? ''),
                'jenis_kelamin' => (string) ($s['jenis_kelamin'] ?? ''),
                'kelas'        => (string) ($s['kelas_nama'] ?? '-'),
                'kelas_urutan' => (int) ($s['kelas_urutan'] ?? 0),
                'sasaran'      => (string) ($t['sasaran'] ?? 'semua'),
                'nominal'      => (int) $t['nominal'],
                'terbayar'     => (int) $t['terbayar'],
                'sisa'         => (int) $t['sisa'],
                'status'       => $st,
                'wali'         => (string) ($s['nama_wali'] ?? ''),
            ];
            if (!isset($perTagihan[$tid])) {
                $perTagihan[$tid] = ['tagihan_id' => $tid, 'nama' => (string) $t['nama'], 'sasaran' => (string) ($t['sasaran'] ?? 'semua'),
                    'siswa' => 0, 'sisa' => 0];
            }
            $perTagihan[$tid]['siswa']++;
            $perTagihan[$tid]['sisa'] += (int) $t['sisa'];
            $sisaTotal += (int) $t['sisa'];
            $siswaBelum[(int) $s['id']] = true;
            $punyaTunggakan = true;
        }
        if ($punyaTunggakan) {
            $siswaBermasalah++;
        }
    }

    // urutkan: jenis tagihan (sesuai urutan menu), lalu kelas, lalu nama siswa
    $urutTagihan = [];
    foreach (yys_tagihan_list() as $i => $t) {
        $urutTagihan[(int) $t['id']] = $i;
    }
    usort($baris, static function ($a, $b) use ($urutTagihan) {
        $oa = $urutTagihan[$a['tagihan_id']] ?? 999;
        $ob = $urutTagihan[$b['tagihan_id']] ?? 999;
        if ($oa !== $ob) {
            return $oa <=> $ob;
        }
        if ($a['kelas_urutan'] !== $b['kelas_urutan']) {
            return $a['kelas_urutan'] <=> $b['kelas_urutan'];
        }
        return strcasecmp($a['siswa'], $b['siswa']);
    });
    // ringkasan per tagihan mengikuti urutan yang sama
    $perTagihanUrut = [];
    foreach ($urutTagihan as $tid => $_) {
        if (isset($perTagihan[$tid])) {
            $perTagihanUrut[] = $perTagihan[$tid];
        }
    }
    foreach ($perTagihan as $tid => $r) {
        if (!isset($urutTagihan[$tid])) {
            $perTagihanUrut[] = $r;
        }
    }

    return [
        'baris'       => $baris,
        'per_tagihan' => $perTagihanUrut,
        'siswa'       => count($siswaBelum),
        'sisa'        => $sisaTotal,
        'tagihan'     => count($perTagihanUrut),
        'siswa_bermasalah' => $siswaBermasalah,
    ];
}

/** Ringkasan umum modul yayasan untuk satu tahun ajaran. */
function yys_ringkas(int $tahunId): array
{
    $potensi = yys_tagihan_potensi($tahunId);
    $terbayar = (int) val('SELECT COALESCE(SUM(p.jumlah), 0) FROM yys_pembayaran p
                           JOIN yys_siswa s ON s.id = p.siswa_id
                           WHERE p.tahun_id = ? AND s.aktif = 1 AND s.status = \'aktif\'', [$tahunId]);
    $dana = yys_dana_kelompok();
    return [
        'potensi'    => $potensi,
        'terbayar'   => $terbayar,
        'sisa'       => max(0, $potensi - $terbayar),
        'persen'     => $potensi > 0 ? (float) round($terbayar / $potensi * 100, 1) : 0.0,
        'siswa'      => yys_siswa_aktif_jumlah(),
        'tagihan'    => count(yys_tagihan_list(true)),
        'setor'      => (int) val('SELECT COALESCE(SUM(jumlah), 0) FROM yys_setor'),
        'saldo'      => yys_saldo(),
        'dana'       => $dana,
    ];
}

function yys_status_label(string $s): string
{
    return YYS_STATUS[$s] ?? 'Belum Bayar';
}

function yys_status_pil(string $s): string
{
    return $s === 'lunas' ? 'pill-ok' : ($s === 'sebagian' ? 'pill-warn' : 'pill-gray');
}

function yys_metode_label(?string $m): string
{
    return YYS_METODE[(string) $m] ?? 'Cash';
}

/** Tahun ajaran dari sebuah tanggal (periode 1 Juli – 30 Juni) — dipakai impor/tampilan. */
function yys_ta_dari_tanggal(string $ymd): string
{
    $ts = strtotime($ymd);
    $y = (int) date('Y', $ts ?: time());
    $m = (int) date('n', $ts ?: time());
    return $m >= 7 ? $y . '/' . ($y + 1) : ($y - 1) . '/' . $y;
}
