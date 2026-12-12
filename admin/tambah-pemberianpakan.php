
<?php

// =====================================
// AMBIL DATA KOLOM AKTIF
// =====================================

$kolam = $db->sql("
    SELECT
        id_kolam,
        nama_kolam
    FROM kolam
    WHERE status = 'aktif'
    ORDER BY nama_kolam ASC
");


// =====================================
// AMBIL PAKAN YANG STOKNYA MASIH ADA
// =====================================

$pakan = $db->sql("
    SELECT
        id_pakan,
        nama_pakan,
        jenis_pakan,
        stok,
        satuan
    FROM pakan
    WHERE stok > 0
    ORDER BY nama_pakan ASC
");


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

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idPakan = (int)($_POST['id_pakan'] ?? 0);
    $tanggal = trim($_POST['tanggal_pemberian'] ?? '');
    $jumlah = (float)($_POST['jumlah_pakan'] ?? 0);
    $idUser = (int)($_SESSION['id_user'] ?? 0);

    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);


    // =====================================
    // VALIDASI INPUT
    // =====================================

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


    // =====================================
    // CEK KOLOM
    // =====================================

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


    // =====================================
    // PROSES TRANSAKSI
    // =====================================

    try {

        $db->beginTransaction();


        // =====================================
        // CEK ULANG STOK PAKAN
        // =====================================

        $dataPakan = $db->get("pakan", [
            'id_pakan' => $idPakan
        ]);

        if (!$dataPakan) {
            throw new Exception("Data pakan tidak ditemukan.");
        }


        $stokSekarang = (float)$dataPakan['stok'];


        // =====================================
        // CEK STOK TERSEDIA
        // =====================================

        if ($stokSekarang <= 0) {
            throw new Exception("Pakan sudah habis dan tidak bisa digunakan.");
        }

        if ($jumlah > $stokSekarang) {
            throw new Exception("Stok pakan tidak mencukupi.");
        }


        // =====================================
        // HITUNG SISA STOK
        // =====================================

        $sisaStok = $stokSekarang - $jumlah;


        // =====================================
        // KURANGI STOK PAKAN
        // =====================================

        $hasilStok = $db->save("pakan", [

            'stok' => $sisaStok

        ], [

            'id_pakan' => $idPakan

        ]);


        if (!$hasilStok) {
            throw new Exception("Gagal mengurangi stok pakan.");
        }


        // =====================================
        // SIMPAN RIWAYAT PEMBERIAN PAKAN
        // =====================================

        $hasilInsert = $db->insert("pemberian_pakan", [

            'id_kolam' => $idKolam,
            'id_pakan' => $idPakan,
            'id_user' => $idUser,
            'tanggal_pemberian' => $tanggal,
            'jumlah_pakan' => $jumlah,
            'satuan' => $dataPakan['satuan']

        ]);


        if (!$hasilInsert) {
            throw new Exception("Gagal menyimpan data pemberian pakan.");
        }


        // =====================================
        // SELESAIKAN TRANSAKSI
        // =====================================

        $db->commit();


        echo "<script>
            alert('Pemberian pakan berhasil ditambahkan!');
            window.location.href='./?page=pemberian-pakan';
        </script>";

        exit;


    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert(" . json_encode($e->getMessage()) . ");
            window.location.href='./?page=tambah-pemberian-pakan';
        </script>";

        exit;
    }

}

?>


<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-md-12">

            <h3 class="fw-bold mb-1">
                Tambah Pemberian Pakan
            </h3>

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

                <?php if (empty($kolam)): ?>

                    <div class="alert alert-warning">
                        Belum ada kolam aktif. Aktifkan kolam terlebih dahulu.
                    </div>

                <?php endif; ?>


                <?php if (empty($pakan)): ?>

                    <div class="alert alert-warning">
                        Tidak ada pakan yang tersedia. Semua stok pakan mungkin sudah habis.
                    </div>

                <?php endif; ?>


                <div class="row">


                    <!-- KOLOM -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Pilih Kolam
                        </label>

                        <select
                            name="id_kolam"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Kolam --
                            </option>

                            <?php foreach ($kolam as $k): ?>

                                <option value="<?= (int)$k['id_kolam'] ?>">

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

                        <select
                            name="id_pakan"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Pakan --
                            </option>

                            <?php foreach ($pakan as $p): ?>

                                <option value="<?= (int)$p['id_pakan'] ?>">

                                    <?= htmlspecialchars($p['nama_pakan']) ?>

                                    (Stok:
                                    <?= number_format((float)$p['stok'], 2, ',', '.') ?>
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

                <a
                    href="./?page=pemberian-pakan"
                    class="btn btn-secondary"
                >

                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali

                </a>


                <button
                    type="submit"
                    name="simpan"
                    class="btn btn-success"
                    <?= empty($kolam) || empty($pakan) ? 'disabled' : '' ?>
                >

                    <i class="bi bi-save me-1"></i>
                    Simpan

                </button>

            </div>

        </form>

    </div>

</div>
