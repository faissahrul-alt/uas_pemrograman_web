
<?php

// =====================================
// CEK HAK AKSES PETUGAS
// =====================================

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    echo "<script>
        alert('Akses ditolak!');
        window.location.href = './?page=dashboard';
    </script>";
    exit;
}


// =====================================
// SINKRONISASI STATUS PENEBARAN
// =====================================

// Memeriksa penebaran aktif yang ikannya sudah habis

$cekPenebaran = $db->sql("
    SELECT
        p.id_penebaran,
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
        ), 0) AS total_mati

    FROM penebaran p
    WHERE p.status_penebaran = 'aktif'
");

if (is_array($cekPenebaran)) {

    foreach ($cekPenebaran as $data) {

        $totalKeluar =
            (int)$data['total_panen'] +
            (int)$data['total_mati'];

        if ($totalKeluar >= (int)$data['jumlah_bibit']) {

            $db->save(
                "penebaran",
                ['status_penebaran' => 'selesai'],
                ['id_penebaran' => (int)$data['id_penebaran']]
            );

        }
    }
}


// =====================================
// MENGAMBIL PENEBARAN YANG MASIH ADA IKAN
// =====================================

$penebaran = $db->sql("
    SELECT
        p.id_penebaran,
        p.id_kolam,
        p.jumlah_bibit,
        p.tanggal_tebar,
        k.nama_kolam,
        j.nama_ikan,

        (
            p.jumlah_bibit

            - COALESCE((
                SELECT SUM(pa.jumlah_panen)
                FROM panen pa
                WHERE pa.id_penebaran = p.id_penebaran
            ), 0)

            - COALESCE((
                SELECT SUM(m.jumlah_mati)
                FROM kematian_kolam m
                WHERE m.id_penebaran = p.id_penebaran
            ), 0)

        ) AS jumlah_tersisa

    FROM penebaran p

    INNER JOIN kolam k
        ON p.id_kolam = k.id_kolam

    INNER JOIN jenis_ikan j
        ON p.id_jenis = j.id_jenis

    WHERE
        p.status_penebaran = 'aktif'
        AND k.status = 'aktif'

        AND (
            p.jumlah_bibit

            - COALESCE((
                SELECT SUM(pa.jumlah_panen)
                FROM panen pa
                WHERE pa.id_penebaran = p.id_penebaran
            ), 0)

            - COALESCE((
                SELECT SUM(m.jumlah_mati)
                FROM kematian_kolam m
                WHERE m.id_penebaran = p.id_penebaran
            ), 0)

        ) > 0

    ORDER BY p.tanggal_tebar DESC
");

if (!is_array($penebaran)) {
    $penebaran = [];
}


// =====================================
// PROSES TAMBAH KEMATIAN IKAN
// =====================================

if (isset($_POST['simpan'])) {

    $idPenebaran = (int)($_POST['id_penebaran'] ?? 0);
    $tanggal = trim($_POST['tanggal'] ?? '');
    $jumlahMati = (int)($_POST['jumlah_mati'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $idUser = (int)($_SESSION['id_user'] ?? 0);


    // =====================================
    // VALIDASI TANGGAL
    // =====================================

    $tanggalValid = false;

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {

        $bagianTanggal = explode('-', $tanggal);

        $tanggalValid = checkdate(
            (int)$bagianTanggal[1],
            (int)$bagianTanggal[2],
            (int)$bagianTanggal[0]
        );
    }


    // =====================================
    // VALIDASI INPUT
    // =====================================

    if (
        $idPenebaran <= 0 ||
        !$tanggalValid ||
        $jumlahMati <= 0 ||
        $keterangan === '' ||
        $idUser <= 0
    ) {

        echo "<script>
            alert('Data kematian ikan tidak valid!');
            window.location.href='./?page=tambah-kematian-ikan';
        </script>";

        exit;
    }


    // =====================================
    // PROSES SIMPAN DENGAN TRANSAKSI
    // =====================================

    try {

        $db->beginTransaction();


        // =====================================
        // AMBIL DATA PENEBARAN
        // =====================================

        $dataPenebaran = $db->get("penebaran", [
            'id_penebaran' => $idPenebaran
        ]);

        if (
            !$dataPenebaran ||
            $dataPenebaran['status_penebaran'] !== 'aktif'
        ) {

            throw new Exception(
                "Penebaran tidak ditemukan atau sudah selesai!"
            );
        }


        // =====================================
        // PASTIKAN KOLAM MASIH AKTIF
        // =====================================

        $dataKolam = $db->get("kolam", [
            'id_kolam' => (int)$dataPenebaran['id_kolam'],
            'status' => 'aktif'
        ]);

        if (!$dataKolam) {

            throw new Exception(
                "Kolam sudah tidak aktif!"
            );
        }


        // =====================================
        // HITUNG SISA IKAN TERBARU
        // =====================================

        $rekap = $db->sql("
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
                ), 0) AS total_mati

            FROM penebaran p

            WHERE p.id_penebaran = $idPenebaran
        ");

        if (empty($rekap)) {

            throw new Exception(
                "Data penebaran tidak ditemukan!"
            );
        }


        $jumlahBibit = (int)$rekap[0]['jumlah_bibit'];
        $totalPanen = (int)$rekap[0]['total_panen'];
        $totalMatiLama = (int)$rekap[0]['total_mati'];

        $sisaIkan = $jumlahBibit - $totalPanen - $totalMatiLama;


        // =====================================
        // CEK JUMLAH KEMATIAN
        // =====================================

        if ($sisaIkan <= 0) {

            throw new Exception(
                "Ikan pada penebaran ini sudah habis!"
            );
        }

        if ($jumlahMati > $sisaIkan) {

            throw new Exception(
                "Jumlah ikan mati melebihi sisa ikan! Sisa ikan saat ini: "
                . number_format($sisaIkan) . " ekor."
            );
        }


        // =====================================
        // SIMPAN DATA KEMATIAN
        // =====================================

        $hasil = $db->insert("kematian_kolam", [

            'id_kolam' => (int)$dataPenebaran['id_kolam'],
            'id_penebaran' => $idPenebaran,
            'id_user' => $idUser,
            'tanggal' => $tanggal,
            'jumlah_mati' => $jumlahMati,
            'keterangan' => $keterangan

        ]);

        if (!$hasil) {

            throw new Exception(
                "Gagal menyimpan data kematian ikan!"
            );
        }


        // =====================================
        // HITUNG ULANG SISA IKAN
        // =====================================

        $totalKeluar =
            $totalPanen +
            $totalMatiLama +
            $jumlahMati;

        $statusBaru = ($totalKeluar >= $jumlahBibit)
            ? 'selesai'
            : 'aktif';


        // =====================================
        // UPDATE STATUS PENEBARAN
        // =====================================

        $hasilStatus = $db->save(
            "penebaran",
            ['status_penebaran' => $statusBaru],
            ['id_penebaran' => $idPenebaran]
        );

        if (!$hasilStatus) {

            throw new Exception(
                "Gagal memperbarui status penebaran!"
            );
        }


        // =====================================
        // SIMPAN TRANSAKSI
        // =====================================

        $db->commit();


        echo "<script>
            alert('Data kematian ikan berhasil ditambahkan!');
            window.location.href='./?page=kematian-ikan';
        </script>";

        exit;


    } catch (Exception $e) {

        $db->rollBack();

        echo "<script>
            alert(" . json_encode($e->getMessage()) . ");
            window.location.href='./?page=tambah-kematian-ikan';
        </script>";

        exit;
    }
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Kematian Ikan</h3>

            <p class="text-secondary">
                Tambahkan catatan kematian ikan berdasarkan data penebaran.
            </p>

        </div>
    </div>


    <!-- FORM TAMBAH -->
    <div class="row">

        <div class="col-lg-8 col-md-10">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">
                        <i class="bi bi-plus-circle me-2 text-success"></i>
                        Form Kematian Ikan
                    </h3>

                </div>


                <form action="./?page=tambah-kematian-ikan" method="POST">

                    <div class="card-body">

                        <!-- PILIH PENEBARAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Kolam - Jenis Ikan
                            </label>

                            <select
                                name="id_penebaran"
                                class="form-select"
                                required
                                <?= empty($penebaran) ? 'disabled' : '' ?>
                            >

                                <option value="">
                                    -- Pilih Penebaran --
                                </option>

                                <?php foreach ($penebaran as $data): ?>

                                    <option value="<?= (int)$data['id_penebaran'] ?>">

                                        <?= htmlspecialchars($data['nama_kolam']) ?>
                                        -
                                        <?= htmlspecialchars($data['nama_ikan']) ?>

                                        (Sisa:
                                        <?= number_format((int)$data['jumlah_tersisa']) ?>
                                        ekor)

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (empty($penebaran)): ?>

                                <small class="text-danger">
                                    Tidak ada penebaran yang masih memiliki ikan tersisa.
                                </small>

                            <?php else: ?>

                                <small class="text-secondary">
                                    Hanya penebaran yang masih memiliki ikan tersisa yang ditampilkan.
                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- TANGGAL KEMATIAN -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Tanggal Kematian
                            </label>

                            <input
                                type="date"
                                name="tanggal"
                                class="form-control"
                                value="<?= date('Y-m-d') ?>"
                                required
                            >

                        </div>


                        <!-- JUMLAH IKAN MATI -->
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
                                placeholder="Masukkan jumlah ikan mati"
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
                                placeholder="Masukkan keterangan kematian ikan..."
                                required
                            ></textarea>

                        </div>

                    </div>


                    <!-- TOMBOL -->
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
