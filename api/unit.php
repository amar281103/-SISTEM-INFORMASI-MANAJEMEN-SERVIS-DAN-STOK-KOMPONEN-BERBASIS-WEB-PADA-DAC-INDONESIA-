<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
wajibLogin();
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $dataUnitExport = bacaData('unit');

    $kolomExport = [
        'id' => 'No. Unit',
        'tipe' => 'Tipe Barang',
        'tanggal' => 'Tanggal',
        'status' => 'Status',
    ];
    $isiExcel = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . '<Worksheet ss:Name="Unit Masuk"><Table><Row>';

    foreach ($kolomExport as $judul) {
        $isiExcel .= '<Cell><Data ss:Type="String">'
            . htmlspecialchars($judul, ENT_QUOTES | ENT_XML1, 'UTF-8')
            . '</Data></Cell>';
    }
    $isiExcel .= '</Row>';

    foreach ($dataUnitExport as $unit) {
        if (!is_array($unit)) {
            continue;
        }

        $isiExcel .= '<Row>';
        foreach ($kolomExport as $kunci => $judul) {
            $nilai = $unit[$kunci] ?? '';
            $isiExcel .= '<Cell><Data ss:Type="String">'
                . htmlspecialchars(is_scalar($nilai) ? (string) $nilai : '', ENT_QUOTES | ENT_XML1, 'UTF-8')
                . '</Data></Cell>';
        }
        $isiExcel .= '</Row>';
    }

    $isiExcel .= '</Table></Worksheet></Workbook>';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_unit_masuk_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Content-Length: ' . strlen($isiExcel));
    echo $isiExcel;
    exit;
}

$daftarUnit = bacaData('unit');
$daftarTipe = bacaData('tipe');
$pesanCrud = '';
$editUnit = null;
$nomorUnitInput = trim((string) ($_POST['nomor_unit'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_data'] ?? '') === 'impor_unit') {
    require_once dirname(__DIR__) . '/config/import_helper.php';
    try {
        if (!isset($_FILES['file_impor']) || $_FILES['file_impor']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Pilih file Excel atau CSV yang valid untuk diimpor.');
        }
        $barisImpor = bacaBarisImpor($_FILES['file_impor']['tmp_name'], $_FILES['file_impor']['name']);
        $dataKomponen = bacaData('komponen');
        $dataPengembalian = bacaData('pengembalian');
        $ditambah = 0;
        $diperbarui = 0;
        $gagal = [];
        foreach ($barisImpor as $baris) {
            $tipe = nilaiKolomImpor($baris, ['Tipe Barang', 'Tipe']);
            $idUnit = nomorUnitDariImpor(nilaiKolomImpor($baris, ['No. Unit', 'No Unit']), $tipe);
            $tanggal = tanggalExcelKeTeks(nilaiKolomImpor($baris, ['Tanggal']));
            $status = nilaiKolomImpor($baris, ['Status']);
            if ($idUnit === '' || $tanggal === '' || $status === '') {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': No. Unit, Tanggal, atau Status kosong/tidak valid.';
                continue;
            }
            $bagianId = explode('-', $idUnit, 2);
            $tipe = $bagianId[1] ?? '';
            if (!in_array($tipe, $daftarTipe, true)) {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': tipe "' . $tipe . '" belum terdaftar.';
                continue;
            }
            $nomorUnit = $bagianId[0];
            $indeks = null;
            foreach ($daftarUnit as $i => $unit) {
                if (preg_match('/^(\d+)-/', (string) ($unit['id'] ?? ''), $nomorLama) && $nomorLama[1] === $nomorUnit) {
                    $indeks = $i;
                    break;
                }
            }
            $idBentrok = false;
            foreach ($daftarUnit as $i => $unit) {
                if ($i !== $indeks && ($unit['id'] ?? '') === $idUnit) {
                    $idBentrok = true;
                    break;
                }
            }
            if ($idBentrok) {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': No. Unit "' . $idUnit . '" sudah dipakai unit lain.';
                continue;
            }
            $idLama = $indeks === null ? '' : (string) $daftarUnit[$indeks]['id'];
            $unitBaru = [
                'id' => $idUnit,
                'tanggal' => $tanggal,
                'created_at' => $indeks === null ? null : ($daftarUnit[$indeks]['created_at'] ?? null),
                'tipe' => $tipe,
                'status' => $status,
            ];
            if ($indeks === null) {
                $daftarUnit[] = $unitBaru;
                $ditambah++;
            } else {
                $daftarUnit[$indeks] = $unitBaru;
                $diperbarui++;
            }
            if ($idLama !== '' && $idLama !== $idUnit) {
                foreach ($dataKomponen as &$komponen) {
                    if (($komponen['id_unit'] ?? '') === $idLama) $komponen['id_unit'] = $idUnit;
                }
                unset($komponen);
                foreach ($dataPengembalian as &$pengembalian) {
                    if (($pengembalian['id_unit'] ?? '') === $idLama) $pengembalian['id_unit'] = $idUnit;
                }
                unset($pengembalian);
            }
        }
        simpanBanyakData([
            'unit' => $daftarUnit,
            'komponen' => $dataKomponen,
            'pengembalian' => $dataPengembalian,
        ]);
        $pesanCrud = 'Impor unit selesai: ' . $ditambah . ' ditambahkan, ' . $diperbarui . ' diperbarui.';
        if ($gagal) $pesanCrud .= ' ' . count($gagal) . ' baris dilewati. ' . implode(' ', array_slice($gagal, 0, 5));
    } catch (RuntimeException $error) {
        $pesanCrud = 'Impor gagal: ' . $error->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_data']) && $_POST['aksi_data'] !== 'impor_unit') {
    $aksi = $_POST['aksi_data'];
    $idTarget = (string) ($_POST['id_target'] ?? '');
    $indeks = null;
    foreach ($daftarUnit as $i => $unit) {
        if (($unit['id'] ?? '') === $idTarget) {
            $indeks = $i;
            break;
        }
    }

    if ($indeks === null) {
        $pesanCrud = 'Data unit tidak ditemukan.';
    } elseif ($aksi === 'hapus_unit') {
        $adaKomponenTerkait = false;
        $dataKomponenTerkait = bacaData('komponen');
        foreach ($dataKomponenTerkait as $komponen) {
            if (($komponen['id_unit'] ?? '') === $idTarget) {
                $adaKomponenTerkait = true;
                break;
            }
        }
        if ($pesanCrud === '' && $adaKomponenTerkait) {
            $pesanCrud = 'Unit tidak dapat dihapus karena masih memiliki catatan pemecahan/pengembalian. Hapus catatan terkait terlebih dahulu.';
        } elseif ($pesanCrud === '' && !simpanData('unit', array_values(array_diff_key($daftarUnit, [$indeks => true])))) {
            $pesanCrud = 'Gagal menghapus data unit. Periksa izin penyimpanan file.';
        } elseif ($pesanCrud === '') {
            header('Location: ' . appUrl('dashboard/masuk.php?pesan=unit_dihapus'));
            exit;
        }
    } elseif ($aksi === 'edit_unit') {
        $nomorBaru = trim((string) ($_POST['nomor_edit'] ?? ''));
        $tipeBaru = trim((string) ($_POST['tipe_edit'] ?? ''));
        $tanggalBaru = trim((string) ($_POST['tanggal_edit'] ?? ''));
        if (!preg_match('/^\d+$/', $nomorBaru) || $tipeBaru === '' || !in_array($tipeBaru, $daftarTipe, true) || $tanggalBaru === '') {
            $pesanCrud = 'Isi nomor unit dengan angka, pilih tipe barang yang tersedia, dan isi tanggal dengan benar.';
        } else {
            $idLama = $daftarUnit[$indeks]['id'];
            $idBaru = $nomorBaru . '-' . $tipeBaru;
            $nomorSudahDipakai = false;
            foreach ($daftarUnit as $i => $unit) {
                if ($i !== $indeks && preg_match('/^(\d+)-/', (string) ($unit['id'] ?? ''), $nomorLama) && $nomorLama[1] === $nomorBaru) {
                    $nomorSudahDipakai = true;
                    break;
                }
            }
            if ($nomorSudahDipakai) {
                $pesanCrud = 'Nomor unit tersebut sudah digunakan oleh unit lain.';
            } else {
                $daftarUnit[$indeks]['id'] = $idBaru;
                $daftarUnit[$indeks]['tipe'] = $tipeBaru;
                $daftarUnit[$indeks]['tanggal'] = $tanggalBaru;
                $daftarUnit[$indeks]['status'] = trim((string) ($_POST['status_edit'] ?? 'diterima'));
                $dataKomponen = bacaData('komponen');
                $dataPengembalian = bacaData('pengembalian');
                    foreach ($dataKomponen as &$komponen) {
                        if (($komponen['id_unit'] ?? '') === $idLama) $komponen['id_unit'] = $idBaru;
                    }
                    unset($komponen);
                    foreach ($dataPengembalian as &$pengembalian) {
                        if (($pengembalian['id_unit'] ?? '') === $idLama) $pengembalian['id_unit'] = $idBaru;
                    }
                    unset($pengembalian);
                    $berhasilSimpan = simpanBanyakData([
                        'unit' => $daftarUnit,
                        'komponen' => $dataKomponen,
                        'pengembalian' => $dataPengembalian,
                    ]);
                    if ($berhasilSimpan) {
                        header('Location: ' . appUrl('dashboard/masuk.php?pesan=unit_diedit'));
                        exit;
                    }
                    $pesanCrud = 'Perubahan belum tersimpan lengkap. Periksa koneksi database dan cocokkan relasi unit terkait.';
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $idEdit = (string) $_GET['edit'];
    foreach ($daftarUnit as $unit) {
        if (($unit['id'] ?? '') === $idEdit) {
            $editUnit = $unit;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nomor_unit'])) {
    $tipeDipilih = trim((string) ($_POST['tipe_pilih'] ?? ''));
    if (!preg_match('/^\d+$/', $nomorUnitInput)) {
        $pesanCrud = 'Nomor unit wajib diisi dengan angka.';
    } elseif ($tipeDipilih === '' || !in_array($tipeDipilih, $daftarTipe, true)) {
        $pesanCrud = 'Pilih tipe barang yang tersedia.';
    } else {
        $nomorSudahDipakai = false;
        foreach ($daftarUnit as $unit) {
            if (preg_match('/^(\d+)-/', (string) ($unit['id'] ?? ''), $nomorLama) && (int) $nomorLama[1] === (int) $nomorUnitInput) {
                $nomorSudahDipakai = true;
                break;
            }
        }
        if ($nomorSudahDipakai) {
            $pesanCrud = 'Nomor unit tersebut sudah digunakan oleh unit lain.';
        } else {
            $waktuMasuk = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
            $daftarUnit[] = [
                'id' => $nomorUnitInput . '-' . $tipeDipilih,
                'tanggal' => $waktuMasuk->format('d/m/Y'),
                'created_at' => $waktuMasuk->format('Y-m-d H:i:s'),
                'tipe' => $tipeDipilih,
                'status' => 'diterima'
            ];
            if (simpanData('unit', $daftarUnit)) {
                header('Location: ' . appUrl('dashboard/masuk.php'));
                exit;
            }
            $pesanCrud = 'Gagal menyimpan data unit.';
        }
    }
}
$nomorMaksimumUnit = 0;
$lebarNomorUnit = 1;
foreach ($daftarUnit as $unit) {
    if (preg_match('/^(\d+)-/', (string) ($unit['id'] ?? ''), $nomorUnitTercatat)) {
        $nomorMaksimumUnit = max($nomorMaksimumUnit, (int) $nomorUnitTercatat[1]);
        $lebarNomorUnit = max($lebarNomorUnit, strlen($nomorUnitTercatat[1]));
    }
}
$nomorUnitBerikutnya = str_pad((string) ($nomorMaksimumUnit + 1), $lebarNomorUnit, '0', STR_PAD_LEFT);
$nilaiNomorUnitInput = $nomorUnitInput !== '' ? $nomorUnitInput : $nomorUnitBerikutnya;
?>
