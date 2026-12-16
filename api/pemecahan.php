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

$daftarNamaKomponen = bacaData('nama_komponen');
$daftarUnit = bacaData('unit');
$daftarKomponen = bacaData('komponen');
$daftarKembali = bacaData('pengembalian');
$idKomponenDikembalikan = [];
foreach ($daftarKembali as $pengembalian) {
    $idKomponen = trim((string) ($pengembalian['id_komponen'] ?? ''));
    if ($idKomponen !== '') {
        $idKomponenDikembalikan[$idKomponen] = true;
    }
}
if ($idKomponenDikembalikan !== []) {
    $komponenAktif = array_values(array_filter(
        $daftarKomponen,
        static fn(array $komponen): bool => !isset($idKomponenDikembalikan[(string) ($komponen['id'] ?? '')])
    ));
    if (count($komponenAktif) !== count($daftarKomponen)) {
        if (!simpanData('komponen', $komponenAktif)) {
            throw new RuntimeException('Gagal menyinkronkan data pemecahan yang sudah dikembalikan.');
        }
        $daftarKomponen = $komponenAktif;
    }
}

function ambilNomorUnit($idLengkap)
{
    if (preg_match('/^(\d+)-/', $idLengkap, $cocok)) {
        return $cocok[1];
    }
    return '-';
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $kolomExport = [
        'nomor_unit' => 'No. Unit',
        'tipe' => 'Tipe Barang',
        'nama_komponen' => 'Nama Komponen',
        'nomor_serial' => 'No. Serial',
        'kondisi' => 'Kondisi',
        'tujuan' => 'Tujuan',
        'nomor_permintaan' => 'No. Permintaan',
    ];
    $isiExcel = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<?mso-application progid="Excel.Sheet"?>'
        . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
        . '<Worksheet ss:Name="Pemecahan"><Table><Row>';

    foreach ($kolomExport as $judul) {
        $isiExcel .= '<Cell><Data ss:Type="String">'
            . htmlspecialchars($judul, ENT_QUOTES | ENT_XML1, 'UTF-8')
            . '</Data></Cell>';
    }
    $isiExcel .= '</Row>';

    foreach (array_reverse($daftarKomponen) as $komponen) {
        if (!is_array($komponen)) {
            continue;
        }

        $idUnit = isset($komponen['id_unit']) && is_scalar($komponen['id_unit'])
            ? (string) $komponen['id_unit']
            : '';
        $barisExport = [
            'nomor_unit' => ambilNomorUnit($idUnit),
            'tipe' => preg_replace('/^\d+-/', '', $idUnit),
            'nama_komponen' => $komponen['nama_komponen'] ?? '',
            'nomor_serial' => $komponen['nomor_serial'] ?? '',
            'kondisi' => $komponen['kondisi'] ?? '',
            'tujuan' => $komponen['tujuan'] ?? '',
            'nomor_permintaan' => $komponen['nomor_permintaan'] ?? '',
        ];

        $isiExcel .= '<Row>';
        foreach ($kolomExport as $kunci => $judul) {
            $nilai = $barisExport[$kunci];
            $isiExcel .= '<Cell><Data ss:Type="String">'
                . htmlspecialchars(is_scalar($nilai) ? (string) $nilai : '', ENT_QUOTES | ENT_XML1, 'UTF-8')
                . '</Data></Cell>';
        }
        $isiExcel .= '</Row>';
    }

    $isiExcel .= '</Table></Worksheet></Workbook>';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_pemecahan_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Content-Length: ' . strlen($isiExcel));
    echo $isiExcel;
    exit;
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

// Tambah komponen baru
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi_data'] ?? '') === 'impor_komponen') {
    require_once dirname(__DIR__) . '/config/import_helper.php';
    try {
        if (!isset($_FILES['file_impor']) || $_FILES['file_impor']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Pilih file Excel atau CSV yang valid untuk diimpor.');
        }
        $barisImpor = bacaBarisImpor($_FILES['file_impor']['tmp_name'], $_FILES['file_impor']['name']);
        $ditambah = 0;
        $diperbarui = 0;
        $gagal = [];
        foreach ($barisImpor as $baris) {
            $tipe = nilaiKolomImpor($baris, ['Tipe Barang', 'Tipe']);
            $nomor = nilaiKolomImpor($baris, ['No. Unit', 'No Unit']);
            $idUnit = nomorUnitDariImpor($nomor, $tipe);
            $nama = nilaiKolomImpor($baris, ['Nama Komponen', 'Komponen']);
            $serial = trim(nilaiKolomImpor($baris, ['No. Serial', 'Nomor Serial'])) ?: '-';
            $kondisi = nilaiKolomImpor($baris, ['Kondisi']);
            $tujuan = nilaiKolomImpor($baris, ['Tujuan']);
            $permintaan = trim(nilaiKolomImpor($baris, ['No. Permintaan', 'Nomor Permintaan'])) ?: '-';
            $unitValid = false;
            foreach ($daftarUnit as $unit) {
                if (($unit['id'] ?? '') === $idUnit) {
                    $unitValid = true;
                    break;
                }
            }
            if ($idUnit === '' || !$unitValid || $nama === '' || $kondisi === '' || $tujuan === '') {
                $gagal[] = 'Baris ' . $baris['_baris'] . ': unit harus ada dan No. Unit, Nama Komponen, Kondisi, serta Tujuan wajib diisi.';
                continue;
            }

            $indeks = null;
            foreach ($daftarKomponen as $i => $komponen) {
                if (($komponen['id_unit'] ?? '') === $idUnit && ($komponen['nama_komponen'] ?? '') === $nama) {
                    $indeks = $i;
                    break;
                }
            }
            $idKomponen = $indeks === null ? 'KMP-IMP-' . bin2hex(random_bytes(8)) : $daftarKomponen[$indeks]['id'];
            $dataBaru = [
                'id' => $idKomponen,
                'id_unit' => $idUnit,
                'nama_komponen' => $nama,
                'nomor_serial' => $serial,
                'kondisi' => $kondisi,
                'tujuan' => $tujuan,
                'nomor_permintaan' => $permintaan,
                'tanggal' => $indeks === null ? date('d/m/Y') : ($daftarKomponen[$indeks]['tanggal'] ?? date('d/m/Y')),
            ];
            if ($indeks === null) {
                $daftarKomponen[] = $dataBaru;
                $ditambah++;
            } else {
                $daftarKomponen[$indeks] = $dataBaru;
                $diperbarui++;
            }
            if (!in_array($nama, $daftarNamaKomponen, true)) $daftarNamaKomponen[] = $nama;
            foreach ($daftarKembali as &$pengembalian) {
                if (($pengembalian['id_komponen'] ?? '') === $idKomponen) {
                    $pengembalian['id_unit'] = $idUnit;
                    $pengembalian['nama_komponen'] = $nama;
                    $pengembalian['nomor_serial'] = $serial;
                    $pengembalian['kondisi_saat_ambil'] = $kondisi;
                }
            }
            unset($pengembalian);
        }
        sort($daftarNamaKomponen);
        simpanBanyakData([
            'komponen' => $daftarKomponen,
            'nama_komponen' => $daftarNamaKomponen,
            'pengembalian' => $daftarKembali,
        ]);
        $pesan = '<div class="pesan-crud">Impor pemecahan selesai: ' . $ditambah . ' ditambahkan, ' . $diperbarui . ' diperbarui.';
        if ($gagal) $pesan .= ' ' . count($gagal) . ' baris dilewati. ' . htmlspecialchars(implode(' ', array_slice($gagal, 0, 5)), ENT_QUOTES, 'UTF-8');
        $pesan .= '</div>';
    } catch (RuntimeException $error) {
        $pesan = '<div class="pesan-crud">Impor gagal: ' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_data']) && $_POST['aksi_data'] !== 'impor_komponen') {
    $aksiData = (string) $_POST['aksi_data'];
    $idTarget = (string) ($_POST['id_target'] ?? '');
    $indeksData = null;
    foreach ($daftarKomponen as $i => $komponen) {
        if (($komponen['id'] ?? '') === $idTarget) {
            $indeksData = $i;
            break;
        }
    }

    if ($indeksData === null) {
        $pesan = '<div class="pesan-crud">Data komponen tidak ditemukan.</div>';
    } elseif ($aksiData === 'hapus_komponen') {
        $sudahDikembalikan = false;
        foreach ($daftarKembali as $pengembalian) {
            if (($pengembalian['id_komponen'] ?? '') === $idTarget) {
                $sudahDikembalikan = true;
                break;
            }
        }
        if ($sudahDikembalikan) {
            $pesan = '<div class="pesan-crud">Komponen ini sudah memiliki riwayat pengembalian. Hapus data pengembaliannya terlebih dahulu sebelum menghapus komponen.</div>';
        } elseif (!simpanData('komponen', array_values(array_diff_key($daftarKomponen, [$indeksData => true])))) {
            $pesan = '<div class="pesan-crud">Gagal menghapus data komponen. Periksa koneksi database.</div>';
        } else {
            header('Location: ' . appUrl('dashboard/Pemecahan.php?pesan=komponen_dihapus'));
            exit;
        }
    } elseif ($aksiData === 'edit_komponen') {
        $idUnitBaru = (string) ($_POST['id_unit_edit'] ?? '');
        $namaBaru = trim((string) ($_POST['nama_komponen_edit'] ?? ''));
        $serialBaru = trim((string) ($_POST['nomor_serial_edit'] ?? '')) ?: '-';
        $kondisiBaru = trim((string) ($_POST['kondisi_edit'] ?? ''));
        $tujuanBaru = trim((string) ($_POST['tujuan_edit'] ?? ''));
        $permintaanBaru = trim((string) ($_POST['nomor_permintaan_edit'] ?? '')) ?: '-';
        $idUnitValid = false;
        foreach ($daftarUnit as $unit) {
            if (($unit['id'] ?? '') === $idUnitBaru) $idUnitValid = true;
        }
        $duplikat = false;
        foreach ($daftarKomponen as $i => $komponen) {
            if ($i !== $indeksData && ($komponen['id_unit'] ?? '') === $idUnitBaru && ($komponen['nama_komponen'] ?? '') === $namaBaru) {
                $duplikat = true;
                break;
            }
        }
        if (!$idUnitValid || !in_array($namaBaru, $daftarNamaKomponen, true) || $kondisiBaru === '' || $tujuanBaru === '' || $duplikat) {
            $pesan = '<div class="pesan-crud">Periksa kembali pilihan unit, nama komponen, kondisi, dan tujuan. Komponen yang sama tidak boleh dicatat dua kali untuk satu unit.</div>';
        } else {
            $komponenLama = $daftarKomponen[$indeksData];
            $daftarKomponen[$indeksData]['id_unit'] = $idUnitBaru;
            $daftarKomponen[$indeksData]['nama_komponen'] = $namaBaru;
            $daftarKomponen[$indeksData]['nomor_serial'] = $serialBaru;
            $daftarKomponen[$indeksData]['kondisi'] = $kondisiBaru;
            $daftarKomponen[$indeksData]['tujuan'] = $tujuanBaru;
            $daftarKomponen[$indeksData]['nomor_permintaan'] = $permintaanBaru;
            $dataPengembalian = bacaData('pengembalian');
            foreach ($dataPengembalian as &$pengembalian) {
                if (($pengembalian['id_komponen'] ?? '') === $idTarget) {
                    $pengembalian['id_unit'] = $idUnitBaru;
                    $pengembalian['nama_komponen'] = $namaBaru;
                    $pengembalian['nomor_serial'] = $serialBaru;
                    $pengembalian['kondisi_saat_ambil'] = $kondisiBaru;
                }
            }
            unset($pengembalian);
            $berhasil = simpanBanyakData([
                'komponen' => $daftarKomponen,
                'pengembalian' => $dataPengembalian,
            ]);
            if ($berhasil) {
                header('Location: ' . appUrl('dashboard/Pemecahan.php?pesan=komponen_diedit'));
                exit;
            }
            $pesan = '<div class="pesan-crud">Perubahan belum tersimpan lengkap. Periksa koneksi database.</div>';
        }
    }
}

if (isset($_GET['pesan'])) {
    $pesan = '<div class="pesan-crud">Data komponen berhasil ' . (($_GET['pesan'] ?? '') === 'komponen_dihapus' ? 'dihapus.' : 'diperbarui.') . '</div>';
}

$editKomponen = null;
if (isset($_GET['edit'])) {
    foreach ($daftarKomponen as $komponen) {
        if (($komponen['id'] ?? '') === (string) $_GET['edit']) {
            $editKomponen = $komponen;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_tambah'])) {
    $namaBaru = trim($_POST['nama_komponen_baru']);
    if ($namaBaru === '') {
        $pesan = '<div class="pesan-pemecahan pesan-pemecahan-peringatan">⚠️ Nama komponen tidak boleh kosong!</div>';
    } elseif (in_array($namaBaru, $daftarNamaKomponen)) {
        $pesan = '<div class="pesan-pemecahan pesan-pemecahan-sukses">✅ Nama sudah ada di daftar.</div>';
    } else {
        $daftarNamaKomponen[] = $namaBaru;
        sort($daftarNamaKomponen);
        simpanData('nama_komponen', $daftarNamaKomponen);
        $pesan = '<div class="pesan-pemecahan pesan-pemecahan-sukses">✅ Berhasil ditambahkan!</div>';
    }
}

// Simpan pemecahan + CEK DOUBLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan'])) {
    $idUnit = $_POST['id_unit'];
    $namaKomponen = trim($_POST['nama_komponen']);
    $nomorSerial = trim($_POST['nomor_serial']);
    $kondisi = $_POST['kondisi'];
    $tujuan = $_POST['tujuan'];
    $nomorPermintaan = trim($_POST['nomor_permintaan']);

    $idPemecahanDikembalikan = [];
    $sudahAdaPemecahanAktif = false;
    foreach ($daftarKomponen as $kmp) {
        if ($kmp['id_unit'] === $idUnit && $kmp['nama_komponen'] === $namaKomponen) {
            $idKomponen = (string) ($kmp['id'] ?? '');
            $sudahDikembalikan = false;
            foreach ($daftarKembali as $pengembalian) {
                if (($pengembalian['id_komponen'] ?? '') === $idKomponen) {
                    $sudahDikembalikan = true;
                    break;
                }
            }

            if ($sudahDikembalikan) {
                $idPemecahanDikembalikan[$idKomponen] = true;
            } else {
                $sudahAdaPemecahanAktif = true;
                break;
            }
        }
    }

    if ($sudahAdaPemecahanAktif) {
        $pesan = '<div class="pesan-pemecahan pesan-pemecahan-gagal">
                    ❌ GAGAL DISIMPAN!<br>
                    Unit <strong>' . htmlspecialchars($idUnit) . '</strong> sudah pernah dipecah dengan komponen 
                    <strong>"' . htmlspecialchars($namaKomponen) . '"</strong>.<br>
                    1 unit hanya boleh 1 kali untuk 1 nama komponen.
                  </div>';
    } else {
        $baru = [
            'id' => 'KMP-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)),
            'id_unit' => $idUnit,
            'nama_komponen' => $namaKomponen,
            'nomor_serial' => $nomorSerial ?: '-',
            'kondisi' => $kondisi,
            'tujuan' => $tujuan,
            'nomor_permintaan' => $nomorPermintaan ?: '-',
            'tanggal' => date('d/m/Y')
        ];

        if ($idPemecahanDikembalikan !== []) {
            $daftarKomponen = array_values(array_filter(
                $daftarKomponen,
                static fn(array $komponen): bool => !isset($idPemecahanDikembalikan[(string) ($komponen['id'] ?? '')])
            ));
            $daftarKembali = array_values(array_filter(
                $daftarKembali,
                static fn(array $pengembalian): bool => !isset($idPemecahanDikembalikan[(string) ($pengembalian['id_komponen'] ?? '')])
            ));
            $daftarKomponen[] = $baru;
            simpanBanyakData([
                'komponen' => $daftarKomponen,
                'pengembalian' => $daftarKembali,
            ]);
        } else {
            $daftarKomponen[] = $baru;
            simpanData('komponen', $daftarKomponen);
        }
        header('Location: ' . appUrl('dashboard/Pemecahan.php?sukses=1'));
        exit;
    }
}

$pencarianBelumDipecahDikirim = isset($_GET['cari_belum_dipecah']);
$tipeBelumDipecah = isset($_GET['tipe_belum_dipecah']) && is_string($_GET['tipe_belum_dipecah'])
    ? trim($_GET['tipe_belum_dipecah'])
    : '';
$namaKomponenBelumDipecah = isset($_GET['komponen_belum_dipecah']) && is_string($_GET['komponen_belum_dipecah'])
    ? trim($_GET['komponen_belum_dipecah'])
    : '';
$hasilBelumDipecah = [];
$pesanPencarianBelumDipecah = '';

if ($pencarianBelumDipecahDikirim) {
    $tipeValid = isset($daftarTipeGroup[$tipeBelumDipecah]);
    $komponenValid = in_array($namaKomponenBelumDipecah, $daftarNamaKomponen, true);
    if (!$tipeValid || !$komponenValid) {
        $pesanPencarianBelumDipecah = 'Pilih tipe barang dan nama komponen yang valid.';
    } else {
        $komponenAktifPerUnit = [];
        foreach ($daftarKomponen as $komponen) {
            $idKomponen = (string) ($komponen['id'] ?? '');
            if (isset($idKomponenDikembalikan[$idKomponen])) {
                continue;
            }
            $idUnitKomponen = (string) ($komponen['id_unit'] ?? '');
            $namaKomponenAktif = strtolower(trim((string) ($komponen['nama_komponen'] ?? '')));
            if ($idUnitKomponen !== '' && $namaKomponenAktif !== '') {
                $komponenAktifPerUnit[$idUnitKomponen][$namaKomponenAktif] = true;
            }
        }

        foreach ($daftarTipeGroup[$tipeBelumDipecah] as $unit) {
            $komponenAktifUnit = $komponenAktifPerUnit[$unit['id']] ?? [];
            if (isset($komponenAktifUnit[strtolower($namaKomponenBelumDipecah)])) {
                continue;
            }
            $nomor = ambilNomorUnit($unit['id']);
            if ($nomor !== '-') {
                $nomor = ltrim($nomor, '0') ?: '0';
            }
            $komponenLainBelumDipecah = [];
            foreach ($daftarNamaKomponen as $namaKomponen) {
                if (
                    strcasecmp($namaKomponen, $namaKomponenBelumDipecah) !== 0
                    && !isset($komponenAktifUnit[strtolower(trim($namaKomponen))])
                ) {
                    $komponenLainBelumDipecah[] = $namaKomponen;
                }
            }
            $hasilBelumDipecah[] = [
                'id' => $unit['id'],
                'nomor' => $nomor,
                'tipe' => $tipeBelumDipecah,
                'komponen_lain' => $komponenLainBelumDipecah,
            ];
        }
    }
}

$pencarianSudahDipecahDikirim = isset($_GET['cari_sudah_dipecah']);
$tipeSudahDipecah = isset($_GET['tipe_sudah_dipecah']) && is_string($_GET['tipe_sudah_dipecah'])
    ? trim($_GET['tipe_sudah_dipecah'])
    : '';
$namaKomponenSudahDipecah = isset($_GET['komponen_sudah_dipecah']) && is_string($_GET['komponen_sudah_dipecah'])
    ? trim($_GET['komponen_sudah_dipecah'])
    : '';
$hasilSudahDipecah = [];
$pesanPencarianSudahDipecah = '';

if ($pencarianSudahDipecahDikirim) {
    $tipeValid = isset($daftarTipeGroup[$tipeSudahDipecah]);
    $komponenValid = in_array($namaKomponenSudahDipecah, $daftarNamaKomponen, true);
    if (!$tipeValid || !$komponenValid) {
        $pesanPencarianSudahDipecah = 'Pilih tipe barang dan nama komponen yang valid.';
    } else {
        foreach ($daftarKomponen as $komponen) {
            $idKomponen = (string) ($komponen['id'] ?? '');
            if (isset($idKomponenDikembalikan[$idKomponen])) {
                continue;
            }
            $idUnitKomponen = (string) ($komponen['id_unit'] ?? '');
            $namaKomponenAktif = trim((string) ($komponen['nama_komponen'] ?? ''));
            if (strcasecmp($namaKomponenAktif, $namaKomponenSudahDipecah) !== 0) {
                continue;
            }
            foreach ($daftarTipeGroup[$tipeSudahDipecah] as $unit) {
                if ($unit['id'] === $idUnitKomponen) {
                    $hasilSudahDipecah[] = [
                        'id' => $unit['id'],
                        'nomor' => ltrim($unit['nomor'], '0') ?: '0',
                        'tipe' => $tipeSudahDipecah,
                        'nama_komponen' => $namaKomponenAktif,
                        'nomor_serial' => (string) ($komponen['nomor_serial'] ?? '-'),
                        'kondisi' => (string) ($komponen['kondisi'] ?? '-'),
                        'tujuan' => (string) ($komponen['tujuan'] ?? '-'),
                        'nomor_permintaan' => (string) ($komponen['nomor_permintaan'] ?? '-'),
                    ];
                    break;
                }
            }
        }
    }
}
