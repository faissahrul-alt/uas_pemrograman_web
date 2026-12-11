
<?php

// =====================================
// AMBIL ID DAN DATA PEMBERIAN
// =====================================

$idEdit = (int) ($_GET['id'] ?? 0);

$dataEdit = $db->get("pemberian_pakan", [
    'id_pemberian' => $idEdit
]);

if (!$dataEdit) {
    echo "<script>
        alert('Data pemberian pakan tidak ditemukan!');
        window.location.href='./?page=pemberian-pakan';
    </script>";
    exit;
}


// =====================================
// AMBIL DATA KOLOM DAN PAKAN
// =====================================

$idKolamEdit = (int) $dataEdit['id_kolam'];

$kolam = $db->sql("
    SELECT id_kolam, nama_kolam
    FROM kolam
    WHERE status = 'aktif'
    OR id_kolam = $idKolamEdit
    ORDER BY nama_kolam ASC
");

$pakan = $db->show("pakan");

if (!is_array($kolam)) {
    $kolam = [];
}

if (!is_array($pakan)) {
    $pakan = [];
}


// =====================================
// PROSES UPDATE PEMBERIAN PAKAN
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int) ($_POST['id_kolam'] ?? 0);
    $idPakan = (int) ($_POST['id_pakan'] ?? 0);
    $tanggal = trim($_POST['tanggal_pemberian'] ?? '');
    $jumlahBaru = (float) ($_POST['jumlah_pakan'] ?? 0);

    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (
        $idKolam <= 0 ||
        $idPakan <= 0 ||
        $jumlahBaru <= 0 ||
        !$tanggalValid ||
        $tanggalValid->format('Y-m-d') !== $tanggal
    ) {
        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=edit-pemberian-pakan&id=$idEdit';
        </script>";
        exit;
    }

    // Cek kolam
    $dataKolam = $db->get("kolam", [
        'id_kolam' => $idKolam
    ]);

    if (
        !$dataKolam ||
        (
            $dataKolam['status'] !== 'aktif' &&
            $idKolam !== (int) $dataEdit['id_kolam']
        )
    ) {
        echo "<script>
            alert('Kolam tidak tersedia atau sudah nonaktif!');
            window.location.href='./?page=edit-pemberian-pakan&id=$idEdit';
        </script>";
        exit;
    }

    // Cek pakan baru
    $pakanBaru = $db->get("pakan", [
        'id_pakan' => $idPakan
    ]);

    if (!$pakanBaru) {
        echo "<script>
            alert('Data pakan tidak ditemukan!');
            window.location.href='./?page=edit-pemberian-pakan&id=$idEdit';
        </script>";
        exit;
    }

    // Ambil data lama
    $idPakanLama = (int) $dataEdit['id_pakan'];
    $jumlahLama = (float) $dataEdit['jumlah_pakan'];

    $pakanLama = $db->get("pakan", [
        'id_pakan' => $idPakanLama
    ]);

    if (!$pakanLama) {
        echo "<script>
            alert('Data pakan sebelumnya tidak ditemukan!');
            window.location.href='./?page=pemberian-pakan';
        </script>";
        exit;
    }

    // Hitung stok tersedia setelah stok lama dikembalikan
    $stokTersedia = (float) $pakanBaru['stok'];

    if ($idPakanLama === $idPakan) {
        $stokTersedia += $jumlahLama;
    }

    if ($stokTersedia < $jumlahBaru) {
        echo "<script>
            alert('Stok pakan tidak mencukupi!');
            window.location.href='./?page=edit-pemberian-pakan&id=$idEdit';
        </script>";
        exit;
    }

    try {

        $db->beginTransaction();

        // =====================================
        // JIKA PAKAN YANG DIPILIH SAMA
        // =====================================

        if ($idPakanLama === $idPakan) {

            $stokAkhir = (float) $pakanBaru['stok']
                + $jumlahLama
                - $jumlahBaru;

            if (abs($stokAkhir - (float) $pakanBaru['stok']) > 0.00001) {

                $hasilStok = $db->save("pakan", [
                    'stok' => $stokAkhir
                ], [
                    'id_pakan' => $idPakan
                ]);

                if (!$hasilStok) {
                    throw new Exception("Gagal memperbarui stok pakan.");
                }
            }

        } else {

            // =====================================
            // JIKA PAKAN DIGANTI
            // =====================================

            // Kembalikan stok pakan lama
            $stokLamaAkhir = (float) $pakanLama['stok'] + $jumlahLama;

            $hasilStokLama = $db->save("pakan", [
                'stok' => $stokLamaAkhir
            ], [
                'id_pakan' => $idPakanLama
            ]);

            if (!$hasilStokLama) {
                throw new Exception("Gagal mengembalikan stok pakan lama.");
            }

            // Kurangi stok pakan baru
            $stokBaruAkhir = (float) $pakanBaru['stok'] - $jumlahBaru;

            $hasilStokBaru = $db->save("pakan", [
                'stok' => $stokBaruAkhir
            ], [
                'id_pakan' => $idPakan
            ]);

            if (!$hasilStokBaru) {
                throw new Exception("Gagal mengurangi stok pakan baru.");
            }
        }


        // =====================================
        // UPDATE DATA PEMBERIAN PAKAN
        // =====================================

        $hasilUpdate = $db->save("pemberian_pakan", [
            'id_kolam' => $idKolam,
            'id_pakan' => $idPakan,
            'tanggal_pemberian' => $tanggal,
            'jumlah_pakan' => $jumlahBaru
        ], [
            'id_pemberian' => $idEdit
        ]);

        if (!$hasilUpdate) {
            throw new Exception("Gagal memperbarui data pemberian pakan.");
        }

        $db->commit();

        echo "<script>
            alert('Data pemberian pakan berhasil diperbarui!');
            window.location.href='./?page=pemberian-pakan';
        </script>";

    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert('Data pemberian pakan gagal diperbarui!');
            window.location.href='./?page=edit-pemberian-pakan&id=$idEdit';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-md-12">
            <h3 class="fw-bold mb-1">Edit Pemberian Pakan</h3>
            <p class="text-secondary mb-0">
                Perbarui catatan pemberian pakan kolam budidaya ikan.
            </p>
        </div>
    </div>


    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-pencil-square text-warning me-2"></i>
                Form Edit Pemberian Pakan
            </h3>
        </div>

        <form method="POST">

            <div class="card-body">

                <div class="row">

                    <!-- KOLOM -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Pilih Kolam
                        </label>

                        <select name="id_kolam" class="form-select" required>
                            <option value="">-- Pilih Kolam --</option>

                            <?php foreach ($kolam as $k): ?>
                                <option
                                    value="<?= $k['id_kolam'] ?>"
                                    <?= (int) $dataEdit['id_kolam'] === (int) $k['id_kolam'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($k['nama_kolam']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>


                    <!-- PAKAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Pilih Pakan
                        </label>

                        <select name="id_pakan" class="form-select" required>
                            <option value="">-- Pilih Pakan --</option>

                            <?php foreach ($pakan as $p): ?>
                                <option
                                    value="<?= $p['id_pakan'] ?>"
                                    <?= (int) $dataEdit['id_pakan'] === (int) $p['id_pakan'] ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($p['nama_pakan']) ?>
                                    (Stok:
                                    <?= number_format((float) $p['stok'], 2, ',', '.') ?>
                                    <?= htmlspecialchars($p['satuan']) ?>)
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>


                    <!-- TANGGAL -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Tanggal Pemberian
                        </label>

                        <input
                            type="date"
                            name="tanggal_pemberian"
                            class="form-control"
                            value="<?= htmlspecialchars($dataEdit['tanggal_pemberian']) ?>"
                            required
                        >
                    </div>


                    <!-- JUMLAH -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Jumlah Pakan
                        </label>

                        <input
                            type="number"
                            name="jumlah_pakan"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            value="<?= htmlspecialchars($dataEdit['jumlah_pakan']) ?>"
                            required
                        >
                    </div>

                </div>

            </div>


            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=pemberian-pakan" class="btn btn-secondary">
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
