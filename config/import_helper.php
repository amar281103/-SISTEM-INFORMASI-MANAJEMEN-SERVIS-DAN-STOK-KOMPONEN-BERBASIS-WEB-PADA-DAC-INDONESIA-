<?php

declare(strict_types=1);
function bacaBarisImpor(string $lokasiFile, string $namaFile): array
{
    $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
    if (!in_array($ekstensi, ['csv', 'xls', 'xlsx'], true)) {
        throw new RuntimeException('Format file tidak didukung. Gunakan CSV, XLS hasil ekspor aplikasi, atau XLSX.');
    }

    $isi = file_get_contents($lokasiFile);
    if ($isi === false || $isi === '') {
        throw new RuntimeException('File impor kosong atau tidak dapat dibaca.');
    }
    if (strlen($isi) > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file impor maksimal 5 MB.');
    }

    if ($ekstensi === 'csv') {
        return bacaCsvImpor($isi);
    }
    if ($ekstensi === 'xlsx') {
        return bacaXlsxImpor($lokasiFile);
    }
    return bacaXmlExcelImpor($isi);
}

function bacaCsvImpor(string $isi): array
{
    if (str_starts_with($isi, "\xFF\xFE")) {
        $isi = mb_convert_encoding(substr($isi, 2), 'UTF-8', 'UTF-16LE');
    } elseif (str_starts_with($isi, "\xFE\xFF")) {
        $isi = mb_convert_encoding(substr($isi, 2), 'UTF-8', 'UTF-16BE');
    } else {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
    }
    $barisAwal = strtok($isi, "\r\n");
    if ($barisAwal === false) {
        throw new RuntimeException('File CSV tidak memiliki judul kolom.');
    }
    $pemisah = ',';
    $jumlahKolom = 0;
    foreach ([',', ';', "\t"] as $calon) {
        $jumlah = count(str_getcsv($barisAwal, $calon));
        if ($jumlah > $jumlahKolom) {
            $jumlahKolom = $jumlah;
            $pemisah = $calon;
        }
    }

    $handle = fopen('php://temp', 'r+');
    if ($handle === false) {
        throw new RuntimeException('File CSV tidak dapat diproses.');
    }
    fwrite($handle, $isi);
    rewind($handle);
    $baris = [];
    while (($kolom = fgetcsv($handle, null, $pemisah, '"', '')) !== false) {
        if (count($kolom) === 1 && trim((string) $kolom[0]) === '') {
            continue;
        }
        $baris[] = array_map(static fn ($nilai): string => trim((string) $nilai), $kolom);
    }
    fclose($handle);
    return barisMenjadiAsosiatif($baris);
}

function bacaXmlExcelImpor(string $isi): array
{
    if (stripos($isi, '<Workbook') === false) {
        throw new RuntimeException('File XLS tidak dikenali. Gunakan file XLS hasil ekspor aplikasi atau CSV.');
    }
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($isi, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors(false);
    if ($xml === false || $errors) {
        throw new RuntimeException('Struktur file Excel XML tidak valid.');
    }

    $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
    $sheet = $xml->xpath('//ss:Worksheet[1]/ss:Table/ss:Row');
    if (!$sheet) {
        throw new RuntimeException('File Excel tidak berisi tabel pada sheet pertama.');
    }
    $baris = [];
    foreach ($sheet as $row) {
        $row->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $cells = $row->xpath('./ss:Cell');
        $nilaiBaris = [];
        $posisi = 0;
        foreach ($cells as $cell) {
            $atribut = $cell->attributes('urn:schemas-microsoft-com:office:spreadsheet');
            $indeks = isset($atribut['Index']) ? (int) $atribut['Index'] - 1 : $posisi;
            while (count($nilaiBaris) < $indeks) $nilaiBaris[] = '';
            $cell->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $data = $cell->xpath('./ss:Data');
            $nilaiBaris[] = $data ? trim((string) $data[0]) : '';
            $posisi = $indeks + 1;
        }
        $baris[] = $nilaiBaris;
    }
    return barisMenjadiAsosiatif($baris);
}

function bacaXlsxImpor(string $lokasiFile): array
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Dukungan XLSX tidak tersedia di server. Simpan file Excel sebagai CSV atau XLS hasil ekspor aplikasi.');
    }
    $arsip = new ZipArchive();
    if ($arsip->open($lokasiFile) !== true) {
        throw new RuntimeException('File XLSX tidak dapat dibuka.');
    }
    try {
        $shared = [];
        $isiShared = $arsip->getFromName('xl/sharedStrings.xml');
        if ($isiShared !== false) {
            $sharedXml = simplexml_load_string($isiShared, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($sharedXml === false) throw new RuntimeException('Daftar teks XLSX tidak valid.');
            foreach ($sharedXml->xpath('//m:si') ?: [] as $item) {
                $item->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $teks = '';
                foreach ($item->xpath('.//m:t') ?: [] as $t) {
                    $teks .= (string) $t;
                }
                $shared[] = $teks;
            }
        }

        $worksheetName = 'xl/worksheets/sheet1.xml';
        $workbookText = $arsip->getFromName('xl/workbook.xml');
        $relationsText = $arsip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookText !== false && $relationsText !== false) {
            $workbook = simplexml_load_string($workbookText, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            $relations = simplexml_load_string($relationsText, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($workbook !== false && $relations !== false) {
                $workbook->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $sheets = $workbook->xpath('//m:sheets/m:sheet');
                $relationId = null;
                if ($sheets) {
                    $relationId = (string) $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                }
                if ($relationId !== null && $relationId !== '') {
                    $relations->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
                    foreach ($relations->xpath('//r:Relationship') ?: [] as $relation) {
                        if ((string) $relation['Id'] === $relationId) {
                            $target = ltrim((string) $relation['Target'], '/');
                            $worksheetName = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                            break;
                        }
                    }
                }
            }
        }

        $isiSheet = $arsip->getFromName($worksheetName);
        if ($isiSheet === false) throw new RuntimeException('Sheet pertama XLSX tidak ditemukan.');
        $sheet = simplexml_load_string($isiSheet, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($sheet === false) throw new RuntimeException('Isi sheet XLSX tidak valid.');
        $sheet->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rows = $sheet->xpath('//m:sheetData/m:row');
        $baris = [];
        foreach ($rows ?: [] as $row) {
            $row->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $nilaiBaris = [];
            foreach ($row->xpath('./m:c') ?: [] as $cell) {
                $cell->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                preg_match('/^([A-Z]+)/', (string) $cell['r'], $kolomHuruf);
                $indeks = isset($kolomHuruf[1]) ? kolomExcelKeIndeks($kolomHuruf[1]) : count($nilaiBaris);
                $jenis = (string) $cell['t'];
                $nilaiNode = $cell->xpath('./m:v');
                $nilai = $nilaiNode ? (string) $nilaiNode[0] : '';
                if ($jenis === 's' && isset($shared[(int) $nilai])) {
                    $nilai = $shared[(int) $nilai];
                } elseif ($jenis === 'inlineStr') {
                    $teksNode = $cell->xpath('./m:is//m:t');
                    $nilai = implode('', array_map('strval', $teksNode ?: []));
                }
                while (count($nilaiBaris) <= $indeks) $nilaiBaris[] = '';
                $nilaiBaris[$indeks] = trim($nilai);
            }
            $baris[] = $nilaiBaris;
        }
        return barisMenjadiAsosiatif($baris);
    } finally {
        $arsip->close();
    }
}

function kolomExcelKeIndeks(string $kolom): int
{
    $indeks = 0;
    foreach (str_split($kolom) as $huruf) {
        $indeks = $indeks * 26 + ord($huruf) - 64;
    }
    return $indeks - 1;
}

function barisMenjadiAsosiatif(array $baris): array
{
    if (count($baris) < 2) {
        throw new RuntimeException('File impor harus memiliki judul kolom dan minimal satu baris data.');
    }
    $judul = array_map('normalisasiJudulImpor', array_shift($baris));
    if (count(array_filter($judul, static fn ($nilai): bool => $nilai !== '')) === 0) {
        throw new RuntimeException('Judul kolom tidak ditemukan pada baris pertama.');
    }
    $hasil = [];
    foreach ($baris as $nomor => $nilaiBaris) {
        if (count(array_filter($nilaiBaris, static fn ($nilai): bool => trim((string) $nilai) !== '')) === 0) continue;
        $asosiatif = [];
        foreach ($judul as $indeks => $nama) {
            if ($nama !== '') $asosiatif[$nama] = trim((string) ($nilaiBaris[$indeks] ?? ''));
        }
        $asosiatif['_baris'] = $nomor + 2;
        $hasil[] = $asosiatif;
    }
    return $hasil;
}

function normalisasiJudulImpor(string $judul): string
{
    $judul = mb_strtolower(trim($judul), 'UTF-8');
    $judul = str_replace(['.', ':', '_', '-', '/', '\\'], ' ', $judul);
    return trim(preg_replace('/\s+/', ' ', $judul));
}

function nilaiKolomImpor(array $baris, array $nama): string
{
    foreach ($nama as $judul) {
        $kunci = normalisasiJudulImpor($judul);
        if (isset($baris[$kunci])) return trim((string) $baris[$kunci]);
    }
    return '';
}

function nomorUnitDariImpor(string $nomor, string $tipe = ''): string
{
    $nomor = trim($nomor);
    if (preg_match('/^(\d+)-(.+)$/', $nomor, $bagian)) {
        return $bagian[1] . '-' . $bagian[2];
    }
    if ($nomor === '' || $tipe === '' || !ctype_digit($nomor)) return '';
    return str_pad($nomor, 3, '0', STR_PAD_LEFT) . '-' . $tipe;
}

function tanggalExcelKeTeks(string $tanggal): string
{
    $tanggal = trim($tanggal);
    if (is_numeric($tanggal) && (float) $tanggal > 0 && (float) $tanggal < 100000) {
        $hari = (int) floor((float) $tanggal);
        $waktu = ((float) $tanggal - $hari) * 86400;
        $hasil = (new DateTimeImmutable('1899-12-30'))->modify('+' . $hari . ' days');
        if ($waktu > 0) $hasil = $hasil->modify('+' . (int) round($waktu) . ' seconds');
        return $hasil->format($waktu > 0 ? 'd/m/Y H:i' : 'd/m/Y');
    }
    return $tanggal;
}
