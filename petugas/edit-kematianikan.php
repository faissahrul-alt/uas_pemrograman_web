
<?php

// =====================================
// CEK HAK AKSES PETUGAS
// =====================================

if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas'
) {
    echo "<script>
        alert('Akses ditolak!');
        window.location.href='./?page=dashboard';
    </script>";
    exit;
}


// =====================================
// MENGAMBIL DATA KEMATIAN
// =====================================

$idEdit = (int)($_GET['id'] ?? 0);

$dataEdit = null;

if ($idEdit > 0) {
    $dataEdit = $db->get("kematian_kolam", [
        'id_kematian' => $idEdit
    ]);
}

if (!$dataEdit) {
    echo "<script>
        alert('Data kematian ikan tidak ditemukan!');
        window.location.href='./?page=kematian-ikan';
    </script>";
    exit;
}


// =====================================
// CEK RELASI PENEBARAN
// =====================================

$idPenebaranLama = (int)($dataEdit['id_penebaran'] ?? 0);

if ($idPenebaranLama <= 0) {
    echo "<script>
        alert('Data kematian ini belum terhubung dengan penebaran!');
        window.location.href='./?page=kematian-ikan';
    </script>";
    exit;
}


// =====================================
// MENGAMBIL DATA KOLOM
// =====================================

$kolam = $db->sql("
    SELECT
        k.id_kolam,
        k.nama_kolam
    FROM kolam k
    WHERE k.status = 'aktif'
       OR k.id_kolam = " . (int)$dataEdit['id_kolam'] . "
    ORDER BY k.nama_kolam ASC
");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// PROSES UPDATE KEMATIAN
// =====================================

$pesan = '';

if (isset($_POST['update'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $tanggal = trim($_POST['tanggal'] ?? '');
    $jumlahMati = (int)($_POST['jumlah_mati'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    // Validasi dasar
    if (
        $idKolam <= 0 ||
        $tanggal === '' ||
        $jumlahMati <= 0 ||
        $keterangan === ''
    ) {
        $pesan = 'Semua data wajib diisi dengan benar!';
    } else {

        $tanggalValid = explode('-', $tanggal);

        if (
            count($tanggalValid) !== 3 ||
            !checkdate(
                (int)$tanggalValid[1],
                (int)$tanggalValid[2],
                (int)$tanggalValid[0]
            )
        ) {
            $pesan = 'Tanggal kematian tidak valid!';
        }
    }


    if ($pesan === '') {

        try {

            $db->beginTransaction();

            // Ambil ulang data kematian untuk menghindari data lama
            $dataLama = $db->get("kematian_kolam", [
                'id_kematian' => $idEdit
            ]);

            if (!$dataLama) {
                throw new Exception('Data kematian tidak ditemukan!');
            }

            $idPenebaranLama = (int)$dataLama['id_penebaran'];

            if ($idPenebaranLama <= 0) {
                throw new Exception('Relasi penebaran tidak ditemukan!');
            }


            // =====================================
            // MENENTUKAN PENEBARAN TUJUAN
            // =====================================

            if ($idKolam === (int)$dataLama['id_kolam']) {

                // Jika kolam tidak berubah, tetap gunakan penebaran lama
                $dataPenebaran = $db->get("penebaran", [
                    'id_penebaran' => $idPenebaranLama
                ]);

            } else {

                // Jika kolam berubah, cari penebaran aktif di kolam tujuan
                $dataPenebaran = $db->sql("
                    SELECT *
                    FROM penebaran
                    WHERE id_kolam = $idKolam
                      AND status_penebaran = 'aktif'
                    ORDER BY id_penebaran DESC
                    LIMIT 1
                ");

                $dataPenebaran = is_array($dataPenebaran)
                    ? ($dataPenebaran[0] ?? null)
                    : null;
            }


            if (!$dataPenebaran) {
                throw new Exception(
                    'Kolam tujuan tidak memiliki penebaran aktif!'
                );
            }

            $idPenebaran = (int)$dataPenebaran['id_penebaran'];

            // Pastikan kolam tujuan sesuai dengan penebaran
            if ((int)$dataPenebaran['id_kolam'] !== $idKolam) {
                throw new Exception('Kolam tidak sesuai dengan data penebaran!');
            }


            // =====================================
            // CEK STATUS KOLAM
            // =====================================

            $dataKolam = $db->get("kolam", [
                'id_kolam' => $idKolam
            ]);

            if (!$dataKolam) {
                throw new Exception('Data kolam tidak ditemukan!');
            }

            if (
                $dataKolam['status'] !== 'aktif' &&
                $idKolam !== (int)$dataLama['id_kolam']
            ) {
                throw new Exception('Kolam tujuan sedang nonaktif!');
            }


            // =====================================
            // HITUNG PANEN DAN KEMATIAN LAIN
            // =====================================

            $idKematian = (int)$dataLama['id_kematian'];

            $hasil = $db->sql("
                SELECT
                    p.jumlah_bibit,

                    COALESCE((
                        SELECT SUM(pa.jumlah_panen)
                        FROM panen pa
                        WHERE pa.id_penebaran = p.id_penebaran
                    ), 0) AS total_panen,

                    COALESCE((
                        SELECT SUM(m.jumlah_mati)
                        FROM kematian_kolam m
                        WHERE m.id_penebaran = p.id_penebaran
                          AND m.id_kematian != $idKematian
                    ), 0) AS total_kematian

                FROM penebaran p
                WHERE p.id_penebaran = $idPenebaran
                LIMIT 1
            ");

            $perhitungan = is_array($hasil)
                ? ($hasil[0] ?? null)
                : null;

            if (!$perhitungan) {
                throw new Exception('Data penebaran tidak ditemukan!');
            }

            $jumlahBibit = (int)$perhitungan['jumlah_bibit'];
            $totalPanen = (int)$perhitungan['total_panen'];
            $totalKematianLain = (int)$perhitungan['total_kematian'];

            $sisaIkan = $jumlahBibit - $totalPanen - $totalKematianLain;

            if ($sisaIkan <= 0) {
                throw new Exception('Stok ikan pada penebaran ini sudah habis!');
            }

            if ($jumlahMati > $sisaIkan) {
                throw new Exception(
                    "Jumlah ikan mati melebihi sisa ikan! Sisa ikan: $sisaIkan ekor."
                );
            }


            // =====================================
            // UPDATE DATA KEMATIAN
            // =====================================

            $hasilUpdate = $db->save(
                "kematian_kolam",
                [
                    'id_kolam' => $idKolam,
                    'id_penebaran' => $idPenebaran,
                    'tanggal' => $tanggal,
                    'jumlah_mati' => $jumlahMati,
                    'keterangan' => $keterangan
                ],
                [
                    'id_kematian' => $idEdit
                ]
            );

            if (!$hasilUpdate) {
                throw new Exception('Gagal memperbarui data kematian!');
            }


            // =====================================
            // SINKRONISASI STATUS PENEBARAN
            // =====================================

            $totalKeluar = $totalPanen
                + $totalKematianLain
                + $jumlahMati;

            $statusBaru = ($totalKeluar >= $jumlahBibit)
                ? 'selesai'
                : 'aktif';

            $statusLama = $dataPenebaran['status_penebaran'];

            if ($statusBaru !== $statusLama) {

                $hasilStatus = $db->save(
                    "penebaran",
                    [
                        'status_penebaran' => $statusBaru
                    ],
                    [
                        'id_penebaran' => $idPenebaran
                    ]
                );

                if (!$hasilStatus) {
                    throw new Exception('Gagal memperbarui status penebaran!');
                }
            }


            // =====================================
            // SELESAI
            // =====================================

            $db->commit();

            echo "<script>
                alert('Data kematian ikan berhasil diperbarui!');
                window.location.href='./?page=kematian-ikan';
            </script>";
            exit;

        } catch (Exception $e) {

            $db->rollBack();

            $pesan = $e->getMessage();
        }
    }
}

?>

<div class="container-fluid">

    <div class="row mb-4">
        <div class="col-12">

            <h3 class="fw-bold mb-1">Edit Kematian Ikan</h3>

            <p class="text-secondary">
                Perbarui informasi dan catatan kematian ikan.
            </p>

        </div>
    </div>


    <?php if ($pesan !== ''): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php endif; ?>


    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>
                        Form Edit Kematian Ikan
                    </h3>

                </div>


                <form
                    action="./?page=edit-kematian-ikan&id=<?= $idEdit ?>"
                    method="POST"
                >

                    <div class="card-body">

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
