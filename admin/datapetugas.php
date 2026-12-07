
<?php

// =====================================
// PROSES PENCARIAN
// =====================================

$tcari = $_POST['tcari'] ?? '';


// =====================================
// PROSES HAPUS KARYAWAN
// =====================================

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    if ($id > 0) {
        $db->del("karyawan", ['id_karyawan' => $id]);
    }

    echo "<script>
        alert('Data karyawan berhasil dihapus!');
        window.location.href = './?page=karyawan';
    </script>";
    exit;
}


// =====================================
// AMBIL DATA KARYAWAN
// =====================================

$data = $db->show("karyawan");

if (!is_iterable($data)) {
    $data = [];
}


// =====================================
// FILTER PENCARIAN
// =====================================

$dataKaryawan = [];

foreach ($data as $d) {

    if (
        $tcari == '' ||
        stripos((string)$d['nama_karyawan'], $tcari) !== false ||
        stripos((string)$d['jabatan'], $tcari) !== false
    ) {

        $dataKaryawan[] = $d;

    }
}

?>

<script>

// =====================================
// KONFIRMASI HAPUS
// =====================================

function konfirmasi(id) {

    if (confirm("Yakin data karyawan ini akan dihapus?")) {

        window.location.assign("./?page=karyawan&hapus=" + id);

    }

}

</script>


<main class="app-main">

    <!-- HEADER -->
    <div class="app-content-header">
        <div class="container-fluid">

            <div class="row">

                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Data Karyawan</h1>
                </div>

                <div class="col-sm-6">

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">

                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>

                            <li class="breadcrumb-item active">
                                Data Karyawan
                            </li>

                        </ol>
                    </nav>

                </div>

            </div>

        </div>
    </div>


    <!-- ISI KONTEN -->
    <div class="app-content">
        <div class="container-fluid">

            <div class="row">
                <div class="col-12">

                    <div class="card">

                        <div class="card-header">

                            <h3 class="card-title">
                                Data Karyawan SEMBAKOMART
                            </h3>

                        </div>


                        <div class="card-body">

                            <!-- TOMBOL TAMBAH DAN PENCARIAN -->

                            <table class="mb-3">
                                <tr>

                                    <td>
                                        <a href="./?page=tambah-karyawan"
                                           class="btn btn-primary">

                                            Tambah Karyawan

                                        </a>
                                    </td>

                                    <td>

                                        <form method="post"
                                              action="./?page=karyawan">

                                            <input
                                                type="text"
                                                name="tcari"
                                                class="form-control"
                                                style="width: 200px"
                                                placeholder="Cari nama karyawan"
                                                value="<?= htmlspecialchars($tcari) ?>">

                                    </td>

                                    <td>

                                            <input
                                                type="submit"
                                                name="ccari"
                                                value="Cari"
                                                class="btn btn-secondary">

                                        </form>

                                    </td>

                                </tr>
                            </table>


                            <!-- TABEL KARYAWAN -->

                            <div class="table-responsive">

                                <table class="table table-striped table-hover">

                                    <thead>

                                        <tr>

                                            <th>No</th>
                                            <th>Nama Karyawan</th>
                                            <th>Alamat</th>
                                            <th>No HP</th>
                                            <th>Jabatan</th>
                                            <th>Tanggal Masuk</th>
                                            <th>Opsi</th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                    <?php

                                    $n = 0;

                                    foreach ($dataKaryawan as $d) {

                                        $n++;

                                        $id = (int) $d['id_karyawan'];

                                    ?>

                                        <tr>

                                            <td>
                                                <?= $n ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($d['nama_karyawan']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($d['alamat']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($d['no_hp']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($d['jabatan']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($d['tanggal_masuk']) ?>
                                            </td>


                                            <!-- TOMBOL EDIT DAN HAPUS -->

                                            <td>

                                                <a href="./?page=tambah-karyawan&id=<?= $id ?>"
                                                   class="btn btn-warning btn-sm">

                                                    Edit

                                                </a>


                                                <a href="javascript:konfirmasi(<?= $id ?>)"
                                                   class="btn btn-danger btn-sm">

                                                    Hapus

                                                </a>

                                            </td>

                                        </tr>

                                    <?php
                                    }


                                    // JIKA DATA KOSONG

                                    if ($n == 0) {

                                    ?>

                                        <tr>

                                            <td colspan="7" class="text-center">

                                                Tidak ada data karyawan.

                                            </td>

                                        </tr>

                                    <?php

                                    } else {

                                    ?>

                                        <tr>

                                            <td colspan="7" class="text-center">

                                                Ditampilkan <?= $n ?> data karyawan.

                                            </td>

                                        </tr>

                                    <?php
                                    }

                                    ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>


                        <div class="card-footer">

                        </div>

                    </div>

                </div>
            </div>

        </div>
    </div>

</main>
