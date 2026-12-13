
<?php

// =====================================
// MENGAMBIL DATA KOLAM
// =====================================

$kolam = $db->show("kolam");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// MENGHITUNG RINGKASAN
// =====================================

$totalKolam = count($kolam);
$kolamAktif = 0;
$kolamNonaktif = 0;

foreach ($kolam as $data) {

    if (($data['status'] ?? '') === 'aktif') {
        $kolamAktif++;
    } else {
        $kolamNonaktif++;
    }
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Data Kolam Budidaya Ikan</h3>
            <p class="text-secondary">
                Lihat informasi kolam yang terdaftar dalam sistem SIBDI.
            </p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <div class="row">

        <!-- TOTAL KOLAM -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-water"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Kolam</span>
                    <span class="info-box-number">
                        <?= number_format($totalKolam) ?>
                    </span>
                </div>

            </div>
        </div>

        <!-- KOLAM AKTIF -->
        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-check-circle"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Aktif</span>
                    <span class="info-box-number">
                        <?= number_format($kolamAktif) ?>
                    </span>
                </div>

            </div>
        </div>

        <!-- KOLAM NONAKTIF -->
        <div class="col-lg-4 col-md-12 col-12">
            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-x-circle"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Nonaktif</span>
                    <span class="info-box-number">
                        <?= number_format($kolamNonaktif) ?>
                    </span>
                </div>

            </div>
        </div>

    </div>

    <!-- INFORMASI AKSES -->
    <div class="alert alert-info d-flex align-items-center shadow-sm">
        <i class="bi bi-info-circle-fill me-2 fs-5"></i>

        <div>
            Halaman ini digunakan untuk melihat data kolam.
            Pengelolaan data kolam dilakukan oleh administrator.
        </div>
    </div>

    <!-- TABEL KOLAM -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-water me-2 text-primary"></i>
                Daftar Kolam
            </h3>
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kolam</th>
                            <th>Ukuran</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalKolam > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($kolam as $data): ?>

                            <?php
                            $statusKolam = $data['status'] ?? 'nonaktif';
                            ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= number_format(
                                        (float) ($data['ukuran'] ?? 0),
                                        2,
                                        ',',
                                        '.'
                                    ) ?>

                                    <?= htmlspecialchars($data['satuan_ukuran'] ?? '') ?>
                                </td>

                                <td>

                                    <?php if ($statusKolam === 'aktif'): ?>

                                        <span class="badge text-bg-success">
                                            <i class="bi bi-check-circle me-1"></i>
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="badge text-bg-danger">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="text-center text-secondary py-4">
                                Belum ada data kolam.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>
