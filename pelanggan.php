
<?php
require_once __DIR__ . "/auth.php";
require_once "../config/database.php";

$judulHalaman = "Manajemen Pelanggan";
$menuAktif = "pelanggan";

function bersihkanPelanggan($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

$kataKunci = trim($_GET["cari"] ?? "");

$totalPelanggan = $conn->query("
    SELECT COUNT(*) FROM users
")->fetchColumn();

if ($kataKunci !== "") {
    $stmt = $conn->prepare("
        SELECT *
        FROM users
        WHERE nama LIKE :cari OR email LIKE :cari
        ORDER BY id DESC
    ");

    $stmt->execute([
        ":cari" => "%" . $kataKunci . "%"
    ]);
} else {
    $stmt = $conn->query("
        SELECT *
        FROM users
        ORDER BY id DESC
    ");
}

$pelangganList = $stmt->fetchAll(PDO::FETCH_ASSOC);

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold">Manajemen Pelanggan</h4>
        <p class="text-muted">
            Lihat dan pantau seluruh pelanggan yang terdaftar di Thriftly.
        </p>
    </div>

    <div class="row mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <p class="text-muted mb-1">Total Pelanggan</p>
                            <h3 class="fw-bold mb-0">
                                <?= number_format($totalPelanggan) ?>
                            </h3>
                        </div>

                        <i class="bi bi-people-fill fs-1 text-primary"></i>

                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Daftar Pelanggan</h5>
        </div>

        <div class="card-body">

            <form method="GET" class="mb-4">

                <div class="row">

                    <div class="col-md-6 mb-2">
                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Cari nama atau email pelanggan..."
                            value="<?= bersihkanPelanggan($kataKunci) ?>">
                    </div>

                    <div class="col-md-3 mb-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i>
                            Cari Pelanggan
                        </button>
                    </div>

                    <div class="col-md-3 mb-2">
                        <a href="pelanggan.php" class="btn btn-secondary w-100">
                            <i class="bi bi-arrow-clockwise me-1"></i>
                            Reset
                        </a>
                    </div>

                </div>

            </form>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pelanggan</th>
                            <th>Email</th>
                            <th>Nomor HP</th>
                            <th>Tanggal Terdaftar</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($pelangganList) > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($pelangganList as $pelanggan): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <div class="d-flex align-items-center gap-2">

                                            <div
                                                class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                                style="width:38px;height:38px;">

                                                <i class="bi bi-person-fill"></i>

                                            </div>

                                            <span class="fw-semibold">
                                                <?= bersihkanPelanggan($pelanggan["nama"]) ?>
                                            </span>

                                        </div>
                                    </td>

                                    <td>
                                        <?= bersihkanPelanggan($pelanggan["email"]) ?>
                                    </td>

                                    <td>
                                        <?= bersihkanPelanggan($pelanggan["no_hp"] ?? "-") ?>
                                    </td>

                                    <td>
                                        <?= bersihkanPelanggan($pelanggan["created_at"] ?? "-") ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <?php if ($kataKunci !== ""): ?>
                                        Pelanggan tidak ditemukan.
                                    <?php else: ?>
                                        Belum ada pelanggan yang terdaftar.
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="text-muted small">
                Menampilkan <?= count($pelangganList) ?> pelanggan dari
                <?= number_format($totalPelanggan) ?> pelanggan terdaftar.
            </div>

        </div>

    </div>

</div>

<?php include "footer.php"; ?>
