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
date_default_timezone_set('Asia/Jakarta');

$daftarUnit = bacaData('unit');
$daftarKomponen = bacaData('komponen');
$daftarKembali = bacaData('pengembalian');

function ambilNomorUnit($idLengkap)
{
    if (preg_match('/^(\d+)-/', $idLengkap, $cocok)) return $cocok[1];
    return '-';
}

function sudahDikembalikan($idKmp, $daftarKembali)
{
    foreach ($daftarKembali as $k) {
        if ($k['id_komponen'] === $idKmp) return true;
    }
    return false;
}

// Kelompokkan unit
$daftarTipeGroup = [];
foreach ($daftarUnit as $u) {
    $tipe = $u['tipe'];
    if (!isset($daftarTipeGroup[$tipe])) {
        $daftarTipeGroup[$tipe] = [];
    }
    $daftarTipeGroup[$tipe][] = [
        'id' => $u['id'],
        'nomor' => ambilNomorUnit($u['id'])
    ];
}
ksort($daftarTipeGroup);

// Proses simpan
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_data'] ?? '') === 'impor_pengembalian') {
    require_once dirname(__DIR__) . '/config/import_helper.php';
    try {
        if (!isset($_FILES['file_impor']) || $_FILES['file_impor']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Pilih file Excel atau CSV yang valid untuk diimpor.');
        }
        $barisImpor = bacaBarisImpor($_FILES['file_impor']['tmp_name'], $_FILES['file_impor']['name']);
        $ditambah = 0;
        $diperbarui = 0;
        $gagal = [];
        $idKomponenDikembalikan = [];
        foreach ($barisImpor as $baris) {
            $nomorUnit = trim(nilaiKolomImpor($baris, ['No. Unit', 'No Unit']));
            $namaKomponen = trim(nilaiKolomImpor($baris, ['Nama Komponen', 'Komponen']));
            $tanggalKembali = tanggalExcelKeTeks(nilaiKolomImpor($baris, ['Tanggal Kembali', 'Tanggal']));
            $alasan = trim(nilaiKolomImpor($baris, ['Alasan']));
            $keterangan = trim(nilaiKolomImpor($baris, ['Keterangan'])) ?: '-';
            if ($nomorUnit === '' || $namaKomponen === '' || $tanggalKembali === '' || $alasan === '') {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': Tanggal Kembali, No. Unit, Nama Komponen, dan Alasan wajib diisi.';
                continue;
            }
            if (preg_match('/^(\d+)-/', $nomorUnit, $nomorLengkap)) $nomorUnit = $nomorLengkap[1];
            $komponenCocok = [];
            foreach ($daftarKomponen as $komponen) {
                if (($komponen['nama_komponen'] ?? '') === $namaKomponen
                    && preg_match('/^(\d+)-/', (string) ($komponen['id_unit'] ?? ''), $nomorKomponen)
                    && $nomorKomponen[1] === $nomorUnit) {
                    $komponenCocok[] = $komponen;
                }
            }
            if (count($komponenCocok) !== 1) {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': komponen "' . $namaKomponen . '" pada No. Unit ' . $nomorUnit . ' tidak ditemukan atau tidak unik.';
                continue;
            }
            $komponen = $komponenCocok[0];
            $indeksKembali = null;
            foreach ($daftarKembali as $i => $itemKembali) {
                if (($itemKembali['id_komponen'] ?? '') === $komponen['id']) {
                    $indeksKembali = $i;
                    break;
                }
            }
            $dataKembali = [
                'id' => $indeksKembali === null ? 'KBL-IMP-' . bin2hex(random_bytes(8)) : $daftarKembali[$indeksKembali]['id'],
                'id_komponen' => $komponen['id'],
                'id_unit' => $komponen['id_unit'],
                'tipe_barang' => preg_replace('/^\d+-/', '', (string) $komponen['id_unit']),
                'nama_komponen' => $komponen['nama_komponen'],
                'nomor_serial' => $komponen['nomor_serial'] ?? '-',
                'nomor_permintaan' => $komponen['nomor_permintaan'] ?? '-',
                'kondisi_saat_ambil' => $komponen['kondisi'] ?? '-',
                'alasan' => $alasan,
                'keterangan' => $keterangan,
                'tanggal_kembali' => $tanggalKembali,
            ];
            if ($indeksKembali === null) {
                $daftarKembali[] = $dataKembali;
                $ditambah++;
            } else {
                $daftarKembali[$indeksKembali] = $dataKembali;
                $diperbarui++;
            }
            $idKomponenDikembalikan[(string) $komponen['id']] = true;
        }
        if ($idKomponenDikembalikan !== []) {
            $daftarKomponen = array_values(array_filter(
                $daftarKomponen,
                static fn(array $komponen): bool => !isset($idKomponenDikembalikan[(string) ($komponen['id'] ?? '')])
            ));
            simpanBanyakData([
                'pengembalian' => $daftarKembali,
                'komponen' => $daftarKomponen,
            ]);
        } else {
            simpanData('pengembalian', $daftarKembali);
        }
        $pesan = '<div class="pesan-crud">Impor pengembalian selesai: ' . $ditambah . ' ditambahkan, ' . $diperbarui . ' diperbarui.';
        if ($gagal) $pesan .= ' ' . count($gagal) . ' baris dilewati. ' . htmlspecialchars(implode(' ', array_slice($gagal, 0, 5)), ENT_QUOTES, 'UTF-8');
        $pesan .= '</div>';
    } catch (RuntimeException $error) {
        $pesan = '<div class="pesan-crud">Impor gagal: ' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_data']) && $_POST['aksi_data'] !== 'impor_pengembalian') {
    $aksiData = (string) $_POST['aksi_data'];
    $idTarget = (string) ($_POST['id_target'] ?? '');
    $indeksKembali = null;
    foreach ($daftarKembali as $i => $itemKembali) {
        if (($itemKembali['id'] ?? '') === $idTarget) {
            $indeksKembali = $i;
            break;
        }
    }

    if ($indeksKembali === null) {
        $pesan = '<div class="pesan-crud">Data pengembalian tidak ditemukan.</div>';
    } elseif ($aksiData === 'hapus_pengembalian') {
        $daftarKembali = array_values(array_diff_key($daftarKembali, [$indeksKembali => true]));
        if (!simpanData('pengembalian', $daftarKembali)) {
            $pesan = '<div class="pesan-crud">Gagal menghapus data pengembalian. Periksa koneksi database.</div>';
        } else {
            header('Location: ' . appUrl('dashboard/Pengembalian.php?pesan=pengembalian_dihapus'));
            exit;
        }
    } elseif ($aksiData === 'edit_pengembalian') {
        $namaKomponenBaru = trim((string) ($_POST['nama_komponen_edit'] ?? ''));
        $nomorUnitBaru = trim((string) ($_POST['nomor_unit_edit'] ?? ''));
        $tipeBarangBaru = trim((string) ($_POST['tipe_barang_edit'] ?? ''));
        $nomorSerialBaru = trim((string) ($_POST['nomor_serial_edit'] ?? '')) ?: '-';
        $alasanBaru = trim((string) ($_POST['alasan_edit'] ?? ''));
        $keteranganBaru = trim((string) ($_POST['keterangan_edit'] ?? '')) ?: '-';
        $tanggalBaru = trim((string) ($_POST['tanggal_edit'] ?? ''));
        if ($namaKomponenBaru === '' || $nomorUnitBaru === '' || $tipeBarangBaru === '' || $alasanBaru === '' || $tanggalBaru === '') {
            $pesan = '<div class="pesan-crud">Nama komponen, No. Unit, tipe barang, alasan, dan tanggal pengembalian harus diisi.</div>';
        } else {
            $daftarKembali[$indeksKembali]['id_unit'] = $nomorUnitBaru . '-' . $tipeBarangBaru;
            $daftarKembali[$indeksKembali]['nama_komponen'] = $namaKomponenBaru;
            $daftarKembali[$indeksKembali]['tipe_barang'] = $tipeBarangBaru;
            $daftarKembali[$indeksKembali]['nomor_serial'] = $nomorSerialBaru;
            $daftarKembali[$indeksKembali]['alasan'] = $alasanBaru;
            $daftarKembali[$indeksKembali]['keterangan'] = $keteranganBaru;
            $daftarKembali[$indeksKembali]['tanggal_kembali'] = $tanggalBaru;
            if (!simpanData('pengembalian', $daftarKembali)) {
                $pesan = '<div class="pesan-crud">Gagal menyimpan perubahan pengembalian. Periksa koneksi database.</div>';
            } else {
                header('Location: ' . appUrl('dashboard/Pengembalian.php?pesan=pengembalian_diedit'));
                exit;
            }
        }
    }
}

if (isset($_GET['pesan'])) {
    $pesan = '<div class="pesan-crud">Data pengembalian berhasil ' . (($_GET['pesan'] ?? '') === 'pengembalian_dihapus' ? 'dihapus.' : 'diperbarui.') . '</div>';
}
$editPengembalian = null;
if (isset($_GET['edit'])) {
    foreach ($daftarKembali as $itemKembali) {
        if (($itemKembali['id'] ?? '') === (string) $_GET['edit']) {
            $editPengembalian = $itemKembali;
            break;
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_kembalikan'])) {
    $idUnit = (string) ($_POST['id_unit'] ?? '');
    $idKomponen = (string) ($_POST['id_komponen'] ?? '');
    $nomorSerial = trim((string) ($_POST['nomor_serial'] ?? ''));
    $alasan = trim((string) ($_POST['alasan'] ?? ''));
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

    // Cari data komponen yang sesuai & belum dikembalikan
    $dataKmp = null;
    foreach ($daftarKomponen as $k) {
        if (($k['id'] ?? '') === $idKomponen
            && ($k['id_unit'] ?? '') === $idUnit
            && !sudahDikembalikan($k['id'], $daftarKembali)) {
            $dataKmp = $k;
            break;
        }
    }

    if (!$dataKmp) {
        $pesan = '<div class="pesan-pengembalian pesan-pengembalian-gagal">❌ Komponen tidak ditemukan atau sudah dikembalikan!</div>';
    } else {
        $baru = [
            'id' => 'KBL-' . date('Ymd-His'),
            'id_komponen' => $dataKmp['id'],
            'id_unit' => $dataKmp['id_unit'],
            'tipe_barang' => preg_replace('/^\d+-/', '', (string) $dataKmp['id_unit']),
            'nama_komponen' => $dataKmp['nama_komponen'],
            'nomor_serial' => $nomorSerial !== '' ? $nomorSerial : '-',
            'nomor_permintaan' => $dataKmp['nomor_permintaan'] ?? '-',
            'kondisi_saat_ambil' => $dataKmp['kondisi'],
            'alasan' => $alasan,
            'keterangan' => $keterangan ?: '-',
            'tanggal_kembali' => date('d/m/Y H:i')
        ];

        $daftarKembali[] = $baru;
        $daftarKomponen = array_values(array_filter(
            $daftarKomponen,
            static fn(array $komponen): bool => ($komponen['id'] ?? '') !== $dataKmp['id']
        ));
        simpanBanyakData([
            'pengembalian' => $daftarKembali,
            'komponen' => $daftarKomponen,
        ]);
        header('Location: ' . appUrl('dashboard/Pengembalian.php?sukses=1'));
        exit;
    }
}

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
                    . htmlspecialchars(is_scalar($nilai) ? (string) $nilai : '', ENT_QUOTES | ENT_XML1, 'UTF-8')
                    . '</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        return $xml . '</Table></Worksheet>';
    };

    $riwayatExport = [];
    foreach (array_reverse($daftarKembali) as $item) {
        $idUnit = isset($item['id_unit']) && is_scalar($item['id_unit']) ? (string) $item['id_unit'] : '';
        $riwayatExport[] = [
            $item['tanggal_kembali'] ?? '',
            ambilNomorUnit($idUnit),
            $item['tipe_barang'] ?? preg_replace('/^\d+-/', '', $idUnit),
            $item['nama_komponen'] ?? '',
            $item['nomor_serial'] ?? '',
            $item['alasan'] ?? '',
            $item['keterangan'] ?? '',
        ];
    }

    $belumKembaliExport = [];
    foreach ($daftarKomponen as $item) {
        if (!sudahDikembalikan($item['id'] ?? '', $daftarKembali)) {
            $idUnit = isset($item['id_unit']) && is_scalar($item['id_unit']) ? (string) $item['id_unit'] : '';
            $belumKembaliExport[] = [
                ambilNomorUnit($idUnit),
                preg_replace('/^\d+-/', '', $idUnit),
                $item['nama_komponen'] ?? '',
                $item['nomor_serial'] ?? '',
                $item['kondisi'] ?? '',
                'Belum Dikembalikan',
            ];
        }
    }

    $isiExcel = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . $buatSheetExport('Riwayat Pengembalian', [
            'Tanggal Kembali',
            'No. Unit',
            'Tipe Barang',
            'Nama Komponen',
            'No. Serial',
            'Alasan',
            'Keterangan',
        ], $riwayatExport)
        . $buatSheetExport('Belum Dikembalikan', [
            'No. Unit',
            'Tipe Barang',
            'Nama Komponen',
            'No. Serial',
            'Kondisi',
            'Status',
        ], $belumKembaliExport)
        . '</Workbook>';

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_pengembalian_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Content-Length: ' . strlen($isiExcel));
    echo $isiExcel;
    exit;
}
?>
