
<?php

// =====================================
// AMBIL ID KOLOM
// =====================================

$id = (int) ($_GET['id'] ?? 0);

$kolam = $db->get("kolam", [
    'id_kolam' => $id
]);

if (!$kolam) {
    echo "<script>
        alert('Data kolam tidak ditemukan!');
        window.location.href='./?page=kolam';
    </script>";
    exit;
}


// =====================================
// PROSES UPDATE DATA KOLAM
// =====================================

if (isset($_POST['simpan'])) {

    $namaKolam = trim($_POST['nama_kolam'] ?? '');
    $ukuran = (float) ($_POST['ukuran'] ?? 0);
    $satuan = trim($_POST['satuan_ukuran'] ?? '');
    $status = $_POST['status'] ?? '';

    if (
        $namaKolam === '' ||
        $ukuran <= 0 ||
        !in_array($satuan, ['m²', 'm³'], true) ||
        !in_array($status, ['aktif', 'nonaktif'], true)
    ) {
        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=edit-kolam&id=$id';
        </script>";
        exit;
    }

    // UPDATE DATA KOLAM
    $hasil = $db->save("kolam", [
        'nama_kolam' => $namaKolam,
        'ukuran' => $ukuran,
        'satuan_ukuran' => $satuan,
        'status' => $status
    ], [
        'id_kolam' => $id
    ]);

    if ($hasil) {
        echo "<script>
            alert('Data kolam berhasil diperbarui!');
            window.location.href='./?page=kolam';
        </script>";
    } else {
        echo "<script>
            alert('Data kolam gagal diperbarui!');
            window.location.href='./?page=edit-kolam&id=$id';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Edit Kolam</h3>
            <p class="text-secondary">
                Ubah informasi kolam budidaya ikan.
            </p>
        </div>
    </div>

    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-pencil-square text-primary me-2"></i>
                Form Edit Kolam
            </h3>
        </div>

        <form method="POST" action="./?page=edit-kolam&id=<?= $id ?>">

            <div class="card-body">

                <div class="row">

                    <!-- NAMA KOLAM -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Nama Kolam
                        </label>

                        <input
                            type="text"
                            name="nama_kolam"
                            class="form-control"
                            maxlength="100"
                            value="<?= htmlspecialchars($kolam['nama_kolam'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- UKURAN KOLAM -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Ukuran Kolam
                        </label>

                        <input
                            type="number"
                            name="ukuran"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            value="<?= htmlspecialchars($kolam['ukuran'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- SATUAN UKURAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Satuan Ukuran
                        </label>

                        <select
                            name="satuan_ukuran"
                            class="form-select"
                            required
                        >
                            <option value="m²" <?= ($kolam['satuan_ukuran'] ?? '') === 'm²' ? 'selected' : '' ?>>
                                Meter Persegi (m²)
                            </option>

                            <option value="m³" <?= ($kolam['satuan_ukuran'] ?? '') === 'm³' ? 'selected' : '' ?>>
                                Meter Kubik (m³)
                            </option>
                        </select>
                    </div>

                    <!-- STATUS -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Status Kolam
                        </label>

                        <select
                            name="status"
                            class="form-select"
                            required
                        >
                            <option value="aktif" <?= ($kolam['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>
                                Aktif
                            </option>

                            <option value="nonaktif" <?= ($kolam['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                </div>

            </div>

            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=kolam" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <button type="submit" name="simpan" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>
