
<?php

// =====================================
// MENGAMBIL RIWAYAT PENEBARAN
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
    ORDER BY p.tanggal_tebar DESC, p.id_penebaran DESC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// MENGAMBIL DATA JENIS IKAN
// =====================================

$jenisIkan = $db->show("jenis_ikan");

if (!is_array($jenisIkan)) {
    $jenisIkan = [];
}


// =====================================
// RINGKASAN PENEBARAN
// =====================================

$ringkasan = $db->sql("
    SELECT
        COUNT(*) AS total_penebaran,
        COALESCE(SUM(jumlah_bibit), 0) AS total_bibit,
        COUNT(DISTINCT id_kolam) AS total_kolam,
        COUNT(DISTINCT id_jenis) AS total_jenis
    FROM penebaran
");

$ringkasan = $ringkasan[0] ?? [];

$totalPenebaran = (int)($ringkasan['total_penebaran'] ?? 0);
$totalBibit = (int)($ringkasan['total_bibit'] ?? 0);
$totalKolam = (int)($ringkasan['total_kolam'] ?? 0);
$totalJenis = (int)($ringkasan['total_jenis'] ?? 0);

?>

<style>

.small-box {
    position: relative;
    overflow: hidden;
    border-radius: 10px;
}

.small-box .icon {
    position: absolute !important;
    top: 15px !important;
    right: 22px !important;
}

.small-box .icon i {
    font-size: 75px !important;
    transition: transform 0.3s ease;
    opacity: 0.25;
}

.small-box:hover .icon i {
    transform: scale(1.12);
}

.small-box .inner {
    padding-right: 100px;
    position: relative;
    z-index: 1;
}

@media (max-width: 576px) {

    .small-box .icon {
        right: 15px !important;
        top: 18px !important;
    }

    .small-box .icon i {
        font-size: 60px !important;
    }

    .small-box .inner {
        padding-right: 75px;
    }

}

.foto-ikan {
    font-size: 28px;
    color: #0d6efd;
}

</style>


<div class="container-fluid">

    <!-- JUDUL HALAMAN -->
    <div class="row mb-3">

        <div class="col-12">

            <h4 class="mb-1"><b>Manajemen Budidaya Ikan</b></h4>

            <p class="text-muted">
                Kelola data penebaran bibit ikan pada setiap kolam.
            </p>

        </div>

    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-3 col-md-6 col-12">

            <div class="small-box text-bg-primary">

                <div class="inner">
                    <h3><?= $totalPenebaran ?></h3>
                    <p>Total Penebaran</p>
                </div>

                <div class="icon">
                    <i class="bi bi-clipboard-check"></i>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="small-box text-bg-success">

                <div class="inner">
                    <h3><?= number_format($totalBibit, 0, ',', '.') ?></h3>
                    <p>Total Bibit Ditebar</p>
                </div>

                <div class="icon">
                    <i class="fa-solid fa-fish"></i>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="small-box text-bg-warning">

                <div class="inner">
                    <h3><?= $totalKolam ?></h3>
                    <p>Kolam Digunakan</p>
                </div>

                <div class="icon">
                    <i class="bi bi-water"></i>
                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="small-box text-bg-danger">

                <div class="inner">
                    <h3><?= $totalJenis ?></h3>
                    <p>Jenis Ikan Ditebar</p>
                </div>

                <div class="icon">
                    <i class="bi bi-tags"></i>
                </div>

            </div>

        </div>

    </div>


    <!-- PENCARIAN DAN TOMBOL TAMBAH -->
    <div class="row mb-3">

        <div class="col-md-5 mb-2">

            <input
                type="text"
                id="cariPenebaran"
                class="form-control"
                placeholder="Cari kolam, jenis ikan, atau petugas..."
            >

        </div>


        <div class="col-md-3 mb-2">

            <select id="filterJenis" class="form-select">

                <option value="">Semua Jenis Ikan</option>

                <?php foreach ($jenisIkan as $j): ?>

                    <option value="<?= htmlspecialchars(strtolower($j['nama_ikan'])) ?>">
                        <?= htmlspecialchars($j['nama_ikan']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="col-md-4 mb-2 text-md-end">

            <a href="./?page=tambah-penebaran" class="btn btn-success">

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Penebaran

            </a>

        </div>

    </div>


    <!-- TABEL RIWAYAT PENEBARAN -->
    <div class="card shadow-sm">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-table me-2 text-primary"></i>
                Riwayat Penebaran Bibit

            </h3>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>No</th>
                            <th>Kolam</th>
                            <th>Jenis Ikan</th>
                            <th>Tanggal Tebar</th>
                            <th>Jumlah Bibit</th>
                            <th>Umur Bibit</th>
                            <th>Petugas</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>
                        </tr>

                    </thead>


                    <tbody id="tabelPenebaran">

                        <?php if (!empty($penebaran)): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($penebaran as $p): ?>

                                <tr
                                    class="baris-penebaran"
                                    data-jenis="<?= htmlspecialchars(strtolower($p['nama_ikan'] ?? '')) ?>"
                                >

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($p['nama_kolam'] ?? '-') ?>
                                    </td>

                                    <td>

                                        <i class="bi bi-fish foto-ikan me-1"></i>

                                        <?= htmlspecialchars($p['nama_ikan'] ?? '-') ?>

                                    </td>

                                    <td>
                                        <?= !empty($p['tanggal_tebar'])
                                            ? date('d-m-Y', strtotime($p['tanggal_tebar']))
                                            : '-' ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= number_format((int)$p['jumlah_bibit'], 0, ',', '.') ?>
                                        </strong>

                                        ekor

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($p['umur_bibit'] ?: '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($p['nama_petugas'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($p['keterangan'] ?: '-') ?>
                                    </td>

                                    <td class="text-center">

                                        <a
                                            href="./?page=edit-penebaran&id=<?= (int)$p['id_penebaran'] ?>"
                                            class="btn btn-sm btn-primary"
                                            title="Edit Penebaran"
                                        >

                                            <i class="bi bi-pencil-square"></i>
                                            Edit

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="9" class="text-center text-secondary py-4">
                                    Belum ada data penebaran bibit.
                                </td>

                            </tr>

                        <?php endif; ?>


                        <tr id="tidakDitemukan" style="display:none;">

                            <td colspan="9" class="text-center text-secondary py-4">
                                Data penebaran tidak ditemukan.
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
// PENCARIAN DAN FILTER PENEBARAN
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const cari = document.getElementById('cariPenebaran');
    const filter = document.getElementById('filterJenis');

    const baris = document.querySelectorAll('.baris-penebaran');
    const tidakDitemukan = document.getElementById('tidakDitemukan');


    function filterPenebaran() {

        const kata = cari.value.toLowerCase();
        const jenis = filter.value;

        let jumlahTampil = 0;

        baris.forEach(function (row) {

            const teks = row.textContent.toLowerCase();
            const jenisRow = row.dataset.jenis;

            const cocokCari = teks.includes(kata);
            const cocokJenis = jenis === '' || jenisRow === jenis;

            if (cocokCari && cocokJenis) {

                row.style.display = '';
                jumlahTampil++;

            } else {

                row.style.display = 'none';

            }

        });


        tidakDitemukan.style.display =
            jumlahTampil === 0 ? '' : 'none';

    }


    cari.addEventListener('input', filterPenebaran);
    filter.addEventListener('change', filterPenebaran);

});

</script>
