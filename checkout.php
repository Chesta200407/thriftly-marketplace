<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["user_id"];

$stmtUser = $conn->prepare("
    SELECT id, nama, email, no_hp, alamat
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmtUser->execute([$idUser]);
$dataPelanggan = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$dataPelanggan) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$keranjang = $_SESSION["keranjang"] ?? [];
$error = "";
$berhasil = false;
$nomorPesanan = null;

$nama = $dataPelanggan["nama"];
$email = $dataPelanggan["email"];
$no_hp = $dataPelanggan["no_hp"];
$alamat = $dataPelanggan["alamat"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");

    if (empty($keranjang)) {
        $error = "Keranjang belanja masih kosong.";
    } elseif ($nama === "" || $email === "" || $no_hp === "" || $alamat === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        try {
            $conn->beginTransaction();

            $daftarProduk = [];
            $totalHarga = 0;

            foreach ($keranjang as $idProduk => $jumlah) {
                $idProduk = (int) $idProduk;
                $jumlah = (int) $jumlah;

                if ($idProduk <= 0 || $jumlah <= 0) {
                    throw new Exception("Data keranjang tidak valid.");
                }

                $stmt = $conn->prepare(
                    "SELECT id, nama_produk, harga, stok
                     FROM products
                     WHERE id = ?
                     FOR UPDATE"
                );
                $stmt->execute([$idProduk]);
                $produk = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$produk) {
                    throw new Exception("Salah satu produk tidak ditemukan.");
                }

                if ($jumlah > (int) $produk["stok"]) {
                    throw new Exception(
                        "Stok produk " . $produk["nama_produk"] .
                        " tidak mencukupi. Stok tersedia: " . $produk["stok"]
                    );
                }

                $produk["jumlah"] = $jumlah;
                $daftarProduk[] = $produk;
                $totalHarga += (float) $produk["harga"] * $jumlah;
            }

            $userId = $idUser;

            $stmtUpdateUser = $conn->prepare("
                UPDATE users
                SET nama = ?, email = ?, no_hp = ?, alamat = ?
                WHERE id = ?
            ");

            $stmtUpdateUser->execute([
                $nama,
                $email,
                $no_hp,
                $alamat,
                $userId
            ]);

            
            $_SESSION["user_nama"] = $nama;
            $_SESSION["user_email"] = $email;

            // Simpan pesanan utama ke tabel orders
            $stmtOrder = $conn->prepare("
                INSERT INTO orders
                (user_id, total_harga, alamat_pengiriman)
                VALUES (?, ?, ?)
            ");

            $stmtOrder->execute([
                $userId,
                $totalHarga,
                $alamat
            ]);

            // Ambil ID pesanan yang baru dibuat
            $orderId = (int) $conn->lastInsertId();

            $stmtDetail = $conn->prepare(
                "INSERT INTO order_details
                (order_id, product_id, jumlah, harga)
                VALUES (?, ?, ?, ?)"
            );


            $stmtDetail = $conn->prepare(
                "INSERT INTO order_details
                 (order_id, product_id, jumlah, harga)
                 VALUES (?, ?, ?, ?)"
            );

            $stmtStok = $conn->prepare(
                "UPDATE products
                 SET stok = stok - ?
                 WHERE id = ?"
            );

            foreach ($daftarProduk as $produk) {
                $stmtDetail->execute([
                    $orderId,
                    $produk["id"],
                    $produk["jumlah"],
                    $produk["harga"]
                ]);

                $stmtStok->execute([
                    $produk["jumlah"],
                    $produk["id"]
                ]);
            }

            $conn->commit();

            unset($_SESSION["keranjang"]);
            $keranjang = [];
            $nomorPesanan = $orderId;
            $berhasil = true;

        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

$daftarKeranjang = [];
$totalKeranjang = 0;

if (!$berhasil && !empty($keranjang)) {
    $ids = array_map("intval", array_keys($keranjang));
    $ids = array_filter($ids, fn($id) => $id > 0);

    if (!empty($ids)) {
        $placeholders = implode(",", array_fill(0, count($ids), "?"));

        $stmt = $conn->prepare(
            "SELECT id, nama_produk, harga, gambar
             FROM products
             WHERE id IN ($placeholders)"
        );
        $stmt->execute(array_values($ids));
        $produkKeranjang = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($produkKeranjang as $produk) {
            $jumlah = (int) ($keranjang[$produk["id"]] ?? 0);

            if ($jumlah <= 0) {
                continue;
            }

            $subtotal = (float) $produk["harga"] * $jumlah;
            $produk["jumlah"] = $jumlah;
            $produk["subtotal"] = $subtotal;

            $daftarKeranjang[] = $produk;
            $totalKeranjang += $subtotal;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="mb-4">
        <a href="keranjang.php" class="text-decoration-none">
            &larr; Kembali ke Keranjang
        </a>
        <h2 class="fw-bold mt-3">Checkout Pesanan</h2>
        <p class="text-muted">Lengkapi data diri dan alamat pengiriman.</p>
    </div>

    <?php if ($berhasil): ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <h1 class="text-success mb-3">✓</h1>
                <h3 class="fw-bold">Pesanan Berhasil!</h3>
                <p class="text-muted">
                    Terima kasih telah berbelanja di Thriftly.
                    Pesanan kamu berhasil disimpan.
                </p>
                <p class="fw-bold">
                    Nomor Pesanan: #<?= (int) $nomorPesanan ?>
                </p>
                <div class="d-flex justify-content-center gap-2 mt-4 flex-wrap">

                    <a href="invoice.php?id=<?= (int) $nomorPesanan ?>"
                      class="btn btn-primary">
                        <i class="bi bi-receipt"></i> Lihat Invoice
                    </a>

                    <a href="index.php" class="btn btn-outline-success">
                        Kembali ke Beranda
                    </a>

                </div>
            </div>
        </div>

    <?php elseif (empty($daftarKeranjang)): ?>

        <div class="alert alert-warning">
            Keranjang belanja masih kosong.
            <a href="index.php" class="alert-link">Mulai belanja</a>.
        </div>

    <?php else: ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Informasi Pelanggan</h5>

                        
                        <form method="POST" action="checkout.php">

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input
                                    type="text"
                                    name="nama"
                                    class="form-control"
                                    value="<?= htmlspecialchars($nama) ?>"
                                    maxlength="100"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    value="<?= htmlspecialchars($email) ?>"
                                    maxlength="100"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nomor HP</label>
                                <input
                                    type="tel"
                                    name="no_hp"
                                    class="form-control"
                                    value="<?= htmlspecialchars($no_hp) ?>"
                                    maxlength="20"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Alamat Pengiriman</label>
                                <textarea
                                    name="alamat"
                                    class="form-control"
                                    rows="4"
                                    required><?= htmlspecialchars($alamat) ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                Buat Pesanan
                            </button>

                        </form>

                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Ringkasan Belanja</h5>

                        <?php foreach ($daftarKeranjang as $produk): ?>
                            <div class="d-flex justify-content-between gap-3 mb-3">
                                <div>
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars($produk["nama_produk"]) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= (int) $produk["jumlah"] ?> ×
                                        Rp<?= number_format((float) $produk["harga"], 0, ",", ".") ?>
                                    </small>
                                </div>

                                <div class="fw-semibold text-nowrap">
                                    Rp<?= number_format($produk["subtotal"], 0, ",", ".") ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <hr>

                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total Pembayaran</span>
                            <span class="text-success">
                                Rp<?= number_format($totalKeranjang, 0, ",", ".") ?>
                            </span>
                        </div>

                        <small class="text-muted d-block mt-3">
                            Pastikan data pengiriman sudah benar sebelum membuat pesanan.
                        </small>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

</body>
</html>
