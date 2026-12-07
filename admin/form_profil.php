
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['pemilik'])) {
    echo "<script>alert('Silakan login terlebih dahulu!'); window.location='../index.php';</script>";
    exit;
}

if (!isset($db)) {
    require_once __DIR__ . '/../config.php';
    $db = new Database();
}

$idUser = (int) $_SESSION['id_user'];

$data = $db->get('users', [
    'id_user' => $idUser
]);

if (!$data || $data['role'] !== 'pemilik') {
    echo "<div class='alert alert-danger'>Data pemilik tidak ditemukan!</div>";
    return;
}

$pesan = '';
$tipePesan = 'danger';

$folderFoto = __DIR__ . '/../uploads/profil/';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $tanggalLahir = trim($_POST['tanggal_lahir'] ?? '');

    if ($nama === '') {
        $pesan = 'Nama pemilik wajib diisi!';
    } elseif ($tanggalLahir !== '' && !DateTime::createFromFormat('Y-m-d', $tanggalLahir)) {
        $pesan = 'Format tanggal lahir tidak valid!';
    } else {

        $fotoBaru = '';
        $uploadBerhasil = true;

        // Proses upload foto jika ada
        if (
            isset($_FILES['foto_profil']) &&
            $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
                $pesan = 'Terjadi kesalahan saat mengupload foto!';
                $uploadBerhasil = false;

            } elseif ($_FILES['foto_profil']['size'] > 10 * 1024 * 1024) {
                $pesan = 'Ukuran foto maksimal 10 MB!';
                $uploadBerhasil = false;

            } else {

                $infoGambar = getimagesize($_FILES['foto_profil']['tmp_name']);

                $mimeDiizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                $mime = $infoGambar['mime'] ?? '';

                if (!$infoGambar || !isset($mimeDiizinkan[$mime])) {
                    $pesan = 'Foto harus berformat JPG, PNG, atau WEBP!';
                    $uploadBerhasil = false;

                } else {

                    if (!is_dir($folderFoto)) {
                        mkdir($folderFoto, 0755, true);
                    }

                    $namaFile = bin2hex(random_bytes(16)) . '.' . $mimeDiizinkan[$mime];

                    if (move_uploaded_file(
                        $_FILES['foto_profil']['tmp_name'],
                        $folderFoto . $namaFile
                    )) {
                        $fotoBaru = $namaFile;
                    } else {
                        $pesan = 'Gagal menyimpan foto profil!';
                        $uploadBerhasil = false;
                    }
                }
            }
        }

        if ($uploadBerhasil) {

            $update = [
                'nama' => $nama,
                'alamat' => $alamat !== '' ? $alamat : null,
                'tanggal_lahir' => $tanggalLahir !== '' ? $tanggalLahir : null
            ];

            if ($fotoBaru !== '') {
                $update['foto_profil'] = $fotoBaru;
            }

            $hasil = $db->save('users', $update, [
                'id_user' => $idUser
            ]);

            if ($hasil !== false) {

                // Perbarui session nama
                $_SESSION['nama'] = $nama;

                // Hapus foto lama setelah foto baru berhasil disimpan
                if ($fotoBaru !== '' && !empty($data['foto_profil'])) {
                    $fotoLama = $folderFoto . basename($data['foto_profil']);

                    if (is_file($fotoLama)) {
                        unlink($fotoLama);
                    }
                }

                echo "<script>
                    alert('Profil berhasil diperbarui!');
                    window.location='index.php?page=profil';
                </script>";
                exit;

            } else {

                // Hapus foto baru jika penyimpanan database gagal
                if ($fotoBaru !== '' && is_file($folderFoto . $fotoBaru)) {
                    unlink($folderFoto . $fotoBaru);
                }

                $pesan = 'Gagal memperbarui profil!';
            }
        }
    }

    // Ambil kembali data jika validasi gagal
    $data['nama'] = $nama;
    $data['alamat'] = $alamat;
    $data['tanggal_lahir'] = $tanggalLahir;
}

$foto = !empty($data['foto_profil'])
    ? '../uploads/profil/' . rawurlencode($data['foto_profil'])
    : '../assest/img/user2-160x160.jpg';
?>

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-12">
            <h3>Edit Profil</h3>
            <p class="text-muted">Perbarui informasi pribadi pemilik.</p>
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= $tipePesan ?> alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card card-primary card-outline">

        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-person-gear me-2"></i>
                Form Edit Profil
            </h5>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="card-body">

                <div class="row">

                    <div class="col-md-4 text-center mb-4">

                        <img
                            src="<?= htmlspecialchars($foto) ?>"
                            id="previewFoto"
                            class="rounded-circle mb-3"
                            style="width:160px;height:160px;object-fit:cover;"
                            alt="Foto Profil"
                        >

                        <div>
                            <label for="foto_profil" class="form-label fw-bold">
                                Foto Profil
                            </label>

                            <input
                                type="file"
                                name="foto_profil"
                                id="foto_profil"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <small class="text-muted">
                                JPG, PNG, WEBP. Maksimal 10 MB.
                            </small>
                        </div>

                    </div>

                    <div class="col-md-8">

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Nama Pemilik
                            </label>

                            <input
                                type="text"
                                name="nama"
                                class="form-control"
                                placeholder="Masukkan nama pemilik"
                                value="<?= htmlspecialchars($data['nama']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= htmlspecialchars($data['user']) ?>"
                                readonly
                            >

                            <small class="text-muted">
                                Username dapat diubah melalui menu Ubah Username.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Alamat
                            </label>

                            <textarea
                                name="alamat"
                                class="form-control"
                                rows="3"
                                placeholder="Masukkan alamat lengkap"
                            ><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Tanggal Lahir
                            </label>

                            <input
                                type="date"
                                name="tanggal_lahir"
                                class="form-control"
                                value="<?= htmlspecialchars($data['tanggal_lahir'] ?? '') ?>"
                            >
                        </div>

                    </div>

                </div>

            </div>

            <div class="card-footer d-flex justify-content-between">

                <a href="index.php?page=profil" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

<script>
document.getElementById('foto_profil').addEventListener('change', function(event) {
    const file = event.target.files[0];

    if (file) {
        document.getElementById('previewFoto').src =
            URL.createObjectURL(file);
    }
});
</script>
