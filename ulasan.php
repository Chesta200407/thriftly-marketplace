
<?php
require_once "config/database.php";

$error = "";
$berhasil = false;

$productId = (int) ($_GET["produk"] ?? $_POST["produk"] ?? 0);
$namaProduk = "";

$stmtProduk = $conn->prepare(
    "SELECT id, nama_produk FROM products WHERE id = ?"
);
$stmtProduk->execute([$productId]);
$produk = $stmtProduk->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    die("Produk tidak ditemukan.");
}

$namaProduk = $produk["nama_produk"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomorPesanan = trim($_POST["nomor_pesanan"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $rating = (int) ($_POST["rating"] ?? 0);
    $komentar = trim($_POST["komentar"] ?? "");

    if ($nomorPesanan === "" || $email === "" || $komentar === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!ctype_digit($nomorPesanan)) {
        $error = "Nomor pesanan tidak valid.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif ($rating < 1 || $rating > 5) {
        $error = "Rating harus antara 1 sampai 5.";
    } else {
        $stmt = $conn->prepare("
            SELECT orders.user_id
            FROM orders
            JOIN users ON orders.user_id = users.id
            JOIN order_details ON orders.id = order_details.order_id
            WHERE orders.id = ?
            AND users.email = ?
            AND order_details.product_id = ?
            AND orders.status != 'dibatalkan'
            LIMIT 1
        ");

        $stmt->execute([
            (int) $nomorPesanan,
            $email,
            $productId
        ]);

        $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pesanan) {
            $error = "Pesanan tidak ditemukan atau produk belum pernah dibeli dengan email tersebut.";
        } else {
            $userId = (int) $pesanan["user_id"];

            $stmtCek = $conn->prepare("
                SELECT id FROM reviews
                WHERE user_id = ? AND product_id = ?
                LIMIT 1
            ");
            $stmtCek->execute([$userId, $productId]);

            if ($stmtCek->fetch()) {
                $error = "Kamu sudah memberikan ulasan untuk produk ini.";
            } else {
                $stmtSimpan = $conn->prepare("
                    INSERT INTO reviews
                    (user_id, product_id, rating, komentar)
                    VALUES (?, ?, ?, ?)
                ");

                $stmtSimpan->execute([
                    $userId,
                    $productId,
                    $rating,
                    $komentar
                ]);

                $berhasil = true;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tulis Ulasan - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 650px;">
        <div class="card-body p-4">

            <h3 class="fw-bold mb-2">Tulis Ulasan Produk</h3>
            <p class="text-muted">
                Produk: <?= htmlspecialchars($namaProduk) ?>
            </p>

            <?php if ($berhasil): ?>

                <div class="alert alert-success">
                    Ulasan berhasil dikirim. Terima kasih atas penilaianmu!
                </div>

                <a href="detail_produk.php?id=<?= $productId ?>"
                   class="btn btn-success">
                    Kembali ke Detail Produk
                </a>

            <?php else: ?>

                <?php if ($error !== ""): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="produk" value="<?= $productId ?>">

                    <div class="mb-3">
                        <label class="form-label">Nomor Pesanan</label>
                        <input type="number" name="nomor_pesanan"
                               class="form-control" min="1"
                               value="<?= htmlspecialchars($_POST["nomor_pesanan"] ?? "") ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Pembelian</label>
                        <input type="email" name="email"
                               class="form-control"
                               value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Rating Produk</label>
                        <select name="rating" class="form-select" required>
                            <option value="">Pilih rating</option>
                            <option value="5">★★★★★ - Sangat Baik</option>
                            <option value="4">★★★★ - Baik</option>
                            <option value="3">★★★ - Cukup</option>
                            <option value="2">★★ - Kurang</option>
                            <option value="1">★ - Sangat Kurang</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Komentar</label>
                        <textarea name="komentar" class="form-control"
                                  rows="4" required><?= htmlspecialchars($_POST["komentar"] ?? "") ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        Kirim Ulasan
                    </button>
                </form>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
