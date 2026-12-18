
<?php
$judulHalaman = $judulHalaman ?? "Dashboard";
$menuAktif = $menuAktif ?? "dashboard";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judulHalaman) ?> - Thriftly</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6fa;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #101b35;
            position: fixed;
            top: 0;
            left: 0;
            color: white;
            padding: 20px 15px;
            z-index: 1000;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: block;
            padding: 8px 12px 25px;
        }

        .brand span {
            color: #4da3ff;
        }

        .sidebar-menu {
            color: #9eacc7;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 12px 10px;
            letter-spacing: 1px;
        }

        .sidebar a.menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 5px;
            color: #c4cde0;
            text-decoration: none;
            border-radius: 8px;
            transition: 0.2s;
        }

        .sidebar a.menu-link:hover,
        .sidebar a.menu-link.active {
            background: #2563eb;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            height: 70px;
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .content-area {
            padding: 28px;
        }

        .user-info {
            color: #344054;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 15px 8px;
            }

            .brand {
                font-size: 18px;
                padding: 10px 5px 25px;
            }

            .brand span,
            .brand-text,
            .sidebar-menu,
            .menu-text {
                display: none;
            }

            .sidebar a.menu-link {
                justify-content: center;
                padding: 13px 5px;
            }

            .main-content {
                margin-left: 70px;
            }

            .content-area {
                padding: 15px;
            }

            .topbar {
                padding: 0 15px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <a href="dashboard.php" class="brand">
        <i class="bi bi-bag-heart-fill"></i>
        Thrift<span>ly</span>
    </a>

    <div class="sidebar-menu">MENU UTAMA</div>

    <a href="dashboard.php"
       class="menu-link <?= $menuAktif === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="menu-text">Dashboard</span>
    </a>

    <a href="produk.php"
       class="menu-link <?= $menuAktif === 'produk' ? 'active' : '' ?>">
        <i class="bi bi-bag-fill"></i>
        <span class="menu-text">Manajemen Produk</span>
    </a>

    <a href="kategori.php"
       class="menu-link <?= $menuAktif === 'kategori' ? 'active' : '' ?>">
        <i class="bi bi-tags-fill"></i>
        <span class="menu-text">Kategori Produk</span>
    </a>

    <a href="pesanan.php"
       class="menu-link <?= $menuAktif === 'pesanan' ? 'active' : '' ?>">
        <i class="bi bi-receipt"></i>
        <span class="menu-text">Pesanan</span>
    </a>

    <a href="pelanggan.php"
       class="menu-link <?= $menuAktif === 'pelanggan' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span class="menu-text">Pelanggan</span>
    </a>

    <a href="ulasan.php"
    class="menu-link <?= $menuAktif === 'ulasan' ? 'active' : '' ?>">
        <i class="bi bi-star-fill"></i>
        <span class="menu-text">Manajemen Ulasan</span>
    </a>

    <div class="sidebar-menu">LAINNYA</div>

    <a href="laporan.php"
       class="menu-link <?= $menuAktif === 'laporan' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-fill"></i>
        <span class="menu-text">Laporan Penjualan</span>
    </a>

    <a href="pengaturan.php"
       class="menu-link <?= $menuAktif === 'pengaturan' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i>
        <span class="menu-text">Pengaturan</span>
    </a>

</aside>

<div class="main-content">

    <nav class="topbar">
        <div>
            <h5 class="mb-0 fw-bold"><?= htmlspecialchars($judulHalaman) ?></h5>
            <small class="text-muted">Thriftly Admin Panel</small>
        </div>

        <div class="user-info">
            <i class="bi bi-person-circle me-2"></i>
            Administrator
        </div>
    </nav>

    <main class="content-area">
