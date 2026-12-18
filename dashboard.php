<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/database.php";

$judulHalaman = "Dashboard";
$menuAktif = "dashboard";

$totalProduk = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();

$totalKategori = $conn->query("SELECT COUNT(*) FROM categories")->fetchColumn();

$totalStok = $conn->query("SELECT COALESCE(SUM(stok), 0) FROM products")->fetchColumn();

$totalPesanan = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();

$totalPelanggan = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();

$produkTerbaru = $conn->query("
    SELECT products.*, categories.nama_kategori
    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    ORDER BY products.id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$produkStokMenipis = $conn->query("
    SELECT nama_produk, stok
    FROM products
    WHERE stok <= 5
    ORDER BY stok ASC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Selamat Datang di Thriftly!</h4>
        <p class="text-muted">
            Berikut ringkasan aktivitas marketplace thrift kamu.
        </p>
    </div>

    <div class="row">

        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-2">Total Produk</p>
                            <h3 class="fw-bold"><?= number_format($totalProduk) ?></h3>
                        </div>
                        <div class="text-primary fs-1">
                            <i class="bi bi-bag-fill"></i>
                        </div>
                    </div>
                    <a href="produk.php" class="text-decoration-none small">
                        Lihat produk <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-2">Total Kategori</p>
                            <h3 class="fw-bold"><?= number_format($totalKategori) ?></h3>
                        </div>
                        <div class="text-success fs-1">
                            <i class="bi bi-tags-fill"></i>
                        </div>
                    </div>
                    <a href="kategori.php" class="text-decoration-none small">
                        Lihat kategori <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-2">Total Stok</p>
                            <h3 class="fw-bold"><?= number_format($totalStok) ?></h3>
                        </div>
                        <div class="text-warning fs-1">
                            <i class="bi bi-box-seam-fill"></i>
                        </div>
                    </div>
                    <span class="text-muted small">Seluruh stok produk</span>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-2">Total Pesanan</p>
                            <h3 class="fw-bold"><?= number_format($totalPesanan) ?></h3>
                        </div>
                        <div class="text-danger fs-1">
                            <i class="bi bi-receipt"></i>
                        </div>
                    </div>
                    <a href="pesanan.php" class="text-decoration-none small">
                        Lihat pesanan <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>

    <div class="row">

        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Produk Terbaru</h5>
                </div>

                <div class="card-body table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (count($produkTerbaru) > 0): ?>
                                <?php $no = 1; ?>

                                <?php foreach ($produkTerbaru as $produk): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>

                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($produk["gambar"])): ?>
                                                    <img
                                                        src="../<?= htmlspecialchars($produk["gambar"]) ?>"
                                                        alt="Produk"
                                                        style="width:45px;height:45px;object-fit:cover;border-radius:6px;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                         style="width:45px;height:45px;">
                                                        <i class="bi bi-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>

                                                <span class="fw-semibold">
                                                    <?= htmlspecialchars($produk["nama_produk"]) ?>
                                                </span>
                                            </div>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($produk["nama_kategori"] ?? "-") ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format((float)$produk["harga"], 0, ",", ".") ?>
                                        </td>

                                        <td><?= number_format((int)$produk["stok"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Belum ada produk.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white">
                    <a href="produk.php" class="text-decoration-none">
                        Kelola semua produk <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

            </div>
        </div>

        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Informasi Toko</h5>
                </div>

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Total Pelanggan</span>
                        <strong><?= number_format($totalPelanggan) ?></strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Total Produk</span>
                        <strong><?= number_format($totalProduk) ?></strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Total Kategori</span>
                        <strong><?= number_format($totalKategori) ?></strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Total Stok</span>
                        <strong><?= number_format($totalStok) ?></strong>
                    </div>

                    <hr>

                    <div class="mt-4">
                        <h6 class="fw-bold mb-3">Stok Menipis</h6>

                        <?php if (count($produkStokMenipis) > 0): ?>
                            <?php foreach ($produkStokMenipis as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span><?= htmlspecialchars($item["nama_produk"]) ?></span>
                                    <span class="badge bg-warning text-dark">
                                        <?= number_format((int)$item["stok"]) ?> tersisa
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted small">
                                Tidak ada produk dengan stok menipis.
                            </p>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>

    </div>

</div>

<?php include "footer.php"; ?>
