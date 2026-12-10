
<?php

// =====================================
// AMBIL DATA EDIT
// =====================================

$idEdit = (int) ($_GET['edit'] ?? 0);
$dataEdit = null;

if ($idEdit > 0) {
    $dataEdit = $db->get("pemberian_pakan", [
        'id_pemberian' => $idEdit
    ]);

    if (!$dataEdit) {
        echo "<script>
            alert('Data pemberian pakan tidak ditemukan!');
            window.location.href='./?page=pemberian-pakan';
        </script>";
        exit;
    }
}


// =====================================
// AMBIL DATA KOLOM DAN PAKAN
// =====================================

$kolamAktif = $db->sql("
    SELECT id_kolam, nama_kolam
    FROM kolam
    WHERE status = 'aktif'
    ORDER BY nama_kolam ASC
");

$daftarPakan = $db->show("pakan");

if (!is_array($kolamAktif)) {
    $kolamAktif = [];
}

if (!is_array($daftarPakan)) {
    $daftarPakan = [];
}


// Jika sedang edit, kolam lama tetap ditampilkan
// meskipun statusnya sudah nonaktif.
if ($dataEdit) {
    $idKolamEdit = (int) $dataEdit['id_kolam'];

    $kolamPilihan = $db->sql("
        SELECT id_kolam, nama_kolam
        FROM kolam
        WHERE status = 'aktif'
        OR id_kolam = $idKolamEdit
        ORDER BY nama_kolam ASC
    ");
} else {
    $kolamPilihan = $kolamAktif;
}


// =====================================
// PROSES SIMPAN DAN EDIT
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int) ($_POST['id_kolam'] ?? 0);
    $idPakan = (int) ($_POST['id_pakan'] ?? 0);
    $tanggal = trim($_POST['tanggal_pemberian'] ?? '');
    $jumlahPakan = (float) ($_POST['jumlah_pakan'] ?? 0);

    $idUser = (int) ($_SESSION['id_user'] ?? 0);

    // Validasi tanggal
    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (
        $idKolam <= 0 ||
        $idPakan <= 0 ||
        $jumlahPakan <= 0 ||
        $idUser <= 0 ||
        !$tanggalValid ||
        $tanggalValid->format('Y-m-d') !== $tanggal
    ) {
        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=pemberian-pakan" . ($idEdit ? "&edit=$idEdit" : "") . "';
        </script>";
        exit;
    }

    // Pastikan kolam tersedia
    $kolamDipilih = $db->get("kolam", [
        'id_kolam' => $idKolam
    ]);

    if (
        !$kolamDipilih ||
        (
            $kolamDipilih['status'] !== 'aktif' &&
            (!$dataEdit || $idKolam !== (int) $dataEdit['id_kolam'])
        )
    ) {
        echo "<script>
            alert('Kolam tidak tersedia atau sudah nonaktif!');
            window.location.href='./?page=pemberian-pakan" . ($idEdit ? "&edit=$idEdit" : "") . "';
        </script>";
        exit;
    }

    // Ambil data pakan yang dipilih
    $pakanBaru = $db->get("pakan", [
        'id_pakan' => $idPakan
    ]);

    if (!$pakanBaru) {
        echo "<script>
            alert('Data pakan tidak ditemukan!');
            window.location.href='./?page=pemberian-pakan" . ($idEdit ? "&edit=$idEdit" : "") . "';
        </script>";
        exit;
    }

    // =====================================
    // JIKA EDIT DATA
    // =====================================

    if ($dataEdit) {

        $idPakanLama = (int) $dataEdit['id_pakan'];
        $jumlahLama = (float) $dataEdit['jumlah_pakan'];

        $pakanLama = $db->get("pakan", [
            'id_pakan' => $idPakanLama
        ]);

        if (!$pakanLama) {
            echo "<script>
                alert('Data pakan sebelumnya tidak ditemukan!');
                window.location.href='./?page=pemberian-pakan';
            </script>";
            exit;
        }

        // Stok lama dikembalikan terlebih dahulu.
        // Jika pakannya sama, stok lama ikut diperhitungkan.
        $stokTersedia = (float) $pakanBaru['stok'];

        if ($idPakanLama === $idPakan) {
            $stokTersedia += $jumlahLama;
        }

        if ($stokTersedia < $jumlahPakan) {
            echo "<script>
                alert('Stok pakan tidak mencukupi!');
                window.location.href='./?page=pemberian-pakan&edit=$idEdit';
            </script>";
            exit;
        }

        try {

            $db->beginTransaction();

            // Kembalikan stok pakan sebelumnya
            $stokLamaSekarang = (float) $pakanLama['stok'] + $jumlahLama;

            $hasilLama = $db->save("pakan", [
                'stok' => $stokLamaSekarang
            ], [
                'id_pakan' => $idPakanLama
            ]);

            if (!$hasilLama) {
                throw new Exception("Gagal mengembalikan stok pakan lama.");
            }

            // Kurangi stok pakan yang baru dipilih
            $stokBaruSekarang = (float) $pakanBaru['stok'];

            if ($idPakanLama === $idPakan) {
                $stokBaruSekarang += $jumlahLama;
            }

            $stokBaruSekarang -= $jumlahPakan;

            $hasilStok = $db->save("pakan", [
                'stok' => $stokBaruSekarang
            ], [
                'id_pakan' => $idPakan
            ]);

            if (!$hasilStok) {
                throw new Exception("Gagal memperbarui stok pakan.");
            }

            // Update riwayat pemberian pakan
            $hasilUpdate = $db->save("pemberian_pakan", [
                'id_kolam' => $idKolam,
                'id_pakan' => $idPakan,
                'tanggal_pemberian' => $tanggal,
                'jumlah_pakan' => $jumlahPakan
            ], [
                'id_pemberian' => $idEdit
            ]);

            if (!$hasilUpdate) {
                throw new Exception("Gagal memperbarui data pemberian pakan.");
            }

            $db->commit();

            echo "<script>
                alert('Data pemberian pakan berhasil diperbarui!');
                window.location.href='./?page=pemberian-pakan';
            </script>";

        } catch (Throwable $e) {

            $db->rollBack();

            echo "<script>
                alert('Data gagal diperbarui! Silakan coba kembali.');
                window.location.href='./?page=pemberian-pakan&edit=$idEdit';
            </script>";
        }

        exit;
    }


    // =====================================
    // JIKA TAMBAH DATA BARU
    // =====================================

    if ((float) $pakanBaru['stok'] < $jumlahPakan) {
        echo "<script>
            alert('Stok pakan tidak mencukupi!');
            window.location.href='./?page=pemberian-pakan';
        </script>";
        exit;
    }

    try {

        $db->beginTransaction();

        // Kurangi stok pakan
        $stokSekarang = (float) $pakanBaru['stok'] - $jumlahPakan;

        $hasilStok = $db->save("pakan", [
            'stok' => $stokSekarang
        ], [
            'id_pakan' => $idPakan
        ]);

        if (!$hasilStok) {
            throw new Exception("Gagal mengurangi stok pakan.");
        }

        // Simpan pemberian pakan
        $hasilInsert = $db->insert("pemberian_pakan", [
            'id_kolam' => $idKolam,
            'id_pakan' => $idPakan,
            'id_user' => $idUser,
            'tanggal_pemberian' => $tanggal,
            'jumlah_pakan' => $jumlahPakan
        ]);

        if (!$hasilInsert) {
            throw new Exception("Gagal menyimpan pemberian pakan.");
        }

        $db->commit();

        echo "<script>
            alert('Pemberian pakan berhasil disimpan!');
            window.location.href='./?page=pemberian-pakan';
        </script>";

    } catch (Throwable $e) {

        $db->rollBack();

        echo "<script>
            alert('Pemberian pakan gagal disimpan! Silakan coba kembali.');
            window.location.href='./?page=pemberian-pakan';
        </script>";
    }

    exit;
}


// =====================================
// AMBIL RIWAYAT PEMBERIAN PAKAN
// =====================================

$riwayat = $db->sql("
    SELECT
        pp.*,
        k.nama_kolam,
        p.nama_pakan,
        p.satuan,
        u.name AS nama_petugas
    FROM pemberian_pakan pp
    LEFT JOIN kolam k ON pp.id_kolam = k.id_kolam
    LEFT JOIN pakan p ON pp.id_pakan = p.id_pakan
    LEFT JOIN users u ON pp.id_user = u.id_user
    ORDER BY pp.tanggal_pemberian DESC, pp.id_pemberian DESC
");

if (!is_array($riwayat)) {
    $riwayat = [];
}


// =====================================
// RINGKASAN DATA
// =====================================

$totalPemberian = count($riwayat);
$totalPakan = 0;
$totalKolam = [];

foreach ($riwayat as $r) {
    $totalPakan += (float) $r['jumlah_pakan'];
    $totalKolam[$r['id_kolam']] = true;
}

$totalKolamDigunakan = count($totalKolam);

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Pemberian Pakan</h3>
            <p class="text-secondary">
                Kelola pemberian pakan untuk setiap kolam budidaya ikan.
            </p>
        </div>
    </div>


    <!-- RINGKASAN -->
    <div class="row">

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-primary">
                    <i class="bi bi-clipboard-check"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Pemberian</span>
                    <span class="info-box-number">
                        <?= $totalPemberian ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-success">
                    <i class="bi bi-box-seam"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Total Pakan Diberikan</span>
                    <span class="info-box-number">
                        <?= number_format($totalPakan, 2, ',', '.') ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-info">
                    <i class="bi bi-water"></i>
                </span>

                <div class="info-box-content">
                    <span class="info-box-text">Kolam Digunakan</span>
                    <span class="info-box-number">
                        <?= $totalKolamDigunakan ?>
                    </span>
                </div>
            </div>
        </div>

    </div>


    <!-- FORM PEMBERIAN PAKAN -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-<?= $dataEdit ? 'pencil-square' : 'plus-circle' ?> text-primary me-2"></i>
                <?= $dataEdit ? 'Edit Pemberian Pakan' : 'Form Pemberian Pakan' ?>
            </h3>
        </div>

        <form method="POST" action="./?page=pemberian-pakan<?= $dataEdit ? '&edit=' . $idEdit : '' ?>">

            <div class="card-body">

                <div class="row">

                    <!-- KOLOM -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Pilih Kolam
                        </label>

                        <select name="id_kolam" class="form-select" required>
                            <option value="">-- Pilih Kolam --</option>

                            <?php foreach ($kolamPilihan as $k): ?>
                                <option
                                    value="<?= $k['id_kolam'] ?>"
                                    <?= ($dataEdit && (int) $dataEdit['id_kolam'] === (int) $k['id_kolam']) ? 'selected' : '' ?>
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

                        <select name="id_pakan" class="form-select" required>
                            <option value="">-- Pilih Pakan --</option>

                            <?php foreach ($daftarPakan as $p): ?>
                                <option
                                    value="<?= $p['id_pakan'] ?>"
                                    <?= ($dataEdit && (int) $dataEdit['id_pakan'] === (int) $p['id_pakan']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($p['nama_pakan']) ?>
                                    (Stok: <?= number_format((float) $p['stok'], 2, ',', '.') ?>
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
                            value="<?= htmlspecialchars($dataEdit['tanggal_pemberian'] ?? date('Y-m-d')) ?>"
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
                            value="<?= htmlspecialchars($dataEdit['jumlah_pakan'] ?? '') ?>"
                            placeholder="Masukkan jumlah pakan"
                            required
                        >
                    </div>

                </div>

            </div>


            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <?php if ($dataEdit): ?>

                    <a href="./?page=pemberian-pakan" class="btn btn-secondary">
                        <i class="bi bi-x-circle me-1"></i>
                        Batal Edit
                    </a>

                <?php endif; ?>

                <button type="submit" name="simpan" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>
                    <?= $dataEdit ? 'Simpan Perubahan' : 'Simpan Pemberian' ?>
                </button>

            </div>

        </form>

    </div>


    <!-- RIWAYAT PEMBERIAN PAKAN -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-clock-history text-primary me-2"></i>
                Riwayat Pemberian Pakan
            </h3>
        </div>

        <div class="card-body">

            <!-- PENCARIAN -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <input
                        type="text"
                        id="cariPemberian"
                        class="form-control"
                        placeholder="Cari kolam, pakan, atau petugas..."
                    >
                </div>
            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th>Kolam</th>
                            <th>Nama Pakan</th>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                            <th>Petugas</th>
                            <th width="12%">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tabelPemberian">

                        <?php if (count($riwayat) > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($riwayat as $r): ?>

                                <tr class="baris-pemberian">

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_kolam'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_pakan'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($r['tanggal_pemberian'])) ?>
                                    </td>

                                    <td>
                                        <?= number_format((float) $r['jumlah_pakan'], 2, ',', '.') ?>
                                        <?= htmlspecialchars($r['satuan'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($r['nama_petugas'] ?? '-') ?>
                                    </td>

                                    <td class="text-center">

                                        <a
                                            href="./?page=pemberian-pakan&edit=<?= $r['id_pemberian'] ?>"
                                            class="btn btn-sm btn-warning"
                                            title="Edit"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr id="tidakAdaData">
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Belum ada data pemberian pakan.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <tr id="tidakDitemukan" style="display:none;">
                            <td colspan="7" class="text-center text-secondary">
                                Data tidak ditemukan.
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- =====================================
     JAVASCRIPT PENCARIAN
===================================== -->

<script>
document.getElementById('cariPemberian').addEventListener('keyup', function () {

    let keyword = this.value.toLowerCase();

    let baris = document.querySelectorAll('.baris-pemberian');
    let ditemukan = 0;

    baris.forEach(function (row) {

        let teks = row.innerText.toLowerCase();

        if (teks.includes(keyword)) {
            row.style.display = '';
            ditemukan++;
        } else {
            row.style.display = 'none';
        }

    });

    let tidakDitemukan = document.getElementById('tidakDitemukan');

    if (tidakDitemukan) {
        tidakDitemukan.style.display =
            ditemukan === 0 && baris.length > 0 ? '' : 'none';
    }

});
</script>
