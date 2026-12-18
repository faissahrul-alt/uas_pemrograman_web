
<?php
session_start();

// =====================================
// KEAMANAN HALAMAN PETUGAS
// =====================================

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    header("Location: ../index.php");
    exit;
}

date_default_timezone_set("Asia/Jakarta");

require_once __DIR__ . '/../config.php';
$db = new Database();

// =====================================
// DATA PETUGAS
// =====================================

$idUser = $_SESSION['id_user'] ?? 0;

$dataPetugas = $db->get('users', [
    'id_user' => $idUser
]);

$namaPetugas = $dataPetugas['name'] ?? 'Petugas';
$usernamePetugas = $dataPetugas['username'] ?? 'petugas';

// =====================================
// HALAMAN AKTIF
// =====================================

$page = $_GET['page'] ?? 'dashboard';

// =====================================
// MENU PETUGAS
// =====================================

$menus = [
    'dashboard' => [
        'label' => 'Dashboard',
        'icon' => 'bi-speedometer2'
    ],
    'kolam' => [
        'label' => 'Data Kolam',
        'icon' => 'bi-water'
    ],
    'jenis-ikan' => [
        'label' => 'Jenis Ikan',
        'icon' => 'fa-solid fa-fish'
    ],
    'penebaran' => [
        'label' => 'Penebaran Bibit',
        'icon' => 'bi-box-seam'
    ],
    'pemberian-pakan' => [
        'label' => 'Pemberian Pakan',
        'icon' => 'bi-clipboard-check'
    ],
    'kondisi-kolam' => [
        'label' => 'Kondisi Kolam',
        'icon' => 'bi-droplet-half'
    ],
    'kematian-ikan' => [
        'label' => 'Data Kematian Ikan',
        'icon' => 'bi-activity'
    ],
    'panen' => [
        'label' => 'Data Panen',
        'icon' => 'bi-box2-heart'
    ],
    'laporan' => [
        'label' => 'Laporan Bulanan SIBDI',
        'icon' => 'bi-file-earmark-bar-graph'
    ]
];

// =====================================
// CEK HALAMAN
// =====================================

if (!isset($menus[$page])) {
    $page = 'dashboard';
}

// =====================================
// JUDUL HALAMAN
// =====================================

$judulHalaman = $menus[$page]['label'];

$judulKonten = $page === 'dashboard'
    ? 'Selamat Datang, Petugas!'
    : $judulHalaman;

?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($judulHalaman) ?> | SIBDI</title>

    <meta name="theme-color" content="#354F45">

    <!-- Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- AdminLTE -->
    <link rel="stylesheet" href="../assest/css/adminlte.css">

    <style>
        :root {
            --sibdi-dark: #354F45;
            --sibdi-main: #52796F;
            --sibdi-light: #DDE5D8;
            --sibdi-bg: #F7F7F2;
        }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background: var(--sibdi-bg);
        }

        .app-sidebar {
            background: var(--sibdi-dark) !important;
            color: white;
        }

        .sidebar-brand {
            background: var(--sibdi-dark) !important;
            border-bottom: 1px solid rgba(255,255,255,.12);
        }

        .brand-link {
            color: white !important;
            justify-content: center;
        }

        .brand-logo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--sibdi-light);
            color: var(--sibdi-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin-right: 10px;
        }

        .brand-text {
            font-weight: 700 !important;
            letter-spacing: 1px;
        }

        .app-sidebar .nav-link {
            color: #e1e9e3 !important;
            margin: 3px 10px;
            border-radius: 8px;
            transition: .2s;
        }

        .app-sidebar .nav-link:hover {
            background: rgba(255,255,255,.12) !important;
            color: white !important;
        }

        .app-sidebar .nav-link.active {
            background: var(--sibdi-light) !important;
            color: var(--sibdi-dark) !important;
            font-weight: 700;
        }

        .app-sidebar .nav-icon {
            color: inherit !important;
        }

        .app-header {
            background: white !important;
            border-bottom: 1px solid #e5e9e5;
        }

        .app-header .nav-link {
            color: var(--sibdi-dark) !important;
        }

        .app-main {
            background: var(--sibdi-bg);
        }

        .app-content-header h3 {
            color: var(--sibdi-dark);
            font-weight: 700;
        }

        .sibdi-card {
            background: white;
            border: 1px solid #e6ebe5;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(40,60,50,.04);
        }

        .welcome-card {
            background: linear-gradient(120deg, #354F45, #52796F);
            color: white;
            border-radius: 14px;
            padding: 28px;
        }

        .welcome-card h2 {
            font-weight: 700;
        }

        .welcome-icon {
            font-size: 75px;
            opacity: .2;
        }

        .quick-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 16px;
            border: 1px solid #e6ebe5;
            border-radius: 10px;
            text-decoration: none;
            color: #354F45;
            background: white;
            transition: .2s;
            height: 100%;
        }

        .quick-link:hover {
            color: #52796F;
            border-color: #52796F;
            transform: translateY(-2px);
        }

        .quick-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #DDE5D8;
            color: #354F45;
            border-radius: 10px;
            font-size: 21px;
            flex-shrink: 0;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--sibdi-light);
            color: var(--sibdi-dark);
            display: inline-flex;
            justify-content: center;
            align-items: center;
            margin-right: 7px;
        }

        .app-footer {
            background: white;
            border-top: 1px solid #e5e9e5;
        }

        .sidebar-heading {
            color: #b9c9bf;
            font-size: 11px;
            letter-spacing: 1px;
            padding: 15px 20px 5px;
            text-transform: uppercase;
        }

        @media (max-width: 767px) {
            .welcome-icon {
                display: none;
            }

            .welcome-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg sidebar-collapse bg-body-tertiary">

<div class="app-wrapper">

    <!-- NAVBAR -->
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">

            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                        <i class="bi bi-list fs-4"></i>
                    </a>
                </li>

                <li class="nav-item d-none d-md-block">
                    <a href="./" class="nav-link" style="font-size: 22px; font-weight: 700; letter-spacing: 1px;">
                        SIBDI
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">

                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <span class="user-avatar">
                            <i class="bi bi-person-fill"></i>
                        </span>

                        <?= htmlspecialchars($namaPetugas) ?>
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end">

                        <li>
                            <div class="dropdown-item-text">
                                <strong><?= htmlspecialchars($namaPetugas) ?></strong>
                                <br>
                                <small class="text-muted">
                                    @<?= htmlspecialchars($usernamePetugas) ?>
                                </small>
                                <br>
                                <small class="text-success">
                                    Petugas SIBDI
                                </small>
                            </div>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a class="dropdown-item" href="../logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Keluar
                            </a>
                        </li>

                    </ul>
                </li>
            </ul>

        </div>
    </nav>

    <!-- SIDEBAR -->
    <aside class="app-sidebar shadow" data-bs-theme="dark">

        <div class="sidebar-brand">
            <a href="./" class="brand-link">
                <a href="./" class="brand-link">
                    <img src="../assest/img/SIBDI.png"
                        alt="Logo SIBDI"
                        class="brand-image"
                        style="width: 35px; height: 35px; object-fit: contain;">

                <span class="brand-text fw-bold">SIBDI</span>

            </a>
        </div>

        <div class="sidebar-wrapper">

            <nav class="mt-2">

                <div class="sidebar-heading">
                    Menu Petugas
                </div>

                <ul class="nav sidebar-menu flex-column"
                    data-lte-toggle="treeview"
                    role="menu">

                    <?php foreach ($menus as $key => $menu): ?>

                        <li class="nav-item">

                            <a href="./?page=<?= urlencode($key) ?>"
                               class="nav-link <?= $page === $key ? 'active' : '' ?>">

                                <i class="nav-icon <?= $menu['icon'] ?>"></i>

                                <p><?= htmlspecialchars($menu['label']) ?></p>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </nav>

        </div>

    </aside>

    <!-- KONTEN -->
    <main class="app-main">

        <div class="app-content-header">

            <div class="container-fluid">

                <div class="row">

                    <div class="col-sm-6">

                        <h3 class="mb-0">
                            <?= htmlspecialchars($judulKonten) ?>
                        </h3>

                    </div>

                    <div class="col-sm-6">

                        <ol class="breadcrumb float-sm-end">

                            <li class="breadcrumb-item">
                                <a href="./">SIBDI</a>
                            </li>

                            <li class="breadcrumb-item active">
                                <?= htmlspecialchars($judulHalaman) ?>
                            </li>

                        </ol>

                    </div>

                </div>

            </div>

        </div>

        <div class="app-content">

            <div class="container-fluid">

                <?php
                require_once __DIR__ . '/route.php';
                ?>

            </div>

        </div>

    </main>

    <!-- FOOTER -->
    <footer class="app-footer">

        <div class="float-end d-none d-sm-inline text-muted">
            Sistem Informasi Budidaya Ikan
        </div>

        <strong>
            Copyright &copy; <?= date('Y') ?> SIBDI.
        </strong>

        <span class="text-muted">
            All rights reserved.
        </span>

    </footer>

</div>

<!-- JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="../assest/js/adminlte.js"></script>

</body>
</html>
