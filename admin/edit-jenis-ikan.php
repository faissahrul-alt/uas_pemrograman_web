
<?php

// =====================================
// AMBIL ID JENIS IKAN
// =====================================

$id = (int) ($_GET['id'] ?? 0);

$jenisIkan = $db->get("jenis_ikan", [
    'id_jenis' => $id
]);

if (!$jenisIkan) {
    echo "<script>
        alert('Data jenis ikan tidak ditemukan!');
        window.location.href='./?page=jenis-ikan';
    </script>";
    exit;
}


// =====================================
// PROSES UPDATE JENIS IKAN
// =====================================

if (isset($_POST['simpan'])) {

    $namaIkan = trim($_POST['nama_ikan'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($namaIkan === '') {
        echo "<script>
            alert('Nama ikan wajib diisi!');
            window.location.href='./?page=edit-jenis-ikan&id=$id';
        </script>";
        exit;
    }

    // CEK NAMA IKAN DUPLIKAT
    $semuaJenis = $db->show("jenis_ikan");
    $duplikat = false;

    if (is_array($semuaJenis)) {
        foreach ($semuaJenis as $jenis) {

            if (
                (int) $jenis['id_jenis'] !== $id &&
                strtolower(trim($jenis['nama_ikan'])) === strtolower($namaIkan)
            ) {
                $duplikat = true;
                break;
            }
        }
    }

    if ($duplikat) {
        echo "<script>
            alert('Nama jenis ikan sudah tersedia!');
            window.location.href='./?page=edit-jenis-ikan&id=$id';
        </script>";
        exit;
    }

    // UPDATE DATA
    $hasil = $db->save("jenis_ikan", [
        'nama_ikan' => $namaIkan,
        'deskripsi' => $deskripsi
    ], [
        'id_jenis' => $id
    ]);

    if ($hasil) {
        echo "<script>
            alert('Jenis ikan berhasil diperbarui!');
            window.location.href='./?page=jenis-ikan';
        </script>";
    } else {
        echo "<script>
            alert('Jenis ikan gagal diperbarui!');
            window.location.href='./?page=edit-jenis-ikan&id=$id';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Edit Jenis Ikan</h3>
            <p class="text-secondary">
                Ubah informasi jenis ikan budidaya.
            </p>
        </div>
    </div>

    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-pencil-square text-primary me-2"></i>
                Form Edit Jenis Ikan
            </h3>
        </div>

        <form method="POST" action="./?page=edit-jenis-ikan&id=<?= $id ?>">

            <div class="card-body">

                <!-- NAMA IKAN -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Nama Ikan
                    </label>

                    <input
                        type="text"
                        name="nama_ikan"
                        class="form-control"
                        maxlength="100"
                        value="<?= htmlspecialchars($jenisIkan['nama_ikan'] ?? '') ?>"
                        placeholder="Contoh: Lele"
                        required
                    >
                </div>

                <!-- DESKRIPSI -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Deskripsi
                    </label>

                    <textarea
                        name="deskripsi"
                        class="form-control"
                        rows="4"
                        placeholder="Masukkan deskripsi jenis ikan..."
                    ><?= htmlspecialchars($jenisIkan['deskripsi'] ?? '') ?></textarea>
                </div>

            </div>

            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=jenis-ikan" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <button type="submit" name="simpan" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>
