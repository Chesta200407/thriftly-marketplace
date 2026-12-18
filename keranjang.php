
<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

$pesan = "";
$jenisPesan = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "tambah") {

        $id = (int)($_POST["product_id"] ?? 0);
        $jumlah = (int)($_POST["jumlah"] ?? 1);

        $stmt = $conn->prepare("
            SELECT id, nama_produk, stok
            FROM products
            WHERE id = ?
        ");
        $stmt->execute([$id]);

        $produk = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produk || $jumlah < 1) {
            $pesan = "Produk tidak valid.";
            $jenisPesan = "danger";

        } elseif ($jumlah + ($_SESSION["keranjang"][$id] ?? 0) > (int)$produk["stok"]) {
            $pesan = "Jumlah produk melebihi stok yang tersedia.";
            $jenisPesan = "danger";

        } else {
            $_SESSION["keranjang"][$id] =
                ($_SESSION["keranjang"][$id] ?? 0) + $jumlah;

            $pesan = "Produk berhasil ditambahkan ke keranjang.";
        }

    } elseif ($aksi === "ubah") {

        foreach ($_POST["jumlah"] ?? [] as $id => $jumlah) {

            $id = (int)$id;
            $jumlah = (int)$jumlah;

            if ($jumlah <= 0) {
                unset($_SESSION["keranjang"][$id]);
                continue;
            }

            $stmt = $conn->prepare("
                SELECT stok FROM products WHERE id = ?
            ");
            $stmt->execute([$id]);

            $stok = $stmt->fetchColumn();

            if ($stok === false) {
                unset($_SESSION["keranjang"][$id]);
            } else {
                $_SESSION["keranjang"][$id] = min($jumlah, (int)$stok);
            }
        }

        $pesan = "Keranjang berhasil diperbarui.";

    } elseif ($aksi === "hapus") {

        $id = (int)($_POST["product_id"] ?? 0);
        unset($_SESSION["keranjang"][$id]);

        $pesan = "Produk berhasil dihapus dari keranjang.";
    }
}

$daftarProduk = [];
$totalHarga = 0;

if (!empty($_SESSION["keranjang"])) {

    $ids = array_keys($_SESSION["keranjang"]);
    $placeholders = implode(",", array_fill(0, count($ids), "?"));

    $stmt = $conn->prepare("
        SELECT id, nama_produk, harga, stok, ukuran, gambar
        FROM products
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($ids);
    $daftarProduk = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($daftarProduk as &$produk) {
        $produk["jumlah"] = $_SESSION["keranjang"][$produk["id"]];
        $produk["subtotal"] = $produk["harga"] * $produk["jumlah"];
        $totalHarga += $produk["subtotal"];
    }

    unset($produk);
}

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja - Thriftly</title>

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

        .cart-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
        }

        .product-image {
            width: 85px;
            height: 85px;
            object-fit: cover;
            border-radius: 9px;
            background: #eee;
        }

        .no-image {
            width: 85px;
            height: 85px;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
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
            <i class="bi bi-arrow-left"></i> Belanja Lagi
        </a>
    </div>
</nav>

<div class="container py-5">

    <h2 class="fw-bold mb-4">
        <i class="bi bi-cart3"></i> Keranjang Belanja
    </h2>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?= e($jenisPesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($daftarProduk)): ?>

        <div class="row g-4">

            <div class="col-lg-8">

                <div class="cart-card shadow-sm">

                    <form method="POST">
                        <input type="hidden" name="aksi" value="ubah">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>
                                    <tr>
                                        <th>Produk</th>
                                        <th>Harga</th>
                                        <th>Jumlah</th>
                                        <th>Subtotal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach ($daftarProduk as $produk): ?>

                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">

                                                    <?php if (!empty($produk["gambar"])): ?>
                                                        <img src="<?= e($produk["gambar"]) ?>" class="product-image">
                                                    <?php else: ?>
                                                        <div class="no-image">
                                                            <i class="bi bi-image"></i>
                                                        </div>
                                                    <?php endif; ?>

                                                    <div>
                                                        <strong><?= e($produk["nama_produk"]) ?></strong>
                                                        <div class="text-muted small">
                                                            Ukuran: <?= e($produk["ukuran"] ?: "-") ?>
                                                        </div>
                                                    </div>

                                                </div>
                                            </td>

                                            <td>
                                                Rp <?= number_format($produk["harga"], 0, ",", ".") ?>
                                            </td>

                                            <td>
                                                <input
                                                    type="number"
                                                    name="jumlah[<?= (int)$produk["id"] ?>]"
                                                    class="form-control"
                                                    style="width:85px"
                                                    min="0"
                                                    max="<?= (int)$produk["stok"] ?>"
                                                    value="<?= (int)$produk["jumlah"] ?>">
                                            </td>

                                            <td>
                                                Rp <?= number_format($produk["subtotal"], 0, ",", ".") ?>
                                            </td>

                                            <td>
                                                <button
                                                    type="submit"
                                                    form="hapus<?= (int)$produk["id"] ?>"
                                                    class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-repeat"></i>
                            Perbarui Keranjang
                        </button>

                    </form>

                    <?php foreach ($daftarProduk as $produk): ?>
                        <form method="POST" id="hapus<?= (int)$produk["id"] ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="product_id" value="<?= (int)$produk["id"] ?>">
                        </form>
                    <?php endforeach; ?>

                </div>

            </div>

            <div class="col-lg-4">

                <div class="cart-card shadow-sm">

                    <h5 class="fw-bold mb-3">Ringkasan Belanja</h5>

                    <div class="d-flex justify-content-between mb-3">
                        <span>Total Produk</span>
                        <strong>
                            <?= array_sum($_SESSION["keranjang"]) ?>
                        </strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-4">
                        <strong>Total Harga</strong>
                        <strong class="text-success">
                            Rp <?= number_format($totalHarga, 0, ",", ".") ?>
                        </strong>
                    </div>

                    <a href="checkout.php" class="btn btn-success w-100">
                        <i class="bi bi-credit-card"></i> Lanjut ke Checkout
                    </a>

                </div>

            </div>

        </div>

    <?php else: ?>

        <div class="cart-card text-center shadow-sm py-5">
            <i class="bi bi-cart-x fs-1 text-secondary"></i>

            <h4 class="fw-bold mt-3">Keranjang Masih Kosong</h4>

            <p class="text-muted">
                Yuk, temukan pakaian thrift favoritmu!
            </p>

            <a href="index.php" class="btn btn-success">
                Mulai Belanja
            </a>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
