
<?php

// =====================================
// PROSES NONAKTIFKAN KOLAM
// =====================================

if (isset($_POST['nonaktifkan'])) {

    $id = (int) ($_POST['id_kolam'] ?? 0);

    if ($id > 0) {

        $hasil = $db->save(
            "kolam",
            ['status' => 'nonaktif'],
            ['id_kolam' => $id]
        );

        if ($hasil) {
            echo "<script>
                alert('Kolam berhasil dinonaktifkan!');
                window.location.href='./?page=kolam';
            </script>";
        } else {
            echo "<script>
                alert('Kolam gagal dinonaktifkan!');
                window.location.href='./?page=kolam';
            </script>";
        }

        exit;
    }
}


// =====================================
// PROSES AKTIFKAN KOLAM
// =====================================

if (isset($_POST['aktifkan'])) {

    $id = (int) ($_POST['id_kolam'] ?? 0);

    if ($id > 0) {

        $hasil = $db->save(
            "kolam",
            ['status' => 'aktif'],
            ['id_kolam' => $id]
        );

        if ($hasil) {
            echo "<script>
                alert('Kolam berhasil diaktifkan kembali!');
                window.location.href='./?page=kolam';
            </script>";
        } else {
            echo "<script>
                alert('Kolam gagal diaktifkan!');
                window.location.href='./?page=kolam';
            </script>";
        }

        exit;
    }
}


// =====================================
// MENGAMBIL DATA KOLAM
// =====================================

$kolam = $db->show("kolam");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// MENGHITUNG RINGKASAN
// =====================================

$totalKolam = count($kolam);
$kolamAktif = 0;
$kolamNonaktif = 0;

foreach ($kolam as $data) {

    if (($data['status'] ?? '') === 'aktif') {
        $kolamAktif++;
    } else {
        $kolamNonaktif++;
    }
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>
            <p class="text-secondary">
                Kelola data kolam untuk kegiatan budidaya ikan.
            </p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-water"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Kolam</span>
                    <span class="info-box-number">
                        <?= number_format($totalKolam) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-check-circle"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Aktif</span>
                    <span class="info-box-number">
                        <?= number_format($kolamAktif) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-12 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-x-circle"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Nonaktif</span>
                    <span class="info-box-number">
                        <?= number_format($kolamNonaktif) ?>
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- TOMBOL TAMBAH -->
    <div class="d-flex justify-content-end mb-3">
        <a href="./?page=tambah-kolam" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Kolam
        </a>
    </div>

    <!-- TABEL KOLAM -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-water me-2 text-primary"></i>
                Daftar Kolam
            </h3>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kolam</th>
                            <th>Ukuran</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalKolam > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($kolam as $data): ?>

                            <?php
                            $statusKolam = $data['status'] ?? 'nonaktif';
                            ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= number_format(
                                        (float) ($data['ukuran'] ?? 0),
                                        2,
                                        ',',
                                        '.'
                                    ) ?>
                                    <?= htmlspecialchars($data['satuan_ukuran'] ?? '') ?>
                                </td>

                                <!-- STATUS -->
                                <td>

                                    <?php if ($statusKolam === 'aktif'): ?>

                                        <span class="badge text-bg-success">
                                            <i class="bi bi-check-circle me-1"></i>
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="badge text-bg-danger">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- AKSI -->
                                <td class="text-center">

                                    <a
                                        href="./?page=edit-kolam&id=<?= (int) $data['id_kolam'] ?>"
                                        class="btn btn-sm btn-primary mb-1"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                        Edit
                                    </a>

                                    <?php if ($statusKolam === 'aktif'): ?>

                                        <form
                                            action="./?page=kolam"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menonaktifkan kolam ini?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id_kolam"
                                                value="<?= (int) $data['id_kolam'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="nonaktifkan"
                                                class="btn btn-sm btn-danger mb-1"
                                            >
                                                <i class="bi bi-ban"></i>
                                                Nonaktifkan
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <form
                                            action="./?page=kolam"
                                            method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin mengaktifkan kembali kolam ini?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id_kolam"
                                                value="<?= (int) $data['id_kolam'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="aktifkan"
                                                class="btn btn-sm btn-success mb-1"
                                            >
                                                <i class="bi bi-check-circle"></i>
                                                Aktifkan
                                            </button>

                                        </form>

                                    <?php endif; ?>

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

</div>
