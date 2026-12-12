<?php

// =====================================
// MENGAMBIL ID DATA YANG AKAN DIEDIT
// =====================================

$idEdit = (int)($_GET['id'] ?? 0);

$dataEdit = null;

if ($idEdit > 0) {

    $dataEdit = $db->get("kematian_kolam", [
        'id_kematian' => $idEdit
    ]);

}


// =====================================
// CEK DATA
// =====================================

if (!$dataEdit) {

    echo "<script>
        alert('Data kematian ikan tidak ditemukan!');
        window.location.href='./?page=kematian-ikan';
    </script>";

    exit;
}


// =====================================
// MENGAMBIL DATA KOLAM
// =====================================

$kolam = $db->sql("
    SELECT id_kolam, nama_kolam
    FROM kolam
    WHERE status = 'aktif'
       OR id_kolam = " . (int)$dataEdit['id_kolam'] . "
    ORDER BY nama_kolam ASC
");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// PROSES UPDATE DATA
// =====================================

if (isset($_POST['update'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $jumlahMati = (int)($_POST['jumlah_mati'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');


    // =====================================
    // VALIDASI DATA
    // =====================================

    if (
        $idKolam <= 0 ||
        $tanggal == '' ||
        $jumlahMati <= 0 ||
        $keterangan == ''
    ) {

        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=edit-kematian-ikan&id=$idEdit';
        </script>";

        exit;
    }


    // =====================================
    // MENYIAPKAN DATA UPDATE
    // =====================================

    $dataBaru = [

        'id_kolam' => $idKolam,
        'tanggal' => $tanggal,
        'jumlah_mati' => $jumlahMati,
        'keterangan' => $keterangan

    ];


    // =====================================
    // MENGECEK PERUBAHAN DATA
    // =====================================

    $adaPerubahan = false;

    foreach ($dataBaru as $kolom => $nilai) {

        if ((string)$dataEdit[$kolom] !== (string)$nilai) {

            $adaPerubahan = true;
            break;

        }

    }


    // =====================================
    // MENYIMPAN PERUBAHAN
    // =====================================

    if ($adaPerubahan) {

        $hasil = $db->save(
            "kematian_kolam",
            $dataBaru,
            ['id_kematian' => $idEdit]
        );

    } else {

        $hasil = 1;

    }


    if ($hasil) {

        echo "<script>
            alert('Data kematian ikan berhasil diperbarui!');
            window.location.href='./?page=kematian-ikan';
        </script>";

    } else {

        echo "<script>
            alert('Data kematian ikan gagal diperbarui!');
            window.location.href='./?page=edit-kematian-ikan&id=$idEdit';
        </script>";

    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Edit Kematian Ikan</h3>

            <p class="text-secondary">
                Perbarui informasi dan catatan kematian ikan.
            </p>

        </div>

    </div>


    <!-- FORM EDIT -->
    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">

                        <i class="bi bi-pencil-square me-2 text-primary"></i>
                        Form Edit Kematian Ikan

                    </h3>

                </div>


                <form action="./?page=edit-kematian-ikan&id=<?= $idEdit ?>" method="POST">

                    <div class="card-body">

                        <!-- NAMA KOLAM -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Nama Kolam
                            </label>

                            <select
                                name="id_kolam"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    -- Pilih Kolam --
                                </option>

                                <?php foreach ($kolam as $data): ?>

                                    <option
                                        value="<?= (int)$data['id_kolam'] ?>"
                                        <?= (int)$data['id_kolam'] === (int)$dataEdit['id_kolam'] ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars($data['nama_kolam']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- TANGGAL KEMATIAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Tanggal Kematian
                            </label>

                            <input
                                type="date"
                                name="tanggal"
                                class="form-control"
                                value="<?= htmlspecialchars($dataEdit['tanggal']) ?>"
                                required
                            >

                        </div>


                        <!-- JUMLAH IKAN MATI -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Jumlah Ikan Mati
                            </label>

                            <input
                                type="number"
                                name="jumlah_mati"
                                class="form-control"
                                min="1"
                                step="1"
                                value="<?= (int)$dataEdit['jumlah_mati'] ?>"
                                placeholder="Masukkan jumlah ikan mati"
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
                                placeholder="Masukkan keterangan kematian ikan..."
                                required
                            ><?= htmlspecialchars($dataEdit['keterangan']) ?></textarea>

                        </div>

                    </div>


                    <!-- TOMBOL -->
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
                            href="./?page=kematian-ikan"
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