
<?php
require_once __DIR__ . "/auth.php";
require_once "../config/database.php";

$judulHalaman = "Kategori Produk";
$menuAktif = "kategori";

$pesan = "";
$jenisPesan = "success";

function bersihkanKategori($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    try {
        if ($aksi === "tambah") {
            $nama = trim($_POST["nama_kategori"] ?? "");
            $deskripsi = trim($_POST["deskripsi"] ?? "");

            if ($nama === "") {
                throw new Exception("Nama kategori wajib diisi.");
            }

            $stmt = $conn->prepare("
                INSERT INTO categories (nama_kategori, deskripsi)
                VALUES (:nama, :deskripsi)
            ");

            $stmt->execute([
                ":nama" => $nama,
                ":deskripsi" => $deskripsi
            ]);

            header("Location: kategori.php?status=tambah");
            exit;
        }

        if ($aksi === "update") {
            $id = (int) ($_POST["id"] ?? 0);
            $nama = trim($_POST["nama_kategori"] ?? "");
            $deskripsi = trim($_POST["deskripsi"] ?? "");

            if ($id <= 0 || $nama === "") {
                throw new Exception("Data kategori tidak valid.");
            }

            $stmt = $conn->prepare("
                UPDATE categories
                SET nama_kategori = :nama, deskripsi = :deskripsi
                WHERE id = :id
            ");

            $stmt->execute([
                ":nama" => $nama,
                ":deskripsi" => $deskripsi,
                ":id" => $id
            ]);

            header("Location: kategori.php?status=update");
            exit;
        }

        if ($aksi === "hapus") {
            $id = (int) ($_POST["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Kategori tidak valid.");
            }

            $stmt = $conn->prepare("
                SELECT COUNT(*) FROM products WHERE category_id = :id
            ");
            $stmt->execute([":id" => $id]);

            $jumlahProduk = (int) $stmt->fetchColumn();

            if ($jumlahProduk > 0) {
                throw new Exception(
                    "Kategori tidak dapat dihapus karena masih digunakan oleh produk."
                );
            }

            $stmt = $conn->prepare("DELETE FROM categories WHERE id = :id");
            $stmt->execute([":id" => $id]);

            header("Location: kategori.php?status=hapus");
            exit;
        }

    } catch (PDOException $e) {
        $pesan = "Terjadi kesalahan database. Pastikan nama kategori tidak duplikat.";
        $jenisPesan = "danger";
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $jenisPesan = "danger";
    }
}

if (isset($_GET["status"])) {
    $daftarPesan = [
        "tambah" => "Kategori berhasil ditambahkan.",
        "update" => "Kategori berhasil diperbarui.",
        "hapus" => "Kategori berhasil dihapus."
    ];

    if (isset($daftarPesan[$_GET["status"]])) {
        $pesan = $daftarPesan[$_GET["status"]];
        $jenisPesan = "success";
    }
}

$modeEdit = false;

$dataEdit = [
    "id" => "",
    "nama_kategori" => "",
    "deskripsi" => ""
];

if (isset($_GET["edit"])) {
    $idEdit = (int) $_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = :id");
    $stmt->execute([":id" => $idEdit]);

    $hasilEdit = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($hasilEdit) {
        $dataEdit = $hasilEdit;
        $modeEdit = true;
    }
}

$stmtKategori = $conn->query("
    SELECT categories.*,
    (SELECT COUNT(*) FROM products
     WHERE products.category_id = categories.id) AS jumlah_produk
    FROM categories
    ORDER BY categories.id DESC
");

$kategoriList = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Kategori Produk</h4>
        <p class="text-muted">
            Kelola kategori pakaian yang tersedia di marketplace Thriftly.
        </p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?= bersihkanKategori($jenisPesan) ?> alert-dismissible fade show">
            <?= bersihkanKategori($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">

        <div class="col-lg-4 mb-4">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">
                        <?= $modeEdit ? "Edit Kategori" : "Tambah Kategori" ?>
                    </h5>
                </div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="aksi"
                        value="<?= $modeEdit ? "update" : "tambah" ?>">

                    <?php if ($modeEdit): ?>
                        <input
                            type="hidden"
                            name="id"
                            value="<?= bersihkanKategori($dataEdit["id"]) ?>">
                    <?php endif; ?>

                    <div class="card-body">

                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>

                            <input
                                type="text"
                                name="nama_kategori"
                                class="form-control"
                                placeholder="Contoh: Kaos"
                                value="<?= bersihkanKategori($dataEdit["nama_kategori"]) ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi Kategori</label>

                            <textarea
                                name="deskripsi"
                                class="form-control"
                                rows="4"
                                placeholder="Masukkan deskripsi kategori"><?= bersihkanKategori($dataEdit["deskripsi"]) ?></textarea>
                        </div>

                    </div>

                    <div class="card-footer bg-white">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            <?= $modeEdit ? "Perbarui Kategori" : "Simpan Kategori" ?>
                        </button>

                        <?php if ($modeEdit): ?>
                            <a href="kategori.php" class="btn btn-secondary">
                                Batal
                            </a>
                        <?php endif; ?>

                    </div>

                </form>

            </div>

        </div>

        <div class="col-lg-8 mb-4">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Daftar Kategori</h5>
                </div>

                <div class="card-body table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Jumlah Produk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($kategoriList) > 0): ?>

                                <?php $no = 1; ?>

                                <?php foreach ($kategoriList as $kategori): ?>

                                    <tr>

                                        <td><?= $no++ ?></td>

                                        <td class="fw-semibold">
                                            <?= bersihkanKategori($kategori["nama_kategori"]) ?>
                                        </td>

                                        <td>
                                            <?= bersihkanKategori($kategori["deskripsi"]) ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-primary">
                                                <?= (int) $kategori["jumlah_produk"] ?> Produk
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                href="kategori.php?edit=<?= (int) $kategori["id"] ?>"
                                                class="btn btn-warning btn-sm">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                                <input type="hidden" name="aksi" value="hapus">

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $kategori["id"] ?>">

                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-trash"></i>
                                                </button>

                                            </form>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Belum ada kategori.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

<?php include "footer.php"; ?>
