
<?php

// Proses tambah jenis ikan
if (isset($_POST['simpan'])) {

    $namaIkan = trim($_POST['nama_ikan'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($namaIkan === '') {

        echo "<script>
            alert('Nama ikan wajib diisi!');
            window.history.back();
        </script>";
        exit;
    }

    // Cek apakah nama ikan sudah ada
    $cekIkan = $db->get("jenis_ikan", [
        'nama_ikan' => $namaIkan
    ]);

    if ($cekIkan) {

        echo "<script>
            alert('Jenis ikan tersebut sudah tersedia!');
            window.history.back();
        </script>";
        exit;
    }

    // Simpan data
    $hasil = $db->insert("jenis_ikan", [
        'nama_ikan' => $namaIkan,
        'deskripsi' => $deskripsi
    ]);

    if ($hasil) {

        echo "<script>
            alert('Jenis ikan berhasil ditambahkan!');
            window.location.href='./?page=jenis-ikan';
        </script>";

    } else {

        echo "<script>
            alert('Jenis ikan gagal ditambahkan!');
            window.history.back();
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Tambah Jenis Ikan</h3>
            <p class="text-secondary">
                Tambahkan jenis ikan untuk kebutuhan budidaya.
            </p>
        </div>
    </div>

    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="fa-solid fa-fish text-primary me-2"></i>
                Form Tambah Jenis Ikan
            </h3>
        </div>

        <form method="POST" action="./?page=tambah-jenis-ikan">

            <div class="card-body">

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Nama Ikan
                    </label>

                    <input
                        type="text"
                        name="nama_ikan"
                        class="form-control"
                        placeholder="Contoh: Lele"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Deskripsi
                    </label>

                    <textarea
                        name="deskripsi"
                        class="form-control"
                        rows="4"
                        placeholder="Masukkan deskripsi jenis ikan..."
                    ></textarea>
                </div>

            </div>

            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=jenis-ikan" class="btn btn-secondary">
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
