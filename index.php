<?php
session_start();
require_once "config/database.php";

$q = trim($_GET["q"] ?? "");
$kategori = (int) ($_GET["kategori"] ?? 0);

$stmtKategori = $conn->query("
    SELECT * FROM categories
    ORDER BY nama_kategori ASC
");
$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT
        p.*,
        c.nama_kategori,
        (
            SELECT ROUND(AVG(r.rating))
            FROM reviews r
            WHERE r.product_id = p.id
        ) AS rating_rata,
        (
            SELECT COUNT(*)
            FROM reviews r
            WHERE r.product_id = p.id
        ) AS jumlah_ulasan
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.stok > 0
";

$params = [];

if ($q !== "") {
    $sql .= " AND p.nama_produk LIKE :q";
    $params[":q"] = "%$q%";
}

if ($kategori > 0) {
    $sql .= " AND p.category_id = :kategori";
    $params[":kategori"] = $kategori;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$produkList = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thriftly - Fashion Preloved Pilihan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8f7f3;
            color: #172b4d;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: white;
            padding: 17px 0;
        }

        .brand {
            font-size: 27px;
            font-weight: bold;
            color: #172b4d;
            text-decoration: none;
        }

        .brand span {
            color: #72977e;
        }

        .hero {
            background: #172b4d;
            color: white;
            padding: 75px 35px;
            border-radius: 18px;
            margin-top: 30px;
        }

        .hero h1 {
            font-size: 42px;
            font-weight: bold;
        }

        .hero p {
            color: #d0d9e5;
            max-width: 500px;
        }

        .hero-btn {
            background: #8fb49a;
            color: #172b4d;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin-top: 12px;
        }

        .section-title {
            font-weight: bold;
            margin-bottom: 20px;
        }

        .category-item {
            background: white;
            border: 1px solid #e8edf2;
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            color: #172b4d;
            text-decoration: none;
            display: block;
            transition: .2s;
        }

        .category-item:hover {
            background: #eaf1eb;
            transform: translateY(-3px);
        }

        .category-item i {
            font-size: 27px;
            display: block;
            margin-bottom: 8px;
        }

        .product-card {
            background: white;
            border: 1px solid #e8edf2;
            border-radius: 13px;
            overflow: hidden;
            height: 100%;
            transition: .2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,.07);
        }

        .product-image {
            width: 100%;
            height: 230px;
            object-fit: cover;
            background: #ecebe5;
        }

        .no-image {
            height: 230px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #ecebe5;
            color: #929b9e;
            font-size: 40px;
        }

        .product-info {
            padding: 15px;
        }

        .product-name {
            font-weight: bold;
            font-size: 15px;
            min-height: 40px;
        }

        .product-price {
            color: #5c8d73;
            font-size: 18px;
            font-weight: bold;
        }

        .product-meta {
            font-size: 12px;
            color: #8b97a7;
        }

        .search-box {
            border-radius: 9px;
            padding: 11px;
        }

        footer {
            background: #172b4d;
            color: white;
            margin-top: 70px;
            padding: 30px 0;
        }

        @media(max-width: 576px) {
            .hero {
                padding: 45px 22px;
            }

            .hero h1 {
                font-size: 30px;
            }

            .product-image,
            .no-image {
                height: 180px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg shadow-sm">
    <div class="container">

        <a href="index.php" class="brand">
            thriftly<span>.</span>
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#menuNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuNavbar">

            
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <li class="nav-item">
                    <a href="index.php" class="nav-link">Beranda</a>
                </li>

                <li class="nav-item">
                    <a href="#kategori" class="nav-link">Kategori</a>
                </li>

                <li class="nav-item">
                    <a href="#produk" class="nav-link">Produk</a>
                </li>

                <li class="nav-item">
                    <a href="cek_pesanan.php" class="nav-link">
                        <i class="bi bi-box-seam"></i> Cek Pesanan
                    </a>
                </li>

                <?php if (isset($_SESSION["user_id"])): ?>

                    <li class="nav-item">
                        <span class="nav-link">
                            <i class="bi bi-person-circle"></i>
                            Halo, <?= e($_SESSION["user_nama"]) ?>
                        </span>
                    </li>

                    <li class="nav-item">
                        <a href="profile.php" class="nav-link">
                            <i class="bi bi-person-circle"></i> Profil Saya
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="riwayat_pesanan.php" class="nav-link">
                            <i class="bi bi-clock-history"></i> Riwayat Pesanan
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="logout.php" class="btn btn-outline-danger">
                            Logout
                        </a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a href="login.php" class="nav-link">Login</a>
                    </li>

                    <li class="nav-item">
                        <a href="register.php" class="btn btn-primary">
                            Daftar
                        </a>
                    </li>

                <?php endif; ?>

                <li class="nav-item">
                    <a href="admin/dashboard.php" class="nav-link">Admin</a>
                </li>

            </ul>


        </div>
    </div>
</nav>

<div class="container">

    <section class="hero">
        <div class="row align-items-center">

            <div class="col-lg-7">
                <h1>Temukan Gaya Unik dengan Harga Menarik.</h1>

                <p class="mt-3">
                    Jelajahi koleksi pakaian thrift pilihan.
                    Tampil percaya diri dengan gaya yang lebih hemat
                    dan tetap berkualitas.
                </p>

                <a href="#produk" class="hero-btn">
                    Jelajahi Produk
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="col-lg-5 text-center mt-4 mt-lg-0">
                <i class="bi bi-bag-heart" style="font-size:130px;color:#8fb49a"></i>
            </div>

        </div>
    </section>

    <section id="kategori" class="mt-5">

        <h3 class="section-title">Kategori Pilihan</h3>

        <div class="row g-3">

            <?php foreach ($kategoriList as $kat): ?>

                <div class="col-6 col-md-4 col-lg-2">

                    <a href="index.php?kategori=<?= (int)$kat["id"] ?>#produk"
                        class="category-item">

                        <i class="bi bi-tags"></i>

                        <strong><?= e($kat["nama_kategori"]) ?></strong>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

    <section id="produk" class="mt-5">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>
                <h3 class="section-title mb-1">Koleksi Produk</h3>
                <p class="text-muted mb-0">
                    Temukan pakaian thrift favoritmu.
                </p>
            </div>

            <form method="GET" action="index.php" class="d-flex gap-2">

                <?php if ($kategori > 0): ?>
                    <input type="hidden" name="kategori" value="<?= $kategori ?>">
                <?php endif; ?>

                <input
                    type="search"
                    name="q"
                    class="form-control search-box"
                    placeholder="Cari produk..."
                    value="<?= e($q) ?>">

                <button type="submit" class="btn btn-dark">
                    <i class="bi bi-search"></i>
                </button>

            </form>

        </div>

        <div class="row g-4">

            <?php if (count($produkList) > 0): ?>

                <?php foreach ($produkList as $produk): ?>

                    <div class="col-6 col-md-4 col-lg-3">

                        <a href="detail_produk.php?id=<?= (int)$produk["id"] ?>"
                            class="product-card text-decoration-none text-dark d-block">

                            <?php if (!empty($produk["gambar"])): ?>

                                <img
                                    src="<?= e($produk["gambar"]) ?>"
                                    class="product-image"
                                    alt="<?= e($produk["nama_produk"]) ?>">

                            <?php else: ?>

                                <div class="no-image">
                                    <i class="bi bi-image"></i>
                                </div>

                            <?php endif; ?>

                            <div class="product-info">

                                <div class="product-meta mb-2">
                                    <?= e($produk["nama_kategori"] ?? "Tanpa kategori") ?>
                                </div>

                                <div class="product-name">
                                    <?= e($produk["nama_produk"]) ?>
                                </div>

                                <div class="product-meta mt-2">
                                    <?php if ((int)$produk["jumlah_ulasan"] > 0): ?>
                                        <i class="bi bi-star-fill text-warning"></i>
                                        <?= (int)$produk["rating_rata"] ?>/5
                                        <span class="text-muted">
                                            (<?= (int)$produk["jumlah_ulasan"] ?> ulasan)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Belum ada ulasan</span>
                                    <?php endif; ?>
                                </div>

                                <div class="product-price mt-2">
                                    Rp <?= number_format($produk["harga"], 0, ",", ".") ?>
                                </div>

                                <div class="product-meta mt-2">
                                    Ukuran: <?= e($produk["ukuran"] ?: "-") ?>
                                    <br>
                                    Stok: <?= (int)$produk["stok"] ?>
                                </div>

                            </div>

                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">
                    <div class="alert alert-light text-center py-5">
                        <i class="bi bi-search fs-1"></i>
                        <h5 class="mt-3">Produk belum ditemukan</h5>
                        <p class="text-muted mb-0">
                            Coba gunakan kata pencarian atau kategori lain.
                        </p>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<footer>
    <div class="container text-center">
        <h4 class="fw-bold">thriftly.</h4>
        <p class="mb-1">
            Temukan gaya baru, gunakan kembali yang berkualitas.
        </p>
        <small>© <?= date("Y") ?> Thriftly Marketplace.</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
