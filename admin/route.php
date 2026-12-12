<?php

$p = $_GET['page'] ?? 'dashboard';

switch ($p) {

    case 'dashboard':
        require_once __DIR__ . '/dasbord.php';
        break;

    case 'kolam':
        require_once __DIR__ . '/datakolam.php';
        break;
    
    case 'tambah-kolam':
        require_once __DIR__ . '/tambah-kolam.php';
        break;
    
    case 'edit-kolam':
        require_once __DIR__ . '/edit-kolam.php';
        break;

    case 'jenis-ikan':
        require_once __DIR__ . '/datajenisikan.php';
        break;
    
    case 'tambah-jenis-ikan':
        require_once __DIR__ . '/tambah-jenis-ikan.php';
        break;
        
    case 'edit-jenis-ikan':
        require_once __DIR__ . '/edit-jenis-ikan.php';
        break;

    case 'penebaran':
        require_once __DIR__ . '/penebaran.php';
        break;
    
    case 'tambah-penebaran':
        require_once __DIR__. '/tambah-penebaran.php';
        break;

    case 'edit-penebaran':
        require_once __DIR__. '/edit-penebaran.php';
        break;

    case 'pakan':
        require_once __DIR__ . '/datapakan.php';
        break;

    case 'tambah-pakan':
        require_once __DIR__ . '/tambah-pakan.php';
        break;

    case 'edit-pakan':
        require_once __DIR__ . '/edit-pakan.php';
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
        require_once __DIR__. '/tambah-kondisikolam.php';
        break;

    case 'edit-kondisi-kolam':
        require_once __DIR__. '/edit-kondisikolam.php';
        break;

    case 'kematian-ikan':
        require_once __DIR__ . '/kematian-ikan.php';
        break;
    
    case 'tambah-kematian-ikan':
        require_once __DIR__. '/tambah-kematianikan.php';
        break;

    case 'edit-kematian-ikan':
        require_once __DIR__. '/edit-kematianikan.php';
        break;

    case 'panen':
        require_once __DIR__ . '/panen.php';
        break;

    case 'tambah-panen':
        require_once __DIR__. '/tambah-panen.php';
        break;

    case 'edit-panen':
        require_once __DIR__. '/edit-panen.php';
        break;

    case 'laporan':
        require_once __DIR__ . '/laporan.php';
        break;

    case 'petugas':
        require_once __DIR__ . '/petugas.php';
        break;

    case 'tambah-petugas':
        require_once __DIR__. '/tambah-petugas.php';
        break;
   
    default:
        require_once __DIR__ . '/dasbord.php';
        break;
}

?>