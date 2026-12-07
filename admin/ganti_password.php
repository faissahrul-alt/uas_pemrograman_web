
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

    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($passwordLama === '' || $passwordBaru === '' || $konfirmasi === '') {

        $pesan = 'Semua kolom password wajib diisi!';

    } elseif (md5($passwordLama) !== $data['pass']) {

        $pesan = 'Password lama yang Anda masukkan salah!';

    } elseif (strlen($passwordBaru) < 8) {

        $pesan = 'Password baru minimal 8 karakter!';

    } elseif ($passwordBaru !== $konfirmasi) {

        $pesan = 'Konfirmasi password baru tidak cocok!';

    } elseif ($passwordBaru === $passwordLama) {

        $pesan = 'Password baru tidak boleh sama dengan password lama!';

    } else {

        // Sesuaikan dengan sistem login saat ini
        $passwordHash = md5($passwordBaru);

        $hasil = $db->save('users', [
            'pass' => $passwordHash
        ], [
            'id_user' => $idUser
        ]);

        if ($hasil !== false) {

            echo "<script>
                alert('Password berhasil diperbarui! Silakan login kembali.');
                window.location='../logout.php';
            </script>";
            exit;

        } else {

            $pesan = 'Gagal memperbarui password!';
        }
    }
}
?>

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-12">
            <h3>Ganti Password</h3>
            <p class="text-muted">
                Ubah password akun pemilik untuk menjaga keamanan akun.
            </p>
        </div>
    </div>

    <div class="row justify-content-center">

        <div class="col-md-7">

            <div class="card card-primary card-outline">

                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-shield-lock me-2"></i>
                        Form Ganti Password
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
                                Password Lama
                            </label>

                            <input
                                type="password"
                                name="password_lama"
                                class="form-control"
                                placeholder="Masukkan password lama"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Password Baru
                            </label>

                            <input
                                type="password"
                                name="password_baru"
                                class="form-control"
                                placeholder="Masukkan password baru"
                                minlength="8"
                                required
                            >

                            <small class="text-muted">
                                Minimal 8 karakter.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Konfirmasi Password Baru
                            </label>

                            <input
                                type="password"
                                name="konfirmasi_password"
                                class="form-control"
                                placeholder="Ulangi password baru"
                                minlength="8"
                                required
                            >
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
                            <i class="bi bi-shield-check me-1"></i>
                            Simpan Password
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>
