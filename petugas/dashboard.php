<?php

// =====================================
// MENGHITUNG DATA DASHBOARD PETUGAS
// =====================================

// Jumlah kolam aktif
$jumlahKolam = $db->countWhere('kolam', [
    'status' => 'aktif'
]);

// Jumlah jenis ikan
$jumlahJenisIkan = $db->countWhere('jenis_ikan', []);

// Jumlah penebaran aktif
$jumlahPenebaran = $db->countWhere('penebaran', [
    'status_penebaran' => 'aktif'
]);

// Jumlah pemberian pakan
$jumlahPemberianPakan = $db->countWhere('pemberian_pakan', []);

// Jumlah catatan kondisi kolam
$jumlahKondisi = $db->countWhere('kondisi_kolam', []);

// Jumlah data kematian ikan
$jumlahKematian = $db->countWhere('kematian_kolam', []);

// Jumlah data panen
$jumlahPanen = $db->countWhere('panen', []);

?>

<div class="row">

    <!-- Kolam Aktif -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-success">
            <div class="inner">
                <h3><?= $jumlahKolam ?></h3>
                <p>Kolam Aktif</p>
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

    <!-- Penebaran Aktif -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3><?= $jumlahPenebaran ?></h3>
                <p>Penebaran Aktif</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>

    <!-- Pemberian Pakan -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-warning">
            <div class="inner">
                <h3><?= $jumlahPemberianPakan ?></h3>
                <p>Riwayat Pemberian Pakan</p>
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

    <!-- Kematian Ikan -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-danger">
            <div class="inner">
                <h3><?= $jumlahKematian ?></h3>
                <p>Data Kematian Ikan</p>
            </div>
            <div class="small-box-icon">
                <i class="bi bi-activity"></i>
            </div>
        </div>
    </div>

    <!-- Data Panen -->
    <div class="col-lg-4 col-md-6 col-12 mb-3">
        <div class="small-box text-bg-primary">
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

<!-- INFORMASI DASHBOARD -->
<div class="card mt-3">

    <div class="card-body">

        <h5 class="fw-bold">
            <i class="bi bi-water me-2"></i>
            Dashboard Petugas SIBDI
        </h5>

        <p class="mb-0">
            Selamat datang di halaman petugas Sistem Informasi
            Budidaya Ikan. Halaman ini menampilkan ringkasan
            aktivitas budidaya, mulai dari penebaran bibit,
            pemberian pakan, kondisi kolam, kematian ikan,
            hingga hasil panen.
        </p>

    </div>

</div>
