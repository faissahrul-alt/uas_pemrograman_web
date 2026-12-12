
<?php

// =====================================
// PROSES TAMBAH PETUGAS
// =====================================

if (isset($_POST['simpan'])) {

    $nama = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama == '' || $username == '' || $password == '') {

        echo "<script>alert('Semua data wajib diisi!');</script>";

    } else {

        // CEK USERNAME
        $cekUsername = $db->getWhere("users", [
            'username' => $username
        ]);

        if (!empty($cekUsername)) {

            echo "<script>alert('Username sudah digunakan!');</script>";

        } else {

            $hasil = $db->insert("users", [
                'name' => $nama,
                'username' => $username,
                'password' => md5($password),
                'role' => 'petugas',
                'status' => 'aktif'
            ]);

            if ($hasil) {

                echo "<script>
                    alert('Data petugas berhasil ditambahkan!');
                    window.location.href='./?page=petugas';
                </script>";
                exit;

            } else {

                echo "<script>alert('Data petugas gagal ditambahkan!');</script>";

            }
        }
    }
}

?>

<div class="container-fluid">

    <!-- JUDUL HALAMAN -->
    <div class="mb-3">
        <h3 class="fw-bold mb-1">Tambah Petugas</h3>
        <p class="text-secondary mb-0">
            Tambahkan akun petugas baru ke dalam sistem SIBDI.
        </p>
    </div>


    <!-- FORM TAMBAH PETUGAS -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="card-title fw-bold mb-0">
                Form Tambah Petugas
            </h5>
        </div>

        <form method="POST">

            <div class="card-body">

                <div class="mb-3">
                    <label class="form-label">
                        Nama Petugas
                    </label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           placeholder="Masukkan nama petugas"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                           required>
                </div>


                <div class="mb-3">
                    <label class="form-label">
                        Username
                    </label>

                    <input type="text"
                           name="username"
                           class="form-control"
                           placeholder="Masukkan username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required>
                </div>


                <div class="mb-3">
                    <label class="form-label">
                        Password
                    </label>

                    <input type="password"
                           name="password"
                           class="form-control"
                           placeholder="Masukkan password"
                           required>
                </div>

                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Akun petugas baru akan otomatis memiliki status Aktif.
                </div>

            </div>


            <div class="card-footer d-flex justify-content-between">

                <a href="./?page=petugas" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <button type="submit" name="simpan" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>
                    Simpan
                </button>

            </div>

        </form>

    </div>

</div>
