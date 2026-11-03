<?php
/**
 * Lapisan database (SQLite via PDO): skema, migrasi, dan data awal aplikasi PORTAL BENDAHARA.
 *
 * Tabel utama:
 *   users            -> akun Super Admin + akun bendahara (per fitur: madrasah / yayasan)
 *   lembaga          -> identitas lembaga PER FITUR (kop dokumen cetak)
 *   app_pengaturan   -> pengaturan tingkat aplikasi (tautan e-BOS, judul & keterangan kartu depan)
 *   mdr_transaksi    -> Bendahara Madrasah: pemasukan & pengeluaran
 *   mdr_hutang       -> Bendahara Madrasah: hutang & piutang
 *   yys_kelas        -> Bendahara Yayasan: kelas
 *   yys_tahun        -> Bendahara Yayasan: tahun ajaran
 *   yys_siswa        -> Bendahara Yayasan: data siswa (manual / impor dari e-GURU)
 *   yys_tagihan      -> Bendahara Yayasan: jenis tagihan/pembayaran
 *   yys_tagihan_kelas-> Bendahara Yayasan: nominal tagihan PER KELAS per tahun ajaran
 *   yys_pembayaran   -> Bendahara Yayasan: transaksi pembayaran siswa (cash / cicilan)
 *   yys_setor        -> Bendahara Yayasan: setoran bendahara ke yayasan
 *
 * Catatan penting: ensure_schema() dipanggil pada setiap request dan SELURUH isinya dibungkus
 * SATU transaksi (BEGIN IMMEDIATE) — tanpa itu setiap statement idempoten (termasuk yang tidak
 * mengubah apa pun) membayar satu fsync sehingga halaman menjadi lambat.
 *
 * Penanda `data/.schema_ok` bisa saja LEBIH BARU daripada isi basis data, sehingga selain nomor
 * versi diperiksa juga SCHEMA_KOLOM_WAJIB + SCHEMA_TABEL_WAJIB (skema_terkini()) supaya basis
 * data dapat memulihkan diri sendiri.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

const SCHEMA_VERSION = '4';

/**
 * Kolom yang WAJIB ada pada tiap tabel. Setiap kali menambah kolom lewat db_add_column(),
 * daftarkan juga di sini. Nilainya boleh berupa daftar nama kolom.
 */
const SCHEMA_KOLOM_WAJIB = [
    'users'             => ['fitur', 'role', 'foto', 'telepon', 'login_terakhir'],
    'lembaga'           => ['fitur', 'jenis', 'logo'],
    'app_pengaturan'    => ['nilai'],
    'mdr_transaksi'     => ['jenis', 'jumlah', 'kategori'],
    'mdr_hutang'        => ['jenis', 'status'],
    'yys_kelas'         => ['nama', 'aktif'],
    'yys_tahun'         => ['nama', 'aktif'],
    'yys_siswa'         => ['nis', 'nama', 'kelas_id', 'status', 'aktif'],
    'yys_tagihan'       => ['nama', 'aktif', 'kelompok'],
    'yys_tagihan_kelas' => ['tagihan_id', 'kelas_id', 'tahun_id', 'nominal', 'sasaran'],
    'yys_pembayaran'    => ['siswa_id', 'tagihan_id', 'jumlah', 'metode', 'grup'],
    'yys_setor'         => ['tanggal', 'jumlah', 'kelompok'],
];

/** Tabel yang WAJIB ada (menangkap keadaan "penanda mendahului tabel"). */
const SCHEMA_TABEL_WAJIB = [
    'users', 'lembaga', 'app_pengaturan',
    'mdr_transaksi', 'mdr_hutang',
    'yys_kelas', 'yys_tahun', 'yys_siswa', 'yys_tagihan', 'yys_tagihan_kelas',
    'yys_pembayaran', 'yys_setor',
];

/** Jenis tagihan bawaan (contoh dari pemilik; dapat diubah/dihapus dari aplikasi). */
const YYS_TAGIHAN_BAWAAN = ['Registrasi', 'Map Raport', 'Trening Putra', 'Trening Putri', 'Program Tahunan', 'Infaq'];

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = dirname(DB_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA synchronous = NORMAL');

    ensure_schema($pdo);

    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function val(string $sql, array $params = [], $default = null)
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? $default : $v;
}

function db_has_column(PDO $pdo, string $table, string $column): bool
{
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')') as $r) {
        if (strcasecmp((string) $r['name'], $column) === 0) {
            return true;
        }
    }
    return false;
}

/** Tambah kolom bila belum ada (untuk basis data yang sudah terisi data). */
function db_add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!db_has_column($pdo, $table, $column)) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }
}

/**
 * Kelompok dana sebuah jenis tagihan dilihat dari NAMANYA — dipakai saat MENYEMAI jenis tagihan
 * bawaan pada instalasi baru supaya Prota & Infaq langsung berkelompok 'yayasan'
 * (permintaan pemilik: uang Prota & Infaq disetorkan ke yayasan, tagihan lain jadi saldo madrasah).
 * Sesudah itu kelompok dana diatur bendahara pada menu Jenis Tagihan dan TIDAK ditimpa migrasi.
 */
function db_kelompok_tagihan(string $nama): string
{
    $n = strtolower(trim($nama));
    foreach (['prota', 'program tahunan', 'infaq', 'infak'] as $cocok) {
        if (strpos($n, $cocok) !== false) {
            return 'yayasan';
        }
    }
    return 'madrasah';
}

/** Nilai kolom pertama dari satu query (dipakai di dalam migrasi/seed). */
function db_val(PDO $pdo, string $sql, array $params = [])
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function db_table_ada(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare('SELECT name FROM sqlite_master WHERE type = \'table\' AND name = ?');
    $st->execute([$table]);
    return $st->fetchColumn() !== false;
}

/**
 * SELURUH pernyataan pembentuk skema. Nilai teks memakai KUTIP TUNGGAL
 * (jangan kutip ganda: SQLite bisa membacanya sebagai NAMA KOLOM).
 */
function db_skema(): array
{
    return [
        // ------- akun: Super Admin + bendahara tiap fitur -------
        'users' => 'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fitur TEXT NOT NULL DEFAULT \'madrasah\',
            role TEXT NOT NULL DEFAULT \'bendahara\',
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            nama TEXT NOT NULL DEFAULT \'\',
            telepon TEXT,
            foto TEXT,
            aktif INTEGER NOT NULL DEFAULT 1,
            login_terakhir TEXT,
            dibuat TEXT,
            diubah TEXT
        )',

        // ------- identitas lembaga PER FITUR (madrasah / yayasan) -------
        'lembaga' => 'CREATE TABLE IF NOT EXISTS lembaga (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fitur TEXT NOT NULL DEFAULT \'madrasah\',
            nama TEXT NOT NULL DEFAULT \'\',
            jenis TEXT NOT NULL DEFAULT \'umum\',
            alamat TEXT, desa TEXT, kecamatan TEXT, kabupaten TEXT, provinsi TEXT,
            npsn TEXT, nsm TEXT,
            telepon TEXT, email TEXT, website TEXT,
            kepala TEXT, nip_kepala TEXT,
            bendahara TEXT, nip_bendahara TEXT,
            logo TEXT,
            dibuat TEXT, diubah TEXT
        )',

        // ------- pengaturan tingkat aplikasi (kunci -> nilai) -------
        'app_pengaturan' => 'CREATE TABLE IF NOT EXISTS app_pengaturan (
            kunci TEXT PRIMARY KEY,
            nilai TEXT NOT NULL DEFAULT \'\',
            diubah TEXT
        )',

        // ------- Bendahara Madrasah: transaksi pemasukan & pengeluaran -------
        'mdr_transaksi' => 'CREATE TABLE IF NOT EXISTS mdr_transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal TEXT NOT NULL,
            jenis TEXT NOT NULL DEFAULT \'pemasukan\',
            kategori TEXT NOT NULL DEFAULT \'madrasah\',
            keterangan TEXT NOT NULL DEFAULT \'\',
            jumlah INTEGER NOT NULL DEFAULT 0,
            dibuat TEXT,
            diubah TEXT
        )',

        // ------- Bendahara Madrasah: hutang & piutang -------
        'mdr_hutang' => 'CREATE TABLE IF NOT EXISTS mdr_hutang (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            jenis TEXT NOT NULL DEFAULT \'hutang\',
            pihak TEXT NOT NULL DEFAULT \'\',
            jumlah INTEGER NOT NULL DEFAULT 0,
            tanggal TEXT NOT NULL,
            keterangan TEXT,
            status TEXT NOT NULL DEFAULT \'belum\',
            lunas_pada TEXT,
            dibuat TEXT,
            diubah TEXT
        )',

        // ------- Bendahara Yayasan: kelas -------
        'yys_kelas' => 'CREATE TABLE IF NOT EXISTS yys_kelas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL DEFAULT \'\',
            tingkat TEXT,
            urutan INTEGER NOT NULL DEFAULT 0,
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT, diubah TEXT
        )',

        // ------- Bendahara Yayasan: tahun ajaran -------
        'yys_tahun' => 'CREATE TABLE IF NOT EXISTS yys_tahun (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL DEFAULT \'\',
            urutan INTEGER NOT NULL DEFAULT 0,
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT, diubah TEXT
        )',

        // ------- Bendahara Yayasan: data siswa -------
        'yys_siswa' => 'CREATE TABLE IF NOT EXISTS yys_siswa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nis TEXT, nisn TEXT,
            nama TEXT NOT NULL DEFAULT \'\',
            jenis_kelamin TEXT,
            kelas_id INTEGER REFERENCES yys_kelas(id) ON DELETE SET NULL,
            tempat_lahir TEXT, tanggal_lahir TEXT,
            nama_ayah TEXT, nama_ibu TEXT, nama_wali TEXT,
            telepon TEXT, alamat TEXT,
            tahun_id INTEGER,
            status TEXT NOT NULL DEFAULT \'aktif\',
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT, diubah TEXT
        )',

        // ------- Bendahara Yayasan: jenis tagihan/pembayaran -------
        'yys_tagihan' => 'CREATE TABLE IF NOT EXISTS yys_tagihan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL DEFAULT \'\',
            keterangan TEXT,
            kelompok TEXT NOT NULL DEFAULT \'madrasah\',
            urutan INTEGER NOT NULL DEFAULT 0,
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT, diubah TEXT
        )',

        // ------- Bendahara Yayasan: nominal tagihan PER KELAS per tahun ajaran -------
        'yys_tagihan_kelas' => 'CREATE TABLE IF NOT EXISTS yys_tagihan_kelas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tagihan_id INTEGER NOT NULL REFERENCES yys_tagihan(id) ON DELETE CASCADE,
            kelas_id INTEGER NOT NULL REFERENCES yys_kelas(id) ON DELETE CASCADE,
            tahun_id INTEGER NOT NULL DEFAULT 0,
            nominal INTEGER NOT NULL DEFAULT 0,
            sasaran TEXT NOT NULL DEFAULT \'semua\',
            diubah TEXT,
            UNIQUE (tagihan_id, kelas_id, tahun_id)
        )',

        // ------- Bendahara Yayasan: transaksi pembayaran siswa -------
        'yys_pembayaran' => 'CREATE TABLE IF NOT EXISTS yys_pembayaran (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            siswa_id INTEGER REFERENCES yys_siswa(id) ON DELETE CASCADE,
            siswa_nama TEXT,
            tagihan_id INTEGER REFERENCES yys_tagihan(id) ON DELETE SET NULL,
            tagihan_nama TEXT,
            kelas_id INTEGER,
            kelas_nama TEXT,
            tahun_id INTEGER NOT NULL DEFAULT 0,
            tahun_nama TEXT,
            tanggal TEXT NOT NULL,
            jumlah INTEGER NOT NULL DEFAULT 0,
            metode TEXT NOT NULL DEFAULT \'cash\',
            grup TEXT,
            keterangan TEXT,
            petugas_id INTEGER,
            petugas TEXT,
            dibuat TEXT, diubah TEXT
        )',

        // ------- Bendahara Yayasan: setoran ke yayasan -------
        'yys_setor' => 'CREATE TABLE IF NOT EXISTS yys_setor (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal TEXT NOT NULL,
            jumlah INTEGER NOT NULL DEFAULT 0,
            kelompok TEXT NOT NULL DEFAULT \'yayasan\',
            penerima TEXT,
            keterangan TEXT,
            petugas_id INTEGER,
            petugas TEXT,
            dibuat TEXT, diubah TEXT
        )',

        'idx_mdr_trx_tanggal'  => 'CREATE INDEX IF NOT EXISTS idx_mdr_trx_tanggal ON mdr_transaksi (tanggal, id)',
        'idx_mdr_trx_jenis'    => 'CREATE INDEX IF NOT EXISTS idx_mdr_trx_jenis ON mdr_transaksi (jenis, tanggal)',
        'idx_mdr_hutang_jenis' => 'CREATE INDEX IF NOT EXISTS idx_mdr_hutang_jenis ON mdr_hutang (jenis, tanggal, id)',
        'idx_mdr_hutang_st'    => 'CREATE INDEX IF NOT EXISTS idx_mdr_hutang_st ON mdr_hutang (status)',
        'idx_yys_siswa_kelas'  => 'CREATE INDEX IF NOT EXISTS idx_yys_siswa_kelas ON yys_siswa (kelas_id, nama)',
        'idx_yys_siswa_nama'   => 'CREATE INDEX IF NOT EXISTS idx_yys_siswa_nama ON yys_siswa (nama, id)',
        'idx_yys_tagkel'       => 'CREATE INDEX IF NOT EXISTS idx_yys_tagkel ON yys_tagihan_kelas (tagihan_id, kelas_id, tahun_id)',
        'idx_yys_bayar_siswa'  => 'CREATE INDEX IF NOT EXISTS idx_yys_bayar_siswa ON yys_pembayaran (siswa_id, tagihan_id, tahun_id)',
        'idx_yys_bayar_tgl'    => 'CREATE INDEX IF NOT EXISTS idx_yys_bayar_tgl ON yys_pembayaran (tanggal, id)',
        'idx_yys_setor_tgl'    => 'CREATE INDEX IF NOT EXISTS idx_yys_setor_tgl ON yys_setor (tanggal, id)',
    ];
}

/** Apakah skema di basis data sudah memuat seluruh tabel & kolom wajib? */
function skema_terkini(PDO $pdo, ?string $versi = null): bool
{
    if ($versi !== null && $versi !== SCHEMA_VERSION) {
        return false;
    }
    foreach (SCHEMA_TABEL_WAJIB as $tabel) {
        if (!db_table_ada($pdo, $tabel)) {
            return false;
        }
    }
    foreach (SCHEMA_KOLOM_WAJIB as $tabel => $kolom) {
        foreach ((array) $kolom as $k) {
            if (!db_has_column($pdo, $tabel, (string) $k)) {
                return false;
            }
        }
    }
    return true;
}

function ensure_schema(PDO $pdo): void
{
    // Penanda cepat: skema hanya diperiksa ulang bila penandanya berbeda ATAU ada yang kurang.
    $flag = dirname(DB_FILE) . '/.schema_ok';
    $penanda = is_file($flag) ? trim((string) @file_get_contents($flag)) : '';
    if ($penanda === SCHEMA_VERSION && is_file(DB_FILE) && filesize(DB_FILE) > 0 && skema_terkini($pdo)) {
        return;
    }

    $fkOn = ((int) $pdo->query('PRAGMA foreign_keys')->fetchColumn()) === 1;
    if ($fkOn) {
        $pdo->exec('PRAGMA foreign_keys = OFF');
    }

    $pdo->exec('BEGIN IMMEDIATE');
    try {
        foreach (db_skema() as $sql) {
            $pdo->exec($sql);
        }

        // jaring pengaman: kolom yang mungkin tertinggal pada basis data lama
        db_add_column($pdo, 'users', 'fitur', "TEXT NOT NULL DEFAULT 'madrasah'");
        db_add_column($pdo, 'users', 'role', "TEXT NOT NULL DEFAULT 'bendahara'");
        db_add_column($pdo, 'users', 'telepon', 'TEXT');
        db_add_column($pdo, 'users', 'foto', 'TEXT');
        db_add_column($pdo, 'users', 'login_terakhir', 'TEXT');
        db_add_column($pdo, 'users', 'diubah', 'TEXT');
        db_add_column($pdo, 'lembaga', 'fitur', "TEXT NOT NULL DEFAULT 'madrasah'");
        db_add_column($pdo, 'lembaga', 'jenis', "TEXT NOT NULL DEFAULT 'umum'");
        db_add_column($pdo, 'lembaga', 'logo', 'TEXT');
        db_add_column($pdo, 'mdr_transaksi', 'jenis', "TEXT NOT NULL DEFAULT 'pemasukan'");
        db_add_column($pdo, 'mdr_transaksi', 'jumlah', 'INTEGER NOT NULL DEFAULT 0');
        db_add_column($pdo, 'mdr_transaksi', 'kategori', "TEXT NOT NULL DEFAULT 'madrasah'");
        db_add_column($pdo, 'mdr_hutang', 'jenis', "TEXT NOT NULL DEFAULT 'hutang'");
        db_add_column($pdo, 'mdr_hutang', 'status', "TEXT NOT NULL DEFAULT 'belum'");
        db_add_column($pdo, 'yys_tagihan', 'kelompok', "TEXT NOT NULL DEFAULT 'madrasah'");
        db_add_column($pdo, 'yys_pembayaran', 'grup', 'TEXT');
        db_add_column($pdo, 'yys_setor', 'kelompok', "TEXT NOT NULL DEFAULT 'yayasan'");
        db_add_column($pdo, 'yys_tagihan_kelas', 'sasaran', "TEXT NOT NULL DEFAULT 'semua'");
        db_add_column($pdo, 'yys_pembayaran', 'metode', "TEXT NOT NULL DEFAULT 'cash'");
        db_add_column($pdo, 'yys_pembayaran', 'siswa_nama', 'TEXT');
        db_add_column($pdo, 'yys_pembayaran', 'tagihan_nama', 'TEXT');
        db_add_column($pdo, 'yys_pembayaran', 'kelas_nama', 'TEXT');
        db_add_column($pdo, 'yys_pembayaran', 'tahun_nama', 'TEXT');

        // v1->v2: transaksi lama (bila ada) yang belum berkategori dianggap Dana Madrasah.
        // Nilai teks WAJIB memakai kutip tunggal (kutip ganda dibaca SQLite sebagai nama kolom).
        $pdo->exec('UPDATE mdr_transaksi SET kategori = \'madrasah\' WHERE kategori IS NULL OR kategori = \'\'');

        // v3->v4 (KELOMPOK DANA):
        //  * Prota & Infaq (termasuk penulisan "Program Tahunan"/"Infak") menjadi kelompok
        //    'yayasan' SEKALI di sini; tagihan lain tetap 'madrasah'. Sesudah ini pemilik bebas
        //    mengubahnya lewat menu Jenis Tagihan, dan migrasi berikutnya TIDAK menimpanya
        //    (hanya dijalankan bila nilai kelompoknya masih kosong).
        $pdo->exec("UPDATE yys_tagihan SET kelompok = 'yayasan'
                    WHERE (kelompok IS NULL OR kelompok = '' OR kelompok = 'madrasah')
                      AND (lower(nama) LIKE '%prota%' OR lower(nama) LIKE '%program tahunan%'
                           OR lower(nama) LIKE '%infaq%' OR lower(nama) LIKE '%infak%')");
        $pdo->exec("UPDATE yys_tagihan SET kelompok = 'madrasah' WHERE kelompok IS NULL OR kelompok = ''");
        //  * Nomor kwitansi lama: satu pembayaran = satu kwitansi (sama dengan penomoran sebelumnya).
        $pdo->exec("UPDATE yys_pembayaran SET grup = 'KW/' || substr(tanggal,1,4) || '/' || printf('%05d', id)
                    WHERE grup IS NULL OR grup = ''");
        $pdo->exec("UPDATE yys_setor SET kelompok = 'yayasan' WHERE kelompok IS NULL OR kelompok = ''");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_yys_pembayaran_grup ON yys_pembayaran (grup)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_yys_setor_kelompok ON yys_setor (kelompok, tanggal)');

        // ⚠️ INDEKS KOLOM BARU WAJIB DIBUAT DI SINI (setelah db_add_column), BUKAN di db_skema():
        // pada basis data yang sudah ada, tabel `mdr_transaksi` sudah terbuat TANPA kolom baru
        // sehingga CREATE INDEX di db_skema() gagal ("no such column: kategori"), seluruh
        // transaksi migrasi di-ROLLBACK, dan SETIAP halaman menjadi 500. Kejadian nyata saat
        // kategori dana dirilis (aplikasi live sempat 500 sampai indeksnya dipindah ke sini).
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_mdr_trx_kategori ON mdr_transaksi (kategori, tanggal)');

        // ------- data awal: identitas lembaga per fitur -------
        foreach (['madrasah', 'yayasan'] as $ftr) {
            if ((int) db_val($pdo, 'SELECT COUNT(*) FROM lembaga WHERE fitur = ?', [$ftr]) === 0) {
                $pdo->prepare('INSERT INTO lembaga (fitur, nama, jenis, dibuat) VALUES (?, \'\', ?, ?)')
                    ->execute([$ftr, $ftr === 'yayasan' ? 'yayasan' : 'umum', date('Y-m-d H:i:s')]);
            }
        }
        // lembaga lama (tanpa fitur) dirapikan agar tidak dianggap milik madrasah dua kali
        $pdo->exec('UPDATE lembaga SET fitur = \'madrasah\' WHERE fitur IS NULL OR fitur = \'\'');

        // ------- data awal: akun (Super Admin + satu akun bendahara tiap fitur) -------
        if ((int) db_val($pdo, 'SELECT COUNT(*) FROM users') === 0) {
            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare('INSERT INTO users (fitur, role, username, password_hash, nama, aktif, dibuat, diubah) VALUES (?,?,?,?,?,1,?,?)');
            $ins->execute(['super', 'super', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'Super Admin', $now, $now]);
            $ins->execute(['madrasah', 'bendahara', 'madrasah', password_hash('madrasah123', PASSWORD_DEFAULT), 'Bendahara Madrasah', $now, $now]);
            $ins->execute(['yayasan', 'bendahara', 'yayasan', password_hash('yayasan123', PASSWORD_DEFAULT), 'Bendahara Yayasan', $now, $now]);
        }

        // ------- data awal: tautan e-BOS & teks kartu halaman depan -------
        $bawaanApp = [
            'bos_url'         => 'https://supianto.vibecoder.co.id/e-bos',
            'bos_judul'       => FITUR_BOS_NAMA,
            'bos_ket'         => 'Pengelolaan Dana BOS (Bantuan Operasional Sekolah) — membuka aplikasi e-BOS.',
            'madrasah_ket'    => 'Pencatatan pemasukan & pengeluaran madrasah, hutang piutang, dan saldo kas.',
            'yayasan_ket'     => 'Tagihan siswa, transaksi pembayaran (cash/cicilan), setoran ke yayasan, dan laporan.',
            'portal_judul'    => 'Portal Bendahara',
            'portal_ket'      => 'Satu pintu pengelolaan keuangan madrasah dan yayasan.',
        ];
        $insApp = $pdo->prepare('INSERT OR IGNORE INTO app_pengaturan (kunci, nilai, diubah) VALUES (?,?,?)');
        foreach ($bawaanApp as $k => $v) {
            $insApp->execute([$k, $v, date('Y-m-d H:i:s')]);
        }

        // ------- data awal: tahun ajaran berjalan + 6 jenis tagihan contoh -------
        if ((int) db_val($pdo, 'SELECT COUNT(*) FROM yys_tahun') === 0) {
            $pdo->prepare('INSERT INTO yys_tahun (nama, urutan, aktif, dibuat) VALUES (?,?,1,?)')
                ->execute([tahun_ajaran_berjalan(), 10, date('Y-m-d H:i:s')]);
        }
        if ((int) db_val($pdo, 'SELECT COUNT(*) FROM yys_tagihan') === 0) {
            $now = date('Y-m-d H:i:s');
            $insT = $pdo->prepare('INSERT INTO yys_tagihan (nama, urutan, kelompok, aktif, dibuat) VALUES (?,?,?,1,?)');
            $u = 10;
            foreach (YYS_TAGIHAN_BAWAAN as $nama) {
                // Prota & Infaq langsung berkelompok 'yayasan' (dana yang disetor ke yayasan).
                $insT->execute([$nama, $u, db_kelompok_tagihan((string) $nama), $now]);
                $u += 10;
            }
        }

        $pdo->exec('COMMIT');
    } catch (Throwable $ex) {
        $pdo->exec('ROLLBACK');
        throw $ex;
    }

    if ($fkOn) {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    if (!is_dir(dirname(DB_FILE))) {
        @mkdir(dirname(DB_FILE), 0777, true);
    }
    @file_put_contents($flag, SCHEMA_VERSION);
}

/** Tahun ajaran berjalan menurut tanggal hari ini (periode 1 Juli – 30 Juni). */
function tahun_ajaran_berjalan(): string
{
    $y = (int) date('Y');
    $m = (int) date('n');
    return $m >= 7 ? $y . '/' . ($y + 1) : ($y - 1) . '/' . $y;
}
