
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
// MENGAMBIL ID KONDISI KOLAM
// =====================================

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    echo "<script>
        alert('ID kondisi kolam tidak valid!');
        window.location.href = './?page=kondisi-kolam';
    </script>";
    exit;
}

$dataKondisi = $db->sql("
    SELECT *
    FROM kondisi_kolam
    WHERE id_kondisi = $id
");

if (empty($dataKondisi)) {
    echo "<script>
        alert('Data kondisi kolam tidak ditemukan!');
        window.location.href = './?page=kondisi-kolam';
    </script>";
    exit;
}

$dataKondisi = $dataKondisi[0];


// =====================================
// MENGAMBIL DATA KOLAM
// =====================================

$idKolamLama = (int)$dataKondisi['id_kolam'];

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
// VARIABEL FORM
// =====================================

$pesan = '';

$idKolam = $dataKondisi['id_kolam'];
$tanggal = $dataKondisi['tanggal'];
$kondisi = $dataKondisi['kondisi_kolam'];
$keterangan = $dataKondisi['keterangan'];


// =====================================
// PROSES EDIT KONDISI KOLAM
// =====================================

if (isset($_POST['simpan'])) {

    $idKolam = (int)($_POST['id_kolam'] ?? 0);
    $tanggal = trim($_POST['tanggal'] ?? '');
    $kondisi = trim($_POST['kondisi_kolam'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $namaFotoBaru = null;


    // =====================================
    // VALIDASI INPUT
    // =====================================

    if (
        $idKolam <= 0 ||
        $tanggal === '' ||
        $kondisi === ''
    ) {

        $pesan = 'Kolam, tanggal, dan kondisi kolam wajib diisi.';

    } elseif (!in_array($kondisi, ['Baik', 'Perlu Perhatian', 'Buruk'], true)) {

        $pesan = 'Pilihan kondisi kolam tidak valid.';

    } elseif (
        DateTime::createFromFormat('Y-m-d', $tanggal) === false ||
        DateTime::createFromFormat('Y-m-d', $tanggal)->format('Y-m-d') !== $tanggal
    ) {

        $pesan = 'Format tanggal tidak valid.';

    } else {

        // =====================================
        // CEK KOLAM
        // =====================================

        $cekKolam = $db->sql("
            SELECT id_kolam
            FROM kolam
            WHERE id_kolam = $idKolam
            AND (status = 'aktif' OR id_kolam = $idKolamLama)
        ");

        if (empty($cekKolam)) {

            $pesan = 'Kolam tidak ditemukan atau tidak dapat dipilih.';

        } else {

            // =====================================
            // PROSES UPLOAD FOTO BARU
            // =====================================

            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {

                    $pesan = 'Foto gagal diunggah.';

                } elseif ($_FILES['foto']['size'] > 3 * 1024 * 1024) {

                    $pesan = 'Ukuran foto maksimal 3 MB.';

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

                        if (!is_dir($folderUpload)) {
                            mkdir($folderUpload, 0777, true);
                        }

                        $namaFile = 'kondisi_' . uniqid() . '.' . $daftarMime[$mime];

                        if (move_uploaded_file(
                            $fileTmp,
                            $folderUpload . $namaFile
                        )) {

                            $namaFotoBaru = 'uploads/kondisi-kolam/' . $namaFile;

                        } else {

                            $pesan = 'Foto gagal disimpan.';

                        }
                    }
                }
            }


            // =====================================
            // SIMPAN PERUBAHAN
            // =====================================

            if ($pesan === '') {

                $fotoLama = $dataKondisi['foto'];

                $fotoAkhir = $namaFotoBaru ?? $fotoLama;

                $dataUpdate = [
                    'id_kolam'      => $idKolam,
                    'tanggal'       => $tanggal,
                    'kondisi_kolam' => $kondisi,
                    'keterangan'    => $keterangan,
                    'foto'          => $fotoAkhir
                ];


                // =====================================
                // CEK PERUBAHAN DATA
                // =====================================

                $adaPerubahan = false;

                foreach ($dataUpdate as $field => $value) {

                    if (
                        (string)($dataKondisi[$field] ?? '') !==
                        (string)($value ?? '')
                    ) {

                        $adaPerubahan = true;
                        break;
                    }
                }


                if (!$adaPerubahan) {

                    $hasil = 1;

                } else {

                    $hasil = $db->save(
                        'kondisi_kolam',
                        $dataUpdate,
                        ['id_kondisi' => $id]
                    );
                }


                // =====================================
                // HASIL UPDATE
                // =====================================

                if ($hasil == 1) {

                    // Hapus foto lama setelah update berhasil
                    if (
                        $namaFotoBaru !== null &&
                        !empty($fotoLama) &&
                        file_exists(__DIR__ . '/../' . $fotoLama)
                    ) {

                        unlink(__DIR__ . '/../' . $fotoLama);
                    }

                    echo "<script>
                        alert('Data kondisi kolam berhasil diperbarui!');
                        window.location.href = './?page=kondisi-kolam';
                    </script>";

                    exit;

                } else {

                    // Hapus foto baru jika update gagal
                    if (
                        $namaFotoBaru !== null &&
                        file_exists(__DIR__ . '/../' . $namaFotoBaru)
                    ) {

                        unlink(__DIR__ . '/../' . $namaFotoBaru);
                    }

                    $pesan = 'Data kondisi kolam gagal diperbarui.';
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

            <h3 class="fw-bold mb-1">Edit Kondisi Kolam</h3>

            <p class="text-secondary">
                Perbarui informasi pemeriksaan kondisi kolam budidaya ikan.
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
                        Form Edit Kondisi Kolam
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
                            >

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


                        <!-- KONDISI -->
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

                                <option value="Baik"
                                    <?= $kondisi === 'Baik' ? 'selected' : '' ?>>
                                    Baik
                                </option>

                                <option value="Perlu Perhatian"
                                    <?= $kondisi === 'Perlu Perhatian' ? 'selected' : '' ?>>
                                    Perlu Perhatian
                                </option>

                                <option value="Buruk"
                                    <?= $kondisi === 'Buruk' ? 'selected' : '' ?>>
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


                        <!-- FOTO LAMA -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Foto Saat Ini
                            </label>

                            <?php if (!empty($dataKondisi['foto'])): ?>

                                <div class="mb-2">

                                    <a
                                        href="../<?= htmlspecialchars($dataKondisi['foto']) ?>"
                                        target="_blank"
                                    >

                                        <img
                                            src="../<?= htmlspecialchars($dataKondisi['foto']) ?>"
                                            alt="Foto kondisi kolam"
                                            style="width:150px;height:110px;object-fit:cover;border-radius:6px;"
                                        >

                                    </a>

                                </div>

                            <?php else: ?>

                                <p class="text-secondary">
                                    Belum ada foto.
                                </p>

                            <?php endif; ?>

                        </div>


                        <!-- FOTO BARU -->
                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Ganti Foto
                            </label>

                            <input
                                type="file"
                                name="foto"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small class="text-secondary">
                                Kosongkan jika tidak ingin mengganti foto.
                                Format JPG, PNG, atau WEBP. Maksimal 3 MB.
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
