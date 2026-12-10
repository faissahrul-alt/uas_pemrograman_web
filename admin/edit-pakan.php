
<?php

// =====================================
// AMBIL ID PAKAN
// =====================================

$id = (int) ($_GET['id'] ?? 0);

$pakan = $db->get("pakan", [
    'id_pakan' => $id
]);

if (!$pakan) {
    echo "<script>
        alert('Data pakan tidak ditemukan!');
        window.location.href='./?page=pakan';
    </script>";
    exit;
}


// =====================================
// PROSES UPDATE DATA PAKAN
// =====================================

if (isset($_POST['simpan'])) {

    $namaPakan = trim($_POST['nama_pakan'] ?? '');
    $jenisPakan = trim($_POST['jenis_pakan'] ?? '');
    $stok = (float) ($_POST['stok'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (
        $namaPakan === '' ||
        $jenisPakan === '' ||
        $stok < 0 ||
        !in_array($satuan, ['kg', 'gram', 'sak', 'liter'], true)
    ) {
        echo "<script>
            alert('Data pakan tidak valid! Periksa kembali isian Anda.');
            window.location.href='./?page=edit-pakan&id=$id';
        </script>";
        exit;
    }

    // UPDATE DATA PAKAN
    $hasil = $db->save("pakan", [
        'nama_pakan' => $namaPakan,
        'jenis_pakan' => $jenisPakan,
        'stok' => $stok,
        'satuan' => $satuan,
        'keterangan' => $keterangan
    ], [
        'id_pakan' => $id
    ]);

    if ($hasil) {
        echo "<script>
            alert('Data pakan berhasil diperbarui!');
            window.location.href='./?page=pakan';
        </script>";
    } else {
        echo "<script>
            alert('Data pakan gagal diperbarui!');
            window.location.href='./?page=edit-pakan&id=$id';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Edit Pakan</h3>
            <p class="text-secondary">
                Ubah informasi pakan ikan.
            </p>
        </div>
    </div>

    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-pencil-square text-primary me-2"></i>
                Form Edit Pakan
            </h3>
        </div>

        <form method="POST" action="./?page=edit-pakan&id=<?= $id ?>">

            <div class="card-body">

                <div class="row">

                    <!-- NAMA PAKAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Nama Pakan
                        </label>

                        <input
                            type="text"
                            name="nama_pakan"
                            class="form-control"
                            maxlength="100"
                            value="<?= htmlspecialchars($pakan['nama_pakan'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- JENIS PAKAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Jenis Pakan
                        </label>

                        <input
                            type="text"
                            name="jenis_pakan"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($pakan['jenis_pakan'] ?? '') ?>"
                            required
                        >
                    </div>

                    <!-- STOK -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Stok Pakan
                        </label>

                        <input
                            type="number"
                            name="stok"
                            class="form-control"
                            min="0"
                            step="0.01"
                            value="<?= htmlspecialchars($pakan['stok'] ?? '0') ?>"
                            required
                        >
                    </div>

                    <!-- SATUAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Satuan
                        </label>

                        <select
                            name="satuan"
                            class="form-select"
                            required
                        >
                            <option value="kg" <?= ($pakan['satuan'] ?? '') === 'kg' ? 'selected' : '' ?>>
                                Kilogram (kg)
                            </option>

                            <option value="gram" <?= ($pakan['satuan'] ?? '') === 'gram' ? 'selected' : '' ?>>
                                Gram
                            </option>

                            <option value="sak" <?= ($pakan['satuan'] ?? '') === 'sak' ? 'selected' : '' ?>>
                                Sak
                            </option>

                            <option value="liter" <?= ($pakan['satuan'] ?? '') === 'liter' ? 'selected' : '' ?>>
                                Liter
                            </option>
                        </select>
                    </div>

                    <!-- KETERANGAN -->
                    <div class="col-12 mb-3">
                        <label class="form-label fw-semibold">
                            Keterangan
                        </label>

                        <textarea
                            name="keterangan"
                            class="form-control"
                            rows="3"
                        ><?= htmlspecialchars($pakan['keterangan'] ?? '') ?></textarea>
                    </div>

                </div>

            </div>

            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=pakan" class="btn btn-secondary">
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
