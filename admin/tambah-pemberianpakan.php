
<?php

// =====================================
// AMBIL DATA KOLOM DAN PAKAN
// =====================================

$kolam = $db->sql("
    SELECT id_kolam, nama_kolam
    FROM kolam
    WHERE status = 'aktif'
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
// PROSES TAMBAH PEMBERIAN PAKAN
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int) ($_POST['id_kolam'] ?? 0);
    $idPakan = (int) ($_POST['id_pakan'] ?? 0);
    $tanggal = trim($_POST['tanggal_pemberian'] ?? '');
    $jumlah = (float) ($_POST['jumlah_pakan'] ?? 0);
    $idUser = (int) ($_SESSION['id_user'] ?? 0);

    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (
        $idKolam <= 0 ||
        $idPakan <= 0 ||
        $jumlah <= 0 ||
        $idUser <= 0 ||
        !$tanggalValid ||
        $tanggalValid->format('Y-m-d') !== $tanggal
    ) {
        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";
        exit;
    }

    // Cek kolam
    $dataKolam = $db->get("kolam", [
        'id_kolam' => $idKolam
    ]);

    if (!$dataKolam || $dataKolam['status'] !== 'aktif') {
        echo "<script>
            alert('Kolam tidak tersedia atau sudah nonaktif!');
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";
        exit;
    }

    // Cek pakan
    $dataPakan = $db->get("pakan", [
        'id_pakan' => $idPakan
    ]);

    if (!$dataPakan) {
        echo "<script>
            alert('Data pakan tidak ditemukan!');
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";
        exit;
    }

    if ((float) $dataPakan['stok'] < $jumlah) {
        echo "<script>
            alert('Stok pakan tidak mencukupi!');
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";
        exit;
    }

    try {

        $db->beginTransaction();

        // Kurangi stok pakan
        $stokSekarang = (float) $dataPakan['stok'] - $jumlah;

        $hasilStok = $db->save("pakan", [
            'stok' => $stokSekarang
        ], [
            'id_pakan' => $idPakan
        ]);

        if (!$hasilStok) {
            throw new Exception("Gagal mengurangi stok pakan.");
        }

        // Simpan pemberian pakan
        $hasilInsert = $db->insert("pemberian_pakan", [
            'id_kolam' => $idKolam,
            'id_pakan' => $idPakan,
            'id_user' => $idUser,
            'tanggal_pemberian' => $tanggal,
            'jumlah_pakan' => $jumlah
        ]);

        if (!$hasilInsert) {
            throw new Exception("Gagal menyimpan data pemberian pakan.");
        }

        $db->commit();

        echo "<script>
            alert('Pemberian pakan berhasil ditambahkan!');
            window.location.href='./?page=pemberian-pakan';
        </script>";

    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert('Pemberian pakan gagal ditambahkan!');
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-md-12">
            <h3 class="fw-bold mb-1">Tambah Pemberian Pakan</h3>
            <p class="text-secondary mb-0">
                Tambahkan catatan pemberian pakan pada kolam budidaya ikan.
            </p>
        </div>
    </div>


    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-plus-circle text-success me-2"></i>
                Form Pemberian Pakan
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
                                <option value="<?= $k['id_kolam'] ?>">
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
                                <option value="<?= $p['id_pakan'] ?>">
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
                            value="<?= date('Y-m-d') ?>"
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
                            placeholder="Masukkan jumlah pakan"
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
                    Simpan
                </button>

            </div>

        </form>

    </div>

</div>
