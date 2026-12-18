
<?php
require_once __DIR__ . "/auth.php";
require_once "../config/database.php";

$judulHalaman = "Manajemen Pesanan";
$menuAktif = "pesanan";

$pesan = "";
$jenisPesan = "success";

function bersihkanPesanan($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

$statusTersedia = [
    "menunggu",
    "diproses",
    "dikirim",
    "selesai",
    "dibatalkan"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $id = (int) ($_POST["id"] ?? 0);
        $status = $_POST["status"] ?? "";

        if ($id <= 0 || !in_array($status, $statusTersedia, true)) {
            throw new Exception("Data pesanan tidak valid.");
        }

        $stmt = $conn->prepare("
            UPDATE orders
            SET status = :status
            WHERE id = :id
        ");

        $stmt->execute([
            ":status" => $status,
            ":id" => $id
        ]);

        header("Location: pesanan.php?status=berhasil");
        exit;

    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $jenisPesan = "danger";
    }
}

if (isset($_GET["status"]) && $_GET["status"] === "berhasil") {
    $pesan = "Status pesanan berhasil diperbarui.";
}

$jumlahMenunggu = $conn->query("
    SELECT COUNT(*) FROM orders WHERE status = 'menunggu'
")->fetchColumn();

$jumlahDiproses = $conn->query("
    SELECT COUNT(*) FROM orders WHERE status = 'diproses'
")->fetchColumn();

$jumlahSelesai = $conn->query("
    SELECT COUNT(*) FROM orders WHERE status = 'selesai'
")->fetchColumn();

$jumlahDibatalkan = $conn->query("
    SELECT COUNT(*) FROM orders WHERE status = 'dibatalkan'
")->fetchColumn();

$stmtPesanan = $conn->query("
    SELECT
        orders.*,
        users.nama AS nama_pelanggan,
        users.email AS email_pelanggan
    FROM orders
    LEFT JOIN users ON orders.user_id = users.id
    ORDER BY orders.tanggal_pesanan DESC
");

$pesananList = $stmtPesanan->fetchAll(PDO::FETCH_ASSOC);

$detailPesanan = null;
$detailProduk = [];

if (isset($_GET["detail"])) {
    $idDetail = (int) $_GET["detail"];

    $stmt = $conn->prepare("
        SELECT
            orders.*,
            users.nama AS nama_pelanggan,
            users.email AS email_pelanggan,
            users.no_hp AS no_hp_pelanggan
        FROM orders
        LEFT JOIN users ON orders.user_id = users.id
        WHERE orders.id = :id
    ");

    $stmt->execute([":id" => $idDetail]);
    $detailPesanan = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($detailPesanan) {
        $stmt = $conn->prepare("
            SELECT
                order_details.*,
                products.nama_produk
            FROM order_details
            LEFT JOIN products ON order_details.product_id = products.id
            WHERE order_details.order_id = :id
        ");

        $stmt->execute([":id" => $idDetail]);
        $detailProduk = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function warnaStatus($status) {
    switch ($status) {
        case "menunggu":
            return "warning";
        case "diproses":
            return "info";
        case "dikirim":
            return "primary";
        case "selesai":
            return "success";
        case "dibatalkan":
            return "danger";
        default:
            return "secondary";
    }
}

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Manajemen Pesanan</h4>
        <p class="text-muted">
            Pantau dan kelola seluruh pesanan pelanggan Thriftly.
        </p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?= bersihkanPesanan($jenisPesan) ?> alert-dismissible fade show">
            <?= bersihkanPesanan($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Menunggu</p>
                            <h3 class="fw-bold"><?= number_format($jumlahMenunggu) ?></h3>
                        </div>
                        <i class="bi bi-clock-history fs-1 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Diproses</p>
                            <h3 class="fw-bold"><?= number_format($jumlahDiproses) ?></h3>
                        </div>
                        <i class="bi bi-box-seam fs-1 text-info"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Selesai</p>
                            <h3 class="fw-bold"><?= number_format($jumlahSelesai) ?></h3>
                        </div>
                        <i class="bi bi-check-circle-fill fs-1 text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Dibatalkan</p>
                            <h3 class="fw-bold"><?= number_format($jumlahDibatalkan) ?></h3>
                        </div>
                        <i class="bi bi-x-circle-fill fs-1 text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <?php if (isset($_GET["detail"])): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3 d-flex justify-content-between">
                <h5 class="fw-bold mb-0">Detail Pesanan</h5>
                <a href="pesanan.php" class="btn btn-secondary btn-sm">
                    Kembali
                </a>
            </div>

            <div class="card-body">

                <?php if ($detailPesanan): ?>

                    <div class="row mb-4">

                        <div class="col-md-6 mb-3">
                            <h6 class="fw-bold">Informasi Pelanggan</h6>
                            <p class="mb-1">
                                Nama:
                                <?= bersihkanPesanan($detailPesanan["nama_pelanggan"]) ?>
                            </p>
                            <p class="mb-1">
                                Email:
                                <?= bersihkanPesanan($detailPesanan["email_pelanggan"]) ?>
                            </p>
                            <p class="mb-1">
                                Nomor HP:
                                <?= bersihkanPesanan($detailPesanan["no_hp_pelanggan"] ?? "-") ?>
                            </p>
                        </div>

                        <div class="col-md-6 mb-3">
                            <h6 class="fw-bold">Informasi Pesanan</h6>
                            <p class="mb-1">
                                Nomor Pesanan:
                                #<?= (int) $detailPesanan["id"] ?>
                            </p>
                            <p class="mb-1">
                                Tanggal:
                                <?= bersihkanPesanan($detailPesanan["tanggal_pesanan"]) ?>
                            </p>
                            <p class="mb-1">
                                Alamat:
                                <?= nl2br(bersihkanPesanan($detailPesanan["alamat_pengiriman"])) ?>
                            </p>
                            <p class="mb-1">
                                Status:
                                <span class="badge bg-<?= warnaStatus($detailPesanan["status"]) ?>">
                                    <?= ucfirst(bersihkanPesanan($detailPesanan["status"])) ?>
                                </span>
                            </p>
                        </div>

                    </div>

                    <h6 class="fw-bold">Produk yang Dipesan</h6>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Produk</th>
                                    <th>Jumlah</th>
                                    <th>Harga</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($detailProduk) > 0): ?>
                                    <?php $no = 1; ?>

                                    <?php foreach ($detailProduk as $item): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= bersihkanPesanan($item["nama_produk"] ?? "Produk tidak ditemukan") ?></td>
                                            <td><?= (int) $item["jumlah"] ?></td>
                                            <td>
                                                Rp <?= number_format((float) $item["harga"], 0, ",", ".") ?>
                                            </td>
                                            <td>
                                                Rp <?= number_format(
                                                    (float) $item["harga"] * (int) $item["jumlah"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            Belum ada rincian produk.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-end mt-3">
                        <h5 class="fw-bold">
                            Total Pesanan:
                            Rp <?= number_format((float) $detailPesanan["total_harga"], 0, ",", ".") ?>
                        </h5>
                    </div>

                <?php else: ?>

                    <div class="alert alert-warning">
                        Pesanan tidak ditemukan.
                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Daftar Seluruh Pesanan</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($pesananList) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($pesananList as $pesanan): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <strong>#<?= (int) $pesanan["id"] ?></strong>
                                </td>

                                <td>
                                    <?= bersihkanPesanan($pesanan["nama_pelanggan"] ?? "Pelanggan") ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= bersihkanPesanan($pesanan["email_pelanggan"] ?? "") ?>
                                    </small>
                                </td>

                                <td>
                                    <?= bersihkanPesanan($pesanan["tanggal_pesanan"]) ?>
                                </td>

                                <td>
                                    Rp <?= number_format((float) $pesanan["total_harga"], 0, ",", ".") ?>
                                </td>

                                <td>
                                    <span class="badge bg-<?= warnaStatus($pesanan["status"]) ?>">
                                        <?= ucfirst(bersihkanPesanan($pesanan["status"])) ?>
                                    </span>
                                </td>

                                <td>

                                    <a
                                        href="pesanan.php?detail=<?= (int) $pesanan["id"] ?>"
                                        class="btn btn-info btn-sm text-white mb-1">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm mb-1"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalStatus<?= (int) $pesanan["id"] ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <div
                                        class="modal fade"
                                        id="modalStatus<?= (int) $pesanan["id"] ?>"
                                        tabindex="-1">

                                        <div class="modal-dialog">
                                            <div class="modal-content">

                                                <form method="POST">

                                                    <div class="modal-header">
                                                        <h5 class="modal-title">
                                                            Ubah Status Pesanan #<?= (int) $pesanan["id"] ?>
                                                        </h5>
                                                        <button
                                                            type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal">
                                                        </button>
                                                    </div>

                                                    <div class="modal-body">

                                                        <input
                                                            type="hidden"
                                                            name="id"
                                                            value="<?= (int) $pesanan["id"] ?>">

                                                        <label class="form-label">
                                                            Status Pesanan
                                                        </label>

                                                        <select name="status" class="form-select" required>

                                                            <?php foreach ($statusTersedia as $status): ?>
                                                                <option
                                                                    value="<?= bersihkanPesanan($status) ?>"
                                                                    <?= $pesanan["status"] === $status ? "selected" : "" ?>>
                                                                    <?= ucfirst($status) ?>
                                                                </option>
                                                            <?php endforeach; ?>

                                                        </select>

                                                    </div>

                                                    <div class="modal-footer">
                                                        <button
                                                            type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal">
                                                            Batal
                                                        </button>

                                                        <button type="submit" class="btn btn-primary">
                                                            Simpan Perubahan
                                                        </button>
                                                    </div>

                                                </form>

                                            </div>
                                        </div>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada pesanan masuk.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<?php include "footer.php"; ?>
