
<?php

// =====================================
// MENGECEK DATA YANG AKAN DIEDIT
// =====================================

$idEdit = (int)($_GET['edit'] ?? 0);
$dataEdit = null;

if ($idEdit > 0) {

    $dataEdit = $db->get("penebaran", [
        'id_penebaran' => $idEdit
    ]);

    if (!$dataEdit) {
        echo "<script>
            alert('Data penebaran tidak ditemukan!');
            window.location.href = './?page=penebaran';
        </script>";
        exit;
    }
}


// =====================================
// MENGAMBIL DATA KOLAM DAN JENIS IKAN
// =====================================

if ($dataEdit) {

    // Kolam aktif dan kolam yang sedang digunakan data lama
    $idKolamLama = (int)$dataEdit['id_kolam'];

    $kolam = $db->sql("
        SELECT id_kolam, nama_kolam
        FROM kolam
        WHERE status = 'aktif'
        OR id_kolam = $idKolamLama
        ORDER BY nama_kolam ASC
    ");

} else {

    $kolam = $db->sql("
        SELECT id_kolam, nama_kolam
        FROM kolam
        WHERE status = 'aktif'
        ORDER BY nama_kolam ASC
    ");

}

$jenisIkan = $db->show("jenis_ikan");


// =====================================
// PROSES TAMBAH PENEBARAN
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idJenis = (int)($_POST['id_jenis'] ?? 0);
    $tanggalTebar = $_POST['tanggal_tebar'] ?? '';
    $jumlahBibit = (int)($_POST['jumlah_bibit'] ?? 0);
    $umurBibit = trim($_POST['umur_bibit'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $idUser = (int)($_SESSION['id_user'] ?? 0);

    if (
        $idKolam <= 0 ||
        $idJenis <= 0 ||
        empty($tanggalTebar) ||
        $jumlahBibit <= 0 ||
        $idUser <= 0
    ) {
        echo "<script>
            alert('Data penebaran belum lengkap atau tidak valid!');
            window.location.href = './?page=penebaran';
        </script>";
        exit;
    }

    $cekKolam = $db->get("kolam", [
        'id_kolam' => $idKolam,
        'status' => 'aktif'
    ]);

    $cekJenis = $db->get("jenis_ikan", [
        'id_jenis' => $idJenis
    ]);

    if (!$cekKolam || !$cekJenis) {

        echo "<script>
            alert('Kolam atau jenis ikan tidak ditemukan!');
            window.location.href = './?page=penebaran';
        </script>";
        exit;
    }

    $hasil = $db->insert("penebaran", [
        'id_kolam' => $idKolam,
        'id_jenis' => $idJenis,
        'id_user' => $idUser,
        'tanggal_tebar' => $tanggalTebar,
        'jumlah_bibit' => $jumlahBibit,
        'umur_bibit' => $umurBibit,
        'keterangan' => $keterangan
    ]);

    if ($hasil) {

        echo "<script>
            alert('Data penebaran berhasil ditambahkan!');
            window.location.href = './?page=penebaran';
        </script>";

    } else {

        echo "<script>
            alert('Gagal menambahkan data penebaran!');
            window.location.href = './?page=penebaran';
        </script>";

    }

    exit;
}


// =====================================
// PROSES UPDATE PENEBARAN
// =====================================

if (isset($_POST['update'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idJenis = (int)($_POST['id_jenis'] ?? 0);
    $tanggalTebar = $_POST['tanggal_tebar'] ?? '';
    $jumlahBibit = (int)($_POST['jumlah_bibit'] ?? 0);
    $umurBibit = trim($_POST['umur_bibit'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $cekData = $db->get("penebaran", [
        'id_penebaran' => $idPenebaran
    ]);

    $cekKolam = $db->get("kolam", [
        'id_kolam' => $idKolam
    ]);

    $cekJenis = $db->get("jenis_ikan", [
        'id_jenis' => $idJenis
    ]);

    if (
        !$cekData ||
        !$cekKolam ||
        !$cekJenis ||
        $idKolam <= 0 ||
        $idJenis <= 0 ||
        empty($tanggalTebar) ||
        $jumlahBibit <= 0
    ) {

        echo "<script>
            alert('Data edit tidak valid!');
            window.location.href = './?page=penebaran&edit=$idPenebaran';
        </script>";
        exit;
    }

    $hasil = $db->save("penebaran", [

        'id_kolam' => $idKolam,
        'id_jenis' => $idJenis,
        'tanggal_tebar' => $tanggalTebar,
        'jumlah_bibit' => $jumlahBibit,
        'umur_bibit' => $umurBibit,
        'keterangan' => $keterangan

    ], [
        'id_penebaran' => $idPenebaran
    ]);

    if ($hasil) {

        echo "<script>
            alert('Data penebaran berhasil diperbarui!');
            window.location.href = './?page=penebaran';
        </script>";

    } else {

        echo "<script>
            alert('Gagal memperbarui data penebaran!');
            window.location.href = './?page=penebaran&edit=$idPenebaran';
        </script>";

    }

    exit;
}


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
    LEFT JOIN kolam k
        ON p.id_kolam = k.id_kolam
    LEFT JOIN jenis_ikan j
        ON p.id_jenis = j.id_jenis
    LEFT JOIN users u
        ON p.id_user = u.id_user
    ORDER BY p.tanggal_tebar DESC, p.id_penebaran DESC
");

if (!is_array($penebaran)) {
    $penebaran = [];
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

            <h4 class="mb-1">Penebaran Bibit</h4>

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
                    <i class="bi bi-fish"></i>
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


    <!-- FORM PENEBARAN BIBIT -->
    <div class="card">

        <div class="card-header">

            <h3 class="card-title">

                <?php if ($dataEdit): ?>

                    <i class="bi bi-pencil-square me-1"></i>
                    Edit Penebaran Bibit

                <?php else: ?>

                    <i class="bi bi-plus-circle me-1"></i>
                    Form Penebaran Bibit

                <?php endif; ?>

            </h3>

        </div>


        <div class="card-body">

            <?php if (empty($kolam) || empty($jenisIkan)): ?>

                <div class="alert alert-warning">

                    <i class="bi bi-exclamation-triangle me-1"></i>

                    <?php if (empty($kolam)): ?>
                        Belum ada kolam aktif. Tambahkan atau aktifkan kolam terlebih dahulu.
                    <?php endif; ?>

                    <?php if (empty($jenisIkan)): ?>
                        Belum ada jenis ikan. Tambahkan jenis ikan terlebih dahulu.
                    <?php endif; ?>

                </div>

            <?php else: ?>

                <form method="POST">

                    <?php if ($dataEdit): ?>

                        <input
                            type="hidden"
                            name="id_penebaran"
                            value="<?= (int)$dataEdit['id_penebaran'] ?>"
                        >

                    <?php endif; ?>


                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Kolam</label>

                            <select name="id_kolam" class="form-select" required>

                                <option value="">-- Pilih Kolam --</option>

                                <?php foreach ($kolam as $k): ?>

                                    <option
                                        value="<?= (int)$k['id_kolam'] ?>"
                                        <?= $dataEdit && $dataEdit['id_kolam'] == $k['id_kolam'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($k['nama_kolam']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">Jenis Ikan</label>

                            <select name="id_jenis" class="form-select" required>

                                <option value="">-- Pilih Jenis Ikan --</option>

                                <?php foreach ($jenisIkan as $j): ?>

                                    <option
                                        value="<?= (int)$j['id_jenis'] ?>"
                                        <?= $dataEdit && $dataEdit['id_jenis'] == $j['id_jenis'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($j['nama_ikan']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">Tanggal Tebar</label>

                            <input
                                type="date"
                                name="tanggal_tebar"
                                class="form-control"
                                value="<?= htmlspecialchars($dataEdit['tanggal_tebar'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">Jumlah Bibit</label>

                            <input
                                type="number"
                                name="jumlah_bibit"
                                class="form-control"
                                min="1"
                                placeholder="Masukkan jumlah bibit"
                                value="<?= htmlspecialchars($dataEdit['jumlah_bibit'] ?? '') ?>"
                                required
                            >

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">Umur Bibit</label>

                            <input
                                type="text"
                                name="umur_bibit"
                                class="form-control"
                                placeholder="Contoh: 2 minggu"
                                value="<?= htmlspecialchars($dataEdit['umur_bibit'] ?? '') ?>"
                            >

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">Keterangan</label>

                            <textarea
                                name="keterangan"
                                class="form-control"
                                rows="1"
                                placeholder="Keterangan tambahan (opsional)"
                            ><?= htmlspecialchars($dataEdit['keterangan'] ?? '') ?></textarea>

                        </div>

                    </div>


                    <div class="d-flex justify-content-end gap-2">

                        <?php if ($dataEdit): ?>

                            <a
                                href="./?page=penebaran"
                                class="btn btn-secondary"
                            >
                                <i class="bi bi-x-circle me-1"></i>
                                Batal
                            </a>

                            <button
                                type="submit"
                                name="update"
                                class="btn btn-primary"
                            >
                                <i class="bi bi-save me-1"></i>
                                Update Penebaran
                            </button>

                        <?php else: ?>

                            <button
                                type="submit"
                                name="simpan"
                                class="btn btn-primary"
                            >
                                <i class="bi bi-save me-1"></i>
                                Simpan Penebaran
                            </button>

                        <?php endif; ?>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>


    <!-- TABEL RIWAYAT PENEBARAN -->
    <div class="card">

        <div class="card-header">

            <h3 class="card-title">
                <i class="bi bi-table me-1"></i>
                Riwayat Penebaran Bibit
            </h3>

        </div>


        <div class="card-body">

            <!-- PENCARIAN DAN FILTER -->
            <div class="row mb-3">

                <div class="col-md-6 mb-2">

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

            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead class="table-light">

                        <tr>
                            <th width="5%">No</th>
                            <th>Kolam</th>
                            <th>Jenis Ikan</th>
                            <th>Tanggal Tebar</th>
                            <th>Jumlah Bibit</th>
                            <th>Umur Bibit</th>
                            <th>Petugas</th>
                            <th>Keterangan</th>
                            <th width="9%">Aksi</th>
                        </tr>

                    </thead>


                    <tbody id="tabelPenebaran">

                        <?php
                        $no = 1;
                        $adaData = false;

                        foreach ($penebaran as $p):

                            $adaData = true;
                        ?>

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
                                        href="./?page=penebaran&edit=<?= (int)$p['id_penebaran'] ?>"
                                        class="btn btn-warning btn-sm"
                                        title="Edit Penebaran"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$adaData): ?>

                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Belum ada data penebaran bibit.
                                </td>
                            </tr>

                        <?php endif; ?>


                        <tr id="tidakDitemukan" style="display:none;">

                            <td colspan="9" class="text-center text-muted">
                                Data penebaran tidak ditemukan.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>


            <div class="mt-2 text-muted">

                <small>
                    Data ini menampilkan seluruh riwayat penebaran bibit
                    berdasarkan kolam dan jenis ikan yang dipilih.
                </small>

            </div>

        </div>

    </div>

</div>


<script>

// =====================================
// PENCARIAN DAN FILTER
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
