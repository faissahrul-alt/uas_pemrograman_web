
<?php

// =====================================
// PROSES HAPUS DATA PANEN
// =====================================

if (isset($_POST['hapus'])) {

    if (($_SESSION['role'] ?? '') !== 'admin') {
        die('Akses ditolak!');
    }

    $id = (int)($_POST['id_penen'] ?? 0);

    if ($id > 0) {

        $dataLama = $db->get("panen", [
            'id_penen' => $id
        ]);

        if ($dataLama) {

            $db->beginTransaction();

            try {

                $idPenebaran = (int)($dataLama['id_penebaran'] ?? 0);

                $hapus = $db->del("panen", [
                    'id_penen' => $id
                ]);

                if ($hapus === false) {
                    throw new Exception("Gagal menghapus data panen.");
                }

                // Hitung ulang status penebaran
                if ($idPenebaran > 0) {

                    $status = $db->sql("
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

                    if (!is_array($status) || empty($status[0])) {
                        throw new Exception("Data penebaran tidak ditemukan.");
                    }

                    $sisa = (int)$status[0]['jumlah_bibit']
                        - (int)$status[0]['total_panen']
                        - (int)$status[0]['total_mati'];

                    $statusBaru = ($sisa <= 0) ? 'selesai' : 'aktif';

                    $updateStatus = $db->sql("
                        UPDATE penebaran
                        SET status_penebaran = '$statusBaru'
                        WHERE id_penebaran = $idPenebaran
                    ");

                    if ($updateStatus === false) {
                        throw new Exception("Gagal memperbarui status penebaran.");
                    }
                }

                $db->commit();

                echo "<script>
                    alert('Data panen berhasil dihapus!');
                    window.location.href = './?page=panen';
                </script>";

                exit;

            } catch (Throwable $e) {

                $db->rollBack();

                echo "<script>
                    alert(" . json_encode($e->getMessage()) . ");
                    window.location.href = './?page=panen';
                </script>";

                exit;
            }

        } else {

            echo "<script>
                alert('Data panen tidak ditemukan!');
                window.location.href = './?page=panen';
            </script>";

            exit;
        }
    }
}


// =====================================
// MENGAMBIL DATA PANEN
// =====================================

$panen = $db->sql("
    SELECT
        p.*,
        k.nama_kolam,
        j.nama_ikan,
        u.name AS nama_petugas
    FROM panen p
    LEFT JOIN kolam k
        ON p.id_kolam = k.id_kolam
    LEFT JOIN penebaran t
        ON p.id_penebaran = t.id_penebaran
    LEFT JOIN jenis_ikan j
        ON t.id_jenis = j.id_jenis
    LEFT JOIN users u
        ON p.id_user = u.id_user
    ORDER BY p.tanggal_panen DESC, p.id_penen DESC
");

if (!is_array($panen)) {
    $panen = [];
}


// =====================================
// RINGKASAN DATA PANEN
// =====================================

$totalPanen = count($panen);
$totalBerat = 0;
$totalJumlahIkan = 0;

foreach ($panen as $data) {
    $totalBerat += (float)($data['total_berat'] ?? 0);
    $totalJumlahIkan += (int)($data['jumlah_panen'] ?? 0);
}

?>

<div class="container-fluid">

    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Manajemen Budidaya Ikan</h3>
            <p class="text-secondary">
                Kelola informasi dan riwayat hasil panen ikan.
            </p>
        </div>
    </div>

    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-clipboard-data"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Data Panen</span>
                    <span class="info-box-number">
                        <?= number_format($totalPanen) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-info">
                    <i class="fa-solid fa-fish" style="color: white;"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Ikan Dipanen</span>
                    <span class="info-box-number">
                        <?= number_format($totalJumlahIkan) ?> ekor
                    </span>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-box-seam"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Berat Panen</span>
                    <span class="info-box-number">
                        <?= number_format($totalBerat, 2, ',', '.') ?> kg
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- TOMBOL TAMBAH -->
    <div class="d-flex justify-content-end mb-3">
        <a href="./?page=tambah-panen" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>
            Tambah Panen
        </a>
    </div>

    <!-- TABEL DATA PANEN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-clipboard-data me-2 text-primary"></i>
                Daftar Panen
            </h3>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover table-striped align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kolam</th>
                            <th>Jenis Ikan</th>
                            <th>Tanggal Panen</th>
                            <th>Jumlah Panen</th>
                            <th>Total Berat</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalPanen > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($panen as $data): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td class="fw-semibold">
                                    <?= htmlspecialchars($data['nama_kolam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_ikan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['tanggal_panen'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= number_format((int)($data['jumlah_panen'] ?? 0)) ?>
                                    ekor
                                </td>

                                <td>
                                    <?= number_format((float)$data['total_berat'], 2, ',', '.') ?>
                                    kg
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['keterangan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_petugas'] ?? '-') ?>
                                </td>

                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">

                                        <a href="./?page=edit-panen&id=<?= (int)$data['id_penen'] ?>"
                                           class="btn btn-warning btn-sm"
                                           title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form method="POST"
                                              action="./?page=panen"
                                              onsubmit="return confirm('Yakin ingin menghapus data panen ini?')">

                                            <input type="hidden"
                                                   name="id_penen"
                                                   value="<?= (int)$data['id_penen'] ?>">

                                            <button type="submit"
                                                    name="hapus"
                                                    class="btn btn-danger btn-sm"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center text-secondary py-4">
                                Belum ada data panen.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>

    </div>

</div>
