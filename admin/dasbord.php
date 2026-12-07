
<?php

// Menghitung jumlah seluruh data
$jumlahKolam = $db->countWhere('kolam', []);
$jumlahJenisIkan = $db->countWhere('jenis_ikan', []);
$jumlahPenebaran = $db->countWhere('penebaran', []);
$jumlahPakan = $db->countWhere('pakan', []);
$jumlahKondisi = $db->countWhere('kondisi_kolam', []);
$jumlahPanen = $db->countWhere('panen', []);

?>

<div class="row">

    <!-- Jumlah Kolam -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-success">
            <div class="inner">
                <h3><?= $jumlahKolam ?></h3>
                <p>Jumlah Kolam</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-water"></i>
            </div>
        </div>
    </div>

    <!-- Jenis Ikan -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-info">
            <div class="inner">
                <h3><?= $jumlahJenisIkan ?></h3>
                <p>Jenis Ikan</p>
            </div>
<div class="small-box-icon" style="font-size: 65px; opacity: 0.8;">
    <i class="fa-solid fa-fish"></i>
</div>
        </div>
    </div>

    <!-- Penebaran -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3><?= $jumlahPenebaran ?></h3>
                <p>Data Penebaran Bibit</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>

    <!-- Data Pakan -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-warning">
            <div class="inner">
                <h3><?= $jumlahPakan ?></h3>
                <p>Jenis Pakan</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-basket"></i>
            </div>
        </div>
    </div>

    <!-- Kondisi Kolam -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-secondary">
            <div class="inner">
                <h3><?= $jumlahKondisi ?></h3>
                <p>Catatan Kondisi Kolam</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-droplet-half"></i>
            </div>
        </div>
    </div>

    <!-- Data Panen -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-danger">
            <div class="inner">
                <h3><?= $jumlahPanen ?></h3>
                <p>Data Panen</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-box2-heart"></i>
            </div>
        </div>
    </div>

</div>

<!-- Informasi Dashboard -->
<div class="card mt-3">
    <div class="card-body">
        <h5 class="fw-bold">
            <i class="bi bi-water me-2"></i>
            Dashboard SIBDI
        </h5>

        <p class="mb-0">
            Selamat datang di Sistem Informasi Budidaya Ikan.
            Halaman ini menampilkan ringkasan data kolam,
            jenis ikan, penebaran bibit, pakan, kondisi kolam,
            dan hasil panen.
        </p>
    </div>
</div>
