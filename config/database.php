<?php

declare(strict_types=1);

function koneksiDatabase(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $namaDatabase = getenv('DB_NAME') ?: 'service';
    $pengguna = getenv('DB_USER') ?: 'root';
    $kataSandi = getenv('DB_PASS') ?: '';
    $port = (int) (getenv('DB_PORT') ?: 3306);
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $namaDatabase)) {
        throw new RuntimeException('Nama database hanya boleh berisi huruf, angka, dan garis bawah.');
    }

    $opsi = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $dsnServer = 'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4';
    try {
        $pdoServer = new PDO($dsnServer, $pengguna, $kataSandi, $opsi);
        $pdoServer->exec('CREATE DATABASE IF NOT EXISTS `' . $namaDatabase . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        $pdo = new PDO(
            'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $namaDatabase . ';charset=utf8mb4',
            $pengguna,
            $kataSandi,
            $opsi
        );
        siapkanSkemaDatabase($pdo);
        migrasikanDataJsonLama($pdo);
        if (jsonSyncMasihTertunda()) {
            sinkronkanJsonKeDatabase($pdo);
        }
        tulisSnapshotJson(ambilSemuaDataDatabase($pdo), false);
        $GLOBALS['modePenyimpananDatabase'] = 'mysql';

        return $pdo;
    } catch (PDOException $error) {
        if (!errorKoneksiDatabase($error)) {
            throw $error;
        }
    }

    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException(
            'MySQL tidak tersedia dan ekstensi PDO SQLite tidak aktif. Aktifkan pdo_sqlite agar aplikasi dapat memakai cadangan JSON.'
        );
    }

    $pdo = new PDO('sqlite::memory:', null, null, $opsi);
    siapkanSkemaJson($pdo);
    foreach (muatSemuaDataJson() as $jenis => $data) {
        simpanDataInternal($pdo, $jenis, $data);
    }
    $GLOBALS['modePenyimpananDatabase'] = 'json';

    return $pdo;
}

function databaseMenggunakanJson(): bool
{
    koneksiDatabase();
    return koneksiDatabaseMode() === 'json';
}

function koneksiDatabaseMode(): ?string
{
    koneksiDatabase();
    return $GLOBALS['modePenyimpananDatabase'] ?? null;
}

function errorKoneksiDatabase(PDOException $error): bool
{
    $kodeDriver = isset($error->errorInfo[1]) ? (int) $error->errorInfo[1] : 0;
    $kodeSqlState = (string) $error->getCode();

    return stripos($error->getMessage(), 'could not find driver') !== false
        || str_starts_with($kodeSqlState, '08')
        || in_array($kodeDriver, [2002, 2003, 2005, 2006, 2013], true);
}

function petaFileDataJson(): array
{
    return [
        'tipe' => 'data_tipe.json',
        'unit' => 'data_unit.json',
        'nama_komponen' => 'data_komponen_list.json',
        'komponen' => 'data_komponen.json',
        'pengembalian' => 'data_pengembalian.json',
    ];
}

function direktoriDataJson(): string
{
    $lokasi = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'json';
    if (!is_dir($lokasi) && !mkdir($lokasi, 0770, true) && !is_dir($lokasi)) {
        throw new RuntimeException('Tidak dapat membuat folder penyimpanan JSON.');
    }

    return $lokasi;
}

function lokasiFileDataJson(string $namaFile): string
{
    $lokasi = direktoriDataJson() . DIRECTORY_SEPARATOR . $namaFile;
    if (is_file($lokasi)) {
        return $lokasi;
    }

    $lokasiLama = dirname(__DIR__) . DIRECTORY_SEPARATOR . $namaFile;
    return is_file($lokasiLama) ? $lokasiLama : $lokasi;
}

function muatDataPenggunaJson(): array
{
    $lokasi = lokasiFileDataJson('data_pengguna.php');
    if (!is_file($lokasi)) {
        return [];
    }

    $data = require $lokasi;
    if (!is_array($data)) {
        throw new UnexpectedValueException('Format data akun pengguna tidak valid.');
    }

    return $data;
}

function muatSemuaDataJson(): array
{
    $lokasiSnapshot = lokasiFileDataJson('data_store.json');
    if (is_file($lokasiSnapshot)) {
        $isi = file_get_contents($lokasiSnapshot);
        if ($isi === false) {
            throw new RuntimeException('Tidak dapat membaca snapshot JSON data.');
        }
        $snapshot = json_decode($isi, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($snapshot) || !isset($snapshot['datasets']) || !is_array($snapshot['datasets'])) {
            throw new UnexpectedValueException('Format snapshot JSON data tidak valid.');
        }

        $data = [];
        foreach (petaFileDataJson() as $jenis => $namaFile) {
            if (!isset($snapshot['datasets'][$jenis]) || !is_array($snapshot['datasets'][$jenis])) {
                throw new UnexpectedValueException('Dataset "' . $jenis . '" tidak valid pada snapshot JSON.');
            }
            $data[$jenis] = $snapshot['datasets'][$jenis];
        }
        $data['pengguna'] = muatDataPenggunaJson();
        return $data;
    }

    $data = [];
    foreach (petaFileDataJson() as $jenis => $namaFile) {
        $lokasi = lokasiFileDataJson($namaFile);
        if (!is_file($lokasi)) {
            $data[$jenis] = [];
            continue;
        }

        $isi = file_get_contents($lokasi);
        if ($isi === false) {
            throw new RuntimeException('Tidak dapat membaca data JSON ' . $namaFile . '.');
        }
        $dataset = json_decode($isi, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($dataset)) {
            throw new UnexpectedValueException('Format data JSON ' . $namaFile . ' tidak valid.');
        }
        $data[$jenis] = $dataset;
    }

    $data['pengguna'] = muatDataPenggunaJson();
    return $data;
}

function tulisFileJsonAtomik(string $lokasi, string $isi): void
{
    $lokasiSementara = tempnam(dirname($lokasi), '.data-write-');
    if ($lokasiSementara === false) {
        throw new RuntimeException('Tidak dapat menyiapkan file sementara untuk ' . basename($lokasi) . '.');
    }

    try {
        if (file_put_contents($lokasiSementara, $isi) === false) {
            throw new RuntimeException('Gagal menulis file sementara untuk ' . basename($lokasi) . '.');
        }

        if (is_file($lokasi)) {
            if (!copy($lokasiSementara, $lokasi)) {
                throw new RuntimeException('Gagal memperbarui file ' . basename($lokasi) . '.');
            }
        } elseif (!rename($lokasiSementara, $lokasi)) {
            throw new RuntimeException('Gagal membuat file ' . basename($lokasi) . '.');
        }
    } finally {
        if (is_file($lokasiSementara)) {
            unlink($lokasiSementara);
        }
    }
}

function tulisSnapshotJson(array $dataset, bool $tandaiSinkronisasi): void
{
    $direktoriData = direktoriDataJson();
    $lockPath = $direktoriData . DIRECTORY_SEPARATOR . '.data_store.lock';
    $lock = fopen($lockPath, 'c');
    if ($lock === false) {
        throw new RuntimeException('Tidak dapat membuka pengunci penyimpanan JSON.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Tidak dapat mengunci penyimpanan JSON.');
        }

        $pathPenanda = $direktoriData . DIRECTORY_SEPARATOR . '.data_sync_pending';
        if ($tandaiSinkronisasi && file_put_contents($pathPenanda, date(DATE_ATOM) . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menandai data JSON yang perlu disinkronkan kembali ke MySQL.');
        }

        $semuaData = [];
        foreach (petaFileDataJson() as $jenis => $namaFile) {
            if (!isset($dataset[$jenis]) || !is_array($dataset[$jenis])) {
                throw new UnexpectedValueException('Dataset "' . $jenis . '" tidak tersedia untuk disimpan.');
            }
            $semuaData[$jenis] = array_values($dataset[$jenis]);
        }
        if (!isset($dataset['pengguna']) || !is_array($dataset['pengguna'])) {
            throw new UnexpectedValueException('Dataset pengguna tidak tersedia untuk disimpan.');
        }

        $snapshot = json_encode(
            ['version' => 1, 'datasets' => $semuaData],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        ) . PHP_EOL;
        $pathSnapshot = $direktoriData . DIRECTORY_SEPARATOR . 'data_store.json';
        tulisFileJsonAtomik($pathSnapshot, $snapshot);

        foreach (petaFileDataJson() as $jenis => $namaFile) {
            $isiFile = json_encode(
                $semuaData[$jenis],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ) . PHP_EOL;
            tulisFileJsonAtomik($direktoriData . DIRECTORY_SEPARATOR . $namaFile, $isiFile);
        }
        $isiPengguna = "<?php\n\ndeclare(strict_types=1);\n\nreturn "
            . var_export(array_values($dataset['pengguna']), true)
            . ";\n";
        tulisFileJsonAtomik($direktoriData . DIRECTORY_SEPARATOR . 'data_pengguna.php', $isiPengguna);

        if (!$tandaiSinkronisasi && is_file($pathPenanda) && !unlink($pathPenanda)) {
            throw new RuntimeException('Gagal menghapus penanda sinkronisasi JSON.');
        }
        $penandaLama = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.data_sync_pending';
        if (!$tandaiSinkronisasi && is_file($penandaLama) && !unlink($penandaLama)) {
            throw new RuntimeException('Gagal menghapus penanda sinkronisasi JSON lama.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function jsonSyncMasihTertunda(): bool
{
    return is_file(direktoriDataJson() . DIRECTORY_SEPARATOR . '.data_sync_pending')
        || is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.data_sync_pending');
}

function siapkanSkemaJson(PDO $pdo): void
{
    $tabel = [
        'tipe_barang' => 'nama TEXT NOT NULL PRIMARY KEY, posisi INTEGER NOT NULL',
        'unit_masuk' => 'id TEXT NOT NULL PRIMARY KEY, tanggal TEXT NULL, created_at TEXT NULL, tipe TEXT NULL, status TEXT NULL, posisi INTEGER NOT NULL',
        'master_komponen' => 'nama TEXT NOT NULL PRIMARY KEY, posisi INTEGER NOT NULL',
        'pemecahan' => 'id TEXT NOT NULL PRIMARY KEY, id_unit TEXT NULL, nama_komponen TEXT NULL, nomor_serial TEXT NULL, kondisi TEXT NULL, tujuan TEXT NULL, nomor_permintaan TEXT NULL, tanggal TEXT NULL, posisi INTEGER NOT NULL',
        'pengembalian' => 'id TEXT NOT NULL PRIMARY KEY, id_komponen TEXT NULL, id_unit TEXT NULL, tipe_barang TEXT NULL, nama_komponen TEXT NULL, nomor_serial TEXT NULL, nomor_permintaan TEXT NULL, kondisi_saat_ambil TEXT NULL, alasan TEXT NULL, keterangan TEXT NULL, tanggal_kembali TEXT NULL, posisi INTEGER NOT NULL',
        'pengguna' => 'username TEXT NOT NULL PRIMARY KEY, password_hash TEXT NOT NULL, role TEXT NOT NULL, posisi INTEGER NOT NULL',
    ];

    foreach ($tabel as $nama => $definisi) {
        $pdo->exec('CREATE TABLE `' . $nama . '` (' . $definisi . ')');
    }
}

function ambilSemuaDataDatabase(PDO $pdo): array
{
    $dataset = [];
    foreach (array_keys(petaFileDataJson()) as $jenis) {
        $metadata = validasiJenisData($jenis);
        $kolom = implode(', ', array_map(static fn(string $kolom): string => '`' . $kolom . '`', $metadata['kolom']));
        $baris = $pdo->query('SELECT ' . $kolom . ' FROM `' . $metadata['tabel'] . '` ORDER BY posisi')->fetchAll();
        if ($jenis === 'tipe' || $jenis === 'nama_komponen') {
            $dataset[$jenis] = array_column($baris, 'nama');
        } else {
            foreach ($baris as &$item) {
                $item = array_filter($item, static fn($nilai): bool => $nilai !== null);
            }
            unset($item);
            $dataset[$jenis] = $baris;
        }
    }
    $metadataPengguna = validasiJenisData('pengguna');
    $kolomPengguna = implode(', ', array_map(static fn(string $kolom): string => '`' . $kolom . '`', $metadataPengguna['kolom']));
    $dataset['pengguna'] = $pdo->query(
        'SELECT ' . $kolomPengguna . ' FROM `pengguna` ORDER BY posisi'
    )->fetchAll();
    return $dataset;
}

function sinkronkanJsonKeDatabase(PDO $pdo): void
{
    $dataset = muatSemuaDataJson();
    $pdo->beginTransaction();
    try {
        foreach ($dataset as $jenis => $data) {
            simpanDataInternal($pdo, $jenis, $data);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function siapkanSkemaDatabase(PDO $pdo): void
{
    $tabel = [
        'tipe_barang' => "(
            nama VARCHAR(191) NOT NULL PRIMARY KEY,
            posisi INT NOT NULL
        )",
        'unit_masuk' => "(
            id VARCHAR(255) NOT NULL PRIMARY KEY,
            tanggal VARCHAR(100) NULL,
            created_at DATETIME NULL,
            tipe VARCHAR(255) NULL,
            status VARCHAR(100) NULL,
            posisi INT NOT NULL
        )",
        'master_komponen' => "(
            nama VARCHAR(191) NOT NULL PRIMARY KEY,
            posisi INT NOT NULL
        )",
        'pemecahan' => "(
            id VARCHAR(191) NOT NULL PRIMARY KEY,
            id_unit VARCHAR(255) NULL,
            nama_komponen VARCHAR(255) NULL,
            nomor_serial TEXT NULL,
            kondisi TEXT NULL,
            tujuan TEXT NULL,
            nomor_permintaan TEXT NULL,
            tanggal VARCHAR(100) NULL,
            posisi INT NOT NULL,
            INDEX idx_pemecahan_unit (id_unit)
        )",
        'pengembalian' => "(
            id VARCHAR(191) NOT NULL PRIMARY KEY,
            id_komponen VARCHAR(191) NULL,
            id_unit VARCHAR(255) NULL,
            tipe_barang VARCHAR(255) NULL,
            nama_komponen VARCHAR(255) NULL,
            nomor_serial TEXT NULL,
            nomor_permintaan TEXT NULL,
            kondisi_saat_ambil TEXT NULL,
            alasan TEXT NULL,
            keterangan TEXT NULL,
            tanggal_kembali VARCHAR(100) NULL,
            posisi INT NOT NULL,
            INDEX idx_pengembalian_komponen (id_komponen),
            INDEX idx_pengembalian_unit (id_unit)
        )",
        'pengguna' => "(
            username VARCHAR(50) NOT NULL PRIMARY KEY,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL,
            posisi INT NOT NULL
        )",
        'migrasi_database' => "(
            nama VARCHAR(100) NOT NULL PRIMARY KEY,
            selesai_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
    ];

    foreach ($tabel as $nama => $definisi) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS `' . $nama . '` ' . $definisi . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    $kolomOpsional = [
        'unit_masuk' => ['tanggal', 'tipe', 'status'],
        'pemecahan' => ['id_unit', 'nama_komponen', 'nomor_serial', 'kondisi', 'tujuan', 'nomor_permintaan', 'tanggal'],
        'pengembalian' => ['id_komponen', 'id_unit', 'tipe_barang', 'nama_komponen', 'nomor_serial', 'nomor_permintaan', 'kondisi_saat_ambil', 'alasan', 'keterangan', 'tanggal_kembali'],
    ];
    foreach ($kolomOpsional as $namaTabel => $namaKolomOpsional) {
        $kolomTabel = $pdo->query('SHOW COLUMNS FROM `' . $namaTabel . '`')->fetchAll();
        foreach ($kolomTabel as $kolom) {
            if (in_array($kolom['Field'], $namaKolomOpsional, true) && $kolom['Null'] === 'NO') {
                $pdo->exec(
                    'ALTER TABLE `' . $namaTabel . '` MODIFY `' . $kolom['Field'] . '` ' . $kolom['Type'] . ' NULL'
                );
            }
        }
    }

    $kolomUnit = $pdo->query('SHOW COLUMNS FROM `unit_masuk`')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('created_at', $kolomUnit, true)) {
        $pdo->exec('ALTER TABLE `unit_masuk` ADD `created_at` DATETIME NULL AFTER `tanggal`');
    }
}

function metadataData(): array
{
    return [
        'tipe' => ['tabel' => 'tipe_barang', 'kolom' => ['nama']],
        'unit' => ['tabel' => 'unit_masuk', 'kolom' => ['id', 'tanggal', 'created_at', 'tipe', 'status']],
        'nama_komponen' => ['tabel' => 'master_komponen', 'kolom' => ['nama']],
        'komponen' => ['tabel' => 'pemecahan', 'kolom' => ['id', 'id_unit', 'nama_komponen', 'nomor_serial', 'kondisi', 'tujuan', 'nomor_permintaan', 'tanggal']],
        'pengembalian' => ['tabel' => 'pengembalian', 'kolom' => ['id', 'id_komponen', 'id_unit', 'tipe_barang', 'nama_komponen', 'nomor_serial', 'nomor_permintaan', 'kondisi_saat_ambil', 'alasan', 'keterangan', 'tanggal_kembali']],
        'pengguna' => ['tabel' => 'pengguna', 'kolom' => ['username', 'password_hash', 'role']],
    ];
}

function validasiJenisData(string $jenis): array
{
    $metadata = metadataData();
    if (!isset($metadata[$jenis])) {
        throw new InvalidArgumentException('Jenis data tidak dikenal: ' . $jenis);
    }
    return $metadata[$jenis];
}

function bacaData(string $jenis): array
{
    $pdo = koneksiDatabase();
    $metadata = validasiJenisData($jenis);
    $stmt = $pdo->query('SELECT ' . implode(', ', array_map(static fn($kolom) => '`' . $kolom . '`', $metadata['kolom'])) . ' FROM `' . $metadata['tabel'] . '` ORDER BY posisi');
    $data = $stmt->fetchAll();

    if ($jenis === 'tipe' || $jenis === 'nama_komponen') {
        return array_column($data, 'nama');
    }
    foreach ($data as &$baris) {
        $baris = array_filter($baris, static fn($nilai) => $nilai !== null);
    }
    unset($baris);
    return $data;
}

function simpanDataInternal(PDO $pdo, string $jenis, array $data): void
{
    $metadata = validasiJenisData($jenis);
    $pdo->exec('DELETE FROM `' . $metadata['tabel'] . '`');
    $kolom = $metadata['kolom'];
    $parameter = array_map(static fn($nama) => ':' . $nama, $kolom);
    $parameter[] = ':posisi';
    $kolomSql = array_map(static fn($nama) => '`' . $nama . '`', $kolom);
    $kolomSql[] = '`posisi`';
    $stmt = $pdo->prepare(
        'INSERT INTO `' . $metadata['tabel'] . '` (' . implode(', ', $kolomSql) . ') VALUES (' . implode(', ', $parameter) . ')'
    );

    foreach (array_values($data) as $posisi => $baris) {
        if ($jenis === 'tipe' || $jenis === 'nama_komponen') {
            $baris = ['nama' => (string) $baris];
        }
        if (!is_array($baris)) {
            throw new UnexpectedValueException('Baris data ' . $jenis . ' harus berupa array.');
        }
        $nilai = [];
        foreach ($kolom as $namaKolom) {
            $nilai[$namaKolom] = array_key_exists($namaKolom, $baris) && is_scalar($baris[$namaKolom])
                ? (string) $baris[$namaKolom]
                : null;
        }
        $nilai['posisi'] = $posisi;
        $stmt->execute($nilai);
    }
}

function simpanData(string $jenis, array $data): bool
{
    $pdo = koneksiDatabase();
    $pdo->beginTransaction();
    try {
        simpanDataInternal($pdo, $jenis, $data);
        $pdo->commit();
        tulisSnapshotJson(ambilSemuaDataDatabase($pdo), databaseMenggunakanJson());
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function simpanBanyakData(array $dataset): bool
{
    $pdo = koneksiDatabase();
    $pdo->beginTransaction();
    try {
        foreach ($dataset as $jenis => $data) {
            if (!is_array($data)) {
                throw new UnexpectedValueException('Data ' . $jenis . ' harus berupa array.');
            }
            simpanDataInternal($pdo, (string) $jenis, $data);
        }
        $pdo->commit();
        tulisSnapshotJson(ambilSemuaDataDatabase($pdo), databaseMenggunakanJson());
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function migrasikanDataJsonLama(PDO $pdo): void
{
    $namaMigrasi = 'impor_json_awal_v1';
    $stmt = $pdo->prepare('SELECT nama FROM migrasi_database WHERE nama = ?');
    $stmt->execute([$namaMigrasi]);
    if ($stmt->fetchColumn() !== false) {
        return;
    }

    $jumlahData = 0;
    foreach (metadataData() as $metadata) {
        $jumlahData += (int) $pdo->query('SELECT COUNT(*) FROM `' . $metadata['tabel'] . '`')->fetchColumn();
    }

    $pdo->beginTransaction();
    try {
        if ($jumlahData === 0) {
            foreach (muatSemuaDataJson() as $jenis => $data) {
                simpanDataInternal($pdo, $jenis, $data);
            }
        }
        $insert = $pdo->prepare('INSERT INTO migrasi_database (nama) VALUES (?)');
        $insert->execute([$namaMigrasi]);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
