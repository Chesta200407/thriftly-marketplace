
<?php
require_once __DIR__ . "/auth.php";
require_once "../config/database.php";

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die("ID produk tidak valid.");
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    die("Produk tidak ditemukan.");
}

$stmtKategori = $conn->query("SELECT * FROM categories ORDER BY nama_kategori ASC");
$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$pesan = "";

if (isset($_POST['update_produk'])) {
    $nama = trim($_POST['nama_produk']);
    $kategori = $_POST['category_id'] !== ""
        ? $_POST['category_id']
        : null;
    $deskripsi = trim($_POST['deskripsi']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $ukuran = $_POST['ukuran'];
    $kondisi = $_POST['kondisi'];

    if (
        $nama === "" ||
        !is_numeric($harga) ||
        $harga < 0 ||
        !filter_var($stok, FILTER_VALIDATE_INT) ||
        $stok < 0
    ) {
        $pesan = "Data tidak valid. Periksa kembali formulir.";
    } else {
        $sql = "UPDATE products SET
                category_id = ?,
                nama_produk = ?,
                deskripsi = ?,
                harga = ?,
                stok = ?,
                ukuran = ?,
                kondisi = ?
                WHERE id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $kategori,
            $nama,
            $deskripsi,
            $harga,
            $stok,
            $ukuran,
            $kondisi,
            $id
        ]);

        header("Location: produk.php?status=diupdate");
        exit;
    }

    $produk['nama_produk'] = $nama;
    $produk['category_id'] = $kategori;
    $produk['deskripsi'] = $deskripsi;
    $produk['harga'] = $harga;
    $produk['stok'] = $stok;
    $produk['ukuran'] = $ukuran;
    $produk['kondisi'] = $kondisi;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <h2>Edit Produk</h2>
    <p class="text-muted">Perbarui informasi produk thrift.</p>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" name="nama_produk"
                        class="form-control"
                        value="<?= htmlspecialchars($produk['nama_produk']) ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select">
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($kategoriList as $kategori): ?>
                            <option value="<?= $kategori['id'] ?>"
                                <?= $produk['category_id'] == $kategori['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kategori['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($produk['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" name="harga"
                            class="form-control" min="0" step="0.01"
                            value="<?= htmlspecialchars($produk['harga']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok"
                            class="form-control" min="0" step="1"
                            value="<?= htmlspecialchars($produk['stok']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ukuran</label>
                        <select name="ukuran" class="form-select">
                            <?php foreach (['S', 'M', 'L', 'XL', 'XXL', 'All Size'] as $ukuran): ?>
                                <option value="<?= $ukuran ?>"
                                    <?= $produk['ukuran'] === $ukuran ? 'selected' : '' ?>>
                                    <?= $ukuran ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kondisi</label>
                        <select name="kondisi" class="form-select">
                            <?php foreach (['Sangat Baik', 'Baik', 'Cukup Baik'] as $kondisi): ?>
                                <option value="<?= $kondisi ?>"
                                    <?= $produk['kondisi'] === $kondisi ? 'selected' : '' ?>>
                                    <?= $kondisi ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" name="update_produk" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="produk.php" class="btn btn-secondary">
                    Kembali
                </a>

            </form>
        </div>
    </div>
</div>

</body>
</html>
