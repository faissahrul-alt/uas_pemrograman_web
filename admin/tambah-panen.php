
<?php

// =====================================
// MENGAMBIL DATA PENEBARAN YANG MASIH ADA IKAN
// =====================================

$penebaran = $db->sql("
    SELECT
        p.id_penebaran,
        p.id_kolam,
        k.nama_kolam,
        j.nama_ikan,
        p.jumlah_bibit,

        (
            p.jumlah_bibit
            -
            COALESCE((
                SELECT SUM(pa.jumlah_panen)
                FROM panen pa
                WHERE pa.id_penebaran = p.id_penebaran
            ), 0)
            -
            COALESCE((
                SELECT SUM(km.jumlah_mati)
                FROM kematian_kolam km
                WHERE km.id_penebaran = p.id_penebaran
            ), 0)
        ) AS sisa_ikan

    FROM penebaran p

    JOIN kolam k ON p.id_kolam = k.id_kolam
    JOIN jenis_ikan j ON p.id_jenis = j.id_jenis

    WHERE p.status_penebaran = 'aktif'
      AND k.status = 'aktif'

      AND (
            p.jumlah_bibit
            -
            COALESCE((
                SELECT SUM(pa.jumlah_panen)
                FROM panen pa
                WHERE pa.id_penebaran = p.id_penebaran
            ), 0)
            -
            COALESCE((
                SELECT SUM(km.jumlah_mati)
                FROM kematian_kolam km
                WHERE km.id_penebaran = p.id_penebaran
            ), 0)
      ) > 0

    ORDER BY k.nama_kolam ASC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// PROSES TAMBAH DATA PANEN
// =====================================

if (isset($_POST['simpan'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $tanggal = $_POST['tanggal_panen'] ?? '';
    $totalBerat = (float)($_POST['total_berat'] ?? 0);
    $jumlahPanen = (int)($_POST['jumlah_panen'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $idUser = (int)($_SESSION['id_user'] ?? 0);


    // =====================================
    // VALIDASI PENEBARAN
    // =====================================

    $dataPenebaran = null;

    if ($idPenebaran > 0) {

        $dataPenebaran = $db->get("penebaran", [
            'id_penebaran' => $idPenebaran,
            'status_penebaran' => 'aktif'
        ]);

    }


    // =====================================
    // VALIDASI DATA
    // =====================================

    if (
        !$dataPenebaran ||
        $tanggal == '' ||
        $totalBerat <= 0 ||
        $jumlahPanen <= 0 ||
        $keterangan == '' ||
        $idUser <= 0
    ) {

        echo "<script>
            alert('Semua data wajib diisi dengan benar! Pastikan penebaran masih aktif.');
            window.location.href='./?page=tambah-panen';
        </script>";

        exit;
    }


    // =====================================
    // MENGHITUNG SISA IKAN
    // =====================================

    $jumlahBibit = (int)$dataPenebaran['jumlah_bibit'];

    $perhitungan = $db->sql("
        SELECT
            (
                SELECT COALESCE(SUM(jumlah_panen), 0)
                FROM panen
                WHERE id_penebaran = $idPenebaran
            ) AS total_panen,

            (
                SELECT COALESCE(SUM(jumlah_mati), 0)
                FROM kematian_kolam
                WHERE id_penebaran = $idPenebaran
            ) AS total_mati
    ");

    $totalPanenSebelumnya = (int)($perhitungan[0]['total_panen'] ?? 0);
    $totalMatiSebelumnya = (int)($perhitungan[0]['total_mati'] ?? 0);

    $sisaIkan = $jumlahBibit - $totalPanenSebelumnya - $totalMatiSebelumnya;


    // =====================================
    // VALIDASI JUMLAH PANEN
    // =====================================

    if ($sisaIkan <= 0 || $jumlahPanen > $sisaIkan) {

        echo "<script>
            alert('Jumlah ikan yang dipanen melebihi sisa ikan!');
            window.location.href='./?page=tambah-panen';
        </script>";

        exit;
    }


    // =====================================
    // MENYIMPAN DATA PANEN
    // =====================================

    $hasil = $db->insert("panen", [

        'id_penebaran' => $idPenebaran,
        'id_kolam' => (int)$dataPenebaran['id_kolam'],
        'id_user' => $idUser,
        'tanggal_panen' => $tanggal,
        'total_berat' => $totalBerat,
        'jumlah_panen' => $jumlahPanen,
        'keterangan' => $keterangan

    ]);


    // =====================================
    // MEMPERBARUI STATUS PENEBARAN
    // =====================================

    if ($hasil) {

        $totalPanen = $totalPanenSebelumnya + $jumlahPanen;
        $totalTerdata = $totalPanen + $totalMati;

        $statusBaru = ($totalTerdata >= $jumlahBibit)
            ? 'selesai'
            : 'aktif';

        $db->sql("
            UPDATE penebaran
            SET status_penebaran = '$statusBaru'
            WHERE id_penebaran = $idPenebaran
        ");

        echo "<script>
            alert('Data panen berhasil ditambahkan!');
            window.location.href='./?page=panen';
        </script>";

    } else {

        echo "<script>
            alert('Data panen gagal ditambahkan!');
            window.location.href='./?page=tambah-panen';
        </script>";

    }

    exit;
}

?>


<div class="container-fluid">

    <div class="row mb-4">
        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Panen</h3>

            <p class="text-secondary">
                Tambahkan informasi hasil panen ikan.
            </p>

        </div>
    </div>


    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">
                        <i class="bi bi-plus-circle me-2 text-success"></i>
                        Form Tambah Panen
                    </h3>

                </div>


                <form action="./?page=tambah-panen" method="POST">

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

                                    <option value="<?= (int)$data['id_penebaran'] ?>">

                                        <?= htmlspecialchars(
                                            $data['nama_kolam'] . ' - ' .
                                            $data['nama_ikan']
                                        ) ?>

                                        (<?= number_format((int)$data['sisa_ikan'], 0, ',', '.') ?> ekor tersisa)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (empty($penebaran)): ?>

                                <small class="text-danger">
                                    Tidak ada penebaran yang memiliki sisa ikan.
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
                                value="<?= date('Y-m-d') ?>"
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
                                placeholder="Masukkan total berat panen"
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
                                placeholder="Masukkan jumlah ikan yang dipanen"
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
                                placeholder="Masukkan keterangan hasil panen..."
                                required
                            ></textarea>

                        </div>

                    </div>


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
