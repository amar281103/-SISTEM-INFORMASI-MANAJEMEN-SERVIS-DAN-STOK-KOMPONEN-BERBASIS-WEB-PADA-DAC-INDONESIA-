<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
wajibLogin();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$daftarUnit = bacaData('unit');
$daftarTipe = bacaData('tipe');
$daftarKomponen = bacaData('komponen');

// Fungsi ambil nomor dari ID
function ambilNomorUnit($idLengkap)
{
    if (preg_match('/^(\d+)-/', $idLengkap, $cocok)) {
        return $cocok[1];
    }
    return '-';
}

// === HITUNG JUMLAH UNIT PER TIPE ===
$jumlahUnitPerTipe = [];
foreach ($daftarUnit as $unit) {
    $namaTipe = $unit['tipe'];
    if (!isset($jumlahUnitPerTipe[$namaTipe])) {
        $jumlahUnitPerTipe[$namaTipe] = 0;
    }
    $jumlahUnitPerTipe[$namaTipe]++;
}
ksort($jumlahUnitPerTipe);

// === HITUNG RINGKASAN KOMPONEN BERDASARKAN PEMECAHAN ===
$ringkasanKomponen = [];
foreach ($daftarKomponen as $kmp) {
    $nama = $kmp['nama_komponen'];
    if (!isset($ringkasanKomponen[$nama])) {
        $ringkasanKomponen[$nama] = 0;
    }
    $ringkasanKomponen[$nama]++;
}
ksort($ringkasanKomponen);

// === KELOMPOKKAN KOMPONEN BERDASARKAN TIPE BARANG ===
$komponenPerTipe = [];
foreach ($daftarKomponen as $kmp) {
    // Ambil tipe dari id_unit (format: "001-Nama Tipe")
    $tipeDariId = preg_replace('/^\d+-/', '', $kmp['id_unit']);
    $namaKmp = $kmp['nama_komponen'];

    if (!isset($komponenPerTipe[$tipeDariId])) {
        $komponenPerTipe[$tipeDariId] = [];
    }
    if (!isset($komponenPerTipe[$tipeDariId][$namaKmp])) {
        $komponenPerTipe[$tipeDariId][$namaKmp] = 0;
    }
    $komponenPerTipe[$tipeDariId][$namaKmp]++;
}
ksort($komponenPerTipe);

// Total keseluruhan
$totalUnit = count($daftarUnit);
$totalKomponen = count($daftarKomponen);

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $buatSheetExport = static function (string $namaSheet, array $judulKolom, array $baris): string {
        $xml = '<Worksheet ss:Name="' . htmlspecialchars($namaSheet, ENT_QUOTES | ENT_XML1, 'UTF-8') . '"><Table><Row>';

        foreach ($judulKolom as $judul) {
            $xml .= '<Cell><Data ss:Type="String">'
                . htmlspecialchars($judul, ENT_QUOTES | ENT_XML1, 'UTF-8')
                . '</Data></Cell>';
        }
        $xml .= '</Row>';

        foreach ($baris as $item) {
            $xml .= '<Row>';
            foreach ($item as $nilai) {
                $xml .= '<Cell><Data ss:Type="String">'
                    . htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_XML1, 'UTF-8')
                    . '</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        return $xml . '</Table></Worksheet>';
    };

    $barisTipe = [];
    $nomor = 1;
    foreach ($jumlahUnitPerTipe as $namaTipe => $jumlah) {
        $barisTipe[] = [$nomor . '.', $namaTipe, $jumlah . ' unit'];
        $nomor++;
    }

    $barisKomponenPerTipe = [];
    foreach ($komponenPerTipe as $namaTipe => $daftarKmp) {
        $barisKomponenPerTipe[] = [$namaTipe, array_sum($daftarKmp) . ' komponen'];
        foreach ($daftarKmp as $namaKmp => $jumlah) {
            $barisKomponenPerTipe[] = ['— ' . $namaKmp, $jumlah . ' pcs'];
        }
    }

    $barisRingkasanKomponen = [];
    foreach ($ringkasanKomponen as $nama => $jumlah) {
        $barisRingkasanKomponen[] = [$nama, $jumlah . ' pcs'];
    }
    $barisRingkasanKomponen[] = ['GRAND TOTAL', $totalKomponen . ' komponen'];

    $isiExcel = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . $buatSheetExport('Unit per Tipe', [
            'No',
            'Nama Tipe Barang',
            'Jumlah Unit',
        ], $barisTipe)
        . $buatSheetExport('Komponen per Tipe', [
            'Nama Tipe Barang / Komponen',
            'Jumlah',
        ], $barisKomponenPerTipe)
        . $buatSheetExport('Ringkasan Komponen', [
            'Nama Komponen',
            'Total Jumlah',
        ], $barisRingkasanKomponen)
        . '</Workbook>';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="ringkasan_dashboard_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Content-Length: ' . strlen($isiExcel));
    echo $isiExcel;
    exit;
}
?>
