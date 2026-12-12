<?php
// PROSES HAPUS JENIS IKAN

if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id_jenis'];

    if ($id > 0) {

        $hasil = $db->del(
            "jenis_ikan",
            ['id_jenis' => $id]
        );

        if ($hasil) {
            echo "<script>
                alert('Jenis ikan berhasil dihapus!');
                window.location.href='./?page=jenis-ikan';
            </script>";
        } else {
            echo "<script>
                alert('Jenis ikan gagal dihapus!');
                window.location.href='./?page=jenis-ikan';
            </script>";
        }

        exit;
    }
}


// MENGAMBIL DATA JENIS IKAN


$jenisIkan = $db->show("jenis_ikan");

if (!is_array($jenisIkan)) {
    $jenisIkan = [];
}

$totalJenisIkan = count($jenisIkan);

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>
            <p class="text-secondary">
                Kelola informasi jenis ikan yang dibudidayakan.
            </p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="fa-solid fa-fish"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Jenis Ikan</span>
                    <span class="info-box-number">
                        <?= number_format($totalJenisIkan) ?>
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- TOMBOL TAMBAH -->
    <div class="d-flex justify-content-end mb-3">
        <a href="./?page=tambah-jenis-ikan" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Jenis Ikan
        </a>
    </div>

    <!-- TABEL JENIS IKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="fa-solid fa-fish me-2 text-primary"></i>
                Daftar Jenis Ikan
            </h3>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Ikan</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalJenisIkan > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($jenisIkan as $data): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($data['nama_ikan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['deskripsi'] ?? '-') ?>
                                </td>

                                <!-- AKSI -->
                                <td class="text-center">

                                    <!-- EDIT -->
                                    <a
                                        href="./?page=edit-jenis-ikan&id=<?= (int)$data['id_jenis'] ?>"
                                        class="btn btn-sm btn-primary mb-1"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                        Edit
                                    </a>

                                    <!-- HAPUS -->
                                    <form
                                        action="./?page=jenis-ikan"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus jenis ikan ini?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_jenis"
                                            value="<?= (int)$data['id_jenis'] ?>"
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
                            <td colspan="4" class="text-center text-secondary py-4">
                                Belum ada data jenis ikan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>
