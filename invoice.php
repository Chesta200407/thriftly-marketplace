
<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$id_pesanan = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$id_user = (int) $_SESSION["user_id"];

if ($id_pesanan <= 0) {
    die("Nomor pesanan tidak valid.");
}

$stmt = $conn->prepare("
    SELECT orders.*, users.nama, users.email, users.no_hp
    FROM orders
    JOIN users ON orders.user_id = users.id
    WHERE orders.id = ? AND orders.user_id = ?
");

$stmt->execute([$id_pesanan, $id_user]);
$pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pesanan) {
    die("Pesanan tidak ditemukan atau Anda tidak memiliki akses.");
}

$stmtDetail = $conn->prepare("
    SELECT order_details.*, products.nama_produk, products.gambar
    FROM order_details
    JOIN products ON order_details.product_id = products.id
    WHERE order_details.order_id = ?
");

$stmtDetail->execute([$id_pesanan]);
$detail_pesanan = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Pesanan - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6fa;
        }

        .invoice {
            max-width: 850px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
        }

        .judul {
            color: #172554;
        }

        .total {
            background: #f1f5f9;
            padding: 18px;
            border-radius: 8px;
        }

        @media print {
            body {
                background: white;
            }

            .invoice {
                margin: 0 auto;
                box-shadow: none;
            }

            .tombol {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="invoice shadow-sm">

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="judul fw-bold">THRIFTLY</h2>
            <p class="text-muted mb-0">Bukti Transaksi Pesanan</p>
        </div>

        <div class="text-end">
            <h5 class="fw-bold">INVOICE</h5>
            <p class="mb-0">#<?= $id_pesanan ?></p>
        </div>
    </div>

    <hr>

    <div class="row mb-4">
        <div class="col-md-6">
            <h6 class="fw-bold">Informasi Pelanggan</h6>
            <p class="mb-1"><?= aman($pesanan["nama"]) ?></p>
            <p class="mb-1"><?= aman($pesanan["email"]) ?></p>
            <p class="mb-1"><?= aman($pesanan["no_hp"]) ?></p>
            <p class="mb-1"><?= nl2br(aman($pesanan["alamat_pengiriman"])) ?></p>
        </div>

        <div class="col-md-6 text-md-end mt-3 mt-md-0">
            <h6 class="fw-bold">Informasi Pesanan</h6>
            <p class="mb-1">
                Tanggal:
                <?= date("d-m-Y H:i", strtotime($pesanan["tanggal_pesanan"])) ?>
            </p>
            <p class="mb-1">
                Status:
                <span class="badge bg-primary">
                    <?= aman($pesanan["status"]) ?>
                </span>
            </p>
        </div>
    </div>

    <h6 class="fw-bold mb-3">Rincian Produk</h6>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detail_pesanan as $item): ?>
                    <tr>
                        <td><?= aman($item["nama_produk"]) ?></td>
                        <td>
                            Rp<?= number_format($item["harga"], 0, ",", ".") ?>
                        </td>
                        <td><?= (int) $item["jumlah"] ?></td>
                        <td>
                            Rp<?= number_format(
                                $item["harga"] * $item["jumlah"],
                                0,
                                ",",
                                "."
                            ) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="total text-end mt-3">
        <h5 class="fw-bold mb-0">
            Total Pembayaran:
            Rp<?= number_format($pesanan["total_harga"], 0, ",", ".") ?>
        </h5>
    </div>

    <p class="text-center text-muted mt-4">
        Terima kasih telah berbelanja di Thriftly!
    </p>

    <div class="tombol d-flex justify-content-center gap-2 mt-4">
        <button onclick="window.print()" class="btn btn-primary">
            Cetak Invoice
        </button>

        <a href="index.php" class="btn btn-outline-secondary">
            Kembali ke Beranda
        </a>
    </div>

</div>

</body>
</html>
