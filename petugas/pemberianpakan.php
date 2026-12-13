
<?php

// =====================================
// AMBIL RIWAYAT PEMBERIAN PAKAN
// =====================================
// Mengambil semua data dari database yang sama
// dengan halaman admin.

$riwayat = $db->sql("
    SELECT
        pp.*,
        k.nama_kolam,
        p.nama_pakan,
        p.satuan,
        u.name AS nama_petugas
    FROM pemberian_pakan pp
    LEFT JOIN kolam k ON pp.id_kolam = k.id_kolam
    LEFT JOIN pakan p ON pp.id_pakan = p.id_pakan
    LEFT JOIN users u ON pp.id_user = u.id_user
    ORDER BY
        pp.tanggal_pemberian DESC,
        pp.id_pemberian DESC
");

if (!is_array($riwayat)) {
    $riwayat = [];
}


// =====================================
// RINGKASAN DATA
// =====================================

$totalPemberian = count($riwayat);
$totalPakan = 0;
$totalKolam = [];

foreach ($riwayat as $r) {
    $totalPakan += (float) $r['jumlah_pakan'];

    if (!empty($r['id_kolam'])) {
        $totalKolam[$r['id_kolam']] = true;
    }
}

$totalKolamDigunakan = count($totalKolam);

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-md-12">
            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>
            <p class="text-secondary mb-0">
                Kelola pemberian pakan untuk setiap kolam budidaya ikan.
            </p>
        </div>
    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-primary">
                    <i class="bi bi-clipboard-check"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Pemberian</span>
                    <span class="info-box-number">
                        <?= $totalPemberian ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-success">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Pakan Diberikan</span>
                    <span class="info-box-number">
                        <?= number_format($totalPakan, 2, ',', '.') ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-info">
                    <i class="bi bi-water"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Digunakan</span>
                    <span class="info-box-number">
                        <?= $totalKolamDigunakan ?>
                    </span>
                </div>
            </div>
        </div>

    </div>


    <!-- PENCARIAN DAN TAMBAH -->
    <div class="row mb-3 align-items-center">

        <div class="col-md-5">
            <input
                type="text"
                id="cariPemberian"
                class="form-control"
                placeholder="Cari kolam, pakan, atau petugas..."
            >
        </div>

        <div class="col-md-7 text-md-end mt-2 mt-md-0">
            <a href="./?page=tambah-pemberian-pakan" class="btn btn-success">
                <i class="bi bi-plus-circle me-1"></i>
                Tambah Pemberian Pakan
            </a>
        </div>

    </div>


    <!-- TABEL RIWAYAT -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-clock-history text-primary me-2"></i>
                Riwayat Pemberian Pakan
            </h3>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle">

                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th>Kolam</th>
                            <th>Nama Pakan</th>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                            <th>Petugas</th>
                            <th width="12%">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tabelPemberian">

                        <?php if (count($riwayat) > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($riwayat as $r): ?>

                                <tr class="baris-pemberian">

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_kolam'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_pakan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= !empty($r['tanggal_pemberian'])
                                            ? date('d-m-Y', strtotime($r['tanggal_pemberian']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float) $r['jumlah_pakan'],
                                            2,
                                            ',',
                                            '.'
                                        ) ?>

                                        <?= htmlspecialchars($r['satuan'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_petugas'] ?? '-') ?>
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="./?page=edit-pemberian-pakan&id=<?= (int) $r['id_pemberian'] ?>"
                                            class="btn btn-sm btn-warning"
                                            title="Edit"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Belum ada data pemberian pakan.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <tr id="tidakDitemukan" style="display:none;">
                            <td colspan="7" class="text-center text-secondary">
                                Data tidak ditemukan.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- JAVASCRIPT PENCARIAN -->
<script>
document.getElementById('cariPemberian').addEventListener('keyup', function () {

    let keyword = this.value.toLowerCase();
    let baris = document.querySelectorAll('.baris-pemberian');
    let ditemukan = 0;

    baris.forEach(function (row) {

        let teks = row.innerText.toLowerCase();

        if (teks.includes(keyword)) {
            row.style.display = '';
            ditemukan++;
        } else {
            row.style.display = 'none';
        }

    });

    let tidakDitemukan = document.getElementById('tidakDitemukan');

    if (tidakDitemukan) {
        tidakDitemukan.style.display =
            ditemukan === 0 && baris.length > 0 ? '' : 'none';
    }

});
</script>
