<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
wajibLogin();

function escapeXml(string $nilai): string
{
    return htmlspecialchars($nilai, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function buatSheet(string $nama, array $kolom, array $baris): string
{
    $xml = '<Worksheet ss:Name="' . escapeXml($nama) . '"><Table>';
    $xml .= '<Row>';
    foreach ($kolom as $judul) {
        $xml .= '<Cell><Data ss:Type="String">' . escapeXml($judul) . '</Data></Cell>';
    }
    $xml .= '</Row>';

    foreach ($baris as $item) {
        $xml .= '<Row>';
        foreach ($kolom as $kunci => $judul) {
            $nilai = is_array($item) ? ($item[$kunci] ?? '') : $item;
            if (!is_scalar($nilai)) {
                $nilai = '';
            }
            $xml .= '<Cell><Data ss:Type="String">' . escapeXml((string) $nilai) . '</Data></Cell>';
        }
        $xml .= '</Row>';
    }

    return $xml . '</Table></Worksheet>';
}

try {
    $tipe = bacaData('tipe');
    $unit = bacaData('unit');
    $namaKomponen = bacaData('nama_komponen');
    $komponen = bacaData('komponen');
    $pengembalian = bacaData('pengembalian');
} catch (Throwable $error) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Export gagal: ' . $error->getMessage();
    exit;
}

$tanggal = date('Y-m-d_H-i-s');
$namaUnduhan = 'backup_dashboard_servis_' . $tanggal . '.xls';

$workbook = '<?xml version="1.0" encoding="UTF-8"?>'
    . '<?mso-application progid="Excel.Sheet"?>'
    . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
    . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
    . buatSheet('Ringkasan', ['Data' => 'Data', 'Jumlah' => 'Jumlah'], [
        ['Data' => 'Tipe Barang', 'Jumlah' => count($tipe)],
        ['Data' => 'Unit Masuk', 'Jumlah' => count($unit)],
        ['Data' => 'Master Komponen', 'Jumlah' => count($namaKomponen)],
        ['Data' => 'Pemecahan Komponen', 'Jumlah' => count($komponen)],
        ['Data' => 'Pengembalian', 'Jumlah' => count($pengembalian)],
    ])
    . buatSheet('Tipe Barang', ['Nama Tipe'], $tipe)
    . buatSheet('Unit Masuk', [
        'id' => 'ID Unit',
        'tanggal' => 'Tanggal',
        'tipe' => 'Tipe Barang',
        'status' => 'Status',
    ], $unit)
    . buatSheet('Master Komponen', ['Nama Komponen'], $namaKomponen)
    . buatSheet('Pemecahan', [
        'id' => 'ID Pemecahan',
        'id_unit' => 'ID Unit',
        'nama_komponen' => 'Nama Komponen',
        'nomor_serial' => 'Nomor Serial',
        'kondisi' => 'Kondisi',
        'tujuan' => 'Tujuan',
        'nomor_permintaan' => 'Nomor Permintaan',
        'tanggal' => 'Tanggal',
    ], $komponen)
    . buatSheet('Pengembalian', [
        'id' => 'ID Pengembalian',
        'id_komponen' => 'ID Komponen',
        'id_unit' => 'ID Unit',
        'nama_komponen' => 'Nama Komponen',
        'nomor_serial' => 'Nomor Serial',
        'kondisi_saat_ambil' => 'Kondisi Saat Diambil',
        'alasan' => 'Alasan',
        'keterangan' => 'Keterangan',
        'tanggal_kembali' => 'Tanggal Kembali',
    ], $pengembalian)
    . '</Workbook>';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $namaUnduhan . '"');
header('Content-Length: ' . strlen($workbook));
echo $workbook;
