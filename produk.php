
<?php
require_once __DIR__ . "/auth.php";
$judulHalaman = "Manajemen Produk";
$menuAktif = "produk";

require_once "../config/database.php";
$folderUpload = __DIR__ . "/../picture/products/";

if (!is_dir($folderUpload)) {
    mkdir($folderUpload, 0777, true);
}

function bersihkan($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

function hapusGambar($gambar) {
    if (!$gambar) {
        return;
    }

    $path = realpath(__DIR__ . "/../" . $gambar);
    $folder = realpath(__DIR__ . "/../picture/products");

    if ($path && $folder && strpos($path, $folder . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
        unlink($path);
    }
}

function uploadGambar($file, $folderUpload) {
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Gagal mengunggah gambar.");
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran gambar maksimal 2 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    $jenisGambar = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($jenisGambar[$mime])) {
        throw new Exception("Format gambar harus JPG, PNG, atau WEBP.");
    }

    $namaFile = bin2hex(random_bytes(16)) . "." . $jenisGambar[$mime];
    $tujuan = $folderUpload . $namaFile;

    if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
        throw new Exception("Gambar gagal disimpan.");
    }

    return "picture/products/" . $namaFile;
}

$pesan = "";
$jenisPesan = "success";

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $aksi = $_POST["aksi"] ?? "";

        if ($aksi === "tambah") {
            $nama = trim($_POST["nama_produk"] ?? "");
            $kategori = (int) ($_POST["category_id"] ?? 0);
            $deskripsi = trim($_POST["deskripsi"] ?? "");
            $harga = (float) ($_POST["harga"] ?? 0);
            $stok = (int) ($_POST["stok"] ?? 0);
            $ukuran = trim($_POST["ukuran"] ?? "");
            $kondisi = trim($_POST["kondisi"] ?? "");

            if ($nama === "" || $kategori <= 0 || $harga <= 0 || $stok < 0) {
                throw new Exception("Lengkapi data produk dengan benar.");
            }

            $gambar = uploadGambar($_FILES["gambar"] ?? null, $folderUpload);

            $sql = "INSERT INTO products
                    (category_id, nama_produk, deskripsi, harga, stok, ukuran, kondisi, gambar)
                    VALUES
                    (:category_id, :nama_produk, :deskripsi, :harga, :stok, :ukuran, :kondisi, :gambar)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ":category_id" => $kategori,
                ":nama_produk" => $nama,
                ":deskripsi" => $deskripsi,
                ":harga" => $harga,
                ":stok" => $stok,
                ":ukuran" => $ukuran,
                ":kondisi" => $kondisi,
                ":gambar" => $gambar
            ]);

            header("Location: produk.php?status=tambah");
            exit;
        }

        if ($aksi === "update") {
            $id = (int) ($_POST["id"] ?? 0);
            $nama = trim($_POST["nama_produk"] ?? "");
            $kategori = (int) ($_POST["category_id"] ?? 0);
            $deskripsi = trim($_POST["deskripsi"] ?? "");
            $harga = (float) ($_POST["harga"] ?? 0);
            $stok = (int) ($_POST["stok"] ?? 0);
            $ukuran = trim($_POST["ukuran"] ?? "");
            $kondisi = trim($_POST["kondisi"] ?? "");

            if ($id <= 0 || $nama === "" || $kategori <= 0 || $harga <= 0 || $stok < 0) {
                throw new Exception("Data produk tidak valid.");
            }

            $stmt = $conn->prepare("SELECT gambar FROM products WHERE id = :id");
            $stmt->execute([":id" => $id]);
            $produkLama = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produkLama) {
                throw new Exception("Produk tidak ditemukan.");
            }

            $gambar = $produkLama["gambar"];
            $gambarBaru = uploadGambar($_FILES["gambar"] ?? null, $folderUpload);

            if ($gambarBaru !== null) {
                $gambar = $gambarBaru;
            }

            $sql = "UPDATE products SET
                    category_id = :category_id,
                    nama_produk = :nama_produk,
                    deskripsi = :deskripsi,
                    harga = :harga,
                    stok = :stok,
                    ukuran = :ukuran,
                    kondisi = :kondisi,
                    gambar = :gambar
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ":category_id" => $kategori,
                ":nama_produk" => $nama,
                ":deskripsi" => $deskripsi,
                ":harga" => $harga,
                ":stok" => $stok,
                ":ukuran" => $ukuran,
                ":kondisi" => $kondisi,
                ":gambar" => $gambar,
                ":id" => $id
            ]);

            if ($gambarBaru !== null) {
                hapusGambar($produkLama["gambar"]);
            }

            header("Location: produk.php?status=update");
            exit;
        }

        if ($aksi === "hapus") {
            $id = (int) ($_POST["id"] ?? 0);

            $stmt = $conn->prepare("SELECT gambar FROM products WHERE id = :id");
            $stmt->execute([":id" => $id]);
            $produk = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produk) {
                throw new Exception("Produk tidak ditemukan.");
            }

            $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute([":id" => $id]);

            hapusGambar($produk["gambar"]);

            header("Location: produk.php?status=hapus");
            exit;
        }
    }
} catch (Exception $e) {
    $pesan = $e->getMessage();
    $jenisPesan = "danger";
}

if (isset($_GET["status"])) {
    $daftarPesan = [
        "tambah" => "Produk berhasil ditambahkan.",
        "update" => "Produk berhasil diperbarui.",
        "hapus" => "Produk berhasil dihapus."
    ];

    if (isset($daftarPesan[$_GET["status"]])) {
        $pesan = $daftarPesan[$_GET["status"]];
        $jenisPesan = "success";
    }
}

$modeEdit = false;
$dataEdit = [
    "id" => "",
    "category_id" => "",
    "nama_produk" => "",
    "deskripsi" => "",
    "harga" => "",
    "stok" => "",
    "ukuran" => "",
    "kondisi" => "",
    "gambar" => ""
];

if (isset($_GET["edit"])) {
    $idEdit = (int) $_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([":id" => $idEdit]);
    $hasilEdit = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($hasilEdit) {
        $dataEdit = $hasilEdit;
        $modeEdit = true;
    }
}

$stmtKategori = $conn->query("SELECT * FROM categories ORDER BY nama_kategori ASC");
$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

$sqlProduk = "SELECT products.*, categories.nama_kategori
              FROM products
              LEFT JOIN categories ON products.category_id = categories.id
              ORDER BY products.id DESC";

$stmtProduk = $conn->query($sqlProduk);
$produkList = $stmtProduk->fetchAll(PDO::FETCH_ASSOC);

include "header.php";
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Manajemen Produk</h3>
            <p class="text-muted">Kelola produk pakaian thrift di Thriftly.</p>
        </div>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?php echo bersihkan($jenisPesan); ?> alert-dismissible fade show">
            <?php echo bersihkan($pesan); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header">
            <h3 class="card-title">
                <?php echo $modeEdit ? "Edit Produk" : "Tambah Produk"; ?>
            </h3>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="<?php echo $modeEdit ? "update" : "tambah"; ?>">

            <?php if ($modeEdit): ?>
                <input type="hidden" name="id" value="<?php echo bersihkan($dataEdit["id"]); ?>">
            <?php endif; ?>

            <div class="card-body">

                <div class="form-group">
                    <label>Nama Produk</label>
                    <input
                        type="text"
                        name="nama_produk"
                        class="form-control"
                        placeholder="Masukkan nama produk"
                        value="<?php echo bersihkan($dataEdit["nama_produk"]); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>

                        <?php foreach ($kategoriList as $kategori): ?>
                            <option
                                value="<?php echo bersihkan($kategori["id"]); ?>"
                                <?php echo ($dataEdit["category_id"] == $kategori["id"]) ? "selected" : ""; ?>>
                                <?php echo bersihkan($kategori["nama_kategori"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        class="form-control"
                        rows="3"
                        placeholder="Masukkan deskripsi produk"><?php echo bersihkan($dataEdit["deskripsi"]); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Harga (Rp)</label>
                        <input
                            type="number"
                            name="harga"
                            class="form-control"
                            min="1"
                            placeholder="Contoh: 75000"
                            value="<?php echo bersihkan($dataEdit["harga"]); ?>"
                            required>
                    </div>

                    <div class="form-group col-md-6">
                        <label>Stok</label>
                        <input
                            type="number"
                            name="stok"
                            class="form-control"
                            min="0"
                            placeholder="Jumlah stok"
                            value="<?php echo bersihkan($dataEdit["stok"]); ?>"
                            required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Ukuran</label>
                        <select name="ukuran" class="form-control">
                            <option value="">-- Pilih Ukuran --</option>
                            <?php foreach (["S", "M", "L", "XL", "XXL", "All Size"] as $ukuran): ?>
                                <option
                                    value="<?php echo bersihkan($ukuran); ?>"
                                    <?php echo ($dataEdit["ukuran"] == $ukuran) ? "selected" : ""; ?>>
                                    <?php echo bersihkan($ukuran); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group col-md-6">
                        <label>Kondisi</label>
                        <select name="kondisi" class="form-control">
                            <option value="">-- Pilih Kondisi --</option>
                            <?php foreach (["Seperti Baru", "Sangat Baik", "Baik", "Cukup Baik"] as $kondisi): ?>
                                <option
                                    value="<?php echo bersihkan($kondisi); ?>"
                                    <?php echo ($dataEdit["kondisi"] == $kondisi) ? "selected" : ""; ?>>
                                    <?php echo bersihkan($kondisi); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Gambar Produk</label>
                    <input
                        type="file"
                        name="gambar"
                        class="form-control-file"
                        accept=".jpg,.jpeg,.png,.webp">

                    <small class="form-text text-muted">
                        Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                    </small>

                    <?php if ($modeEdit && !empty($dataEdit["gambar"])): ?>
                        <div class="mt-3">
                            <p>Gambar saat ini:</p>
                            <img
                                src="../<?php echo bersihkan($dataEdit["gambar"]); ?>"
                                alt="Gambar Produk"
                                style="width:120px; height:120px; object-fit:cover; border-radius:8px;">
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <?php echo $modeEdit ? "Perbarui Produk" : "Simpan Produk"; ?>
                </button>

                <?php if ($modeEdit): ?>
                    <a href="produk.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Produk</h3>
        </div>

        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Ukuran</th>
                        <th>Kondisi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($produkList) > 0): ?>
                        <?php $no = 1; ?>

                        <?php foreach ($produkList as $produk): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>

                                <td>
                                    <?php if (!empty($produk["gambar"])): ?>
                                        <img
                                            src="../<?php echo bersihkan($produk["gambar"]); ?>"
                                            alt="Gambar Produk"
                                            style="width:65px; height:65px; object-fit:cover; border-radius:6px;">
                                    <?php else: ?>
                                        <span class="text-muted">Belum ada gambar</span>
                                    <?php endif; ?>
                                </td>

                                <td><?php echo bersihkan($produk["nama_produk"]); ?></td>

                                <td><?php echo bersihkan($produk["nama_kategori"] ?? "-"); ?></td>

                                <td>
                                    Rp <?php echo number_format((float) $produk["harga"], 0, ",", "."); ?>
                                </td>

                                <td><?php echo bersihkan($produk["stok"]); ?></td>

                                <td><?php echo bersihkan($produk["ukuran"]); ?></td>

                                <td><?php echo bersihkan($produk["kondisi"]); ?></td>

                                <td>
                                    <a
                                        href="produk.php?edit=<?php echo (int) $produk["id"]; ?>"
                                        class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Yakin ingin menghapus produk ini?');">

                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?php echo (int) $produk["id"]; ?>">

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">
                                Belum ada produk yang ditambahkan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include "footer.php"; ?>
