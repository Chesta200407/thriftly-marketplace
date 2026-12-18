
<?php
require_once __DIR__ . "/auth.php";
$judulHalaman = "Pengaturan";
$menuAktif = "pengaturan";

require_once "../config/database.php";

$pesan = "";
$jenisPesan = "success";

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $namaToko = trim($_POST["nama_toko"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $telepon = trim($_POST["no_telepon"] ?? "");
        $alamat = trim($_POST["alamat"] ?? "");

        if ($namaToko === "") {
            throw new Exception("Nama toko tidak boleh kosong.");
        }

        if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format email tidak valid.");
        }

        $stmt = $conn->prepare("
            UPDATE pengaturan
            SET nama_toko = ?,
                email = ?,
                no_telepon = ?,
                alamat = ?
            WHERE id = 1
        ");

        $stmt->execute([
            $namaToko,
            $email,
            $telepon,
            $alamat
        ]);

        header("Location: pengaturan.php?status=berhasil");
        exit;
    }

    if (isset($_GET["status"]) && $_GET["status"] === "berhasil") {
        $pesan = "Pengaturan toko berhasil diperbarui.";
    }

    $stmt = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
    $pengaturan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pengaturan) {
        throw new Exception("Data pengaturan toko belum tersedia.");
    }

} catch (Exception $e) {
    $pesan = $e->getMessage();
    $jenisPesan = "danger";
}

include "header.php";
?>

<div class="container-fluid">

    <div class="mb-4">
        <h3 class="fw-bold">Pengaturan Toko</h3>
        <p class="text-muted">
            Kelola informasi utama marketplace Thriftly.
        </p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?= htmlspecialchars($jenisPesan) ?> alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($pengaturan)): ?>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">Informasi Toko</h5>
        </div>

        <div class="card-body">

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Toko</label>
                    <input
                        type="text"
                        name="nama_toko"
                        class="form-control"
                        value="<?= htmlspecialchars($pengaturan["nama_toko"]) ?>"
                        required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Toko</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= htmlspecialchars($pengaturan["email"] ?? "") ?>"
                        placeholder="Masukkan email toko">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor Telepon</label>
                    <input
                        type="text"
                        name="no_telepon"
                        class="form-control"
                        value="<?= htmlspecialchars($pengaturan["no_telepon"] ?? "") ?>"
                        placeholder="Masukkan nomor telepon">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Alamat Toko</label>
                    <textarea
                        name="alamat"
                        class="form-control"
                        rows="4"
                        placeholder="Masukkan alamat toko"><?= htmlspecialchars($pengaturan["alamat"] ?? "") ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>
                    Simpan Pengaturan
                </button>

            </form>

        </div>
    </div>

    <?php endif; ?>

</div>

<?php include "footer.php"; ?>
