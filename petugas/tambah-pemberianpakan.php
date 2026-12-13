
<?php

// =====================================
// CEK ROLE PETUGAS
// =====================================

if (($_SESSION['role'] ?? '') !== 'petugas') {
    exit('Akses ditolak!');
}


// =====================================
// SELESAIKAN PENEBARAN YANG IKANNYA HABIS
// =====================================

$db->sql("
    UPDATE penebaran pe
    SET status_penebaran = 'selesai'
    WHERE pe.status_penebaran = 'aktif'
    AND (
        pe.jumlah_bibit

        - COALESCE((
            SELECT SUM(pa.jumlah_panen)
            FROM panen pa
            WHERE pa.id_penebaran = pe.id_penebaran
        ), 0)

        - COALESCE((
            SELECT SUM(kk.jumlah_mati)
            FROM kematian_kolam kk
            WHERE kk.id_penebaran = pe.id_penebaran
        ), 0)

    ) <= 0
");


// =====================================
// AMBIL KOLOM YANG MASIH ADA IKANNYA
// =====================================

$kolam = $db->sql("
    SELECT DISTINCT
        k.id_kolam,
        k.nama_kolam

    FROM kolam k

    WHERE k.status = 'aktif'

    AND EXISTS (

        SELECT 1
        FROM penebaran pe

        WHERE pe.id_kolam = k.id_kolam
        AND pe.status_penebaran = 'aktif'

        AND (
            pe.jumlah_bibit

            - COALESCE((
                SELECT SUM(pa.jumlah_panen)
                FROM panen pa
                WHERE pa.id_penebaran = pe.id_penebaran
            ), 0)

            - COALESCE((
                SELECT SUM(kk.jumlah_mati)
                FROM kematian_kolam kk
                WHERE kk.id_penebaran = pe.id_penebaran
            ), 0)

        ) > 0
    )

    ORDER BY k.nama_kolam ASC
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
    // PROSES TRANSAKSI
    // =====================================

    try {

        $db->beginTransaction();


        // =====================================
        // CEK KOLOM DAN SISA IKAN
        // =====================================

        $dataPenebaran = $db->sql("
            SELECT
                pe.id_penebaran,
                pe.id_kolam,
                pe.jumlah_bibit,

                (
                    pe.jumlah_bibit

                    - COALESCE((
                        SELECT SUM(pa.jumlah_panen)
                        FROM panen pa
                        WHERE pa.id_penebaran = pe.id_penebaran
                    ), 0)

                    - COALESCE((
                        SELECT SUM(kk.jumlah_mati)
                        FROM kematian_kolam kk
                        WHERE kk.id_penebaran = pe.id_penebaran
                    ), 0)

                ) AS sisa_ikan

            FROM penebaran pe

            INNER JOIN kolam k
                ON k.id_kolam = pe.id_kolam

            WHERE pe.id_kolam = $idKolam
            AND pe.status_penebaran = 'aktif'
            AND k.status = 'aktif'

            HAVING sisa_ikan > 0

            ORDER BY pe.id_penebaran DESC

            LIMIT 1
        ");


        if (
            !is_array($dataPenebaran) ||
            empty($dataPenebaran)
        ) {

            throw new Exception(
                "Kolam tidak memiliki ikan tersisa atau penebarannya sudah selesai."
            );
        }


        // Ambil ID siklus penebaran yang aktif
        $idPenebaran = (int)$dataPenebaran[0]['id_penebaran'];


        // =====================================
        // CEK PAKAN
        // =====================================

        $dataPakan = $db->get("pakan", [
            'id_pakan' => $idPakan
        ]);


        if (!$dataPakan) {
            throw new Exception("Data pakan tidak ditemukan.");
        }


        $stokSekarang = (float)$dataPakan['stok'];


        if ($stokSekarang <= 0) {
            throw new Exception("Stok pakan sudah habis.");
        }


        if ($jumlah > $stokSekarang) {
            throw new Exception("Stok pakan tidak mencukupi.");
        }


        // =====================================
        // HITUNG SISA STOK PAKAN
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
            'id_penebaran' => $idPenebaran,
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
                        Tidak ada kolam yang memiliki ikan tersisa.
                        Lakukan penebaran ikan terlebih dahulu atau periksa data panen dan kematian.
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
                            <?= empty($kolam) ? 'disabled' : '' ?>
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
                            <?= empty($pakan) ? 'disabled' : '' ?>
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
