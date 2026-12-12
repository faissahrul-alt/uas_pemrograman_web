
<?php

// =====================================
// PROSES MENGUBAH STATUS PETUGAS
// =====================================

if (isset($_POST['ubah_status'])) {

    $id = (int)($_POST['id_user'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($id > 0 && in_array($status, ['aktif', 'nonaktif'])) {

        $db->save(
            "users",
            ['status' => $status],
            [
                'id_user' => $id,
                'role' => 'petugas'
            ]
        );

        echo "<script>
            window.location.href='./?page=petugas';
        </script>";
        exit;
    }
}


// =====================================
// MENGAMBIL DATA PETUGAS
// =====================================

$dataPetugas = $db->sql("
    SELECT
        id_user,
        name,
        username,
        status
    FROM users
    WHERE role = 'petugas'
    ORDER BY id_user DESC
");


// =====================================
// MENGHITUNG TOTAL PETUGAS
// =====================================

$totalPetugas = count($dataPetugas);

$totalAktif = 0;
$totalNonaktif = 0;

foreach ($dataPetugas as $petugas) {

    if ($petugas['status'] == 'aktif') {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
}

?>

<div class="container-fluid">

    <!-- JUDUL HALAMAN -->
    <div class="mb-3">
        <h3 class="fw-bold mb-1">Data Petugas</h3>
        <p class="text-secondary mb-0">
            Kelola data akun petugas sistem SIBDI.
        </p>
    </div>


    <!-- INFO BOX -->
    <div class="row">

        <div class="col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-people"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Petugas</span>
                    <span class="info-box-number">
                        <?= number_format($totalPetugas) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-person-check"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Petugas Aktif</span>
                    <span class="info-box-number">
                        <?= number_format($totalAktif) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-secondary">
                    <i class="bi bi-person-x"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Petugas Nonaktif</span>
                    <span class="info-box-number">
                        <?= number_format($totalNonaktif) ?>
                    </span>
                </div>
            </div>
        </div>

    </div>


    <!-- TOMBOL TAMBAH -->
    <div class="d-flex justify-content-end mb-3">

        <a href="./?page=tambah-petugas" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Petugas
        </a>

    </div>


    <!-- TABEL DATA PETUGAS -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">
                Daftar Petugas
            </h5>
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th width="60">No</th>
                            <th>Nama Petugas</th>
                            <th>Username</th>
                            <th>Password</th>
                            <th width="110">Status</th>
                            <th width="250" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($dataPetugas)): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($dataPetugas as $petugas): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($petugas['name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($petugas['username']) ?>
                                    </td>

                                    <td>
                                        <span class="text-secondary">
                                            ••••••••
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($petugas['status'] == 'aktif'): ?>

                                            <span class="badge bg-success">
                                                Aktif
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Nonaktif
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td class="text-center text-nowrap">

                                        <form method="POST" class="d-inline">

                                            <input type="hidden"
                                                   name="id_user"
                                                   value="<?= $petugas['id_user'] ?>">

                                            <input type="hidden"
                                                   name="status"
                                                   value="<?= $petugas['status'] == 'aktif' ? 'nonaktif' : 'aktif' ?>">

                                            <button type="submit"
                                                    name="ubah_status"
                                                    class="btn btn-sm <?= $petugas['status'] == 'aktif' ? 'btn-secondary' : 'btn-success' ?>"
                                                    onclick="return confirm('Yakin ingin mengubah status petugas ini?')">

                                                <?php if ($petugas['status'] == 'aktif'): ?>

                                                    <i class="bi bi-person-x"></i>
                                                    Nonaktifkan

                                                <?php else: ?>

                                                    <i class="bi bi-person-check"></i>
                                                    Aktifkan

                                                <?php endif; ?>

                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center py-4 text-secondary">
                                    Belum ada data petugas.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>
