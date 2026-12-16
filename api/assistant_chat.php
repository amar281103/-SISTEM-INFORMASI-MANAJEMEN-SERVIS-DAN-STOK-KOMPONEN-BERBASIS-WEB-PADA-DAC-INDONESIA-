<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

function balasAsisten(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once dirname(__DIR__) . '/config/auth.php';
if (penggunaSaatIni() === null) {
    balasAsisten(['error' => 'Silakan login untuk menggunakan asisten.'], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    balasAsisten(['error' => 'Gunakan metode POST untuk mengirim pertanyaan.'], 405);
}

$isiPermintaan = file_get_contents('php://input');
if ($isiPermintaan !== false && strlen($isiPermintaan) > 4096) {
    balasAsisten(['error' => 'Pesan terlalu besar. Maksimal 500 karakter.'], 400);
}

try {
    $permintaan = json_decode($isiPermintaan === false ? '' : $isiPermintaan, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    balasAsisten(['error' => 'Format pesan tidak valid. Silakan kirim ulang pertanyaan Anda.'], 400);
}

$pesan = is_array($permintaan) && isset($permintaan['message']) && is_string($permintaan['message'])
    ? trim($permintaan['message'])
    : '';
$panjangPesan = function_exists('mb_strlen') ? mb_strlen($pesan, 'UTF-8') : strlen($pesan);
if ($pesan === '' || $panjangPesan > 500 || strlen($pesan) > 2000) {
    balasAsisten(['error' => 'Pertanyaan wajib diisi dan maksimal 500 karakter.'], 400);
}

function tautanAsisten(string $label, string $url): array
{
    return ['label' => $label, 'url' => appUrl($url)];
}

function normalisasiPertanyaanAsisten(string $teks): string
{
    $teks = function_exists('mb_strtolower') ? mb_strtolower($teks, 'UTF-8') : strtolower($teks);
    $teks = str_replace(["\u{2019}", "\u{2018}"], "'", $teks);
    $teks = preg_replace('/\bno\.?\s*(?=unit\b)/u', 'nomor ', $teks) ?? $teks;

    $alias = [
        'nomer' => 'nomor',
        'nomr' => 'nomor',
        'brp' => 'berapa',
        'brapa' => 'berapa',
        'brapa' => 'berapa',
        'yg' => 'yang',
        'aja' => 'saja',
        'hr' => 'hari',
        'harini' => 'hari ini',
        'kemaren' => 'kemarin',
        'kemrin' => 'kemarin',
        'skrng' => 'sekarang',
        'skrg' => 'sekarang',
        'masok' => 'masuk',
        'mssuk' => 'masuk',
        'masuknya' => 'masuk',
        'ditambahkan' => 'masuk',
        'diterima' => 'masuk',
        'datang' => 'masuk',
        'dateng' => 'masuk',
        'diterimanya' => 'masuk',
        'sparepart' => 'komponen',
        'spare part' => 'komponen',
        'retur' => 'pengembalian',
        'balikan' => 'pengembalian',
        'dikembalikan' => 'pengembalian',
        'rekap' => 'ringkasan',
        'jumlahnya' => 'jumlah',
        'banyaknya' => 'jumlah',
    ];
    foreach ($alias as $variasi => $baku) {
        $teks = preg_replace('/\b' . preg_quote($variasi, '/') . '\b/u', $baku, $teks) ?? $teks;
    }

    $kataKunci = [
        'nomor', 'berapa', 'daftar', 'unit', 'masuk', 'hari', 'kemarin', 'tanggal',
        'komponen', 'pemecahan', 'pengembalian', 'ringkasan', 'jumlah', 'data',
        'barang', 'tipe', 'rusak', 'pemeriksaan', 'status', 'jam', 'menit',
        'bantuan', 'panduan', 'fitur', 'stok', 'catat', 'halo', 'pagi', 'siang',
        'saja', 'yang', 'ada', 'berapa', 'lihat', 'cek', 'tolong', 'hari',
        'tanggal', 'semua', 'kembali', 'diterima', 'jumlah', 'berapa',
    ];
    $teks = preg_replace_callback('/\b[a-z]+\b/u', static function (array $cocok) use ($kataKunci): string {
        $kata = $cocok[0];
        if (strlen($kata) < 4 || in_array($kata, $kataKunci, true)) {
            return $kata;
        }

        $terdekat = null;
        $jarakTerbaik = PHP_INT_MAX;
        $adaSeri = false;
        foreach ($kataKunci as $kandidat) {
            $batas = strlen($kata) >= 8 ? 2 : 1;
            if (abs(strlen($kata) - strlen($kandidat)) > $batas) {
                continue;
            }
            $jarak = levenshtein($kata, $kandidat);
            if ($jarak < $jarakTerbaik) {
                $terdekat = $kandidat;
                $jarakTerbaik = $jarak;
                $adaSeri = false;
            } elseif ($jarak === $jarakTerbaik) {
                $adaSeri = true;
            }
        }

        return $terdekat !== null && !$adaSeri && $jarakTerbaik <= (strlen($kata) >= 8 ? 2 : 1)
            ? $terdekat
            : $kata;
    }, $teks) ?? $teks;

    return preg_replace('/\s+/u', ' ', trim($teks)) ?? trim($teks);
}

function tanyaDaftarUnitAsisten(string $teks): bool
{
    if (preg_match('/\b(komponen|pemecahan)\b/u', $teks)) {
        return false;
    }

    $mintaNomor = preg_match('/\b(nomor|unit\s+(?:berapa|apa|mana)|no\s+unit)\b/u', $teks);
    $mintaDaftar = preg_match('/\b(apa\s+saja|mana\s+saja|berapa\s+saja|daftar|sebutkan|nomor)\b/u', $teks);
    $topikUnit = preg_match('/\b(unit|barang)\b/u', $teks);
    $aksiMasuk = preg_match('/\b(masuk|tercatat|ada|diterima)\b/u', $teks);

    return (bool) ($aksiMasuk && (($mintaNomor && $mintaDaftar) || ($topikUnit && $mintaDaftar)));
}

function komponenDalamPertanyaanAsisten(string $teks, array $namaKomponen): array
{
    $teksNormal = strtolower($teks);
    $teksNormal = preg_replace('/[^a-z0-9]+/u', ' ', $teksNormal) ?? $teksNormal;
    $teksNormal = ' ' . trim(preg_replace('/\s+/u', ' ', $teksNormal) ?? $teksNormal) . ' ';
    $ditemukan = [];

    foreach ($namaKomponen as $nama) {
        $namaNormal = strtolower(trim((string) $nama));
        $namaNormal = preg_replace('/[^a-z0-9]+/u', ' ', $namaNormal) ?? $namaNormal;
        $namaNormal = trim(preg_replace('/\s+/u', ' ', $namaNormal) ?? $namaNormal);
        if ($namaNormal !== '' && strpos($teksNormal, ' ' . $namaNormal . ' ') !== false) {
            $ditemukan[] = (string) $nama;
        }
    }

    usort($ditemukan, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
    return array_slice($ditemukan, 0, 1);
}

function tipeBarangDisebutAsisten(string $teks, string $tipeBarang, string $namaKomponen): bool
{
    $sisaPertanyaan = preg_replace(
        '/\b(nomor|berapa|daftar|sebutkan|apa|saja|mana|unit|barang|tipe|jenis|yang|ada|dengan|punya|tercatat|memiliki|pemecahan|komponen|di|pada|untuk|nomor)\b/u',
        ' ',
        $teks
    ) ?? $teks;
    $sisaPertanyaan = preg_replace('/\b\d+\b/u', ' ', $sisaPertanyaan) ?? $sisaPertanyaan;
    $namaKomponenNormal = strtolower($namaKomponen);
    $namaKomponenNormal = preg_replace('/[^a-z0-9]+/u', ' ', $namaKomponenNormal) ?? $namaKomponenNormal;
    foreach (preg_split('/\s+/u', trim($namaKomponenNormal)) ?: [] as $kataKomponen) {
        if ($kataKomponen !== '') {
            $sisaPertanyaan = preg_replace('/\b' . preg_quote($kataKomponen, '/') . '\b/u', ' ', $sisaPertanyaan) ?? $sisaPertanyaan;
        }
    }

    $frasaTipe = preg_replace('/[^a-z0-9]/u', '', $sisaPertanyaan) ?? '';
    if ($frasaTipe === '') {
        return false;
    }

    $tipeNormal = strtolower($tipeBarang);
    $tipeNormal = preg_replace('/[^a-z0-9]/u', '', $tipeNormal) ?? '';
    if ($tipeNormal === '') {
        return false;
    }

    similar_text($frasaTipe, $tipeNormal, $kemiripan);
    $batasEdit = max(2, (int) ceil(strlen($tipeNormal) * 0.05));

    return $kemiripan >= 85 || levenshtein($frasaTipe, $tipeNormal) <= $batasEdit;
}

function parseTanggalAsisten(string $nilai, DateTimeZone $zona): ?DateTimeImmutable
{
    $nilai = trim($nilai);
    if ($nilai === '') {
        return null;
    }

    $formatList = [
        '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d',
        '!d/m/Y H:i:s', '!d/m/Y H:i', '!d/m/Y',
        '!d-m-Y H:i:s', '!d-m-Y H:i', '!d-m-Y',
    ];

    foreach ($formatList as $format) {
        $tanggal = DateTimeImmutable::createFromFormat($format, $nilai, $zona);
        $error = DateTimeImmutable::getLastErrors();
        if ($tanggal !== false && ($error === false || ($error['warning_count'] === 0 && $error['error_count'] === 0))) {
            return $tanggal;
        }
    }

    $mungkin = preg_replace('/\s+/', ' ', $nilai);
    if ($mungkin === null) {
        return null;
    }

    try {
        return new DateTimeImmutable($mungkin, $zona);
    } catch (Exception $e) {
        return null;
    }
}

function hitungDataHarianAsisten(PDO $pdo, string $tabel, string $kolomTanggal, DateTimeImmutable $targetTanggal): int
{
    $kolom = $tabel === 'unit_masuk'
        ? '`' . $kolomTanggal . '`, `created_at`'
        : '`' . $kolomTanggal . '`';
    $baris = $pdo->query('SELECT ' . $kolom . ' FROM `' . $tabel . '`')->fetchAll(PDO::FETCH_ASSOC);
    $zona = new DateTimeZone('Asia/Jakarta');
    $jumlah = 0;

    foreach ($baris as $data) {
        $waktu = null;
        if ($tabel === 'unit_masuk' && !empty($data['created_at'])) {
            $waktu = parseTanggalAsisten((string) $data['created_at'], $zona);
        }
        if ($waktu === null) {
            $waktu = parseTanggalAsisten((string) ($data[$kolomTanggal] ?? ''), $zona);
        }
        if ($waktu !== null && $waktu->format('Y-m-d') === $targetTanggal->format('Y-m-d')) {
            $jumlah++;
        }
    }

    return $jumlah;
}

function cariTopikDanWaktu(string $teks): array
{
    $rentang = [
        'tabel' => 'unit_masuk',
        'label' => 'unit masuk',
        'field' => 'tanggal',
        'url' => 'dashboard/masuk.php',
    ];

    if (preg_match('/(pengembalian|retur|dikembalikan|balikan)/u', $teks)) {
        $rentang = [
            'tabel' => 'pengembalian',
            'label' => 'pengembalian',
            'field' => 'tanggal_kembali',
            'url' => 'dashboard/Pengembalian.php',
        ];
    } elseif (preg_match('/(komponen|pemecahan|spare ?part|sparepart)/u', $teks)) {
        $rentang = [
            'tabel' => 'pemecahan',
            'label' => 'komponen',
            'field' => 'tanggal',
            'url' => 'dashboard/Pemecahan.php',
        ];
    }

    $mode = 'day';
    if (preg_match('/(per\s*jam|tiap jam|jam-jam|jam ini|jamnya)/u', $teks)) {
        $mode = 'hour';
    } elseif (preg_match('/(per\s*menit|tiap menit|menit-menit|menit ini|menitnya)/u', $teks)) {
        $mode = 'minute';
    }

    $tanggalTarget = null;
    if (preg_match('/\bkemarin\b/u', $teks)) {
        $tanggalTarget = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $tanggalTarget = $tanggalTarget->modify('-1 day');
    } elseif (preg_match('/\btanggal\s+([0-9]{1,2}[\\/\-][0-9]{1,2}[\\/\-][0-9]{4}|[0-9]{4}-[0-9]{2}-[0-9]{2})/u', $teks, $match)) {
        $value = $match[1];
        $tanggalTarget = parseTanggalAsisten($value, new DateTimeZone('Asia/Jakarta'));
    } else {
        $tanggalTarget = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
    }

    return ['topik' => $rentang, 'mode' => $mode, 'target_date' => $tanggalTarget];
}

try {
    require_once dirname(__DIR__) . '/config/database.php';
    $pdo = koneksiDatabase();
    $jumlah = static function (PDO $pdo, string $tabel): int {
        return (int) $pdo->query('SELECT COUNT(*) FROM `' . $tabel . '`')->fetchColumn();
    };

    $ringkasan = [
        'tipe' => $jumlah($pdo, 'tipe_barang'),
        'unit' => $jumlah($pdo, 'unit_masuk'),
        'komponen' => $jumlah($pdo, 'pemecahan'),
        'pengembalian' => $jumlah($pdo, 'pengembalian'),
        'rusak' => (int) $pdo->query("SELECT COUNT(*) FROM pemecahan WHERE LOWER(COALESCE(kondisi, '')) LIKE '%rusak%'")->fetchColumn(),
        'perlu_diperiksa' => (int) $pdo->query("SELECT COUNT(*) FROM pemecahan WHERE LOWER(COALESCE(kondisi, '')) LIKE '%pemeriksaan%'")->fetchColumn(),
    ];

    $teks = normalisasiPertanyaanAsisten($pesan);
    $jawaban = '';
    $aksi = [];
    $namaKomponenDitanya = komponenDalamPertanyaanAsisten(
        $teks,
        $pdo->query('SELECT `nama` FROM `master_komponen` UNION SELECT DISTINCT `nama_komponen` FROM `pemecahan` WHERE `nama_komponen` IS NOT NULL UNION SELECT DISTINCT `nama_komponen` FROM `pengembalian` WHERE `nama_komponen` IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN)
    );

    if (preg_match('/\b(halo|hai|hi|pagi|siang|sore|malam|assalamualaikum)\b/u', $teks)) {
        $jawaban = 'Halo! Saya Maryam, siap membantu cek unit masuk, komponen, pengembalian, dan ringkasan data servis hari ini.';
    } elseif (preg_match('/(bantuan|bisa apa|fitur|menu|cara menggunakan|panduan)/u', $teks)) {
        $jawaban = "Saya dapat membantu:\n• melihat jumlah unit, tipe barang, komponen, dan pengembalian;\n• mencari nomor unit berdasarkan nama komponen dan tipe barang;\n• menghitung unit yang belum memiliki catatan pemecahan komponen tertentu;\n• menampilkan ringkasan harian unit masuk, komponen, dan pengembalian;\n• mengecek data hari ini, kemarin, atau tanggal tertentu;\n• menampilkan data per jam atau per menit bila waktu pencatatan tersedia;\n• memandu penggunaan menu aplikasi.";
        $aksi = [
            tautanAsisten('Dashboard', 'dashboard/index.php'),
            tautanAsisten('Unit Masuk', 'dashboard/masuk.php'),
            tautanAsisten('Pemecahan', 'dashboard/Pemecahan.php'),
            tautanAsisten('Pengembalian', 'dashboard/Pengembalian.php'),
        ];
    } elseif (
        $namaKomponenDitanya !== []
        && preg_match('/\b(berapa|jumlah|banyak|nomor|daftar|sebutkan)\b/u', $teks)
        && preg_match('/\b(tidak\s+(?:ada|memiliki|tercatat)|belum\s+(?:ada|memiliki|tercatat)|tanpa)\b/u', $teks)
    ) {
        $teksRingkas = preg_replace('/[^a-z0-9]/u', '', strtolower($teks)) ?? '';
        $tipeDitanya = null;
        $tipeRows = $pdo->query("SELECT DISTINCT `tipe` FROM `unit_masuk` WHERE `tipe` IS NOT NULL AND `tipe` <> ''")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tipeRows as $tipeBarang) {
            $tipeRingkas = preg_replace('/[^a-z0-9]/u', '', strtolower((string) $tipeBarang)) ?? '';
            if ($tipeRingkas !== '' && strpos($teksRingkas, $tipeRingkas) !== false) {
                $tipeDitanya = (string) $tipeBarang;
                break;
            }
        }

        if ($tipeDitanya === null) {
            $jawaban = 'Saya belum bisa mencocokkan tipe barang. Coba tulis nama tipe sesuai yang tercatat di aplikasi.';
        } else {
            $namaKomponen = $namaKomponenDitanya[0];
            $cariUnitTanpaKomponen = $pdo->prepare(
                "SELECT u.`id` FROM `unit_masuk` AS u
                WHERE u.`tipe` = :tipe
                AND NOT EXISTS (
                    SELECT 1 FROM `pemecahan` AS p
                    WHERE p.`id_unit` = u.`id`
                    AND LOWER(TRIM(COALESCE(p.`nama_komponen`, ''))) = LOWER(:komponen)
                    AND NOT EXISTS (
                        SELECT 1 FROM `pengembalian` AS k
                        WHERE k.`id_komponen` = p.`id`
                    )
                )
                ORDER BY u.`posisi`"
            );
            $cariUnitTanpaKomponen->execute([
                'tipe' => $tipeDitanya,
                'komponen' => $namaKomponen,
            ]);
            $idUnitTanpaKomponen = $cariUnitTanpaKomponen->fetchAll(PDO::FETCH_COLUMN);
            $jumlahUnitTanpaKomponen = count($idUnitTanpaKomponen);
            $jawaban = sprintf(
                'Untuk tipe barang %s, ada %d unit yang belum memiliki pemecahan aktif %s.',
                $tipeDitanya,
                $jumlahUnitTanpaKomponen,
                $namaKomponen
            );

            if (preg_match('/\b(nomor|daftar|sebutkan)\b/u', $teks) && $jumlahUnitTanpaKomponen > 0) {
                $nomorUnitTanpaKomponen = [];
                foreach ($idUnitTanpaKomponen as $idUnit) {
                    if (preg_match('/^\s*0*(\d+)\s*-/u', (string) $idUnit, $nomorCocok)) {
                        $nomor = ltrim($nomorCocok[1], '0');
                        $nomorUnitTanpaKomponen[] = $nomor === '' ? '0' : $nomor;
                    }
                }

                $nomorDitampilkan = array_slice($nomorUnitTanpaKomponen, 0, 30);
                $jawaban .= ' Nomor unit: ' . implode(', ', $nomorDitampilkan) . '.';
                if (count($nomorUnitTanpaKomponen) > count($nomorDitampilkan)) {
                    $jawaban .= sprintf(' dan %d nomor lainnya.', count($nomorUnitTanpaKomponen) - count($nomorDitampilkan));
                }
            } elseif ($jumlahUnitTanpaKomponen === 0) {
                $jawaban = sprintf('Untuk tipe barang %s, semua unit sudah memiliki pemecahan aktif %s.', $tipeDitanya, $namaKomponen);
            }
        }
        $aksi[] = tautanAsisten('Buka Pemecahan', 'dashboard/Pemecahan.php');
    } elseif (
        $namaKomponenDitanya !== []
        && preg_match('/\b(kembali|balik|pengembalian|retur|dikembalikan)\b/u', $teks)
        && preg_match('/\b(nomor|berapa|daftar|sebutkan)\b/u', $teks)
    ) {
        $namaKomponen = $namaKomponenDitanya[0];
        $ambilPengembalian = $pdo->prepare(
            "SELECT `id_unit`, `tipe_barang` FROM `pengembalian`
            WHERE LOWER(TRIM(COALESCE(`nama_komponen`, ''))) = LOWER(:komponen)
            ORDER BY `posisi`"
        );
        $ambilPengembalian->execute(['komponen' => $namaKomponen]);
        $barisPengembalian = $ambilPengembalian->fetchAll(PDO::FETCH_ASSOC);

        $tipeTersedia = $pdo->query("SELECT DISTINCT `tipe` FROM `unit_masuk` WHERE `tipe` IS NOT NULL AND `tipe` <> ''")->fetchAll(PDO::FETCH_COLUMN);
        usort($tipeTersedia, static fn($a, $b): int => strlen((string) $b) <=> strlen((string) $a));
        $teksRingkas = preg_replace('/[^a-z0-9]/u', '', strtolower($teks)) ?? '';
        $tipeDitanya = null;
        foreach ($tipeTersedia as $tipeBarang) {
            $tipeRingkas = preg_replace('/[^a-z0-9]/u', '', strtolower((string) $tipeBarang)) ?? '';
            if ($tipeRingkas !== '' && strpos($teksRingkas, $tipeRingkas) !== false) {
                $tipeDitanya = (string) $tipeBarang;
                break;
            }
        }

        $nomorUnitKembali = [];
        foreach ($barisPengembalian as $baris) {
            $idUnit = trim((string) ($baris['id_unit'] ?? ''));
            $tipePengembalian = trim((string) ($baris['tipe_barang'] ?? ''));
            if ($tipePengembalian === '' && preg_match('/^\s*0*\d+\s*-\s*(.+)$/u', $idUnit, $bagianId)) {
                $tipePengembalian = trim($bagianId[1]);
            }
            if ($tipeDitanya !== null && strcasecmp($tipePengembalian, $tipeDitanya) !== 0) {
                continue;
            }
            if (preg_match('/^\s*0*(\d+)\s*-/u', $idUnit, $nomorCocok)) {
                $nomor = ltrim($nomorCocok[1], '0');
                $nomorUnitKembali[] = $nomor === '' ? '0' : $nomor;
            }
        }

        $nomorUnitKembali = array_values(array_unique($nomorUnitKembali));
        $labelTipe = $tipeDitanya === null ? '' : ' untuk tipe barang ' . $tipeDitanya;
        if ($nomorUnitKembali === []) {
            $jawaban = sprintf('Belum ada catatan pengembalian komponen %s%s.', $namaKomponen, $labelTipe);
        } else {
            $nomorDitampilkan = array_slice($nomorUnitKembali, 0, 30);
            $jawaban = sprintf(
                'Ada %d unit dengan komponen %s yang tercatat kembali%s. Nomor unit: %s.',
                count($nomorUnitKembali),
                $namaKomponen,
                $labelTipe,
                implode(', ', $nomorDitampilkan)
            );
            if (count($nomorUnitKembali) > count($nomorDitampilkan)) {
                $jawaban .= sprintf(' dan %d nomor lainnya.', count($nomorUnitKembali) - count($nomorDitampilkan));
            }
        }
        $aksi[] = tautanAsisten('Buka Pengembalian', 'dashboard/Pengembalian.php');
    } elseif (
        $namaKomponenDitanya !== []
        && preg_match('/\b(nomor|berapa|daftar|sebutkan)\b/u', $teks)
        && preg_match('/\b(komponen|pemecahan)\b/u', $teks)
    ) {
        $barisPemecahan = $pdo->query('SELECT `id_unit`, `nama_komponen` FROM `pemecahan` WHERE `id_unit` IS NOT NULL ORDER BY `posisi`')->fetchAll(PDO::FETCH_ASSOC);
        $unitPerTipe = [];
        foreach ($barisPemecahan as $baris) {
            $namaKomponen = (string) ($baris['nama_komponen'] ?? '');
            if (!in_array($namaKomponen, $namaKomponenDitanya, true)) {
                continue;
            }

            $idUnit = trim((string) ($baris['id_unit'] ?? ''));
            if (!preg_match('/^\s*0*\d+\s*-\s*(.+)$/u', $idUnit, $bagianId)) {
                continue;
            }

            $tipeBarang = trim($bagianId[1]);
            $unitPerTipe[$tipeBarang][$idUnit] = true;
        }

        $tipeTersedia = [];
        $unitRows = $pdo->query('SELECT DISTINCT `id` FROM `unit_masuk`')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($unitRows as $idUnit) {
            if (preg_match('/^\s*0*\d+\s*-\s*(.+)$/u', (string) $idUnit, $bagianId)) {
                $tipeTersedia[] = trim($bagianId[1]);
            }
        }

        $tipeDitanya = null;
        foreach (array_unique($tipeTersedia) as $tipeBarang) {
            if (tipeBarangDisebutAsisten($teks, $tipeBarang, $namaKomponenDitanya[0])) {
                $tipeDitanya = $tipeBarang;
                break;
            }
        }

        $teksTipe = preg_replace(
            '/\b(nomor|berapa|daftar|sebutkan|apa|saja|mana|unit|barang|tipe|jenis|yang|ada|dengan|punya|tercatat|memiliki|pemecahan|komponen|di|pada|untuk)\b/u',
            ' ',
            $teks
        ) ?? $teks;
        $teksTipe = preg_replace('/\b\d+\b/u', ' ', $teksTipe) ?? $teksTipe;
        $teksTipe = preg_replace('/[^a-z0-9]/u', '', $teksTipe) ?? '';
        foreach ($namaKomponenDitanya as $namaKomponen) {
            $namaKomponenNormal = preg_replace('/[^a-z0-9]/u', '', strtolower($namaKomponen)) ?? '';
            if ($namaKomponenNormal !== '') {
                $teksTipe = str_replace($namaKomponenNormal, '', $teksTipe);
            }
        }

        if ($teksTipe !== '' && $tipeDitanya === null) {
            $jawaban = 'Saya menemukan nama komponennya, tetapi belum bisa mencocokkan tipe barang. Coba tulis tipe barang sesuai nama yang tercatat di aplikasi.';
        } else {
            $unitCocok = [];
            if ($tipeDitanya !== null) {
                $unitCocok = array_keys($unitPerTipe[$tipeDitanya] ?? []);
            } else {
                foreach ($unitPerTipe as $unitTipe) {
                    array_push($unitCocok, ...array_keys($unitTipe));
                }
            }

            $nomorUnit = [];
            foreach ($unitCocok as $idUnit) {
                if (preg_match('/^\s*0*(\d+)\s*-/u', $idUnit, $nomorCocok)) {
                    $nomor = ltrim($nomorCocok[1], '0');
                    $nomorUnit[] = $nomor === '' ? '0' : $nomor;
                }
            }
            $nomorUnit = array_values(array_unique($nomorUnit));
            $namaKomponen = $namaKomponenDitanya[0];

            if ($nomorUnit === []) {
                $jawaban = $tipeDitanya !== null
                    ? sprintf('Belum ada catatan pemecahan komponen %s untuk tipe barang %s.', $namaKomponen, $tipeDitanya)
                    : sprintf('Belum ada catatan pemecahan komponen %s.', $namaKomponen);
            } else {
                $nomorDitampilkan = array_slice($nomorUnit, 0, 30);
                $jawaban = $tipeDitanya !== null
                    ? sprintf('Untuk tipe barang %s, ada %d unit dengan pemecahan komponen %s. Nomor unit: %s.', $tipeDitanya, count($nomorUnit), $namaKomponen, implode(', ', $nomorDitampilkan))
                    : sprintf('Ada %d unit dengan pemecahan komponen %s. Nomor unit: %s.', count($nomorUnit), $namaKomponen, implode(', ', $nomorDitampilkan));
                if (count($nomorUnit) > count($nomorDitampilkan)) {
                    $jawaban .= sprintf(' dan %d nomor lainnya.', count($nomorUnit) - count($nomorDitampilkan));
                }
            }
        }
        $aksi[] = tautanAsisten('Buka Pemecahan', 'dashboard/Pemecahan.php');
    } elseif (tanyaDaftarUnitAsisten($teks)) {
        $filterTanggal = preg_match('/(hari ini|kemarin|tanggal\s+[0-9]{1,2}[\\/\-][0-9]{1,2}[\\/\-][0-9]{4}|tanggal\s+[0-9]{4}-[0-9]{2}-[0-9]{2})/u', $teks);
        $targetDate = $filterTanggal
            ? cariTopikDanWaktu($teks)['target_date']
            : new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $unitRows = $pdo->query('SELECT `id`, `tanggal`, `created_at` FROM `unit_masuk` ORDER BY `posisi`')->fetchAll(PDO::FETCH_ASSOC);
        $nomorUnit = [];
        $zona = new DateTimeZone('Asia/Jakarta');

        foreach ($unitRows as $unit) {
            $waktu = !empty($unit['created_at'])
                ? parseTanggalAsisten((string) $unit['created_at'], $zona)
                : null;
            if ($waktu === null) {
                $waktu = parseTanggalAsisten((string) ($unit['tanggal'] ?? ''), $zona);
            }
            if ($waktu === null || $waktu->format('Y-m-d') !== $targetDate->format('Y-m-d')) {
                continue;
            }

            $idUnit = trim((string) ($unit['id'] ?? ''));
            if (preg_match('/^\s*0*(\d+)(?:\s*-|$)/u', $idUnit, $nomorCocok)) {
                $nomor = ltrim($nomorCocok[1], '0');
                $nomorUnit[] = $nomor === '' ? '0' : $nomor;
            }
        }

        if ($nomorUnit === []) {
            $jawaban = sprintf('Pada %s, belum ada unit yang masuk.', $targetDate->format('d/m/Y'));
        } else {
            $jawaban = sprintf(
                'Pada %s, unit yang masuk bernomor: %s.',
                $targetDate->format('d/m/Y'),
                implode(', ', $nomorUnit)
            );
        }
        $aksi[] = tautanAsisten('Buka Unit Masuk', 'dashboard/masuk.php');
    } elseif (
        preg_match('/(hari ini|kemarin|tanggal\s+[0-9]{1,2}[\\/\-][0-9]{1,2}[\\/\-][0-9]{4}|tanggal\s+[0-9]{4}-[0-9]{2}-[0-9]{2}|harian|per\s+hari|tiap\s+hari|setiap\s+hari)/u', $teks)
        && (
            preg_match('/(dashboard|ringkasan|rekap|semua data|semua aktivitas|dll|lainnya)/u', $teks)
            || (
                preg_match('/unit|barang/u', $teks)
                && preg_match('/(komponen|pemecahan)/u', $teks)
            )
            || (
                preg_match('/unit|barang/u', $teks)
                && preg_match('/pengembalian/u', $teks)
            )
            || (
                preg_match('/(komponen|pemecahan)/u', $teks)
                && preg_match('/pengembalian/u', $teks)
            )
        )
    ) {
        $targetDate = cariTopikDanWaktu($teks)['target_date'];
        $unitHarian = hitungDataHarianAsisten($pdo, 'unit_masuk', 'tanggal', $targetDate);
        $komponenHarian = hitungDataHarianAsisten($pdo, 'pemecahan', 'tanggal', $targetDate);
        $pengembalianHarian = hitungDataHarianAsisten($pdo, 'pengembalian', 'tanggal_kembali', $targetDate);
        $jawaban = sprintf(
            "Ringkasan data harian pada %s:\n• Unit masuk: %d\n• Komponen dicatat/dipecah: %d\n• Pengembalian: %d",
            $targetDate->format('d/m/Y'),
            $unitHarian,
            $komponenHarian,
            $pengembalianHarian
        );
        $aksi = [
            tautanAsisten('Buka Dashboard', 'dashboard/index.php'),
            tautanAsisten('Buka Unit Masuk', 'dashboard/masuk.php'),
            tautanAsisten('Buka Pemecahan', 'dashboard/Pemecahan.php'),
            tautanAsisten('Buka Pengembalian', 'dashboard/Pengembalian.php'),
        ];
    } elseif (preg_match('/(hari ini|kemarin|tanggal\s+[0-9]{1,2}[\\/\-][0-9]{1,2}[\\/\-][0-9]{4}|tanggal\s+[0-9]{4}-[0-9]{2}-[0-9]{2}|per\s*jam|per\s*menit|jam ini|menit ini)/u', $teks)) {
        $konfigurasi = cariTopikDanWaktu($teks);
        $topik = $konfigurasi['topik'];
        $targetDate = $konfigurasi['target_date'];
        $mode = $konfigurasi['mode'];
        $tabel = $topik['tabel'];
        $field = $topik['field'];
        $label = $topik['label'];

        $rows = $pdo->query('SELECT * FROM `' . $tabel . '`')->fetchAll();
        $total = 0;
        $kelompok = [];
        $zona = new DateTimeZone('Asia/Jakarta');

        foreach ($rows as $row) {
            $nilaiTanggal = (string) ($row[$field] ?? '');
            $nilaiCreated = (string) ($row['created_at'] ?? '');
            $waktu = parseTanggalAsisten($nilaiTanggal, $zona);
            if ($waktu === null && $tabel === 'unit_masuk' && $nilaiCreated !== '') {
                $waktu = parseTanggalAsisten($nilaiCreated, $zona);
            }
            if ($waktu === null) {
                continue;
            }

            if ($waktu->format('Y-m-d') !== $targetDate->format('Y-m-d')) {
                continue;
            }

            $total++;
            if ($mode === 'hour') {
                $kunci = $waktu->format('H:00');
                $kelompok[$kunci] = ($kelompok[$kunci] ?? 0) + 1;
            } elseif ($mode === 'minute') {
                $kunci = $waktu->format('H:i');
                $kelompok[$kunci] = ($kelompok[$kunci] ?? 0) + 1;
            }
        }

        $judulTanggal = $targetDate->format('d/m/Y');
        if ($mode === 'day') {
            $jawaban = sprintf('Pada %s, ada %d %s yang tercatat.', $judulTanggal, $total, $label);
        } else {
            if ($total === 0) {
                $jawaban = sprintf('Pada %s, belum ada %s yang dicatat untuk data %s.', $judulTanggal, $label, $mode === 'hour' ? 'per jam' : 'per menit');
            } else {
                ksort($kelompok);
                $detail = [];
                foreach ($kelompok as $key => $value) {
                    $detail[] = $key . ' (' . $value . ')';
                }
                $jawaban = sprintf('Rincian %s pada %s: %s.', $mode === 'hour' ? 'per jam' : 'per menit', $judulTanggal, implode(', ', $detail));
            }
        }

        $aksi[] = tautanAsisten('Buka ' . ucfirst($label), $topik['url']);
    } elseif (preg_match('/(ringkasan|rekap|semua data|data aplikasi|jumlah data|total data)/u', $teks)) {
        $jawaban = sprintf(
            "Ringkasan data saat ini:\n• %d tipe barang\n• %d unit masuk\n• %d komponen tercatat\n• %d pengembalian",
            $ringkasan['tipe'],
            $ringkasan['unit'],
            $ringkasan['komponen'],
            $ringkasan['pengembalian']
        );
        $aksi[] = tautanAsisten('Buka Dashboard', 'dashboard/index.php');
    } elseif (preg_match('/(rusak|pemeriksaan|kondisi komponen|komponen.*kondisi)/u', $teks)) {
        $jawaban = sprintf(
            "Dari %d komponen yang tercatat, %d berstatus rusak dan %d perlu pemeriksaan. Untuk melihat rincian atau memperbarui datanya, buka halaman Pemecahan.",
            $ringkasan['komponen'],
            $ringkasan['rusak'],
            $ringkasan['perlu_diperiksa']
        );
        $aksi[] = tautanAsisten('Buka Pemecahan', 'dashboard/Pemecahan.php');
    } elseif (preg_match('/(pengembalian|dikembalikan|retur|balikan)/u', $teks)) {
        $jawaban = sprintf(
            'Saat ini ada %d catatan pengembalian. Catatan baru dapat ditambahkan melalui menu Pengembalian; pilih tipe barang, unit, komponen, dan alasan pengembalian.',
            $ringkasan['pengembalian']
        );
        $aksi[] = tautanAsisten('Buka Pengembalian', 'dashboard/Pengembalian.php');
    } elseif (preg_match('/(komponen|spare ?part|pemecahan)/u', $teks)) {
        $jawaban = sprintf(
            'Saat ini terdapat %d komponen yang sudah dicatat pada %d tipe barang. Anda dapat menambah atau mengubah catatan melalui menu Pemecahan.',
            $ringkasan['komponen'],
            $ringkasan['tipe']
        );
        $aksi[] = tautanAsisten('Buka Pemecahan', 'dashboard/Pemecahan.php');
    } elseif (preg_match('/(tipe barang|jenis barang)/u', $teks)) {
        $jawaban = sprintf('Saat ini ada %d tipe barang dan %d unit masuk. Daftar unit per tipe tersedia di Dashboard.', $ringkasan['tipe'], $ringkasan['unit']);
        $aksi[] = tautanAsisten('Buka Tipe Barang', 'dashboard/tipe_barang.php');
        $aksi[] = tautanAsisten('Buka Dashboard', 'dashboard/index.php');
    } elseif (preg_match('/(unit|barang masuk|stok|masuk)/u', $teks)) {
        $jawaban = sprintf(
            'Saat ini ada %d unit masuk dari %d tipe barang. Untuk mencatat unit baru, buka Unit Masuk, pilih tipe, lalu isi nomor unit, tanggal, dan status.',
            $ringkasan['unit'],
            $ringkasan['tipe']
        );
        $aksi[] = tautanAsisten('Buka Unit Masuk', 'dashboard/masuk.php');
    } elseif (preg_match('/(tambah|catat|input|buat|memasukkan)/u', $teks)) {
        $jawaban = 'Pilih menu sesuai data yang ingin dicatat. Unit baru dicatat di Unit Masuk; komponen yang dilepas/diperiksa di Pemecahan; barang atau komponen yang kembali dicatat di Pengembalian.';
        $aksi = [
            tautanAsisten('Unit Masuk', 'dashboard/masuk.php'),
            tautanAsisten('Pemecahan', 'dashboard/Pemecahan.php'),
            tautanAsisten('Pengembalian', 'dashboard/Pengembalian.php'),
        ];
    } else {
        $jawaban = 'Maaf, saya belum memahami pertanyaan itu. Coba tanyakan “ringkasan data”, “hari ini ada berapa unit masuk”, “per jam”, “per menit”, atau “berapa komponen rusak”.';
        $aksi[] = tautanAsisten('Lihat Dashboard', 'dashboard/index.php');
    }

    balasAsisten(['answer' => $jawaban, 'actions' => $aksi]);
} catch (Throwable $error) {
    error_log('Maryam assistant error: ' . $error->getMessage());
    balasAsisten(['error' => 'Data asisten tidak dapat dimuat. Periksa koneksi MySQL, file JSON, dan ekstensi PDO SQLite, lalu coba lagi.'], 500);
}
