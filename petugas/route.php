
<?php

$p = $_GET['page'] ?? 'dashboard';

switch ($p) {

    case 'dashboard':
        require_once __DIR__ . '/dashboard.php';
        break;
    case 'kolam':
        require_once __DIR__ . '/datakolam.php';
        break;
    case 'jenis-ikan':
        require_once __DIR__ . '/datajenisikan.php';
        break;
    case 'penebaran':
        require_once __DIR__ . '/penebaran.php';
        break;
    case 'tambah-penebaran':
        require_once __DIR__ . '/tambah-penebaran.php';
        break;
    case 'edit-penebaran':
        require_once __DIR__ . '/edit-penebaran.php';
        break;
    case 'pemberian-pakan':
        require_once __DIR__ . '/pemberianpakan.php';
        break;
    case 'tambah-pemberian-pakan':
        require_once __DIR__ . '/tambah-pemberianpakan.php';
        break;
    case 'edit-pemberian-pakan':
        require_once __DIR__ . '/edit-pemberianpakan.php';
        break;
    case 'kondisi-kolam':
        require_once __DIR__ . '/kondisikolam.php';
        break;

    case 'tambah-kondisi-kolam':
        require_once __DIR__ . '/tambah-kondisikolam.php';
        break;

    case 'edit-kondisi-kolam':
        require_once __DIR__ . '/edit-kondisikolam.php';
        break;
    case 'kematian-ikan':
        require_once __DIR__ . '/kematianikan.php';
        break;

    case 'tambah-kematian-ikan':
        require_once __DIR__ . '/tambah-kematianikan.php';
        break;

    case 'edit-kematian-ikan':
        require_once __DIR__ . '/edit-kematianikan.php';
        break;
    case 'panen':
        require_once __DIR__ . '/panen.php';
        break;

    case 'tambah-panen':
        require_once __DIR__ . '/tambah-panen.php';
        break;
    case 'laporan':
        require_once __DIR__ . '/laporan.php';
        break;
    default:
        require_once __DIR__ . '/dashboard.php';
        break;
}

?>
