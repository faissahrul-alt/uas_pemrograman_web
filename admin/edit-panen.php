
<?php

// =====================================
// CEK HAK AKSES ADMIN
// =====================================

if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Akses ditolak!');
}


// =====================================
// MENGAMBIL ID DATA PANEN
// =====================================

$idEdit = (int)($_GET['id'] ?? 0);

$dataEdit = null;

if ($idEdit > 0) {
    $dataEdit = $db->get("panen", [
        'id_penen' => $idEdit
    ]);
}

if (!$dataEdit) {
    echo "<script>
        alert('Data panen tidak ditemukan!');
        window.location.href='./?page=panen';
    </script>";
    exit;
}

$idPenebaranLama = (int)($dataEdit['id_penebaran'] ?? 0);


// =====================================
// FUNGSI MENGHITUNG STATUS PENEBARAN
// =====================================

function hitungStatusPenebaranPanen($db, $idPenebaran)
{
    $idPenebaran = (int)$idPenebaran;

    if ($idPenebaran <= 0) {
        return true;
    }

    $data = $db->sql("
        SELECT
            p.jumlah_bibit,

            COALESCE((
                SELECT SUM(h.jumlah_panen)
                FROM panen h
                WHERE h.id_penebaran = p.id_penebaran
            ), 0) AS total_panen,

            COALESCE((
                SELECT SUM(m.jumlah_mati)
                FROM kematian_kolam m
                WHERE m.id_penebaran = p.id_penebaran
            ), 0) AS total_mati

        FROM penebaran p
        WHERE p.id_penebaran = $idPenebaran
    ");

    if (!is_array($data) || empty($data[0])) {
        return false;
    }

    $jumlahBibit = (int)$data[0]['jumlah_bibit'];
    $totalPanen = (int)$data[0]['total_panen'];
    $totalMati = (int)$data[0]['total_mati'];

    $sisa = $jumlahBibit - $totalPanen - $totalMati;

    $statusBaru = ($sisa <= 0) ? 'selesai' : 'aktif';

    $hasil = $db->sql("
        UPDATE penebaran
        SET status_penebaran = '$statusBaru'
        WHERE id_penebaran = $idPenebaran
    ");

    return $hasil !== false;
}


// =====================================
// MENGAMBIL DATA PENEBARAN
// =====================================

$penebaran = $db->sql("
    SELECT
        p.id_penebaran,
        p.id_kolam,
        k.nama_kolam,
        k.status AS status_kolam,
        j.nama_ikan,
        p.jumlah_bibit,
        p.status_penebaran

    FROM penebaran p

    JOIN kolam k
        ON p.id_kolam = k.id_kolam

    JOIN jenis_ikan j
        ON p.id_jenis = j.id_jenis

    WHERE
        p.status_penebaran = 'aktif'
        OR p.id_penebaran = $idPenebaranLama

    ORDER BY k.nama_kolam ASC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// PROSES UPDATE DATA PANEN
// =====================================

if (isset($_POST['update'])) {

    // Ambil ulang data terbaru
    $dataEdit = $db->get("panen", [
        'id_penen' => $idEdit
    ]);

    if (!$dataEdit) {
        echo "<script>
            alert('Data panen tidak ditemukan!');
            window.location.href='./?page=panen';
        </script>";
        exit;
    }

    $idPenebaranLama = (int)($dataEdit['id_penebaran'] ?? 0);

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $tanggal = trim($_POST['tanggal_panen'] ?? '');
    $totalBerat = (float)($_POST['total_berat'] ?? 0);
    $jumlahPanen = (int)($_POST['jumlah_panen'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    // Validasi tanggal
    $tanggalValid = false;

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $bagianTanggal = explode('-', $tanggal);

        $tanggalValid = checkdate(
            (int)$bagianTanggal[1],
            (int)$bagianTanggal[2],
            (int)$bagianTanggal[0]
        );
    }

    $dataPenebaran = null;

    if ($idPenebaran > 0) {
        $dataPenebaran = $db->get("penebaran", [
            'id_penebaran' => $idPenebaran
        ]);
    }

    // =====================================
    // VALIDASI PENEBARAN DAN INPUT
    // =====================================

    if (
        !$dataPenebaran ||
        (
            $dataPenebaran['status_penebaran'] !== 'aktif' &&
            $idPenebaran !== $idPenebaranLama
        ) ||
        !$tanggalValid ||
        $totalBerat <= 0 ||
        $jumlahPanen <= 0 ||
        $keterangan === ''
    ) {

        echo "<script>
            alert('Data tidak valid! Periksa kembali semua isian.');
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";
        exit;
    }

    // Jika pindah penebaran, kolam tujuan harus aktif
    if ($idPenebaran !== $idPenebaranLama) {

        $kolamTujuan = $db->get("kolam", [
            'id_kolam' => (int)$dataPenebaran['id_kolam']
        ]);

        if (!$kolamTujuan || $kolamTujuan['status'] !== 'aktif') {
            echo "<script>
                alert('Kolam tujuan tidak aktif!');
                window.location.href='./?page=edit-panen&id=$idEdit';
            </script>";
            exit;
        }
    }


    // =====================================
    // HITUNG SISA IKAN PENEBARAN TUJUAN
    // Tidak menghitung data panen yang sedang diedit
    // =====================================

    $dataSisa = $db->sql("
        SELECT
            p.jumlah_bibit,

            COALESCE((
                SELECT SUM(h.jumlah_panen)
                FROM panen h
                WHERE h.id_penebaran = p.id_penebaran
                AND h.id_penen != $idEdit
            ), 0) AS total_panen,

            COALESCE((
                SELECT SUM(m.jumlah_mati)
                FROM kematian_kolam m
                WHERE m.id_penebaran = p.id_penebaran
            ), 0) AS total_mati

        FROM penebaran p
        WHERE p.id_penebaran = $idPenebaran
    ");

    if (!is_array($dataSisa) || empty($dataSisa[0])) {
        echo "<script>
            alert('Data penebaran tidak ditemukan!');
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";
        exit;
    }

    $jumlahBibit = (int)$dataSisa[0]['jumlah_bibit'];
    $totalPanenLain = (int)$dataSisa[0]['total_panen'];
    $totalMati = (int)$dataSisa[0]['total_mati'];

    $sisaIkan = $jumlahBibit - $totalPanenLain - $totalMati;

    if ($sisaIkan <= 0 || $jumlahPanen > $sisaIkan) {
        echo "<script>
            alert('Jumlah panen melebihi sisa ikan yang tersedia! Sisa ikan: $sisaIkan ekor.');
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";
        exit;
    }


    // =====================================
    // SIAPKAN DATA UPDATE
    // =====================================

    $dataBaru = [
        'id_penebaran' => $idPenebaran,
        'id_kolam' => (int)$dataPenebaran['id_kolam'],
        'tanggal_panen' => $tanggal,
        'total_berat' => $totalBerat,
        'jumlah_panen' => $jumlahPanen,
        'keterangan' => $keterangan
    ];

    $adaPerubahan = false;

    foreach ($dataBaru as $kolom => $nilai) {
        if ((string)($dataEdit[$kolom] ?? '') !== (string)$nilai) {
            $adaPerubahan = true;
            break;
        }
    }


    // =====================================
    // SIMPAN PERUBAHAN DENGAN TRANSAKSI
    // =====================================

    $db->beginTransaction();

    try {

        if ($adaPerubahan) {

            $hasil = $db->save(
                "panen",
                $dataBaru,
                ['id_penen' => $idEdit]
            );

            if ($hasil === false) {
                throw new Exception("Gagal memperbarui data panen.");
            }
        }

        // Hitung ulang status penebaran lama
        if (
            $idPenebaranLama > 0 &&
            $idPenebaranLama !== $idPenebaran
        ) {
            if (!hitungStatusPenebaranPanen($db, $idPenebaranLama)) {
                throw new Exception("Gagal memperbarui status penebaran lama.");
            }
        }

        // Hitung ulang status penebaran tujuan
        if ($idPenebaran > 0) {
            if (!hitungStatusPenebaranPanen($db, $idPenebaran)) {
                throw new Exception("Gagal memperbarui status penebaran tujuan.");
            }
        }

        $db->commit();

        echo "<script>
            alert('Data panen berhasil diperbarui!');
            window.location.href='./?page=panen';
        </script>";
        exit;

    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert(" . json_encode($e->getMessage()) . ");
            window.location.href='./?page=edit-panen&id=$idEdit';
        </script>";
        exit;
    }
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

                            <select name="id_penebaran" class="form-select" required>

                                <option value="">
                                    -- Pilih Penebaran --
                                </option>

                                <?php foreach ($penebaran as $data): ?>

                                    <option
                                        value="<?= (int)$data['id_penebaran'] ?>"
                                        <?= (int)$data['id_penebaran'] === $idPenebaranLama ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars(
                                            $data['nama_kolam'] . ' - ' . $data['nama_ikan']
                                        ) ?>

                                        (<?= number_format((int)$data['jumlah_bibit'], 0, ',', '.') ?> ekor)

                                        <?= $data['status_penebaran'] === 'selesai' ? '- Selesai' : '' ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if ($idPenebaranLama <= 0): ?>
                                <small class="text-warning">
                                    Data panen lama belum terhubung dengan penebaran.
                                    Pilih penebaran yang sesuai jika diketahui.
                                </small>
                            <?php endif; ?>

                        </div>

                        <!-- TANGGAL -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Tanggal Panen
                            </label>

                            <input
                                type="date"
                                name="tanggal_panen"
                                class="form-control"
                                value="<?= htmlspecialchars($dataEdit['tanggal_panen'] ?? '') ?>"
                                required
                            >
                        </div>

                        <!-- BERAT -->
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
                                value="<?= htmlspecialchars($dataEdit['total_berat'] ?? '') ?>"
                                required
                            >
                        </div>

                        <!-- JUMLAH IKAN -->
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
                            ><?= htmlspecialchars($dataEdit['keterangan'] ?? '') ?></textarea>
                        </div>

                    </div>

                    <div class="card-footer">

                        <button type="submit" name="update" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan
                        </button>

                        <a href="./?page=panen" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali
                        </a>

                    </div>

                </form>

            </div>

        </div>
    </div>

</div>
