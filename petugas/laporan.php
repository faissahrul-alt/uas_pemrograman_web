
<?php

// =====================================
// FILTER LAPORAN
// =====================================

$tanggalAwal = $_GET['tanggal_awal'] ?? '';
$tanggalAkhir = $_GET['tanggal_akhir'] ?? '';
$idKolam = (int)($_GET['id_kolam'] ?? 0);

// Validasi format tanggal
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal)) {
    $tanggalAwal = '';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
    $tanggalAkhir = '';
}

// Ambil data kolam untuk filter
$daftarKolam = $db->show("kolam");

if (!is_array($daftarKolam)) {
    $daftarKolam = [];
}


// =====================================
// MEMBUAT KONDISI FILTER SQL
// =====================================

$buatFilter = function ($kolomTanggal, $kolomIdKolam) use (
    $tanggalAwal,
    $tanggalAkhir,
    $idKolam
) {

    $where = " WHERE 1=1 ";

    if ($tanggalAwal !== '') {
        $where .= " AND $kolomTanggal >= '$tanggalAwal' ";
    }

    if ($tanggalAkhir !== '') {
        $where .= " AND $kolomTanggal <= '$tanggalAkhir' ";
    }

    if ($idKolam > 0) {
        $where .= " AND $kolomIdKolam = $idKolam ";
    }

    return $where;
};


// =====================================
// LAPORAN PENEBARAN
// =====================================

$penebaran = $db->sql("
    SELECT
        p.*,
        k.nama_kolam,
        j.nama_ikan,
        u.name AS nama_petugas
    FROM penebaran p
    LEFT JOIN kolam k ON p.id_kolam = k.id_kolam
    LEFT JOIN jenis_ikan j ON p.id_jenis = j.id_jenis
    LEFT JOIN users u ON p.id_user = u.id_user
    " . $buatFilter('p.tanggal_tebar', 'p.id_kolam') . "
    ORDER BY p.tanggal_tebar DESC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// LAPORAN PEMBERIAN PAKAN
// =====================================

$pemberianPakan = $db->sql("
    SELECT
        pp.*,
        k.nama_kolam,
        p.nama_pakan,
        u.name AS nama_petugas
    FROM pemberian_pakan pp
    LEFT JOIN kolam k ON pp.id_kolam = k.id_kolam
    LEFT JOIN pakan p ON pp.id_pakan = p.id_pakan
    LEFT JOIN users u ON pp.id_user = u.id_user
    " . $buatFilter('pp.tanggal_pemberian', 'pp.id_kolam') . "
    ORDER BY pp.tanggal_pemberian DESC
");

if (!is_array($pemberianPakan)) {
    $pemberianPakan = [];
}


// =====================================
// LAPORAN KONDISI KOLAM
// =====================================

$kondisiKolam = $db->sql("
    SELECT
        kk.*,
        k.nama_kolam,
        u.name AS nama_petugas
    FROM kondisi_kolam kk
    LEFT JOIN kolam k ON kk.id_kolam = k.id_kolam
    LEFT JOIN users u ON kk.id_user = u.id_user
    " . $buatFilter('kk.tanggal', 'kk.id_kolam') . "
    ORDER BY kk.tanggal DESC
");

if (!is_array($kondisiKolam)) {
    $kondisiKolam = [];
}


// =====================================
// LAPORAN KEMATIAN IKAN
// =====================================

$kematian = $db->sql("
    SELECT
        km.*,
        k.nama_kolam,
        u.name AS nama_petugas
    FROM kematian_kolam km
    LEFT JOIN kolam k ON km.id_kolam = k.id_kolam
    LEFT JOIN users u ON km.id_user = u.id_user
    " . $buatFilter('km.tanggal', 'km.id_kolam') . "
    ORDER BY km.tanggal DESC
");

if (!is_array($kematian)) {
    $kematian = [];
}


// =====================================
// LAPORAN PANEN
// =====================================

$panen = $db->sql("
    SELECT
        p.*,
        k.nama_kolam,
        u.name AS nama_petugas
    FROM panen p
    LEFT JOIN kolam k ON p.id_kolam = k.id_kolam
    LEFT JOIN users u ON p.id_user = u.id_user
    " . $buatFilter('p.tanggal_panen', 'p.id_kolam') . "
    ORDER BY p.tanggal_panen DESC
");

if (!is_array($panen)) {
    $panen = [];
}


// =====================================
// MENGHITUNG RINGKASAN
// =====================================

$totalBibit = 0;

foreach ($penebaran as $data) {
    $totalBibit += (int)($data['jumlah_bibit'] ?? 0);
}


$totalPakan = 0;

foreach ($pemberianPakan as $data) {
    $totalPakan += (float)($data['jumlah_pakan'] ?? 0);
}


$totalKematian = 0;

foreach ($kematian as $data) {
    $totalKematian += (int)($data['jumlah_mati'] ?? 0);
}


$totalBeratPanen = 0;
$totalJumlahPanen = 0;

foreach ($panen as $data) {
    $totalBeratPanen += (float)($data['total_berat'] ?? 0);
    $totalJumlahPanen += (int)($data['jumlah_panen'] ?? 0);
}


$totalKondisi = count($kondisiKolam);

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Laporan Budidaya Ikan</h3>
            <p class="text-secondary">
                Laporan seluruh aktivitas budidaya ikan.
            </p>
        </div>
    </div>


    <!-- FILTER LAPORAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-funnel me-2 text-primary"></i>
                Filter Laporan
            </h3>
        </div>

        <div class="card-body">

            <form method="GET" action="./">

                <input type="hidden" name="page" value="laporan">

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            Tanggal Awal
                        </label>

                        <input
                            type="date"
                            name="tanggal_awal"
                            class="form-control"
                            value="<?= htmlspecialchars($tanggalAwal) ?>"
                        >
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            Tanggal Akhir
                        </label>

                        <input
                            type="date"
                            name="tanggal_akhir"
                            class="form-control"
                            value="<?= htmlspecialchars($tanggalAkhir) ?>"
                        >
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            Pilih Kolam
                        </label>

                        <select name="id_kolam" class="form-select">

                            <option value="0">Semua Kolam</option>

                            <?php foreach ($daftarKolam as $kolam): ?>

                                <option
                                    value="<?= (int)$kolam['id_kolam'] ?>"
                                    <?= $idKolam == $kolam['id_kolam'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($kolam['nama_kolam']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>
                        Tampilkan Laporan
                    </button>

                    <a href="./?page=laporan" class="btn btn-secondary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Reset
                    </a>

                    <button
                        type="button"
                        onclick="window.print()"
                        class="btn btn-success ms-md-auto"
                    >
                        <i class="bi bi-printer me-1"></i>
                        Cetak Laporan
                    </button>

                </div>

            </form>

        </div>
    </div>


    <!-- RINGKASAN -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5">

        <!-- TOTAL BIBIT -->
        <div class="col">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="fa-solid fa-fish"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Bibit Ditebar</span>
                    <span class="info-box-number">
                        <?= number_format($totalBibit) ?>
                    </span>
                </div>
            </div>
        </div>


        <!-- TOTAL PAKAN -->
        <div class="col">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-basket"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Pakan Diberikan</span>
                    <span class="info-box-number">
                        <?= number_format($totalPakan, 2, ',', '.') ?>
                    </span>
                </div>
            </div>
        </div>


        <!-- TOTAL KEMATIAN -->
        <div class="col">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-graph-down-arrow"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Ikan Mati</span>
                    <span class="info-box-number">
                        <?= number_format($totalKematian) ?>
                    </span>
                </div>
            </div>
        </div>


        <!-- TOTAL BERAT PANEN -->
        <div class="col">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-warning">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Berat Panen</span>
                    <span class="info-box-number">
                        <?= number_format($totalBeratPanen, 2, ',', '.') ?> kg
                    </span>
                </div>
            </div>
        </div>


        <!-- TOTAL JUMLAH IKAN PANEN -->
        <div class="col">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-info">
                    <i class="fa-solid fa-fish"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Ikan Dipanen</span>
                    <span class="info-box-number">
                        <?= number_format($totalJumlahPanen) ?> ekor
                    </span>
                </div>
            </div>
        </div>

    </div>


    <!-- LAPORAN PENEBARAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-fish me-2 text-primary"></i>
                Laporan Penebaran Bibit
            </h3>
        </div>

        <div class="card-body p-0 table-responsive">

            <table class="table table-hover table-striped align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kolam</th>
                        <th>Jenis Ikan</th>
                        <th>Jumlah Bibit</th>
                        <th>Umur Bibit</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($penebaran) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($penebaran as $data): ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($data['tanggal_tebar']) ?></td>
                            <td><?= htmlspecialchars($data['nama_kolam'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['nama_ikan'] ?? '-') ?></td>
                            <td><?= number_format((int)$data['jumlah_bibit']) ?></td>
                            <td><?= htmlspecialchars($data['umur_bibit'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['nama_petugas'] ?? '-') ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            Tidak ada data penebaran.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>


    <!-- LAPORAN PEMBERIAN PAKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-basket me-2 text-success"></i>
                Laporan Pemberian Pakan
            </h3>
        </div>

        <div class="card-body p-0 table-responsive">

            <table class="table table-hover table-striped align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kolam</th>
                        <th>Nama Pakan</th>
                        <th>Jumlah</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($pemberianPakan) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($pemberianPakan as $data): ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($data['tanggal_pemberian']) ?></td>
                            <td><?= htmlspecialchars($data['nama_kolam'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['nama_pakan'] ?? '-') ?></td>
                            <td>
                                <?= number_format((float)$data['jumlah_pakan'], 2, ',', '.') ?>
                                <?= htmlspecialchars($data['satuan'] ?? '') ?>
                            </td>
                            <td><?= htmlspecialchars($data['nama_petugas'] ?? '-') ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">
                            Tidak ada data pemberian pakan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>


    <!-- LAPORAN KONDISI KOLAM -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-water me-2 text-info"></i>
                Laporan Kondisi Kolam
            </h3>
        </div>

        <div class="card-body p-0 table-responsive">

            <table class="table table-hover table-striped align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kolam</th>
                        <th>Kondisi</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($kondisiKolam) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($kondisiKolam as $data): ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($data['tanggal']) ?></td>
                            <td><?= htmlspecialchars($data['nama_kolam'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['kondisi_kolam']) ?></td>
                            <td><?= htmlspecialchars($data['keterangan'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['nama_petugas'] ?? '-') ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">
                            Tidak ada data kondisi kolam.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>


    <!-- LAPORAN KEMATIAN IKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-graph-down-arrow me-2 text-danger"></i>
                Laporan Kematian Ikan
            </h3>
        </div>

        <div class="card-body p-0 table-responsive">

            <table class="table table-hover table-striped align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kolam</th>
                        <th>Jumlah Mati</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($kematian) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($kematian as $data): ?>

                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($data['tanggal']) ?></td>
                            <td><?= htmlspecialchars($data['nama_kolam'] ?? '-') ?></td>
                            <td><?= number_format((int)$data['jumlah_mati']) ?></td>
                            <td><?= htmlspecialchars($data['keterangan'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['nama_petugas'] ?? '-') ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">
                            Tidak ada data kematian ikan.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>


    <!-- LAPORAN PANEN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-clipboard-data me-2 text-primary"></i>
                Laporan Hasil Panen
            </h3>
        </div>

        <div class="card-body p-0 table-responsive">

            <table class="table table-hover table-striped align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kolam</th>
                        <th>Jumlah Ikan Dipanen</th>
                        <th>Total Berat</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($panen) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($panen as $data): ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($data['tanggal_panen']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                            </td>

                            <td>
                                <?= number_format((int)($data['jumlah_panen'] ?? 0)) ?> ekor
                            </td>

                            <td>
                                <?= number_format((float)$data['total_berat'], 2, ',', '.') ?> kg
                            </td>

                            <td>
                                <?= htmlspecialchars($data['keterangan'] ?? '-') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['nama_petugas'] ?? '-') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            Tidak ada data panen.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>


<!-- =====================================
     PENGATURAN CETAK
===================================== -->

<style>

@media print {

    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    body {
        background: white !important;
    }

    .main-sidebar,
    .main-header,
    .app-header,
    .app-sidebar,
    .main-footer,
    .app-footer,
    .btn,
    form,
    .no-print {
        display: none !important;
    }

    .container-fluid {
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        break-inside: avoid;
    }

    .card-header {
        background: #f1f1f1 !important;
        color: black !important;
    }

    .table {
        font-size: 10px !important;
    }

    .table th,
    .table td {
        padding: 5px !important;
    }

    .info-box {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }

    .card,
    .info-box {
        page-break-inside: avoid;
    }

}

</style>
