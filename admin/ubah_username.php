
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    $usernameBaru = trim($_POST['username'] ?? '');

    if ($usernameBaru === '') {
        $pesan = 'Username wajib diisi!';

    } elseif (strlen($usernameBaru) < 3) {
        $pesan = 'Username minimal 3 karakter!';

    } elseif (strlen($usernameBaru) > 30) {
        $pesan = 'Username maksimal 30 karakter!';

    } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $usernameBaru)) {
        $pesan = 'Username hanya boleh menggunakan huruf, angka, titik, strip, dan underscore!';

    } else {

        // Periksa apakah username sudah digunakan
        $cek = $db->get('users', [
            'user' => $usernameBaru
        ]);

        if ($cek && (int)$cek['id_user'] !== $idUser) {
            $pesan = 'Username sudah digunakan! Silakan pilih username lain.';

        } else {

            $hasil = $db->save('users', [
                'user' => $usernameBaru
            ], [
                'id_user' => $idUser
            ]);

            if ($hasil !== false) {

                // Perbarui session username
                $_SESSION['user'] = $usernameBaru;

                echo "<script>
                    alert('Username berhasil diperbarui!');
                    window.location='index.php?page=profil';
                </script>";
                exit;

            } else {
                $pesan = 'Gagal memperbarui username!';
            }
        }
    }
}
?>

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-12">
            <h3>Ubah Username</h3>
            <p class="text-muted">
                Ganti username akun pemilik Anda.
            </p>
        </div>
    </div>

    <div class="row justify-content-center">

        <div class="col-md-7">

            <div class="card card-primary card-outline">

                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-person-fill-gear me-2"></i>
                        Form Ubah Username
                    </h5>
                </div>

                <form method="POST">

                    <div class="card-body">

                        <?php if ($pesan !== ''): ?>
                            <div class="alert alert-<?= $tipePesan ?>">
                                <?= htmlspecialchars($pesan) ?>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Username Saat Ini
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= htmlspecialchars($data['user']) ?>"
                                readonly
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Username Baru
                            </label>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                placeholder="Masukkan username baru"
                                minlength="3"
                                maxlength="30"
                                required
                            >

                            <small class="text-muted">
                                Minimal 3 karakter dan maksimal 30 karakter.
                            </small>
                        </div>

                    </div>

                    <div class="card-footer d-flex justify-content-between">

                        <a href="index.php?page=profil"
                           class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali
                        </a>

                        <button type="submit"
                                name="simpan"
                                class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Username
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
