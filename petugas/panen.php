
<?php

// =====================================
// CEK HAK AKSES PETUGAS
// =====================================

if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas'
) {
    echo "<script>
        alert('Akses ditolak!');
        window.location.href='./?page=dashboard';
    </script>";
    exit;
}


// =====================================
// MENGAMBIL DATA PANEN
// =====================================

$panen = $db->sql("
    SELECT
        p.*,
        k.nama_kolam,
        j.nama_ikan,
        u.name AS nama_petugas
    FROM panen p
    LEFT JOIN kolam k
        ON p.id_kolam = k.id_kolam
    LEFT JOIN penebaran t
        ON p.id_penebaran = t.id_penebaran
    LEFT JOIN jenis_ikan j
        ON t.id_jenis = j.id_jenis
    LEFT JOIN users u
        ON p.id_user = u.id_user
    ORDER BY p.tanggal_panen DESC, p.id_penen DESC
");

if (!is_array($panen)) {
    $panen = [];
}


// =====================================
// RINGKASAN DATA PANEN
// =====================================

$totalPanen = count($panen);
$totalBerat = 0;
$totalJumlahIkan = 0;

foreach ($panen as $data) {

    $totalBerat += (float)($data['total_berat'] ?? 0);

    $totalJumlahIkan += (int)($data['jumlah_panen'] ?? 0);

}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">
                Manajemen Budidaya Ikan
            </h3>

            <p class="text-secondary">
                Lihat informasi dan riwayat hasil panen ikan.
            </p>

        </div>

    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <!-- TOTAL DATA PANEN -->
        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-clipboard-data"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Data Panen
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalPanen) ?>
                    </span>

                </div>

            </div>

        </div>


        <!-- TOTAL IKAN DIPANEN -->
        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-info">
                    <i class="fa-solid fa-fish" style="color: white;"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Ikan Dipanen
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalJumlahIkan) ?> ekor
                    </span>

                </div>

            </div>

        </div>


        <!-- TOTAL BERAT PANEN -->
        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Berat Panen
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalBerat, 2, ',', '.') ?> kg
                    </span>

                </div>

            </div>

        </div>

    </div>
    <!-- TOMBOL TAMBAH PANEN -->
    <div class="d-flex justify-content-end mb-3">

        <a href="./?page=tambah-panen" class="btn btn-success">

            <i class="bi bi-plus-lg me-1"></i>
            Tambah Panen

        </a>

    </div>

    <!-- TABEL DATA PANEN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-clipboard-data me-2 text-primary"></i>
                Riwayat Panen

            </h3>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>No</th>
                            <th>Nama Kolam</th>
                            <th>Jenis Ikan</th>
                            <th>Tanggal Panen</th>
                            <th>Jumlah Panen</th>
                            <th>Total Berat</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($totalPanen > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($panen as $data): ?>

                            <tr>

                                <td>
                                    <?= $no++ ?>
                                </td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_ikan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['tanggal_panen'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= number_format((int)($data['jumlah_panen'] ?? 0)) ?>
                                    ekor
                                </td>

                                <td>
                                    <?= number_format((float)($data['total_berat'] ?? 0), 2, ',', '.') ?>
                                    kg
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

                            <td colspan="8" class="text-center text-secondary py-4">
                                Belum ada data panen.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>
