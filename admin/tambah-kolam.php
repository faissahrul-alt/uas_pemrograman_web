
<?php

// =====================================
// PROSES SIMPAN DATA KOLAM
// =====================================

if (isset($_POST['simpan'])) {

    $namaKolam = trim($_POST['nama_kolam'] ?? '');
    $ukuran = (float) ($_POST['ukuran'] ?? 0);
    $satuan = trim($_POST['satuan_ukuran'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    if (
        $namaKolam === '' ||
        $ukuran <= 0 ||
        !in_array($satuan, ['m²', 'm³'], true) ||
        !in_array($status, ['aktif', 'nonaktif'], true)
    ) {
        echo "<script>
            alert('Semua data wajib diisi dengan benar!');
            window.location.href='./?page=tambah-kolam';
        </script>";
        exit;
    }

    // SIMPAN DATA KOLAM
    $hasil = $db->insert("kolam", [
        'nama_kolam' => $namaKolam,
        'ukuran' => $ukuran,
        'satuan_ukuran' => $satuan,
        'status' => $status
    ]);

    if ($hasil) {
        echo "<script>
            alert('Data kolam berhasil ditambahkan!');
            window.location.href='./?page=kolam';
        </script>";
    } else {
        echo "<script>
            alert('Data kolam gagal ditambahkan!');
            window.location.href='./?page=tambah-kolam';
        </script>";
    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="fw-bold mb-1">Tambah Kolam</h3>
            <p class="text-secondary">
                Tambahkan data kolam budidaya ikan.
            </p>
        </div>
    </div>

    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h3 class="card-title fw-bold">
                <i class="bi bi-water text-primary me-2"></i>
                Form Tambah Kolam
            </h3>
        </div>

        <form method="POST" action="./?page=tambah-kolam">

            <div class="card-body">

                <div class="row">

                    <!-- NAMA KOLAM -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Nama Kolam
                        </label>

                        <input
                            type="text"
                            name="nama_kolam"
                            class="form-control"
                            placeholder="Contoh: Kolam 1"
                            maxlength="100"
                            required
                        >
                    </div>

                    <!-- UKURAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Ukuran Kolam
                        </label>

                        <input
                            type="number"
                            name="ukuran"
                            class="form-control"
                            placeholder="Contoh: 3"
                            min="0.01"
                            step="0.01"
                            required
                        >
                    </div>

                    <!-- SATUAN UKURAN -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Satuan Ukuran
                        </label>

                        <select
                            name="satuan_ukuran"
                            class="form-select"
                            required
                        >
                            <option value="">-- Pilih Satuan --</option>
                            <option value="m²">Meter Persegi (m²)</option>
                            <option value="m³">Meter Kubik (m³)</option>
                        </select>
                    </div>

                    <!-- STATUS -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Status Kolam
                        </label>

                        <select
                            name="status"
                            class="form-select"
                            required
                        >
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>

                </div>

            </div>

            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=kolam" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <button type="submit" name="simpan" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>
                    Simpan Kolam
                </button>

            </div>

        </form>

    </div>

</div>
