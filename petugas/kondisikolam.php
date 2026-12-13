
<?php

// =====================================
// CEK ROLE PETUGAS
// =====================================

if (($_SESSION['role'] ?? '') !== 'petugas') {
    exit('Akses ditolak!');
}


// =====================================
// MENGAMBIL DATA KONDISI KOLAM
// =====================================

$kondisiKolam = $db->sql("
    SELECT
        c.*,
        k.nama_kolam,
        u.name AS nama_petugas
    FROM kondisi_kolam c
    LEFT JOIN kolam k ON c.id_kolam = k.id_kolam
    LEFT JOIN users u ON c.id_user = u.id_user
    ORDER BY c.tanggal DESC, c.id_kondisi DESC
");

if (!is_array($kondisiKolam)) {
    $kondisiKolam = [];
}


// =====================================
// RINGKASAN DATA
// =====================================

$totalPemeriksaan = count($kondisiKolam);

$totalBaik = 0;
$totalPerhatian = 0;
$totalBuruk = 0;

foreach ($kondisiKolam as $data) {

    if ($data['kondisi_kolam'] === 'Baik') {
        $totalBaik++;
    } elseif ($data['kondisi_kolam'] === 'Perlu Perhatian') {
        $totalPerhatian++;
    } elseif ($data['kondisi_kolam'] === 'Buruk') {
        $totalBuruk++;
    }

}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>

            <p class="text-secondary">
                Kelola informasi dan riwayat kondisi kolam budidaya ikan.
            </p>

        </div>

    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-clipboard-check"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Pemeriksaan
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalPemeriksaan) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-check-circle"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Kondisi Baik
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalBaik) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-warning">
                    <i class="bi bi-exclamation-circle"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Perlu Perhatian
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalPerhatian) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-x-circle"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Kondisi Buruk
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalBuruk) ?>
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
                id="cariKondisi"
                class="form-control"
                placeholder="Cari nama kolam atau kondisi..."
            >

        </div>


        <div class="col-md-7 mb-2 text-md-end">

            <a href="./?page=tambah-kondisi-kolam" class="btn btn-success">

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Kondisi Kolam

            </a>

        </div>

    </div>


    <!-- TABEL KONDISI KOLAM -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-water me-2 text-primary"></i>
                Daftar Kondisi Kolam

            </h3>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>No</th>
                            <th>Nama Kolam</th>
                            <th>Tanggal</th>
                            <th>Kondisi</th>
                            <th>Keterangan</th>
                            <th>Foto</th>
                            <th>Petugas</th>
                            <th class="text-center">Aksi</th>

                        </tr>

                    </thead>


                    <tbody id="tabelKondisi">

                        <?php if ($totalPemeriksaan > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($kondisiKolam as $data): ?>

                                <?php

                                $warna = 'secondary';

                                if ($data['kondisi_kolam'] === 'Baik') {
                                    $warna = 'success';
                                } elseif ($data['kondisi_kolam'] === 'Perlu Perhatian') {
                                    $warna = 'warning';
                                } elseif ($data['kondisi_kolam'] === 'Buruk') {
                                    $warna = 'danger';
                                }

                                ?>

                                <tr class="baris-kondisi">

                                    <td><?= $no++ ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= !empty($data['tanggal'])
                                            ? date('d-m-Y', strtotime($data['tanggal']))
                                            : '-' ?>
                                    </td>

                                    <td>

                                        <span class="badge bg-<?= $warna ?>">
                                            <?= htmlspecialchars($data['kondisi_kolam']) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['keterangan'] ?? '-') ?>
                                    </td>


                                    <!-- FOTO -->
                                    <td class="text-center">

                                        <?php if (!empty($data['foto'])): ?>

                                            <a
                                                href="../<?= htmlspecialchars($data['foto']) ?>"
                                                target="_blank"
                                            >

                                                <img
                                                    src="../<?= htmlspecialchars($data['foto']) ?>"
                                                    alt="Foto kondisi kolam"
                                                    style="width:65px;height:50px;object-fit:cover;border-radius:5px;"
                                                >

                                            </a>

                                        <?php else: ?>

                                            <span class="text-secondary">-</span>

                                        <?php endif; ?>

                                    </td>


                                    <td>
                                        <?= htmlspecialchars($data['nama_petugas'] ?? '-') ?>
                                    </td>


                                    <!-- AKSI -->
                                    <td class="text-center">

                                        <a
                                            href="./?page=edit-kondisi-kolam&id=<?= (int)$data['id_kondisi'] ?>"
                                            class="btn btn-sm btn-primary mb-1"
                                        >

                                            <i class="bi bi-pencil-square"></i>
                                            Edit

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8" class="text-center text-secondary py-4">

                                    Belum ada data kondisi kolam.

                                </td>

                            </tr>

                        <?php endif; ?>


                        <tr id="tidakDitemukan" style="display:none;">

                            <td colspan="8" class="text-center text-secondary py-4">

                                Data kondisi kolam tidak ditemukan.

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
// PENCARIAN KONDISI KOLAM
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const cari = document.getElementById('cariKondisi');

    const baris = document.querySelectorAll('.baris-kondisi');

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
            jumlahTampil === 0 && baris.length > 0 ? '' : 'none';

    });

});

</script>
