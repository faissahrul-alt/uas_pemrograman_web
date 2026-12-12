
<?php

// =====================================
// MENGAMBIL DATA PENEBARAN AKTIF
// =====================================

$penebaran = $db->sql("
    SELECT
        p.id_penebaran,
        p.id_kolam,
        p.jumlah_bibit,
        p.tanggal_tebar,
        k.nama_kolam,
        j.nama_ikan
    FROM penebaran p
    JOIN kolam k ON p.id_kolam = k.id_kolam
    JOIN jenis_ikan j ON p.id_jenis = j.id_jenis
    WHERE
        p.status_penebaran = 'aktif'
        AND k.status = 'aktif'
    ORDER BY p.tanggal_tebar DESC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// PROSES TAMBAH DATA KEMATIAN IKAN
// =====================================

if (isset($_POST['simpan'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $jumlahMati = (int)($_POST['jumlah_mati'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $idUser = (int)($_SESSION['id_user'] ?? 0);


    // =====================================
    // VALIDASI DATA
    // =====================================

    $dataPenebaran = null;

    if ($idPenebaran > 0) {
        $dataPenebaran = $db->get("penebaran", [
            'id_penebaran' => $idPenebaran
        ]);
    }

    if (
        !$dataPenebaran ||
        $dataPenebaran['status_penebaran'] !== 'aktif' ||
        $tanggal == '' ||
        $jumlahMati <= 0 ||
        $keterangan == '' ||
        $idUser <= 0
    ) {

        echo "<script>
            alert('Data tidak valid atau penebaran sudah selesai!');
            window.location.href='./?page=tambah-kematian-ikan';
        </script>";

        exit;
    }


    // =====================================
    // MENYIMPAN DATA
    // =====================================

    $hasil = $db->insert("kematian_kolam", [

        'id_kolam' => (int)$dataPenebaran['id_kolam'],
        'id_penebaran' => $idPenebaran,
        'id_user' => $idUser,
        'tanggal' => $tanggal,
        'jumlah_mati' => $jumlahMati,
        'keterangan' => $keterangan

    ]);


    if ($hasil) {

        echo "<script>
            alert('Data kematian ikan berhasil ditambahkan!');
            window.location.href='./?page=kematian-ikan';
        </script>";

    } else {

        echo "<script>
            alert('Data kematian ikan gagal ditambahkan!');
            window.location.href='./?page=tambah-kematian-ikan';
        </script>";

    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Kematian Ikan</h3>

            <p class="text-secondary">
                Tambahkan catatan kematian ikan berdasarkan data penebaran.
            </p>

        </div>
    </div>


    <!-- FORM TAMBAH -->
    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">
                        <i class="bi bi-plus-circle me-2 text-success"></i>
                        Form Kematian Ikan
                    </h3>

                </div>


                <form action="./?page=tambah-kematian-ikan" method="POST">

                    <div class="card-body">

                        <!-- PENEBARAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Kolam - Jenis Ikan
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

                                    <option value="<?= (int)$data['id_penebaran'] ?>">

                                        <?= htmlspecialchars($data['nama_kolam']) ?>
                                        -
                                        <?= htmlspecialchars($data['nama_ikan']) ?>
                                        (<?= number_format((int)$data['jumlah_bibit']) ?> ekor)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (empty($penebaran)): ?>
                                <small class="text-danger">
                                    Tidak ada penebaran aktif yang tersedia.
                                </small>
                            <?php endif; ?>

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
                                value="<?= date('Y-m-d') ?>"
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
                            ></textarea>

                        </div>

                    </div>


                    <!-- TOMBOL -->
                    <div class="card-footer">

                        <button
                            type="submit"
                            name="simpan"
                            class="btn btn-success"
                            <?= empty($penebaran) ? 'disabled' : '' ?>
                        >

                            <i class="bi bi-save me-1"></i>
                            Simpan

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
