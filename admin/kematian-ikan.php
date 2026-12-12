
<?php

// =====================================
// PROSES HAPUS DATA KEMATIAN IKAN
// =====================================

if (isset($_POST['hapus'])) {

    $id = (int)($_POST['id_kematian'] ?? 0);

    if ($id > 0) {

        $hasil = $db->del(
            "kematian_kolam",
            ['id_kematian' => $id]
        );

        if ($hasil) {

            echo "<script>
                alert('Data kematian ikan berhasil dihapus!');
                window.location.href='./?page=kematian-ikan';
            </script>";

        } else {

            echo "<script>
                alert('Data kematian ikan gagal dihapus!');
                window.location.href='./?page=kematian-ikan';
            </script>";

        }

        exit;
    }
}


// =====================================
// MENGAMBIL DATA KEMATIAN IKAN
// =====================================

$kematian = $db->sql("
    SELECT
        m.*,
        k.nama_kolam,
        u.name AS nama_petugas
    FROM kematian_kolam m
    LEFT JOIN kolam k
        ON m.id_kolam = k.id_kolam
    LEFT JOIN users u
        ON m.id_user = u.id_user
    ORDER BY m.tanggal DESC, m.id_kematian DESC
");

if (!is_array($kematian)) {
    $kematian = [];
}


// =====================================
// MENGHITUNG TOTAL KEMATIAN
// =====================================

$totalData = count($kematian);
$totalMati = 0;
$totalKolam = [];

foreach ($kematian as $data) {

    $totalMati += (int)($data['jumlah_mati'] ?? 0);

    if (!empty($data['id_kolam'])) {
        $totalKolam[$data['id_kolam']] = true;
    }
}

$totalKolamTerdampak = count($totalKolam);


// =====================================
// MONITORING JUMLAH IKAN TERSISA
// =====================================

$monitoringIkan = $db->sql("
    SELECT
        k.id_kolam,
        k.nama_kolam,

        COALESCE(p.total_awal, 0) AS total_awal,
        COALESCE(m.total_mati, 0) AS total_mati,

        GREATEST(
            COALESCE(p.total_awal, 0) - COALESCE(m.total_mati, 0),
            0
        ) AS jumlah_tersisa

    FROM kolam k

    LEFT JOIN (
        SELECT
            id_kolam,
            SUM(jumlah_bibit) AS total_awal
        FROM penebaran
        GROUP BY id_kolam
    ) p ON k.id_kolam = p.id_kolam

    LEFT JOIN (
        SELECT
            id_kolam,
            SUM(jumlah_mati) AS total_mati
        FROM kematian_kolam
        GROUP BY id_kolam
    ) m ON k.id_kolam = m.id_kolam

    ORDER BY k.nama_kolam ASC
");

if (!is_array($monitoringIkan)) {
    $monitoringIkan = [];
}


// =====================================
// TOTAL IKAN TERSISA SELURUH KOLAM
// =====================================

$totalIkanTersisa = 0;

foreach ($monitoringIkan as $ikan) {
    $totalIkanTersisa += (int)$ikan['jumlah_tersisa'];
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">

            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>

            <p class="text-secondary">
                Kelola informasi dan riwayat kematian ikan pada setiap kolam.
            </p>

        </div>
    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-clipboard-data"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Data Kematian
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalData) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-graph-down-arrow"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Ikan Mati
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalMati) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-water"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Kolam Terdampak
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalKolamTerdampak) ?>
                    </span>

                </div>

            </div>

        </div>


        <div class="col-lg-3 col-md-6 col-12">

            <div class="info-box shadow-sm">

                <span class="info-box-icon text-bg-info">
                    <i class="bi bi-fish"></i>
                </span>

                <div class="info-box-content">

                    <span class="info-box-text">
                        Total Ikan Tersisa
                    </span>

                    <span class="info-box-number">
                        <?= number_format($totalIkanTersisa) ?>
                    </span>

                </div>

            </div>

        </div>

    </div>


    <!-- MONITORING POPULASI IKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h3 class="card-title fw-bold">
                <i class="bi bi-water me-2 text-success"></i>
                Monitoring Jumlah Ikan
            </h3>

        </div>


        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th width="60">No</th>
                            <th>Nama Kolam</th>
                            <th>Jumlah Awal</th>
                            <th>Total Kematian</th>
                            <th>Jumlah Tersisa</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!empty($monitoringIkan)): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($monitoringIkan as $ikan): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($ikan['nama_kolam']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((int)$ikan['total_awal']) ?> ekor
                                    </td>

                                    <td>
                                        <span class="badge text-bg-danger">
                                            <?= number_format((int)$ikan['total_mati']) ?> ekor
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-success">
                                            <?= number_format((int)$ikan['jumlah_tersisa']) ?> ekor
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">
                                    Belum ada data kolam.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- PENCARIAN DAN TOMBOL TAMBAH -->
    <div class="row mb-3">

        <div class="col-md-5 mb-2">

            <input
                type="text"
                id="cariKematian"
                class="form-control"
                placeholder="Cari nama kolam atau petugas..."
            >

        </div>


        <div class="col-md-7 mb-2 text-md-end">

            <a href="./?page=tambah-kematian-ikan" class="btn btn-success">

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Kematian Ikan

            </a>

        </div>

    </div>


    <!-- TABEL DATA KEMATIAN IKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-clipboard-data me-2 text-primary"></i>
                Daftar Kematian Ikan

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
                            <th>Jumlah Mati</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                            <th class="text-center">Aksi</th>

                        </tr>

                    </thead>


                    <tbody id="tabelKematian">

                        <?php if ($totalData > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($kematian as $data): ?>

                                <tr class="baris-kematian">

                                    <td><?= $no++ ?></td>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['tanggal'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <span class="badge text-bg-danger">
                                            <?= number_format((int)$data['jumlah_mati']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['keterangan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($data['nama_petugas'] ?? '-') ?>
                                    </td>


                                    <td class="text-center">

                                        <!-- EDIT -->
                                        <a
                                            href="./?page=edit-kematian-ikan&id=<?= (int)$data['id_kematian'] ?>"
                                            class="btn btn-sm btn-primary mb-1"
                                        >

                                            <i class="bi bi-pencil-square"></i>
                                            Edit

                                        </a>


                                        <!-- HAPUS -->
                                        <form
                                            action="./?page=kematian-ikan"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus data kematian ikan ini?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id_kematian"
                                                value="<?= (int)$data['id_kematian'] ?>"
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

                                <td colspan="7" class="text-center text-secondary py-4">
                                    Belum ada data kematian ikan.
                                </td>

                            </tr>

                        <?php endif; ?>


                        <tr id="tidakDitemukan" style="display:none;">

                            <td colspan="7" class="text-center text-secondary py-4">
                                Data kematian ikan tidak ditemukan.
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
// PENCARIAN DATA KEMATIAN IKAN
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const cari = document.getElementById('cariKematian');

    const baris = document.querySelectorAll('.baris-kematian');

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
