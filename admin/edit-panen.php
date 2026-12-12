
<?php

// =====================================
// MENGAMBIL ID DATA YANG AKAN DIEDIT
// =====================================

$idEdit = (int)($_GET['id'] ?? 0);

$dataEdit = null;

if ($idEdit > 0) {

    $dataEdit = $db->get("panen", [
        'id_penen' => $idEdit
    ]);

}


// =====================================
// CEK DATA PANEN
// =====================================

if (!$dataEdit) {

    echo "<script>
        alert('Data panen tidak ditemukan!');
        window.location.href='./?page=panen';
    </script>";

    exit;
}


// =====================================
// MENGAMBIL DATA PENEBARAN
// Termasuk penebaran yang sedang diedit
// =====================================

$idPenebaranLama = (int)($dataEdit['id_penebaran'] ?? 0);

$penebaran = $db->sql("
    SELECT
        p.id_penebaran,
        p.id_kolam,
        k.nama_kolam,
        j.nama_ikan,
        p.jumlah_bibit
    FROM penebaran p
    JOIN kolam k ON p.id_kolam = k.id_kolam
    JOIN jenis_ikan j ON p.id_jenis = j.id_jenis
    WHERE (
        p.status_penebaran = 'aktif'
        OR p.id_penebaran = $idPenebaranLama
    )
    ORDER BY k.nama_kolam ASC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// PROSES UPDATE DATA PANEN
// =====================================

if (isset($_POST['update'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $tanggal = $_POST['tanggal_panen'] ?? '';
    $totalBerat = (float)($_POST['total_berat'] ?? 0);
    $jumlahPanen = (int)($_POST['jumlah_panen'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');


    // =====================================
    // VALIDASI PENEBARAN
    // =====================================

    $dataPenebaran = null;

    if ($idPenebaran > 0) {

        $dataPenebaran = $db->get("penebaran", [
            'id_penebaran' => $idPenebaran
        ]);

    }


    // =====================================
    // VALIDASI DATA
    // =====================================

    if (
        !$dataPenebaran ||
        (
            $dataPenebaran['status_penebaran'] !== 'aktif' &&
            $idPenebaran !== $idPenebaranLama
        ) ||
        $tanggal == '' ||
        $totalBerat <= 0 ||
        $jumlahPanen <= 0 ||
        $keterangan == ''
    ) {

        echo "<script>
            alert('Data tidak valid! Pastikan penebaran yang dipilih masih aktif.');
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";

        exit;
    }


    // =====================================
    // MENYIAPKAN DATA UPDATE
    // =====================================

    $dataBaru = [

        'id_penebaran' => $idPenebaran,
        'id_kolam' => (int)$dataPenebaran['id_kolam'],
        'tanggal_panen' => $tanggal,
        'total_berat' => $totalBerat,
        'jumlah_panen' => $jumlahPanen,
        'keterangan' => $keterangan

    ];


    // =====================================
    // MENGECEK PERUBAHAN DATA
    // =====================================

    $adaPerubahan = false;

    foreach ($dataBaru as $kolomData => $nilai) {

        if ((string)($dataEdit[$kolomData] ?? '') !== (string)$nilai) {

            $adaPerubahan = true;
            break;

        }

    }


    // =====================================
    // MENYIMPAN PERUBAHAN
    // =====================================

    if ($adaPerubahan) {

        $hasil = $db->save(
            "panen",
            $dataBaru,
            ['id_penen' => $idEdit]
        );

    } else {

        $hasil = 1;

    }


    if ($hasil) {

        echo "<script>
            alert('Data panen berhasil diperbarui!');
            window.location.href='./?page=panen';
        </script>";

    } else {

        echo "<script>
            alert('Data panen gagal diperbarui!');
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";

    }

    exit;
}

?>

<div class="container-fluid">

    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Edit Panen</h3>

            <p class="text-secondary">
                Perbarui informasi dan hasil panen ikan.
            </p>

        </div>

    </div>


    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">

                        <i class="bi bi-pencil-square me-2 text-primary"></i>
                        Form Edit Panen

                    </h3>

                </div>


                <form action="./?page=edit-panen&id=<?= $idEdit ?>" method="POST">

                    <div class="card-body">

                        <!-- PENEBARAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Penebaran (Kolam - Jenis Ikan)
                            </label>

                            <select
                                name="id_penebaran"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    -- Pilih Penebaran --
                                </option>

                                <?php foreach ($penebaran as $data): ?>

                                    <option
                                        value="<?= (int)$data['id_penebaran'] ?>"
                                        <?= (int)$data['id_penebaran'] === $idPenebaranLama ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars(
                                            $data['nama_kolam'] . ' - ' .
                                            $data['nama_ikan']
                                        ) ?>

                                        (<?= number_format((int)$data['jumlah_bibit'], 0, ',', '.') ?> ekor)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if ($idPenebaranLama <= 0): ?>

                                <small class="text-warning">
                                    Data panen lama belum terhubung dengan penebaran.
                                    Pilih penebaran yang benar jika kamu mengetahuinya.
                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- TANGGAL PANEN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Tanggal Panen
                            </label>

                            <input
                                type="date"
                                name="tanggal_panen"
                                class="form-control"
                                value="<?= htmlspecialchars($dataEdit['tanggal_panen']) ?>"
                                required
                            >

                        </div>


                        <!-- TOTAL BERAT -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Total Berat Panen (kg)
                            </label>

                            <input
                                type="number"
                                name="total_berat"
                                class="form-control"
                                min="0.01"
                                step="0.01"
                                value="<?= htmlspecialchars($dataEdit['total_berat']) ?>"
                                required
                            >

                        </div>


                        <!-- JUMLAH PANEN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Jumlah Ikan Dipanen (ekor)
                            </label>

                            <input
                                type="number"
                                name="jumlah_panen"
                                class="form-control"
                                min="1"
                                step="1"
                                value="<?= (int)$dataEdit['jumlah_panen'] ?>"
                                required
                            >

                        </div>


                        <!-- KETERANGAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Keterangan
                            </label>

                            <textarea
                                name="keterangan"
                                class="form-control"
                                rows="4"
                                required
                            ><?= htmlspecialchars($dataEdit['keterangan']) ?></textarea>

                        </div>

                    </div>


                    <div class="card-footer">

                        <button
                            type="submit"
                            name="update"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan

                        </button>


                        <a
                            href="./?page=panen"
                            class="btn btn-secondary"
                        >

                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali

                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
