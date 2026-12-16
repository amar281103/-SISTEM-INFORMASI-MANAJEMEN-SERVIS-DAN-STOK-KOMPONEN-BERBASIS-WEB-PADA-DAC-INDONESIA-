<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once dirname(__DIR__) . '/config/database.php';
if (PHP_SAPI !== 'cli') {
    require_once dirname(__DIR__) . '/config/auth.php';
    wajibLogin();
    if (!in_array((penggunaSaatIni()['role'] ?? ''), ['admin', 'karyawan'], true)) {
        http_response_code(403);
        exit('Akses ditolak. Backup hanya tersedia untuk admin dan karyawan.');
    }
}

if (PHP_SAPI === 'cli') {
    $mode = $argv[1] ?? '';
    if ($mode !== '--otomatis') {
        fwrite(STDERR, "Gunakan skrip ini melalui tombol Backup Database atau dengan argumen --otomatis.\n");
        exit(2);
    }
}

$pdo = koneksiDatabase();
$namaDatabase = getenv('DB_NAME') ?: 'service';
$namaBackup = preg_replace('/[^a-zA-Z0-9_-]/', '_', $namaDatabase);

// koneksiDatabase creates the schema and restores JSON data when MySQL is empty.
if (databaseMenggunakanJson()) {
    $isiJson = json_encode(
        ['version' => 1, 'datasets' => ambilSemuaDataDatabase($pdo)],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    ) . PHP_EOL;

    if (PHP_SAPI === 'cli') {
        $direktoriBackup = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'backup_service';
        if (!is_dir($direktoriBackup) && !mkdir($direktoriBackup, 0700, true) && !is_dir($direktoriBackup)) {
            throw new RuntimeException('Tidak dapat membuat direktori backup: ' . $direktoriBackup);
        }
        $lokasiFile = $direktoriBackup . DIRECTORY_SEPARATOR
            . 'backup_' . $namaBackup . '_' . date('Y-m-d_H-i-s') . '.json';
        if (file_put_contents($lokasiFile, $isiJson, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis file backup JSON: ' . $lokasiFile);
        }
        echo "Backup JSON berhasil: {$lokasiFile}\n";
        exit;
    }

    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_' . $namaBackup . '_' . date('Y-m-d_H-i-s') . '.json"');
    echo $isiJson;
    exit;
}

$namaDatabaseSql = '`' . $namaDatabase . '`';
$dump = fopen('php://temp/maxmemory:5242880', 'w+b');

if ($dump === false) {
    throw new RuntimeException('Tidak dapat menyiapkan file backup database.');
}

$tulis = static function (string $isi) use ($dump): void {
    if (fwrite($dump, $isi) === false) {
        throw new RuntimeException('Gagal menulis file backup database.');
    }
};

$tulis("-- Backup database {$namaDatabase}\n");
$tulis('-- Dibuat pada ' . date('Y-m-d H:i:s') . "\n\n");
$tulis("CREATE DATABASE IF NOT EXISTS {$namaDatabaseSql} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n");
$tulis("USE {$namaDatabaseSql};\n");
$tulis("SET NAMES utf8mb4;\n");
$tulis("SET FOREIGN_KEY_CHECKS=0;\n\n");

$tabel = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tabel as $namaTabel) {
    $namaTabel = (string) $namaTabel;
    $namaTabelSql = '`' . str_replace('`', '``', $namaTabel) . '`';
    $struktur = $pdo->query('SHOW CREATE TABLE ' . $namaTabelSql)->fetch(PDO::FETCH_NUM);

    if (!isset($struktur[1])) {
        throw new RuntimeException('Tidak dapat membaca struktur tabel ' . $namaTabel . '.');
    }

    $tulis("DROP TABLE IF EXISTS {$namaTabelSql};\n");
    $tulis($struktur[1] . ";\n");

    $hasil = $pdo->query('SELECT * FROM ' . $namaTabelSql);
    $kolom = [];
    $jumlahKolom = $hasil->columnCount();
    for ($i = 0; $i < $jumlahKolom; $i++) {
        $metadataKolom = $hasil->getColumnMeta($i);
        if (!is_array($metadataKolom) || !isset($metadataKolom['name'])) {
            throw new RuntimeException('Tidak dapat membaca kolom tabel ' . $namaTabel . '.');
        }
        $kolom[] = '`' . str_replace('`', '``', $metadataKolom['name']) . '`';
    }

    while (($baris = $hasil->fetch(PDO::FETCH_NUM)) !== false) {
        $nilaiSql = [];
        foreach ($baris as $nilai) {
            if ($nilai === null) {
                $nilaiSql[] = 'NULL';
                continue;
            }

            $kutip = $pdo->quote((string) $nilai);
            if ($kutip === false) {
                throw new RuntimeException('Tidak dapat mengamankan nilai tabel ' . $namaTabel . '.');
            }
            $nilaiSql[] = $kutip;
        }

        $tulis(
            'INSERT INTO ' . $namaTabelSql . ' (' . implode(', ', $kolom) . ') VALUES ('
            . implode(', ', $nilaiSql) . ");\n"
        );
    }

    $tulis("\n");
}

$tulis("SET FOREIGN_KEY_CHECKS=1;\n");
rewind($dump);

if (PHP_SAPI === 'cli') {
    $direktoriBackup = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'backup_service';
    if (!is_dir($direktoriBackup) && !mkdir($direktoriBackup, 0700, true) && !is_dir($direktoriBackup)) {
        throw new RuntimeException('Tidak dapat membuat direktori backup: ' . $direktoriBackup);
    }

    $waktuBackup = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $jamJadwal = $waktuBackup->format('N') === '6' ? '13-30-00' : '16-30-00';
    $namaFile = 'backup_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $namaDatabase)
        . '_' . $waktuBackup->format('Y-m-d') . '_' . $jamJadwal . '.sql';
    $lokasiFile = $direktoriBackup . DIRECTORY_SEPARATOR . $namaFile;
    $fileBackup = fopen($lokasiFile, 'wb');
    if ($fileBackup === false) {
        throw new RuntimeException('Tidak dapat membuat file backup: ' . $lokasiFile);
    }

    $jumlahByte = stream_copy_to_stream($dump, $fileBackup);
    $berhasilTutup = fclose($fileBackup);
    fclose($dump);
    if ($jumlahByte === false || !$berhasilTutup || $jumlahByte === 0) {
        throw new RuntimeException('Gagal menulis file backup database: ' . $lokasiFile);
    }

    echo "Backup berhasil: {$lokasiFile}\n";
    exit;
}

header('Content-Type: application/sql; charset=UTF-8');
header('Content-Disposition: attachment; filename="backup_' . $namaBackup . '_' . date('Y-m-d_H-i-s') . '.sql"');
fpassthru($dump);
fclose($dump);
exit;
