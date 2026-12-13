
<?php

// =====================================
// MENGAMBIL KOLAM YANG TERSEDIA
// =====================================

$kolam = $db->sql("
    SELECT
        k.id_kolam,
        k.nama_kolam
    FROM kolam k
    WHERE k.status = 'aktif'

    AND NOT EXISTS (
        SELECT 1
        FROM penebaran p
        WHERE p.id_kolam = k.id_kolam
        AND p.status_penebaran = 'aktif'
    )

    ORDER BY k.nama_kolam ASC
");
$jenisIkan = $db->show("jenis_ikan");

if (!is_array($kolam)) {
    $kolam = [];
}

if (!is_array($jenisIkan)) {
    $jenisIkan = [];
}


// =====================================
// VARIABEL FORM
// =====================================

$pesan = '';

$idKolam = '';
$idJenis = '';
$tanggalTebar = date('Y-m-d');
$jumlahBibit = '';
$umurBibit = '';
$keterangan = '';


// =====================================
// PROSES TAMBAH PENEBARAN
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $idJenis = (int)($_POST['id_jenis'] ?? 0);
    $tanggalTebar = trim($_POST['tanggal_tebar'] ?? '');
    $jumlahBibit = (int)($_POST['jumlah_bibit'] ?? 0);
    $umurBibit = trim($_POST['umur_bibit'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    // Mengambil ID akun petugas yang sedang login
    $idUser = (int)($_SESSION['id_user'] ?? 0);


    // =====================================
    // VALIDASI INPUT
    // =====================================

    $tanggalValid = false;

    if ($tanggalTebar !== '') {
        $tanggalObj = DateTime::createFromFormat('Y-m-d', $tanggalTebar);

        $tanggalValid = $tanggalObj &&
            $tanggalObj->format('Y-m-d') === $tanggalTebar;
    }

    if (
        $idKolam <= 0 ||
        $idJenis <= 0 ||
        !$tanggalValid ||
        $jumlahBibit <= 0 ||
        $idUser <= 0
    ) {

        $pesan = 'Data penebaran belum lengkap atau tidak valid!';

    } else {

        // =====================================
        // CEK KETERSEDIAAN KOLAM
        // =====================================

        $cekKolam = $db->sql("
            SELECT k.id_kolam
            FROM kolam k
            WHERE k.id_kolam = $idKolam
            AND k.status = 'aktif'

            AND NOT EXISTS (
                SELECT 1
                FROM penebaran p
                WHERE p.id_kolam = k.id_kolam
                AND p.status_penebaran = 'aktif'
            )
        ");

        $cekKolam = $cekKolam[0] ?? null;


        // =====================================
        // CEK JENIS IKAN
        // =====================================

        $cekJenis = $db->get("jenis_ikan", [
            'id_jenis' => $idJenis
        ]);


        // =====================================
        // SIMPAN DATA
        // =====================================

        if (!$cekKolam) {

            $pesan = 'Kolam sedang digunakan atau belum tersedia untuk penebaran baru!';

        } elseif (!$cekJenis) {

            $pesan = 'Jenis ikan tidak ditemukan!';

        } else {

            $hasil = $db->insert("penebaran", [

                'id_kolam' => $idKolam,
                'id_jenis' => $idJenis,
                'id_user' => $idUser,
                'tanggal_tebar' => $tanggalTebar,
                'jumlah_bibit' => $jumlahBibit,
                'umur_bibit' => $umurBibit,
                'keterangan' => $keterangan,
                'status_penebaran' => 'aktif'

            ]);


            if ($hasil) {

                echo "<script>
                    alert('Data penebaran berhasil ditambahkan!');
                    window.location.href = './?page=penebaran';
                </script>";

                exit;

            } else {

                $pesan = 'Gagal menambahkan data penebaran!';

            }

        }

    }

}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Penebaran Bibit</h3>

            <p class="text-secondary">
                Tambahkan data penebaran bibit ikan pada kolam budidaya.
            </p>

        </div>

    </div>


    <!-- FORM TAMBAH -->
    <div class="row">

        <div class="col-lg-8">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">
                        <i class="bi bi-plus-circle me-2 text-primary"></i>
                        Form Tambah Penebaran Bibit
                    </h3>

                </div>


                <form method="POST">

                    <div class="card-body">

                        <?php if ($pesan !== ''): ?>

                            <div class="alert alert-danger">
                                <?= htmlspecialchars($pesan) ?>
                            </div>

                        <?php endif; ?>


                        <?php if (empty($kolam) || empty($jenisIkan)): ?>

                            <div class="alert alert-warning">

                                <?php if (empty($kolam)): ?>
                                    Belum ada kolam tersedia untuk penebaran baru.
                                <?php endif; ?>

                                <?php if (empty($jenisIkan)): ?>
                                    Belum ada jenis ikan. Tambahkan jenis ikan terlebih dahulu.
                                <?php endif; ?>

                            </div>

                        <?php endif; ?>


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
                                value="<?= htmlspecialchars($umurBibit) ?>"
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
                            ><?= htmlspecialchars($keterangan) ?></textarea>

                        </div>

                    </div>


                    <!-- TOMBOL -->
                    <div class="card-footer d-flex justify-content-between">

                        <a href="./?page=penebaran" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali
                        </a>

                        <button
                            type="submit"
                            name="simpan"
                            class="btn btn-success"
                            <?= empty($kolam) || empty($jenisIkan) ? 'disabled' : '' ?>
                        >
                            <i class="bi bi-save me-1"></i>
                            Simpan Data
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
