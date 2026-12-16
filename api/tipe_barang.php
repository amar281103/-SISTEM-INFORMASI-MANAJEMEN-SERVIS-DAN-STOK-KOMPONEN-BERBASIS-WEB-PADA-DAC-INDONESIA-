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

$daftarTipe = bacaData('tipe');

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $isiExcel = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . '<Worksheet ss:Name="Tipe Barang"><Table><Row>'
        . '<Cell><Data ss:Type="String">Nama Tipe</Data></Cell>'
        . '</Row>';

    foreach ($daftarTipe as $tipe) {
        $isiExcel .= '<Row><Cell><Data ss:Type="String">'
            . htmlspecialchars((string) $tipe, ENT_QUOTES | ENT_XML1, 'UTF-8')
            . '</Data></Cell></Row>';
    }

    $isiExcel .= '</Table></Worksheet></Workbook>';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_tipe_barang_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Content-Length: ' . strlen($isiExcel));
    echo $isiExcel;
    exit;
}

$pesanCrud = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_data'] ?? '') === 'impor_tipe') {
    require_once dirname(__DIR__) . '/config/import_helper.php';
    try {
        if (!isset($_FILES['file_impor']) || $_FILES['file_impor']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Pilih file Excel atau CSV yang valid untuk diimpor.');
        }
        $barisImpor = bacaBarisImpor($_FILES['file_impor']['tmp_name'], $_FILES['file_impor']['name']);
        $ditambah = 0;
        $diperbarui = 0;
        $gagal = [];
        $dataUnit = bacaData('unit');
        $dataKomponen = bacaData('komponen');
        $dataPengembalian = bacaData('pengembalian');
        foreach ($barisImpor as $baris) {
            $nama = nilaiKolomImpor($baris, ['Nama Tipe', 'Tipe Barang', 'Nama']);
            $namaLama = nilaiKolomImpor($baris, ['Nama Tipe Lama', 'Tipe Lama']);
            if ($nama === '') {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': kolom Nama Tipe kosong.';
                continue;
            }
            if ($namaLama !== '') {
                $indeksLama = array_search($namaLama, $daftarTipe, true);
                if ($indeksLama === false || (in_array($nama, $daftarTipe, true) && $nama !== $namaLama)) {
                    $gagal[] = 'Baris ' . $baris['_baris'] . ': tipe lama tidak ditemukan atau nama baru sudah digunakan.';
                    continue;
                }
                if ($nama !== $namaLama) {
                    foreach ($dataUnit as &$unit) {
                        if (($unit['tipe'] ?? '') !== $namaLama) continue;
                        $idLama = (string) ($unit['id'] ?? '');
                        preg_match('/^(\d+)-/', $idLama, $nomor);
                        $idBaru = ($nomor[1] ?? '') . '-' . $nama;
                        $unit['tipe'] = $nama;
                        $unit['id'] = $idBaru;
                        foreach ($dataKomponen as &$komponen) {
                            if (($komponen['id_unit'] ?? '') === $idLama) $komponen['id_unit'] = $idBaru;
                        }
                        unset($komponen);
                        foreach ($dataPengembalian as &$pengembalian) {
                            if (($pengembalian['id_unit'] ?? '') === $idLama) $pengembalian['id_unit'] = $idBaru;
                        }
                        unset($pengembalian);
                    }
                    unset($unit);
                    $daftarTipe[$indeksLama] = $nama;
                    $diperbarui++;
                }
                continue;
            }
            if (!in_array($nama, $daftarTipe, true)) {
                $daftarTipe[] = $nama;
                $ditambah++;
            }
        }
        sort($daftarTipe);
        simpanBanyakData([
            'tipe' => $daftarTipe,
            'unit' => $dataUnit,
            'komponen' => $dataKomponen,
            'pengembalian' => $dataPengembalian,
        ]);
        $pesanCrud = 'Impor tipe selesai: ' . $ditambah . ' tipe ditambahkan, ' . $diperbarui . ' diperbarui.';
        if ($gagal) $pesanCrud .= ' ' . count($gagal) . ' baris dilewati. ' . implode(' ', array_slice($gagal, 0, 5));
    } catch (RuntimeException $error) {
        $pesanCrud = 'Impor gagal: ' . $error->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_data']) && $_POST['aksi_data'] !== 'impor_tipe') {
    $aksi = (string) $_POST['aksi_data'];
    $tipeLama = (string) ($_POST['tipe_target'] ?? '');
    $indeksTipe = array_search($tipeLama, $daftarTipe, true);
    if ($indeksTipe === false) {
        $pesanCrud = 'Tipe barang tidak ditemukan.';
    } elseif ($aksi === 'hapus_tipe') {
        $dataUnit = bacaData('unit');
        $tipeDipakai = false;
        foreach (is_array($dataUnit) ? $dataUnit : [] as $unit) {
            if (($unit['tipe'] ?? '') === $tipeLama) {
                $tipeDipakai = true;
                break;
            }
        }
        if ($tipeDipakai) {
            $pesanCrud = 'Tipe tidak dapat dihapus karena masih digunakan oleh data unit. Edit atau hapus unit terkait terlebih dahulu.';
        } else {
            unset($daftarTipe[$indeksTipe]);
            if (!simpanData('tipe', array_values($daftarTipe))) {
                $pesanCrud = 'Gagal menghapus tipe barang. Periksa koneksi database.';
            } else {
                header('Location: ' . appUrl('dashboard/tipe_barang.php?pesan=tipe_dihapus'));
                exit;
            }
        }
    } elseif ($aksi === 'edit_tipe') {
        $tipeBaru = trim((string) ($_POST['tipe_baru'] ?? ''));
        if ($tipeBaru === '' || (in_array($tipeBaru, $daftarTipe, true) && $tipeBaru !== $tipeLama)) {
            $pesanCrud = 'Nama tipe wajib diisi dan tidak boleh sama dengan tipe yang sudah ada.';
        } else {
            $dataUnit = bacaData('unit');
            $dataKomponen = bacaData('komponen');
            $dataPengembalian = bacaData('pengembalian');
            foreach ($dataUnit as &$unit) {
                if (($unit['tipe'] ?? '') === $tipeLama) {
                    $idLama = $unit['id'];
                    preg_match('/^(\d+)-/', $idLama, $nomor);
                    $idBaru = ($nomor[1] ?? '') . '-' . $tipeBaru;
                    $unit['tipe'] = $tipeBaru;
                    $unit['id'] = $idBaru;
                    foreach ($dataKomponen as &$komponen) {
                        if (($komponen['id_unit'] ?? '') === $idLama) $komponen['id_unit'] = $idBaru;
                    }
                    unset($komponen);
                    foreach ($dataPengembalian as &$pengembalian) {
                        if (($pengembalian['id_unit'] ?? '') === $idLama) $pengembalian['id_unit'] = $idBaru;
                    }
                    unset($pengembalian);
                }
            }
            unset($unit);
            $daftarTipe[$indeksTipe] = $tipeBaru;
            sort($daftarTipe);
            $berhasil = simpanBanyakData([
                'tipe' => $daftarTipe,
                'unit' => $dataUnit,
                'komponen' => $dataKomponen,
                'pengembalian' => $dataPengembalian,
            ]);
            if ($berhasil) {
                header('Location: ' . appUrl('dashboard/tipe_barang.php?pesan=tipe_diedit'));
                exit;
            }
            $pesanCrud = 'Perubahan belum tersimpan lengkap. Periksa koneksi database.';
        }
    }
}

$editTipe = isset($_GET['edit']) ? (string) $_GET['edit'] : null;
if (isset($_GET['pesan'])) {
    $pesanCrud = 'Tipe barang berhasil ' . (($_GET['pesan'] ?? '') === 'tipe_dihapus' ? 'dihapus.' : 'diperbarui.');
}

// Simpan data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['nama_tipe'])) {
        $tipeBaru = trim($_POST['nama_tipe']);
        if ($tipeBaru && !in_array($tipeBaru, $daftarTipe)) {
            $daftarTipe[] = $tipeBaru;
            sort($daftarTipe);
            simpanData('tipe', $daftarTipe);
            header('Location: ' . appUrl('dashboard/tipe_barang.php?sukses=1'));
            exit;
        }
    }
}
?>
