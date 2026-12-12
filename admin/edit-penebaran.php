
<?php

// =====================================
// MENGAMBIL DATA PENEBARAN
// =====================================

$id = (int)($_GET['id'] ?? 0);

$dataEdit = $db->get("penebaran", [
    'id_penebaran' => $id
]);

if (!$dataEdit) {

    echo "<script>
        alert('Data penebaran tidak ditemukan!');
        window.location.href = './?page=penebaran';
    </script>";

    exit;

}


// =====================================
// MENGAMBIL DATA KOLAM
// =====================================

$idKolamLama = (int)$dataEdit['id_kolam'];

$kolam = $db->sql("
    SELECT id_kolam, nama_kolam, status
    FROM kolam
    WHERE status = 'aktif'
    OR id_kolam = $idKolamLama
    ORDER BY nama_kolam ASC
");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// MENGAMBIL JENIS IKAN
// =====================================

$jenisIkan = $db->show("jenis_ikan");

if (!is_array($jenisIkan)) {
    $jenisIkan = [];
}


// =====================================
// VARIABEL FORM
// =====================================

$pesan = '';

$idKolam = $dataEdit['id_kolam'];
$idJenis = $dataEdit['id_jenis'];
$tanggalTebar = $dataEdit['tanggal_tebar'];
$jumlahBibit = $dataEdit['jumlah_bibit'];
$umurBibit = $dataEdit['umur_bibit'];
$keterangan = $dataEdit['keterangan'];


// =====================================
// PROSES UPDATE PENEBARAN
// =====================================

if (isset($_POST['update'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idJenis = (int)($_POST['id_jenis'] ?? 0);
    $tanggalTebar = trim($_POST['tanggal_tebar'] ?? '');
    $jumlahBibit = (int)($_POST['jumlah_bibit'] ?? 0);
    $umurBibit = trim($_POST['umur_bibit'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');


    // =====================================
    // VALIDASI INPUT
    // =====================================

    if (
        $idPenebaran !== $id ||
        $idKolam <= 0 ||
        $idJenis <= 0 ||
        $tanggalTebar === '' ||
        $jumlahBibit <= 0
    ) {

        $pesan = 'Data edit belum lengkap atau tidak valid!';

    } else {

        $cekKolam = $db->sql("
            SELECT id_kolam
            FROM kolam
            WHERE id_kolam = $idKolam
            AND (status = 'aktif' OR id_kolam = $idKolamLama)
        ");

        $cekJenis = $db->get("jenis_ikan", [
            'id_jenis' => $idJenis
        ]);

        if (empty($cekKolam) || !$cekJenis) {

            $pesan = 'Kolam atau jenis ikan tidak ditemukan!';

        } else {

            // =====================================
            // DATA YANG AKAN DIPERBARUI
            // =====================================

            $dataUpdate = [

                'id_kolam' => $idKolam,
                'id_jenis' => $idJenis,
                'tanggal_tebar' => $tanggalTebar,
                'jumlah_bibit' => $jumlahBibit,
                'umur_bibit' => $umurBibit,
                'keterangan' => $keterangan

            ];


            // =====================================
            // CEK PERUBAHAN DATA
            // =====================================

            $adaPerubahan = false;

            foreach ($dataUpdate as $field => $value) {

                if ((string)($dataEdit[$field] ?? '') !== (string)$value) {

                    $adaPerubahan = true;
                    break;

                }

            }


            if (!$adaPerubahan) {

                $hasil = 1;

            } else {

                $hasil = $db->save(
                    "penebaran",
                    $dataUpdate,
                    [
                        'id_penebaran' => $id
                    ]
                );

            }


            // =====================================
            // HASIL UPDATE
            // =====================================

            if ($hasil) {

                echo "<script>
                    alert('Data penebaran berhasil diperbarui!');
                    window.location.href = './?page=penebaran';
                </script>";

                exit;

            } else {

                $pesan = 'Gagal memperbarui data penebaran!';

            }

        }

    }

}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Edit Penebaran Bibit</h3>

            <p class="text-secondary">
                Perbarui informasi penebaran bibit ikan pada kolam budidaya.
            </p>

        </div>

    </div>


    <!-- FORM EDIT -->
    <div class="row">

        <div class="col-lg-8">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">

                        <i class="bi bi-pencil-square me-2 text-primary"></i>
                        Form Edit Penebaran Bibit

                    </h3>

                </div>


                <form method="POST">

                    <div class="card-body">

                        <?php if ($pesan !== ''): ?>

                            <div class="alert alert-danger">
                                <?= htmlspecialchars($pesan) ?>
                            </div>

                        <?php endif; ?>


                        <input
                            type="hidden"
                            name="id_penebaran"
                            value="<?= (int)$dataEdit['id_penebaran'] ?>"
                        >


                        <!-- KOLOM -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Kolam
                            </label>

                            <select name="id_kolam" class="form-select" required>

                                <option value="">-- Pilih Kolam --</option>

                                <?php foreach ($kolam as $k): ?>

                                    <option
                                        value="<?= (int)$k['id_kolam'] ?>"
                                        <?= (string)$idKolam === (string)$k['id_kolam'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($k['nama_kolam']) ?>
                                        <?= $k['status'] === 'nonaktif' ? ' (Nonaktif)' : '' ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- JENIS IKAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Jenis Ikan
                            </label>

                            <select name="id_jenis" class="form-select" required>

                                <option value="">-- Pilih Jenis Ikan --</option>

                                <?php foreach ($jenisIkan as $j): ?>

                                    <option
                                        value="<?= (int)$j['id_jenis'] ?>"
                                        <?= (string)$idJenis === (string)$j['id_jenis'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($j['nama_ikan']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- TANGGAL TEBAR -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Tanggal Tebar
                            </label>

                            <input
                                type="date"
                                name="tanggal_tebar"
                                class="form-control"
                                value="<?= htmlspecialchars($tanggalTebar) ?>"
                                required
                            >

                        </div>


                        <!-- JUMLAH BIBIT -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Jumlah Bibit
                            </label>

                            <input
                                type="number"
                                name="jumlah_bibit"
                                class="form-control"
                                min="1"
                                placeholder="Masukkan jumlah bibit"
                                value="<?= htmlspecialchars((string)$jumlahBibit) ?>"
                                required
                            >

                        </div>


                        <!-- UMUR BIBIT -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Umur Bibit
                            </label>

                            <input
                                type="text"
                                name="umur_bibit"
                                class="form-control"
                                placeholder="Contoh: 2 minggu"
                                value="<?= htmlspecialchars($umurBibit ?? '') ?>"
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
                                placeholder="Keterangan tambahan (opsional)"
                            ><?= htmlspecialchars($keterangan ?? '') ?></textarea>

                        </div>

                    </div>


                    <!-- TOMBOL -->
                    <div class="card-footer d-flex justify-content-between">

                        <a
                            href="./?page=penebaran"
                            class="btn btn-secondary"
                        >

                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali

                        </a>


                        <button
                            type="submit"
                            name="update"
                            class="btn btn-success"
                        >

                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
