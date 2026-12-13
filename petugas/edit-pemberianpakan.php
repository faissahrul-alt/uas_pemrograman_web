
<?php

// =====================================
// CEK ROLE PETUGAS
// =====================================

if (($_SESSION['role'] ?? '') !== 'petugas') {
    exit('Akses ditolak!');
}


// =====================================
// AMBIL ID PEMBERIAN PAKAN
// =====================================

$id = (int)($_GET['id'] ?? 0);

$dataEdit = $db->get("pemberian_pakan", [
    'id_pemberian' => $id
]);

if (!$dataEdit) {

    echo "<script>
        alert('Data pemberian pakan tidak ditemukan!');
        window.location.href='./?page=pemberian-pakan';
    </script>";

    exit;
}


// =====================================
// AMBIL DATA KOLOM
// =====================================

$kolam = $db->sql("
    SELECT
        id_kolam,
        nama_kolam
    FROM kolam
    WHERE status = 'aktif'
    OR id_kolam = " . (int)$dataEdit['id_kolam'] . "
    ORDER BY nama_kolam ASC
");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// AMBIL DATA PAKAN
// =====================================

$pakan = $db->show("pakan");

if (!is_array($pakan)) {
    $pakan = [];
}


// =====================================
// PROSES EDIT PEMBERIAN PAKAN
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idPakan = (int)($_POST['id_pakan'] ?? 0);
    $tanggal = trim($_POST['tanggal_pemberian'] ?? '');
    $jumlah = (float)($_POST['jumlah_pakan'] ?? 0);

    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);


    // =====================================
    // VALIDASI INPUT
    // =====================================

    if (
        $idKolam <= 0 ||
        $idPakan <= 0 ||
        $jumlah <= 0 ||
        !$tanggalValid ||
        $tanggalValid->format('Y-m-d') !== $tanggal
    ) {

        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=edit-pemberian-pakan&id=$id';
        </script>";

        exit;
    }


    try {

        $db->beginTransaction();


        // =====================================
        // AMBIL ULANG DATA LAMA
        // =====================================

        $dataLama = $db->get("pemberian_pakan", [
            'id_pemberian' => $id
        ]);

        if (!$dataLama) {
            throw new Exception("Data pemberian pakan tidak ditemukan.");
        }


        $idKolamLama = (int)$dataLama['id_kolam'];
        $idPakanLama = (int)$dataLama['id_pakan'];
        $jumlahLama = (float)$dataLama['jumlah_pakan'];


        // =====================================
        // CEK KOLOM
        // =====================================

        $dataKolam = $db->get("kolam", [
            'id_kolam' => $idKolam
        ]);

        if (!$dataKolam) {
            throw new Exception("Data kolam tidak ditemukan.");
        }

        if (
            $dataKolam['status'] !== 'aktif' &&
            $idKolam !== $idKolamLama
        ) {
            throw new Exception("Kolam yang dipilih sedang nonaktif.");
        }


        // =====================================
        // CEK PENEBARAN
        // =====================================

        $idPenebaran = $dataLama['id_penebaran'] ?? null;

        // Jika kolam diganti, cari siklus penebaran
        // aktif pada kolam tujuan.
        if ($idKolam !== $idKolamLama) {

            $dataPenebaran = $db->sql("
                SELECT
                    pe.id_penebaran,
                    pe.id_kolam,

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
                    "Kolam tujuan tidak memiliki penebaran aktif atau ikan sudah habis."
                );
            }

            $idPenebaran = (int)$dataPenebaran[0]['id_penebaran'];
        }


        // =====================================
        // AMBIL DATA PAKAN LAMA DAN BARU
        // =====================================

        $pakanLama = $db->get("pakan", [
            'id_pakan' => $idPakanLama
        ]);

        $pakanBaru = $db->get("pakan", [
            'id_pakan' => $idPakan
        ]);

        if (!$pakanLama) {
            throw new Exception("Data pakan lama tidak ditemukan.");
        }

        if (!$pakanBaru) {
            throw new Exception("Data pakan baru tidak ditemukan.");
        }


        $stokLama = (float)$pakanLama['stok'];
        $stokBaru = (float)$pakanBaru['stok'];


        // =====================================
        // HITUNG STOK JIKA PAKAN SAMA
        // =====================================

        if ($idPakanLama === $idPakan) {

            // Kembalikan jumlah lama terlebih dahulu.
            $stokTersedia = $stokLama + $jumlahLama;

            if ($jumlah > $stokTersedia) {
                throw new Exception("Stok pakan tidak mencukupi.");
            }

            $stokAkhir = $stokTersedia - $jumlah;


            $hasilStok = $db->save("pakan", [

                'stok' => $stokAkhir

            ], [

                'id_pakan' => $idPakan

            ]);

            if (!$hasilStok) {
                throw new Exception("Gagal memperbarui stok pakan.");
            }

        } else {

            // =====================================
            // PAKAN BERBEDA
            // =====================================

            // Kembalikan stok pakan lama.
            $stokAkhirLama = $stokLama + $jumlahLama;

            $hasilKembali = $db->save("pakan", [

                'stok' => $stokAkhirLama

            ], [

                'id_pakan' => $idPakanLama

            ]);

            if (!$hasilKembali) {
                throw new Exception("Gagal mengembalikan stok pakan lama.");
            }


            // Kurangi stok pakan baru.
            if ($jumlah > $stokBaru) {
                throw new Exception("Stok pakan baru tidak mencukupi.");
            }

            $stokAkhirBaru = $stokBaru - $jumlah;

            $hasilKurang = $db->save("pakan", [

                'stok' => $stokAkhirBaru

            ], [

                'id_pakan' => $idPakan

            ]);

            if (!$hasilKurang) {
                throw new Exception("Gagal mengurangi stok pakan baru.");
            }

        }


        // =====================================
        // UPDATE RIWAYAT PEMBERIAN PAKAN
        // =====================================

        $hasilUpdate = $db->save("pemberian_pakan", [

            'id_kolam' => $idKolam,
            'id_penebaran' => $idPenebaran,
            'id_pakan' => $idPakan,
            'tanggal_pemberian' => $tanggal,
            'jumlah_pakan' => $jumlah,
            'satuan' => $pakanBaru['satuan']

        ], [

            'id_pemberian' => $id

        ]);


        if (!$hasilUpdate) {
            throw new Exception("Gagal memperbarui data pemberian pakan.");
        }


        // =====================================
        // SELESAIKAN TRANSAKSI
        // =====================================

        $db->commit();


        echo "<script>
            alert('Data pemberian pakan berhasil diperbarui!');
            window.location.href='./?page=pemberian-pakan';
        </script>";

        exit;


    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert(" . json_encode($e->getMessage()) . ");
            window.location.href='./?page=edit-pemberian-pakan&id=$id';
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
                Edit Pemberian Pakan
            </h3>

            <p class="text-secondary mb-0">
                Perbarui catatan pemberian pakan pada kolam budidaya ikan.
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

                        <select
                            name="id_kolam"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Kolam --
                            </option>

                            <?php foreach ($kolam as $k): ?>

                                <option
                                    value="<?= (int)$k['id_kolam'] ?>"
                                    <?= (int)$k['id_kolam'] === (int)$dataEdit['id_kolam'] ? 'selected' : '' ?>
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

                        <select
                            name="id_pakan"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Pakan --
                            </option>

                            <?php foreach ($pakan as $p): ?>

                                <option
                                    value="<?= (int)$p['id_pakan'] ?>"
                                    <?= (int)$p['id_pakan'] === (int)$dataEdit['id_pakan'] ? 'selected' : '' ?>
                                >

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
                >

                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan

                </button>

            </div>

        </form>

    </div>

</div>
