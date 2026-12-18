
<?php
require_once "config/database.php";

$pesanan = null;
$detailPesanan = [];
$error = "";

$nomorPesanan = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomorPesanan = trim($_POST["nomor_pesanan"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($nomorPesanan === "" || $email === "") {
        $error = "Nomor pesanan dan email wajib diisi.";
    } elseif (!ctype_digit($nomorPesanan)) {
        $error = "Nomor pesanan tidak valid.";
    } else {
        $stmt = $conn->prepare(
            "SELECT orders.*, users.nama, users.email
             FROM orders
             JOIN users ON orders.user_id = users.id
             WHERE orders.id = ? AND users.email = ?
             LIMIT 1"
        );

        $stmt->execute([(int) $nomorPesanan, $email]);
        $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pesanan) {
            $stmtDetail = $conn->prepare(
                "SELECT order_details.*, products.nama_produk, products.gambar
                 FROM order_details
                 JOIN products ON order_details.product_id = products.id
                 WHERE order_details.order_id = ?"
            );

            $stmtDetail->execute([$pesanan["id"]]);
            $detailPesanan = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = "Pesanan tidak ditemukan. Periksa kembali nomor pesanan dan email.";
        }
    }
}

function warnaStatus($status) {
    switch ($status) {
        case "menunggu":
            return "warning";
        case "diproses":
            return "primary";
        case "dikirim":
            return "info";
        case "selesai":
            return "success";
        case "dibatalkan":
            return "danger";
        default:
            return "secondary";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Pesanan - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="mb-4">
        <a href="index.php" class="text-decoration-none">
            &larr; Kembali ke Beranda
        </a>
        <h2 class="fw-bold mt-3">Cek Status Pesanan</h2>
        <p class="text-muted">
            Masukkan nomor pesanan dan email untuk melihat status pembelian.
        </p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <form method="POST" action="cek_pesanan.php">
                <div class="mb-3">
                    <label class="form-label">Nomor Pesanan</label>
                    <input
                        type="number"
                        name="nomor_pesanan"
                        class="form-control"
                        value="<?= htmlspecialchars($nomorPesanan) ?>"
                        min="1"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-success">
                    Cek Pesanan
                </button>
            </form>

        </div>
    </div>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($pesanan): ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">Informasi Pesanan</h5>

                <p>
                    <strong>Nomor Pesanan:</strong>
                    #<?= (int) $pesanan["id"] ?>
                </p>

                <p>
                    <strong>Nama Pelanggan:</strong>
                    <?= htmlspecialchars($pesanan["nama"]) ?>
                </p>

                <p>
                    <strong>Tanggal Pesanan:</strong>
                    <?= date("d-m-Y H:i", strtotime($pesanan["tanggal_pesanan"])) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="badge bg-<?= warnaStatus($pesanan["status"]) ?>">
                        <?= htmlspecialchars(ucfirst($pesanan["status"])) ?>
                    </span>
                </p>

                <p>
                    <strong>Alamat Pengiriman:</strong><br>
                    <?= nl2br(htmlspecialchars($pesanan["alamat_pengiriman"])) ?>
                </p>

                <hr>

                <h5 class="fw-bold mb-3">Detail Produk</h5>

                <?php foreach ($detailPesanan as $item): ?>
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <div>
                            <strong>
                                <?= htmlspecialchars($item["nama_produk"]) ?>
                            </strong>
                            <div class="text-muted small">
                                <?= (int) $item["jumlah"] ?> ×
                                Rp<?= number_format((float) $item["harga"], 0, ",", ".") ?>
                            </div>
                        </div>

                        <div class="fw-semibold text-nowrap">
                            Rp<?= number_format(
                                (float) $item["harga"] * (int) $item["jumlah"],
                                0,
                                ",",
                                "."
                            ) ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <hr>

                <div class="d-flex justify-content-between fw-bold">
                    <span>Total Pembayaran</span>
                    <span class="text-success">
                        Rp<?= number_format((float) $pesanan["total_harga"], 0, ",", ".") ?>
                    </span>
                </div>
                <hr>

                <div class="d-flex justify-content-end gap-2 flex-wrap">
                    <a href="invoice.php?id=<?= (int) $pesanan["id"] ?>"
                    class="btn btn-primary">
                        <i class="bi bi-receipt"></i> Lihat Invoice
                    </a>

                    <button onclick="window.print()" class="btn btn-outline-secondary">
                        <i class="bi bi-printer"></i> Cetak Halaman
                    </button>
                </div>    
            </div>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
