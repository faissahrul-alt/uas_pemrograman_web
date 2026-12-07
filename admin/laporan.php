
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

date_default_timezone_set('Asia/Jakarta');

function amanLaporan($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiahLaporan($value)
{
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

function tanggalValid($tanggal)
{
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $date && $date->format('Y-m-d') === $tanggal;
}

function tanggalLaporan($tanggal)
{
    if (!$tanggal) return '-';
    return date('d-m-Y H:i', strtotime($tanggal));
}

function hasilLaporan($db, $sql)
{
    $hasil = $db->sql($sql);
    return is_array($hasil) ? $hasil : [];
}

/* =====================================
   FILTER TANGGAL
===================================== */

$tanggalDefaultAwal = date('Y-m-01');
$tanggalDefaultAkhir = date('Y-m-d');

$tanggalMulai = $_GET['tanggal_mulai'] ?? $tanggalDefaultAwal;
$tanggalAkhir = $_GET['tanggal_akhir'] ?? $tanggalDefaultAkhir;

$errorFilter = '';

if (!tanggalValid($tanggalMulai) || !tanggalValid($tanggalAkhir)) {
    $tanggalMulai = $tanggalDefaultAwal;
    $tanggalAkhir = $tanggalDefaultAkhir;
    $errorFilter = 'Format tanggal tidak valid.';
}

if ($tanggalMulai > $tanggalAkhir) {
    $tanggalMulai = $tanggalDefaultAwal;
    $tanggalAkhir = $tanggalDefaultAkhir;
    $errorFilter = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
}

$tanggalBesok = date('Y-m-d', strtotime($tanggalAkhir . ' +1 day'));

$awal = $tanggalMulai . ' 00:00:00';
$akhir = $tanggalBesok . ' 00:00:00';

/* =====================================
   LAPORAN PERSEDIAAN BARANG
===================================== */

$laporanStok = hasilLaporan($db,
    "SELECT
        p.id_produk,
        p.kode_produk,
        p.nama_produk,
        p.stok,
        p.stok_minimum,
        p.harga,
        p.status_produk,
        k.nama_kategori
     FROM produk p
     LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
     ORDER BY p.nama_produk ASC"
);

$totalJenisProduk = count($laporanStok);
$totalStok = 0;
$totalHabis = 0;
$totalMenipis = 0;
$totalAman = 0;

foreach ($laporanStok as $produk) {
    $stok = (int)$produk['stok'];
    $minimum = (int)$produk['stok_minimum'];

    $totalStok += $stok;

    if ($stok <= 0) {
        $totalHabis++;
    } elseif ($stok <= $minimum) {
        $totalMenipis++;
    } else {
        $totalAman++;
    }
}

/* =====================================
   RINGKASAN PENJUALAN
===================================== */

$ringkasan = hasilLaporan($db,
    "SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan
     FROM penjualan
     WHERE tanggal_penjualan >= '{$awal}'
       AND tanggal_penjualan < '{$akhir}'"
);

$ringkasan = $ringkasan[0] ?? [];

$jumlahTransaksi = (int)($ringkasan['jumlah_transaksi'] ?? 0);
$totalPendapatan = (float)($ringkasan['total_pendapatan'] ?? 0);

/* =====================================
   TOTAL PRODUK TERJUAL
===================================== */

$dataJumlahTerjual = hasilLaporan($db,
    "SELECT COALESCE(SUM(d.jumlah), 0) AS jumlah_terjual
     FROM detail_penjualan d
     INNER JOIN penjualan p ON d.id_penjualan = p.id_penjualan
     WHERE p.tanggal_penjualan >= '{$awal}'
       AND p.tanggal_penjualan < '{$akhir}'"
);

$totalTerjual = (int)($dataJumlahTerjual[0]['jumlah_terjual'] ?? 0);

/* =====================================
   METODE PEMBAYARAN
===================================== */

$laporanPembayaran = hasilLaporan($db,
    "SELECT
        metode_pembayaran,
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(total_harga), 0) AS total
     FROM penjualan
     WHERE tanggal_penjualan >= '{$awal}'
       AND tanggal_penjualan < '{$akhir}'
     GROUP BY metode_pembayaran
     ORDER BY metode_pembayaran ASC"
);

/* =====================================
   RIWAYAT PENJUALAN
===================================== */

$riwayatPenjualan = hasilLaporan($db,
    "SELECT
        p.id_penjualan,
        p.tanggal_penjualan,
        p.total_harga,
        p.metode_pembayaran,
        u.nama AS nama_pengguna
     FROM penjualan p
     LEFT JOIN users u ON p.id_user = u.id_user
     WHERE p.tanggal_penjualan >= '{$awal}'
       AND p.tanggal_penjualan < '{$akhir}'
     ORDER BY p.tanggal_penjualan DESC"
);

$detailPenjualan = hasilLaporan($db,
    "SELECT
        d.id_penjualan,
        pr.nama_produk,
        d.jumlah,
        d.harga_satuan,
        d.subtotal
     FROM detail_penjualan d
     INNER JOIN penjualan p ON d.id_penjualan = p.id_penjualan
     LEFT JOIN produk pr ON d.id_produk = pr.id_produk
     WHERE p.tanggal_penjualan >= '{$awal}'
       AND p.tanggal_penjualan < '{$akhir}'
     ORDER BY d.id_penjualan DESC"
);

$detailPerTransaksi = [];

foreach ($detailPenjualan as $detail) {
    $detailPerTransaksi[$detail['id_penjualan']][] = $detail;
}

/* =====================================
   LAPORAN BARANG MASUK
===================================== */

$laporanBarangMasuk = hasilLaporan($db,
    "SELECT
        bm.id_masuk,
        bm.tanggal_masuk,
        bm.keterangan,
        u.nama AS nama_pengguna
     FROM barang_masuk bm
     LEFT JOIN users u ON bm.id_user = u.id_user
     WHERE bm.tanggal_masuk >= '{$awal}'
       AND bm.tanggal_masuk < '{$akhir}'
     ORDER BY bm.tanggal_masuk DESC"
);

$detailMasuk = hasilLaporan($db,
    "SELECT
        d.id_masuk,
        pr.nama_produk,
        d.jumlah,
        d.harga_beli
     FROM detail_barang_masuk d
     INNER JOIN barang_masuk bm ON d.id_masuk = bm.id_masuk
     LEFT JOIN produk pr ON d.id_produk = pr.id_produk
     WHERE bm.tanggal_masuk >= '{$awal}'
       AND bm.tanggal_masuk < '{$akhir}'
     ORDER BY d.id_masuk DESC"
);

$detailMasukPerTransaksi = [];
$totalBarangMasuk = 0;

foreach ($detailMasuk as $detail) {
    $detailMasukPerTransaksi[$detail['id_masuk']][] = $detail;
    $totalBarangMasuk += (int)$detail['jumlah'];
}

$totalTransaksiMasuk = count($laporanBarangMasuk);

/* =====================================
   LAPORAN BARANG KELUAR
===================================== */

$laporanBarangKeluar = hasilLaporan($db,
    "SELECT
        bk.id_keluar,
        bk.tanggal_keluar,
        bk.alasan,
        bk.keterangan,
        u.nama AS nama_pengguna
     FROM barang_keluar bk
     LEFT JOIN users u ON bk.id_user = u.id_user
     WHERE bk.tanggal_keluar >= '{$awal}'
       AND bk.tanggal_keluar < '{$akhir}'
     ORDER BY bk.tanggal_keluar DESC"
);

$detailKeluar = hasilLaporan($db,
    "SELECT
        d.id_keluar,
        pr.nama_produk,
        d.jumlah
     FROM detail_barang_keluar d
     INNER JOIN barang_keluar bk ON d.id_keluar = bk.id_keluar
     LEFT JOIN produk pr ON d.id_produk = pr.id_produk
     WHERE bk.tanggal_keluar >= '{$awal}'
       AND bk.tanggal_keluar < '{$akhir}'
     ORDER BY d.id_keluar DESC"
);

$detailKeluarPerTransaksi = [];
$totalBarangKeluar = 0;

foreach ($detailKeluar as $detail) {
    $detailKeluarPerTransaksi[$detail['id_keluar']][] = $detail;
    $totalBarangKeluar += (int)$detail['jumlah'];
}

$totalTransaksiKeluar = count($laporanBarangKeluar);

/* =====================================
   REKAP AKTIVITAS KARYAWAN
===================================== */

$laporanAktivitas = hasilLaporan($db,
    "SELECT
        u.id_user,
        u.nama,

        COALESCE(masuk.transaksi, 0) AS transaksi_masuk,
        COALESCE(masuk.total_barang, 0) AS barang_masuk,

        COALESCE(keluar.transaksi, 0) AS transaksi_keluar,
        COALESCE(keluar.total_barang, 0) AS barang_keluar,

        COALESCE(jual.transaksi, 0) AS transaksi_penjualan,
        COALESCE(jual.total_barang, 0) AS barang_terjual,
        COALESCE(jual.total_pendapatan, 0) AS pendapatan

     FROM users u

     LEFT JOIN (
        SELECT
            bm.id_user,
            COUNT(DISTINCT bm.id_masuk) AS transaksi,
            COALESCE(SUM(d.jumlah), 0) AS total_barang
        FROM barang_masuk bm
        LEFT JOIN detail_barang_masuk d ON bm.id_masuk = d.id_masuk
        WHERE bm.tanggal_masuk >= '{$awal}'
          AND bm.tanggal_masuk < '{$akhir}'
        GROUP BY bm.id_user
     ) masuk ON u.id_user = masuk.id_user

     LEFT JOIN (
        SELECT
            bk.id_user,
            COUNT(DISTINCT bk.id_keluar) AS transaksi,
            COALESCE(SUM(d.jumlah), 0) AS total_barang
        FROM barang_keluar bk
        LEFT JOIN detail_barang_keluar d ON bk.id_keluar = d.id_keluar
        WHERE bk.tanggal_keluar >= '{$awal}'
          AND bk.tanggal_keluar < '{$akhir}'
        GROUP BY bk.id_user
     ) keluar ON u.id_user = keluar.id_user

     LEFT JOIN (
        SELECT
            p.id_user,
            COUNT(DISTINCT p.id_penjualan) AS transaksi,
            COALESCE(SUM(d.jumlah), 0) AS total_barang,
            COALESCE(pendapatan.total_pendapatan, 0) AS total_pendapatan
        FROM penjualan p
        LEFT JOIN detail_penjualan d ON p.id_penjualan = d.id_penjualan
        LEFT JOIN (
            SELECT
                id_user,
                COALESCE(SUM(total_harga), 0) AS total_pendapatan
            FROM penjualan
            WHERE tanggal_penjualan >= '{$awal}'
              AND tanggal_penjualan < '{$akhir}'
            GROUP BY id_user
        ) pendapatan ON p.id_user = pendapatan.id_user
        WHERE p.tanggal_penjualan >= '{$awal}'
          AND p.tanggal_penjualan < '{$akhir}'
        GROUP BY p.id_user, pendapatan.total_pendapatan
     ) jual ON u.id_user = jual.id_user

     WHERE u.role = 'karyawan'
     ORDER BY u.nama ASC"
);

$aktivitasKaryawan = [];
$totalSemuaAktivitas = 0;

foreach ($laporanAktivitas as $aktivitas) {
    $jumlahAktivitas =
        (int)$aktivitas['transaksi_masuk'] +
        (int)$aktivitas['transaksi_keluar'] +
        (int)$aktivitas['transaksi_penjualan'];

    if ($jumlahAktivitas > 0) {
        $aktivitasKaryawan[] = $aktivitas;
        $totalSemuaAktivitas += $jumlahAktivitas;
    }
}
?>

<div class="container-fluid">

    <!-- JUDUL -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Laporan Toko</h3>
            <p class="text-secondary mb-0">
                Ringkasan persediaan, penjualan, dan aktivitas operasional Mirasa Putra.
            </p>
        </div>

        <button type="button" onclick="window.print()" class="btn btn-outline-success">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>

    <?php if ($errorFilter): ?>
        <div class="alert alert-warning">
            <?= amanLaporan($errorFilter) ?>
        </div>
    <?php endif; ?>

    <!-- FILTER TANGGAL -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-3 align-items-end">

                <input type="hidden" name="page" value="laporan">

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai"
                           class="form-control"
                           value="<?= amanLaporan($tanggalMulai) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir"
                           class="form-control"
                           value="<?= amanLaporan($tanggalAkhir) ?>" required>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-search me-1"></i> Tampilkan
                    </button>

                    <a href="index.php?page=laporan" class="btn btn-light border">
                        Reset
                    </a>
                </div>

            </form>
        </div>
    </div>

    <!-- RINGKASAN PERSEDIAAN -->
    <h5 class="fw-bold mb-3">
        <i class="bi bi-box-seam text-success me-2"></i>
        Ringkasan Persediaan
    </h5>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-primary">
                    <i class="bi bi-boxes"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Jenis Produk</span>
                    <span class="info-box-number"><?= number_format($totalJenisProduk) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-success">
                    <i class="bi bi-stack"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Stok</span>
                    <span class="info-box-number"><?= number_format($totalStok) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-danger">
                    <i class="bi bi-x-circle"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Stok Habis</span>
                    <span class="info-box-number"><?= number_format($totalHabis) ?></span>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon text-bg-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">Stok Menipis</span>
                    <span class="info-box-number"><?= number_format($totalMenipis) ?></span>
                </div>
            </div>
        </div>

    </div>

    <!-- RINGKASAN PENJUALAN -->
    <h5 class="fw-bold mb-3">
        <i class="bi bi-graph-up-arrow text-success me-2"></i>
        Ringkasan Penjualan
    </h5>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="small-box text-bg-success shadow-sm">
                <div class="inner">
                    <h3><?= rupiahLaporan($totalPendapatan) ?></h3>
                    <p>Total Pendapatan Penjualan</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="small-box text-bg-primary shadow-sm">
                <div class="inner">
                    <h3><?= number_format($jumlahTransaksi) ?></h3>
                    <p>Total Transaksi Penjualan</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="small-box text-bg-info shadow-sm">
                <div class="inner">
                    <h3><?= number_format($totalTerjual) ?></h3>
                    <p>Total Produk Terjual</p>
                </div>
                <div class="small-box-icon">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- METODE PEMBAYARAN -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Ringkasan Metode Pembayaran</h5>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Metode Pembayaran</th>
                        <th>Jumlah Transaksi</th>
                        <th>Total Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporanPembayaran)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-4">
                                Belum ada data pembayaran.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($laporanPembayaran as $bayar): ?>
                            <tr>
                                <td><?= amanLaporan($bayar['metode_pembayaran']) ?></td>
                                <td><?= number_format($bayar['jumlah_transaksi']) ?> transaksi</td>
                                <td class="fw-semibold"><?= rupiahLaporan($bayar['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- LAPORAN STOK -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Laporan Persediaan Barang</h5>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Produk</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Stok Minimum</th>
                        <th>Harga Jual</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporanStok)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-4">
                                Belum ada data produk.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($laporanStok as $i => $produk): ?>
                            <?php
                                $stok = (int)$produk['stok'];
                                $minimum = (int)$produk['stok_minimum'];

                                if ($stok <= 0) {
                                    $status = '<span class="badge bg-danger">Habis</span>';
                                } elseif ($stok <= $minimum) {
                                    $status = '<span class="badge bg-warning text-dark">Menipis</span>';
                                } else {
                                    $status = '<span class="badge bg-success">Aman</span>';
                                }
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= amanLaporan($produk['kode_produk']) ?></td>
                                <td><?= amanLaporan($produk['nama_produk']) ?></td>
                                <td><?= amanLaporan($produk['nama_kategori'] ?? '-') ?></td>
                                <td><?= number_format($stok) ?></td>
                                <td><?= number_format($minimum) ?></td>
                                <td><?= rupiahLaporan($produk['harga']) ?></td>
                                <td><?= $status ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIWAYAT PENJUALAN -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Riwayat Penjualan</h5>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Pengguna</th>
                        <th>Metode Pembayaran</th>
                        <th>Total</th>
                        <th>Detail Produk</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayatPenjualan)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">
                                Belum ada transaksi penjualan pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatPenjualan as $i => $jual): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= (int)$jual['id_penjualan'] ?></td>
                                <td><?= tanggalLaporan($jual['tanggal_penjualan']) ?></td>
                                <td><?= amanLaporan($jual['nama_pengguna'] ?? '-') ?></td>
                                <td><?= amanLaporan($jual['metode_pembayaran']) ?></td>
                                <td class="fw-semibold"><?= rupiahLaporan($jual['total_harga']) ?></td>
                                <td>
                                    <details>
                                        <summary class="text-success" style="cursor:pointer">
                                            Lihat Detail
                                        </summary>

                                        <div class="mt-2">
                                            <?php
                                            $idJual = $jual['id_penjualan'];
                                            $items = $detailPerTransaksi[$idJual] ?? [];
                                            ?>

                                            <?php if (empty($items)): ?>
                                                <small class="text-secondary">Tidak ada detail produk.</small>
                                            <?php else: ?>
                                                <ul class="mb-0 ps-3">
                                                    <?php foreach ($items as $item): ?>
                                                        <li>
                                                            <?= amanLaporan($item['nama_produk'] ?? '-') ?>
                                                            — <?= number_format($item['jumlah']) ?> ×
                                                            <?= rupiahLaporan($item['harga_satuan']) ?>
                                                            = <?= rupiahLaporan($item['subtotal']) ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BARANG MASUK -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Riwayat Barang Masuk</h5>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="border rounded p-3">
                        <small class="text-secondary">Total Transaksi Masuk</small>
                        <h4 class="fw-bold mb-0"><?= number_format($totalTransaksiMasuk) ?></h4>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3">
                        <small class="text-secondary">Total Barang Masuk</small>
                        <h4 class="fw-bold mb-0"><?= number_format($totalBarangMasuk) ?></h4>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>ID Masuk</th>
                            <th>Tanggal</th>
                            <th>Pengguna</th>
                            <th>Keterangan</th>
                            <th>Detail Barang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($laporanBarangMasuk)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Belum ada transaksi barang masuk pada periode ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($laporanBarangMasuk as $i => $masuk): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= (int)$masuk['id_masuk'] ?></td>
                                    <td><?= tanggalLaporan($masuk['tanggal_masuk']) ?></td>
                                    <td><?= amanLaporan($masuk['nama_pengguna'] ?? '-') ?></td>
                                    <td><?= amanLaporan($masuk['keterangan'] ?? '-') ?></td>
                                    <td>
                                        <details>
                                            <summary class="text-success" style="cursor:pointer">
                                                Lihat Detail
                                            </summary>
                                            <ul class="mt-2 mb-0 ps-3">
                                                <?php
                                                $items = $detailMasukPerTransaksi[$masuk['id_masuk']] ?? [];
                                                ?>
                                                <?php if (empty($items)): ?>
                                                    <li>Tidak ada detail barang.</li>
                                                <?php else: ?>
                                                    <?php foreach ($items as $item): ?>
                                                        <li>
                                                            <?= amanLaporan($item['nama_produk'] ?? '-') ?>
                                                            — <?= number_format($item['jumlah']) ?> unit
                                                            (<?= rupiahLaporan($item['harga_beli']) ?>)
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </ul>
                                        </details>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BARANG KELUAR -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Riwayat Barang Keluar</h5>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="border rounded p-3">
                        <small class="text-secondary">Total Transaksi Keluar</small>
                        <h4 class="fw-bold mb-0"><?= number_format($totalTransaksiKeluar) ?></h4>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3">
                        <small class="text-secondary">Total Barang Keluar</small>
                        <h4 class="fw-bold mb-0"><?= number_format($totalBarangKeluar) ?></h4>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>ID Keluar</th>
                            <th>Tanggal</th>
                            <th>Pengguna</th>
                            <th>Alasan</th>
                            <th>Keterangan</th>
                            <th>Detail Barang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($laporanBarangKeluar)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-4">
                                    Belum ada transaksi barang keluar pada periode ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($laporanBarangKeluar as $i => $keluar): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= (int)$keluar['id_keluar'] ?></td>
                                    <td><?= tanggalLaporan($keluar['tanggal_keluar']) ?></td>
                                    <td><?= amanLaporan($keluar['nama_pengguna'] ?? '-') ?></td>
                                    <td><?= amanLaporan($keluar['alasan']) ?></td>
                                    <td><?= amanLaporan($keluar['keterangan'] ?? '-') ?></td>
                                    <td>
                                        <details>
                                            <summary class="text-success" style="cursor:pointer">
                                                Lihat Detail
                                            </summary>
                                            <ul class="mt-2 mb-0 ps-3">
                                                <?php
                                                $items = $detailKeluarPerTransaksi[$keluar['id_keluar']] ?? [];
                                                ?>
                                                <?php if (empty($items)): ?>
                                                    <li>Tidak ada detail barang.</li>
                                                <?php else: ?>
                                                    <?php foreach ($items as $item): ?>
                                                        <li>
                                                            <?= amanLaporan($item['nama_produk'] ?? '-') ?>
                                                            — <?= number_format($item['jumlah']) ?> unit
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </ul>
                                        </details>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- AKTIVITAS KARYAWAN -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0">Rekap Aktivitas Karyawan</h5>
                <span class="badge bg-success">
                    <?= number_format($totalSemuaAktivitas) ?> Aktivitas
                </span>
            </div>
        </div>

        <div class="card-body">
            <p class="text-secondary">
                Ringkasan transaksi barang masuk, barang keluar, dan penjualan
                yang dilakukan oleh setiap karyawan pada periode terpilih.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Nama Karyawan</th>
                            <th>Barang Masuk</th>
                            <th>Jumlah Masuk</th>
                            <th>Barang Keluar</th>
                            <th>Jumlah Keluar</th>
                            <th>Penjualan</th>
                            <th>Produk Terjual</th>
                            <th>Pendapatan</th>
                            <th>Total Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($aktivitasKaryawan)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-secondary py-4">
                                    Belum ada aktivitas karyawan pada periode ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($aktivitasKaryawan as $i => $aktivitas): ?>
                                <?php
                                    $totalAktivitas =
                                        (int)$aktivitas['transaksi_masuk'] +
                                        (int)$aktivitas['transaksi_keluar'] +
                                        (int)$aktivitas['transaksi_penjualan'];
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td class="fw-semibold"><?= amanLaporan($aktivitas['nama']) ?></td>
                                    <td><?= number_format($aktivitas['transaksi_masuk']) ?></td>
                                    <td><?= number_format($aktivitas['barang_masuk']) ?></td>
                                    <td><?= number_format($aktivitas['transaksi_keluar']) ?></td>
                                    <td><?= number_format($aktivitas['barang_keluar']) ?></td>
                                    <td><?= number_format($aktivitas['transaksi_penjualan']) ?></td>
                                    <td><?= number_format($aktivitas['barang_terjual']) ?></td>
                                    <td><?= rupiahLaporan($aktivitas['pendapatan']) ?></td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?= number_format($totalAktivitas) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="text-center text-secondary small mb-4">
        Laporan Mirasa Putra |
        Periode <?= amanLaporan($tanggalMulai) ?> sampai <?= amanLaporan($tanggalAkhir) ?>
    </div>

</div>

<style>
@media print {
    .sidebar-wrapper,
    .app-header,
    .app-sidebar,
    .btn,
    form,
    button {
        display: none !important;
    }

    .container-fluid {
        width: 100% !important;
        padding: 0 !important;
    }

    .card,
    .info-box,
    .small-box {
        box-shadow: none !important;
        break-inside: avoid;
    }

    body {
        background: white !important;
    }
}
</style>
