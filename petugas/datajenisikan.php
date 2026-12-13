
<?php

// =====================================
// MENGAMBIL DATA JENIS IKAN
// =====================================

$jenisIkan = $db->show("jenis_ikan");

if (!is_array($jenisIkan)) {
    $jenisIkan = [];
}

$totalJenisIkan = count($jenisIkan);

?>

<style>
    .kotak-jenis-ikan {
        width: 420px;
        max-width: 100%;
        height: 380px;
        display: flex;
        flex-direction: column;
    }

    .kotak-jenis-ikan .card-body {
        flex: 1;
        overflow-y: auto;
    }

    .kotak-jenis-ikan table {
        table-layout: fixed;
        width: 100%;
    }

    .kotak-jenis-ikan th,
    .kotak-jenis-ikan td {
        padding: 12px 8px;
        overflow-wrap: break-word;
    }
</style>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-3">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>
            <p class="text-secondary mb-0">
                Lihat informasi jenis ikan yang dibudidayakan.
            </p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <div class="row">
        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm mb-3">
                <span class="info-box-icon text-bg-primary">
                    <i class="fa-solid fa-fish"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Jenis Ikan</span>
                    <span class="info-box-number">
                        <?= number_format($totalJenisIkan) ?>
                    </span>
                </div>
            </div>

        </div>
    </div>

    <!-- INFORMASI -->
    <div class="alert alert-info py-2 mb-3">
        <i class="bi bi-info-circle me-1"></i>
        Halaman ini digunakan untuk melihat data jenis ikan.
        Pengelolaan jenis ikan dilakukan oleh administrator.
    </div>

    <!-- KOTAK DAFTAR JENIS IKAN -->
    <div class="row">

        <div class="col-12">

            <div class="card card-outline card-primary shadow-sm kotak-jenis-ikan">

                <div class="card-header py-3">
                    <h3 class="card-title fw-bold">
                        <i class="fa-solid fa-fish me-2 text-primary"></i>
                        Daftar Jenis Ikan
                    </h3>
                </div>

                <div class="card-body p-0">

                    <table class="table table-bordered table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th style="width: 70px;" class="text-center">No</th>
                                <th style="width: 130px;">Nama Ikan</th>
                                <th>Deskripsi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($totalJenisIkan > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($jenisIkan as $data): ?>

                                <tr>
                                    <td class="text-center">
                                        <?= $no++ ?>
                                    </td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($data['nama_ikan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['deskripsi'] ?? '-') ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3" class="text-center text-secondary py-3">
                                    Belum ada data jenis ikan.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>
