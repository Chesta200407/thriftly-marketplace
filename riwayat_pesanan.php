
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$idUser = (int) $_SESSION["user_id"];


$pesan = "";
$jenisPesan = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["batalkan_pesanan"])) {
    $idPesanan = (int) $_POST["batalkan_pesanan"];

    try {
        $conn->beginTransaction();

        $stmtCek = $conn->prepare("
            SELECT id, status
            FROM orders
            WHERE id = ? AND user_id = ?
            FOR UPDATE
        ");
        $stmtCek->execute([$idPesanan, $idUser]);
        $pesanan = $stmtCek->fetch(PDO::FETCH_ASSOC);

        if (!$pesanan) {
            throw new Exception("Pesanan tidak ditemukan.");
        }

        if ($pesanan["status"] !== "menunggu") {
            throw new Exception("Pesanan tidak dapat dibatalkan karena sudah diproses.");
        }

        $stmtDetail = $conn->prepare("
            SELECT product_id, jumlah
            FROM order_details
            WHERE order_id = ?
        ");
        $stmtDetail->execute([$idPesanan]);
        $detailPesanan = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

        if (empty($detailPesanan)) {
            throw new Exception("Detail pesanan tidak ditemukan.");
        }

        $stmtStok = $conn->prepare("
            UPDATE products
            SET stok = stok + ?
            WHERE id = ?
        ");

        foreach ($detailPesanan as $detail) {
            $stmtStok->execute([
                (int) $detail["jumlah"],
                (int) $detail["product_id"]
            ]);
        }

        $stmtBatal = $conn->prepare("
            UPDATE orders
            SET status = 'dibatalkan'
            WHERE id = ? AND user_id = ? AND status = 'menunggu'
        ");
        $stmtBatal->execute([$idPesanan, $idUser]);

        if ($stmtBatal->rowCount() !== 1) {
            throw new Exception("Pembatalan pesanan gagal.");
        }

        $conn->commit();

        $pesan = "Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.";
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $pesan = $e->getMessage();
        $jenisPesan = "danger";
    }
}



$filterStatus = $_GET["status"] ?? "semua";


$cariPesanan = trim($_GET["cari"] ?? "");


$statusValid = [
    "semua",
    "menunggu",
    "diproses",
    "dikirim",
    "selesai",
    "dibatalkan"
];

if (!in_array($filterStatus, $statusValid, true)) {
    $filterStatus = "semua";
}





$sql = "
    SELECT id, tanggal_pesanan, total_harga, status
    FROM orders
    WHERE user_id = ?
";

$parameter = [$idUser];

if ($filterStatus !== "semua") {
    $sql .= " AND status = ?";
    $parameter[] = $filterStatus;
}

if ($cariPesanan !== "") {
    if (ctype_digit($cariPesanan)) {
        $sql .= " AND id = ?";
        $parameter[] = (int) $cariPesanan;
    } else {
        $sql .= " AND DATE_FORMAT(tanggal_pesanan, '%d-%m-%Y') LIKE ?";
        $parameter[] = "%" . $cariPesanan . "%";
    }
}

$sql .= " ORDER BY tanggal_pesanan DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($parameter);
$daftarPesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);



$jumlahStatus = [
    "menunggu" => 0,
    "diproses" => 0,
    "dikirim" => 0,
    "selesai" => 0,
    "dibatalkan" => 0
];

foreach ($daftarPesanan as $pesanan) {
    if (isset($jumlahStatus[$pesanan["status"]])) {
        $jumlahStatus[$pesanan["status"]]++;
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Thriftly</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark" style="background-color: #172554;">
    <div class="container">
        <a href="index.php" class="navbar-brand fw-bold">
            <i class="bi bi-shop"></i> Thriftly
        </a>

        <a href="index.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</nav>

<div class="container py-5">


<div class="row g-3 mb-4">
    <?php
    $daftarStatus = [
        "menunggu" => ["Menunggu", "warning", "clock-history"],
        "diproses" => ["Diproses", "info", "gear"],
        "dikirim" => ["Dikirim", "primary", "truck"],
        "selesai" => ["Selesai", "success", "check-circle"],
        "dibatalkan" => ["Dibatalkan", "danger", "x-circle"]
    ];
    ?>

    <?php foreach ($daftarStatus as $status => $info): ?>
        <div class="col-6 col-md-4 col-lg">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        <?= $info[0] ?>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <h3 class="fw-bold mb-0">
                            <?= $jumlahStatus[$status] ?>
                        </h3>
                        <i class="bi bi-<?= $info[2] ?> fs-3 text-<?= $info[1] ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>


<?php if ($pesan !== ""): ?>
    <div class="alert alert-<?= htmlspecialchars($jenisPesan) ?> alert-dismissible fade show">
        <?= htmlspecialchars($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


    <div class="mb-4">
        <h3 class="fw-bold">Riwayat Pesanan</h3>
        <p class="text-muted">
            Berikut daftar transaksi yang pernah Anda lakukan di Thriftly.
        </p>
    </div>


<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row align-items-center g-2">
            <div class="col-md-3">
                <label class="form-label fw-semibold">
                    Filter Status Pesanan
                </label>
            </div>


            <div class="col-md-3">
                <input
                    type="text"
                    name="cari"
                    class="form-control"
                    placeholder="Cari nomor pesanan atau tanggal"
                    value="<?= e($cariPesanan) ?>"
                >
            </div>


            <div class="col-md-6">
                <select name="status" class="form-select">
                    <option value="semua" <?= $filterStatus === "semua" ? "selected" : "" ?>>
                        Semua Pesanan
                    </option>
                    <option value="menunggu" <?= $filterStatus === "menunggu" ? "selected" : "" ?>>
                        Menunggu
                    </option>
                    <option value="diproses" <?= $filterStatus === "diproses" ? "selected" : "" ?>>
                        Diproses
                    </option>
                    <option value="dikirim" <?= $filterStatus === "dikirim" ? "selected" : "" ?>>
                        Dikirim
                    </option>
                    <option value="selesai" <?= $filterStatus === "selesai" ? "selected" : "" ?>>
                        Selesai
                    </option>
                    <option value="dibatalkan" <?= $filterStatus === "dibatalkan" ? "selected" : "" ?>>
                        Dibatalkan
                    </option>
                </select>
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel"></i> Terapkan Filter
                </button>
            </div>
        </form>
    </div>
</div>




    <?php if (count($daftarPesanan) > 0): ?>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Nomor Pesanan</th>
                            <th>Tanggal</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($daftarPesanan as $pesanan): ?>
                            <tr>
                                <td>
                                    <strong>#<?= (int) $pesanan["id"] ?></strong>
                                </td>

                                <td>
                                    <?= e(date("d-m-Y H:i", strtotime($pesanan["tanggal_pesanan"]))) ?>
                                </td>

                                <td>
                                    Rp<?= number_format((float) $pesanan["total_harga"], 0, ",", ".") ?>
                                </td>

                                <td>
                                    <span class="badge text-bg-<?= warnaStatus($pesanan["status"]) ?>">
                                        <?= e(ucfirst($pesanan["status"])) ?>
                                    </span>
                                </td>

                                
                                <td>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <a href="invoice.php?id=<?= (int) $pesanan["id"] ?>"
                                        class="btn btn-sm btn-primary">
                                            <i class="bi bi-receipt"></i> Detail
                                        </a>

                                        <?php if ($pesanan["status"] === "menunggu"): ?>
                                            <form method="POST"
                                                onsubmit="return confirm('Apakah kamu yakin ingin membatalkan pesanan ini?');">
                                                <input type="hidden"
                                                    name="batalkan_pesanan"
                                                    value="<?= (int) $pesanan["id"] ?>">

                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-x-circle"></i> Batalkan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>

    <?php else: ?>

        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-bag-x fs-1 text-secondary"></i>

            <h5 class="fw-bold mt-3">Belum Ada Pesanan</h5>

            <p class="text-muted">
                Anda belum pernah melakukan pemesanan produk.
            </p>

            <a href="index.php" class="btn btn-primary">
                Mulai Belanja
            </a>
        </div>

    <?php endif; ?>

</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
