
<?php

// =====================================
// PROSES HAPUS DATA PAKAN
// =====================================

if (isset($_POST['hapus'])) {

    $id = (int)($_POST['id_pakan'] ?? 0);

    if ($id > 0) {

        $hasil = $db->del(
            "pakan",
            ['id_pakan' => $id]
        );

        if ($hasil) {

            echo "<script>
                alert('Data pakan berhasil dihapus!');
                window.location.href='./?page=pakan';
            </script>";

        } else {

            echo "<script>
                alert('Data pakan gagal dihapus!');
                window.location.href='./?page=pakan';
            </script>";

        }

        exit;
    }
}


// =====================================
// MENGAMBIL DATA PAKAN
// =====================================

$pakan = $db->show("pakan");

if (!is_array($pakan)) {
    $pakan = [];
}


// =====================================
// RINGKASAN DATA PAKAN
// =====================================

$totalPakan = count($pakan);
$totalStok = 0;
$totalMasih = 0;
$totalHabis = 0;

foreach ($pakan as $data) {

    $stok = (float)($data['stok'] ?? 0);

    $totalStok += $stok;

    if ($stok > 0) {
        $totalMasih++;
    } else {
        $totalHabis++;
    }

}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>

            <p class="text-secondary">
                Kelola informasi dan persediaan pakan ikan.
            </p>

        </div>

    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Jenis Pakan
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalPakan) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-boxes"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Stok Pakan
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalStok, 2, ',', '.') ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-info">
                    <i class="bi bi-check-circle"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Stok Masih
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalMasih) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-4 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Pakan Habis
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalHabis) ?>
                    </span>

                </div>

            </div>

        </div>

    </div>


    <!-- PENCARIAN DAN TOMBOL TAMBAH -->
    <div class="row mb-3">

        <div class="col-md-5 mb-2">

            <input
                type="text"
                id="cariPakan"
                class="form-control"
                placeholder="Cari nama atau jenis pakan..."
            >

        </div>


        <div class="col-md-7 mb-2 text-md-end">

            <a href="./?page=tambah-pakan" class="btn btn-success">

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Pakan

            </a>

        </div>

    </div>


    <!-- TABEL DATA PAKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-box-seam me-2 text-primary"></i>
                Daftar Pakan

            </h3>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>No</th>
                            <th>Nama Pakan</th>
                            <th>Jenis Pakan</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>

                        </tr>

                    </thead>


                    <tbody id="tabelPakan">

                        <?php if ($totalPakan > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($pakan as $data): ?>

                                <?php
                                    $stok = (float)($data['stok'] ?? 0);
                                    $status = $stok > 0 ? 'Stok Masih' : 'Habis';
                                ?>

                                <tr class="baris-pakan">

                                    <td><?= $no++ ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($data['nama_pakan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['jenis_pakan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= number_format($stok, 2, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['satuan'] ?? '-') ?>
                                    </td>

                                    <td>

                                        <?php if ($stok > 0): ?>

                                            <span class="badge text-bg-success">
                                                Stok Masih
                                            </span>

                                        <?php else: ?>

                                            <span class="badge text-bg-danger">
                                                Habis
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['keterangan'] ?? '-') ?>
                                    </td>


                                    <!-- AKSI -->
                                    <td class="text-center">

                                        <!-- EDIT -->
                                        <a
                                            href="./?page=edit-pakan&id=<?= (int)$data['id_pakan'] ?>"
                                            class="btn btn-sm btn-primary mb-1"
                                        >

                                            <i class="bi bi-pencil-square"></i>
                                            Edit

                                        </a>


                                        <!-- HAPUS -->
                                        <form
                                            action="./?page=pakan"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus data pakan ini?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id_pakan"
                                                value="<?= (int)$data['id_pakan'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus"
                                                class="btn btn-sm btn-danger mb-1"
                                            >

                                                <i class="bi bi-trash"></i>
                                                Hapus

                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8" class="text-center text-secondary py-4">
                                    Belum ada data pakan.
                                </td>

                            </tr>

                        <?php endif; ?>


                        <tr id="tidakDitemukan" style="display:none;">

                            <td colspan="8" class="text-center text-secondary py-4">
                                Data pakan tidak ditemukan.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<script>

// =====================================
// PENCARIAN DATA PAKAN
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const cari = document.getElementById('cariPakan');

    const baris = document.querySelectorAll('.baris-pakan');

    const tidakDitemukan = document.getElementById('tidakDitemukan');


    cari.addEventListener('input', function () {

        const kata = cari.value.toLowerCase();

        let jumlahTampil = 0;

        baris.forEach(function (row) {

            const teks = row.textContent.toLowerCase();

            if (teks.includes(kata)) {

                row.style.display = '';
                jumlahTampil++;

            } else {

                row.style.display = 'none';

            }

        });


        tidakDitemukan.style.display =
            jumlahTampil === 0 ? '' : 'none';

    });

});

</script>
