
<?php
require_once __DIR__ . "/auth.php";

$judulHalaman = "Laporan Penjualan";
$menuAktif = "laporan";

require_once "../config/database.php";

$totalTransaksi = 0;
$totalPendapatan = 0;
$totalProdukTerjual = 0;

try {
    $stmt = $conn->query("
        SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(total_harga), 0) AS total_pendapatan
        FROM orders
    ");

    $ringkasan = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalTransaksi = $ringkasan["total_transaksi"];
    $totalPendapatan = $ringkasan["total_pendapatan"];

    $stmt = $conn->query("
        SELECT COALESCE(SUM(jumlah), 0)
        FROM order_details
    ");

    $totalProdukTerjual = $stmt->fetchColumn();

    $stmt = $conn->query("
        SELECT
            o.id,
            o.tanggal_pesanan,
            o.total_harga,
            o.status,
            o.alamat_pengiriman,
            COALESCE(SUM(od.jumlah), 0) AS jumlah_produk
        FROM orders o
        LEFT JOIN order_details od ON o.id = od.order_id
        GROUP BY
            o.id,
            o.tanggal_pesanan,
            o.total_harga,
            o.status,
            o.alamat_pengiriman
        ORDER BY o.tanggal_pesanan DESC
        LIMIT 10
    ");

    $daftarLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Terjadi kesalahan: " . htmlspecialchars($e->getMessage()));
}

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h3 class="fw-bold">Laporan Penjualan</h3>
        <p class="text-muted">
            Ringkasan transaksi dan penjualan produk Thriftly.
        </p>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted mb-2">
                        Total Transaksi
                    </div>
                    <h3 class="fw-bold">
                        <?= number_format($totalTransaksi, 0, ',', '.') ?>
                    </h3>
                    <i class="bi bi-receipt text-primary fs-3"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted mb-2">
                        Total Nilai Pesanan
                    </div>
                    <h3 class="fw-bold">
                        Rp <?= number_format($totalPendapatan, 0, ',', '.') ?>
                    </h3>
                    <i class="bi bi-cash-stack text-success fs-3"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted mb-2">
                        Produk Terjual
                    </div>
                    <h3 class="fw-bold">
                        <?= number_format($totalProdukTerjual, 0, ',', '.') ?>
                    </h3>
                    <i class="bi bi-bag-check text-warning fs-3"></i>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">Riwayat Penjualan</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Jumlah Produk</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Alamat Pengiriman</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($daftarLaporan) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($daftarLaporan as $laporan): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    #<?= htmlspecialchars($laporan["id"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($laporan["tanggal_pesanan"]) ?>
                                </td>

                                <td>
                                    <?= number_format($laporan["jumlah_produk"], 0, ',', '.') ?>
                                </td>

                                <td>
                                    Rp <?= number_format($laporan["total_harga"], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?php
                                    $status = $laporan["status"];
                                    $warna = "secondary";

                                    if ($status === "menunggu") {
                                        $warna = "warning";
                                    } elseif ($status === "diproses") {
                                        $warna = "primary";
                                    } elseif ($status === "dikirim") {
                                        $warna = "info";
                                    } elseif ($status === "selesai") {
                                        $warna = "success";
                                    } elseif ($status === "dibatalkan") {
                                        $warna = "danger";
                                    }
                                    ?>

                                    <span class="badge bg-<?= $warna ?>">
                                        <?= htmlspecialchars($status) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($laporan["alamat_pengiriman"]) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada data penjualan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
