
<?php

// =====================================
// PROSES SIMPAN DATA PAKAN
// =====================================

if (isset($_POST['simpan'])) {

    $namaPakan = trim($_POST['nama_pakan'] ?? '');
    $jenisPakan = trim($_POST['jenis_pakan'] ?? '');
    $stok = (float)($_POST['stok'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (
        $namaPakan === '' ||
        $jenisPakan === '' ||
        $stok < 0 ||
        $satuan === ''
    ) {

        echo "<script>
            alert('Data pakan belum lengkap atau tidak valid!');
            window.location.href='./?page=tambah-pakan';
        </script>";

        exit;
    }

    // SIMPAN DATA PAKAN
    $hasil = $db->insert("pakan", [
        'nama_pakan' => $namaPakan,
        'jenis_pakan' => $jenisPakan,
        'stok' => $stok,
        'satuan' => $satuan,
        'keterangan' => $keterangan
    ]);

    if ($hasil) {

        echo "<script>
            alert('Data pakan berhasil ditambahkan!');
            window.location.href='./?page=pakan';
        </script>";

    } else {

        echo "<script>
            alert('Data pakan gagal ditambahkan!');
            window.location.href='./?page=tambah-pakan';
        </script>";

    }

    exit;
}

?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="row mb-4">

        <div class="col-12">

            <h3 class="fw-bold mb-1">Tambah Pakan</h3>

            <p class="text-secondary">
                Tambahkan data pakan untuk kebutuhan budidaya ikan.
            </p>

        </div>

    </div>


    <!-- FORM -->
    <div class="card shadow-sm">

        <div class="card-header">

            <h3 class="card-title fw-bold">

                <i class="bi bi-box-seam text-primary me-2"></i>
                Form Tambah Pakan

            </h3>

        </div>


        <form method="POST" action="./?page=tambah-pakan">

            <div class="card-body">

                <div class="row">

                    <!-- NAMA PAKAN -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Nama Pakan
                        </label>

                        <input
                            type="text"
                            name="nama_pakan"
                            class="form-control"
                            placeholder="Contoh: Pelet Ikan 781"
                            maxlength="100"
                            required
                        >

                    </div>


                    <!-- JENIS PAKAN -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Jenis Pakan
                        </label>

                        <input
                            type="text"
                            name="jenis_pakan"
                            class="form-control"
                            placeholder="Contoh: Pelet Apung"
                            maxlength="50"
                            required
                        >

                    </div>


                    <!-- STOK -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Stok Awal
                        </label>

                        <input
                            type="number"
                            name="stok"
                            class="form-control"
                            placeholder="Masukkan jumlah stok"
                            min="0"
                            step="0.01"
                            required
                        >

                    </div>


                    <!-- SATUAN -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Satuan
                        </label>

                        <select
                            name="satuan"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Satuan --
                            </option>

                            <option value="kg">Kilogram (kg)</option>
                            <option value="gram">Gram</option>
                            <option value="sak">Sak</option>
                            <option value="liter">Liter</option>

                        </select>

                    </div>


                    <!-- KETERANGAN -->
                    <div class="col-12 mb-3">

                        <label class="form-label fw-semibold">
                            Keterangan
                        </label>

                        <textarea
                            name="keterangan"
                            class="form-control"
                            rows="3"
                            placeholder="Keterangan tambahan (opsional)"
                        ></textarea>

                    </div>

                </div>

            </div>


            <!-- TOMBOL -->
            <div class="card-footer d-flex justify-content-end gap-2">

                <a href="./?page=pakan" class="btn btn-secondary">

                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali

                </a>


                <button
                    type="submit"
                    name="simpan"
                    class="btn btn-success"
                >

                    <i class="bi bi-save me-1"></i>
                    Simpan Pakan

                </button>

            </div>

        </form>

    </div>

</div>
