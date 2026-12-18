
<?php
require_once "config/database.php";

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

$stmt = $conn->prepare("
    SELECT p.*, c.nama_kategori
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
");

$stmt->execute([$id]);
$produk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    http_response_code(404);
}

$daftarUlasan = [];
$ratingRata = 0;
$jumlahUlasan = 0;

if ($produk) {
    $stmtUlasan = $conn->prepare("
        SELECT reviews.*, users.nama
        FROM reviews
        JOIN users ON reviews.user_id = users.id
        WHERE reviews.product_id = ?
        ORDER BY reviews.tanggal_ulasan DESC
    ");

    $stmtUlasan->execute([$id]);
    $daftarUlasan = $stmtUlasan->fetchAll(PDO::FETCH_ASSOC);

    $jumlahUlasan = count($daftarUlasan);

    if ($jumlahUlasan > 0) {
        $totalRating = 0;

        foreach ($daftarUlasan as $ulasan) {
            $totalRating += (int) $ulasan["rating"];
        }

        $ratingRata = $totalRating / $jumlahUlasan;
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $produk ? e($produk["nama_produk"]) : "Produk Tidak Ditemukan" ?>
        - Thriftly
    </title>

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

        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-top: 45px;
        }

        .product-image {
            width: 100%;
            height: 420px;
            object-fit: cover;
            border-radius: 12px;
            background: #ecebe5;
        }

        .no-image {
            width: 100%;
            height: 420px;
            background: #ecebe5;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 65px;
            color: #929b9e;
            border-radius: 12px;
        }

        .product-price {
            font-size: 28px;
            font-weight: bold;
            color: #5c8d73;
        }

        .info-item {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        footer {
            background: #172b4d;
            color: white;
            margin-top: 70px;
            padding: 30px 0;
        }
    </style>
</head>

<body>

<nav class="navbar shadow-sm">
    <div class="container">
        <a href="index.php" class="brand">
            thriftly<span>.</span>
        </a>

        <a href="index.php" class="btn btn-outline-dark">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</nav>

<div class="container">

    <?php if ($produk): ?>

        <div class="detail-card shadow-sm">

            <div class="row g-4">

                <div class="col-md-6">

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

                </div>

                <div class="col-md-6">

                    <span class="badge bg-success mb-3">
                        <?= e($produk["nama_kategori"] ?? "Tanpa kategori") ?>
                    </span>

                    <h2 class="fw-bold">
                        <?= e($produk["nama_produk"]) ?>
                    </h2>

                    <div class="product-price mt-3">
                        Rp <?= number_format($produk["harga"], 0, ",", ".") ?>
                    </div>

                    <hr>

                    <h5 class="fw-bold">Informasi Produk</h5>

                    <div class="info-item">
                        <strong>Ukuran:</strong>
                        <?= e($produk["ukuran"] ?: "-") ?>
                    </div>

                    <div class="info-item">
                        <strong>Kondisi:</strong>
                        <?= e($produk["kondisi"] ?: "-") ?>
                    </div>

                    <div class="info-item">
                        <strong>Stok:</strong>
                        <?= (int) $produk["stok"] ?> tersedia
                    </div>

                    <div class="mt-4">
                        <h5 class="fw-bold">Deskripsi Produk</h5>

                        <p class="text-muted">
                            <?= nl2br(e($produk["deskripsi"] ?: "Belum ada deskripsi produk.")) ?>
                        </p>
                    </div>

                    <?php if ((int)$produk["stok"] > 0): ?>

                        
                        <form action="keranjang.php" method="POST" class="mt-3">
                            <input type="hidden" name="aksi" value="tambah">
                            <input type="hidden" name="product_id" value="<?= (int)$produk["id"] ?>">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Jumlah Produk</label>
                                <input
                                    type="number"
                                    name="jumlah"
                                    class="form-control"
                                    value="1"
                                    min="1"
                                    max="<?= (int)$produk["stok"] ?>"
                                    required>
                            </div>

                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-cart-plus"></i>
                                Tambahkan ke Keranjang
                            </button>
                        </form>


                    <?php else: ?>

                        <button class="btn btn-secondary btn-lg mt-3" disabled>
                            Stok Habis
                        </button>

                    <?php endif; ?>

                </div>

            </div>

        </div>
        

        <div class="detail-card shadow-sm mt-4">

            <h4 class="fw-bold mb-3">Ulasan Pelanggan</h4>

            <div class="mb-4">
                <h2 class="text-warning fw-bold">
                    <?= number_format($ratingRata, 1) ?> / 5
                </h2>

                <div class="text-warning fs-4">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= round($ratingRata) ? "★" : "☆";
                    }
                    ?>
                </div>

                <p class="text-muted">
                    Berdasarkan <?= $jumlahUlasan ?> ulasan pelanggan
                </p>
            </div>

            <a href="ulasan.php?produk=<?= (int) $produk["id"] ?>"
               class="btn btn-success mb-4">
                <i class="bi bi-pencil-square"></i> Tulis Ulasan
            </a>

            <hr>

            <?php if (!empty($daftarUlasan)): ?>

                <?php foreach ($daftarUlasan as $ulasan): ?>

                    <div class="border-bottom py-3">

                        <h6 class="fw-bold mb-1">
                            <?= e($ulasan["nama"]) ?>
                        </h6>

                        <div class="text-warning mb-2">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= (int) $ulasan["rating"] ? "★" : "☆";
                            }
                            ?>
                        </div>

                        <p class="mb-1">
                            <?= nl2br(e($ulasan["komentar"])) ?>
                        </p>

                        <small class="text-muted">
                            <?= date("d-m-Y H:i", strtotime($ulasan["tanggal_ulasan"])) ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="text-muted">
                    Belum ada ulasan untuk produk ini.
                    Jadilah pelanggan pertama yang memberikan ulasan!
                </p>

            <?php endif; ?>

        </div>


    <?php else: ?>

        <div class="text-center py-5">
            <i class="bi bi-exclamation-circle fs-1 text-secondary"></i>
            <h3 class="mt-3">Produk Tidak Ditemukan</h3>
            <p class="text-muted">Produk yang kamu cari tidak tersedia.</p>

            <a href="index.php" class="btn btn-dark">
                Kembali ke Beranda
            </a>
        </div>

    <?php endif; ?>

</div>

<footer>
    <div class="container text-center">
        <h4 class="fw-bold">thriftly.</h4>
        <p>Temukan gaya baru, gunakan kembali yang berkualitas.</p>
        <small>© <?= date("Y") ?> Thriftly Marketplace.</small>
    </div>
</footer>

</body>
</html>
