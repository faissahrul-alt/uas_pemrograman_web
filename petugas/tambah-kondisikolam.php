
<?php

// =====================================
// CEK ROLE PETUGAS
// =====================================

if (($_SESSION['role'] ?? '') !== 'petugas') {
    exit('Akses ditolak!');
}


// =====================================
// MENGAMBIL DATA KOLAM AKTIF
// =====================================

$kolam = $db->sql("
    SELECT id_kolam, nama_kolam
    FROM kolam
    WHERE status = 'aktif'
    ORDER BY nama_kolam ASC
");

if (!is_array($kolam)) {
    $kolam = [];
}


// =====================================
// VARIABEL FORM
// =====================================

$pesan = '';

$idKolam = '';
$tanggal = date('Y-m-d');
$kondisi = '';
$keterangan = '';


// =====================================
// PROSES TAMBAH KONDISI KOLAM
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $tanggal = trim($_POST['tanggal'] ?? '');
    $kondisi = trim($_POST['kondisi_kolam'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $idUser = (int)($_SESSION['id_user'] ?? 0);

    $namaFoto = null;


    // =====================================
    // VALIDASI INPUT
    // =====================================

    $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (
        $idKolam <= 0 ||
        $idUser <= 0 ||
        !$tanggalValid ||
        $tanggalValid->format('Y-m-d') !== $tanggal ||
        $kondisi === ''
    ) {

        $pesan = 'Kolam, tanggal, dan kondisi kolam wajib diisi dengan benar.';

    } elseif (!in_array($kondisi, ['Baik', 'Perlu Perhatian', 'Buruk'], true)) {

        $pesan = 'Pilihan kondisi kolam tidak valid.';

    } else {


        // =====================================
        // MEMASTIKAN KOLAM MASIH AKTIF
        // =====================================

        $cekKolam = $db->sql("
            SELECT id_kolam
            FROM kolam
            WHERE id_kolam = $idKolam
            AND status = 'aktif'
        ");

        if (!is_array($cekKolam) || empty($cekKolam)) {

            $pesan = 'Kolam tidak ditemukan atau sudah nonaktif.';

        } else {


            // =====================================
            // PROSES UPLOAD FOTO
            // =====================================

            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {

                    $pesan = 'Foto gagal diunggah.';

                } elseif ($_FILES['foto']['size'] > 10 * 1024 * 1024) {

                    $pesan = 'Ukuran foto maksimal 10 MB.';

                } else {

                    $fileTmp = $_FILES['foto']['tmp_name'];

                    $mime = mime_content_type($fileTmp);

                    $daftarMime = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($daftarMime[$mime])) {

                        $pesan = 'Format foto harus JPG, PNG, atau WEBP.';

                    } else {

                        $folderUpload = __DIR__ . '/../uploads/kondisi-kolam/';

                        if (
                            !is_dir($folderUpload) &&
                            !mkdir($folderUpload, 0777, true)
                        ) {

                            $pesan = 'Folder upload foto gagal dibuat.';

                        } else {

                            $namaFile = 'kondisi_' . uniqid() . '.' . $daftarMime[$mime];

                            if (move_uploaded_file(
                                $fileTmp,
                                $folderUpload . $namaFile
                            )) {

                                $namaFoto = 'uploads/kondisi-kolam/' . $namaFile;

                            } else {

                                $pesan = 'Foto gagal disimpan.';

                            }

                        }

                    }

                }

            }


            // =====================================
            // SIMPAN DATA KONDISI KOLAM
            // =====================================

            if ($pesan === '') {

                $data = [
                    'id_kolam'      => $idKolam,
                    'id_user'       => $idUser,
                    'tanggal'       => $tanggal,
                    'kondisi_kolam' => $kondisi,
                    'keterangan'    => $keterangan,
                    'foto'          => $namaFoto
                ];

                $hasil = $db->insert('kondisi_kolam', $data);


                if ($hasil == 1) {

                    echo "<script>
                        alert('Data kondisi kolam berhasil ditambahkan!');
                        window.location.href = './?page=kondisi-kolam';
                    </script>";

                    exit;

                } else {

                    // Hapus foto jika penyimpanan database gagal
                    if (
                        $namaFoto !== null &&
                        file_exists(__DIR__ . '/../' . $namaFoto)
                    ) {
                        unlink(__DIR__ . '/../' . $namaFoto);
                    }

                    $pesan = 'Data kondisi kolam gagal disimpan.';

                }

            }

        }

    }

}

?>


<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Kondisi Kolam</h3>

            <p class="text-secondary">
                Tambahkan informasi pemeriksaan kondisi kolam budidaya ikan.
            </p>

        </div>

    </div>


    <!-- FORM TAMBAH -->
    <div class="row">

        <div class="col-lg-8">

            <div class="card shadow-sm">

                <div class="card-header">

                    <h3 class="card-title fw-bold">

                        <i class="bi bi-clipboard-check me-2 text-primary"></i>
                        Form Tambah Kondisi Kolam

                    </h3>

                </div>


                <form method="POST" enctype="multipart/form-data">

                    <div class="card-body">

                        <?php if ($pesan !== ''): ?>

                            <div class="alert alert-danger">
                                <?= htmlspecialchars($pesan) ?>
                            </div>

                        <?php endif; ?>


                        <!-- NAMA KOLAM -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Nama Kolam
                            </label>

                            <select
                                name="id_kolam"
                                class="form-select"
                                required
                                <?= empty($kolam) ? 'disabled' : '' ?>
                            >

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

                            <?php if (empty($kolam)): ?>

                                <small class="text-danger">
                                    Tidak ada kolam aktif yang tersedia.
                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- TANGGAL -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Tanggal Pemeriksaan
                            </label>

                            <input
                                type="date"
                                name="tanggal"
                                class="form-control"
                                value="<?= htmlspecialchars($tanggal) ?>"
                                required
                            >

                        </div>


                        <!-- KONDISI KOLAM -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Kondisi Kolam
                            </label>

                            <select
                                name="kondisi_kolam"
                                class="form-select"
                                required
                            >

                                <option value="">-- Pilih Kondisi --</option>

                                <option
                                    value="Baik"
                                    <?= $kondisi === 'Baik' ? 'selected' : '' ?>
                                >
                                    Baik
                                </option>

                                <option
                                    value="Perlu Perhatian"
                                    <?= $kondisi === 'Perlu Perhatian' ? 'selected' : '' ?>
                                >
                                    Perlu Perhatian
                                </option>

                                <option
                                    value="Buruk"
                                    <?= $kondisi === 'Buruk' ? 'selected' : '' ?>
                                >
                                    Buruk
                                </option>

                            </select>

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
                                placeholder="Masukkan keterangan kondisi kolam..."
                            ><?= htmlspecialchars($keterangan) ?></textarea>

                        </div>


                        <!-- FOTO -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Foto Kondisi Kolam
                            </label>

                            <input
                                type="file"
                                name="foto"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small class="text-secondary">
                                Format JPG, PNG, atau WEBP. Maksimal 10 MB.
                            </small>

                        </div>

                    </div>


                    <!-- TOMBOL -->
                    <div class="card-footer d-flex justify-content-between">

                        <a
                            href="./?page=kondisi-kolam"
                            class="btn btn-secondary"
                        >

                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali

                        </a>


                        <button
                            type="submit"
                            name="simpan"
                            class="btn btn-success"
                            <?= empty($kolam) ? 'disabled' : '' ?>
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
