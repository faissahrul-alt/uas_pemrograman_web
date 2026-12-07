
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

if (!$data) {
    echo "<div class='alert alert-danger'>Data profil tidak ditemukan!</div>";
    return;
}

$foto = !empty($data['foto_profil'])
    ? '../uploads/profil/' . $data['foto_profil']
    : '../assest/img/user2-160x160.jpg';

$alamat = !empty($data['alamat']) ? $data['alamat'] : '-';

$tanggalLahir = !empty($data['tanggal_lahir'])
    ? date('d-m-Y', strtotime($data['tanggal_lahir']))
    : '-';
?>

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-12">
            <h3>Profil Saya</h3>
            <p class="text-muted">Informasi akun dan data pribadi pemilik.</p>
        </div>
    </div>

    <div class="row">

        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-body box-profile text-center">

                    <img
                        src="<?= htmlspecialchars($foto) ?>"
                        class="img-fluid rounded-circle mb-3"
                        style="width:150px;height:150px;object-fit:cover;"
                        alt="Foto Profil"
                    >

                    <h4 class="fw-bold">
                        <?= htmlspecialchars($data['nama']) ?>
                    </h4>

                    <p class="text-muted">
                        Pemilik
                    </p>

<a href="index.php?page=form-profil"
   class="btn btn-primary w-100 mb-2">
    <i class="bi bi-pencil-square me-1"></i>
    Edit Profil
</a>

<a href="index.php?page=ubah-username"
   class="btn btn-outline-primary w-100 mb-2">
    <i class="bi bi-person-fill-gear me-1"></i>
    Ubah Username
</a>

<a href="index.php?page=ganti-password"
   class="btn btn-outline-danger w-100">
    <i class="bi bi-shield-lock me-1"></i>
    Ganti Password
</a>

                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">

                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-person-vcard me-2"></i>
                        Informasi Pribadi
                    </h5>
                </div>

                <div class="card-body">

                    <div class="row mb-3">
                        <div class="col-sm-4 fw-bold">Nama Pemilik</div>
                        <div class="col-sm-8">
                            <?= htmlspecialchars($data['nama']) ?>
                        </div>
                    </div>

                    <hr>

                    <div class="row mb-3">
                        <div class="col-sm-4 fw-bold">Username</div>
                        <div class="col-sm-8">
                            <?= htmlspecialchars($data['user']) ?>
                        </div>
                    </div>

                    <hr>

                    <div class="row mb-3">
                        <div class="col-sm-4 fw-bold">Alamat</div>
                        <div class="col-sm-8">
                            <?= nl2br(htmlspecialchars($alamat)) ?>
                        </div>
                    </div>

                    <hr>

                    <div class="row mb-3">
                        <div class="col-sm-4 fw-bold">Tanggal Lahir</div>
                        <div class="col-sm-8">
                            <?= htmlspecialchars($tanggalLahir) ?>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-sm-4 fw-bold">Role</div>
                        <div class="col-sm-8">
                            <span class="badge bg-primary">Pemilik</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
