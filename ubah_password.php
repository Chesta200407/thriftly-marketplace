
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

$pesan = "";
$jenisPesan = "danger";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $passwordLama = $_POST["password_lama"] ?? "";
    $passwordBaru = $_POST["password_baru"] ?? "";
    $konfirmasi = $_POST["konfirmasi_password"] ?? "";

    $stmt = $conn->prepare("
        SELECT password
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([(int) $_SESSION["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($passwordLama, $user["password"])) {
        $pesan = "Password lama tidak sesuai.";
    } elseif (strlen($passwordBaru) < 8) {
        $pesan = "Password baru minimal 8 karakter.";
    } elseif ($passwordBaru !== $konfirmasi) {
        $pesan = "Konfirmasi password baru tidak cocok.";
    } else {
        $passwordHash = password_hash($passwordBaru, PASSWORD_DEFAULT);

        $stmtUpdate = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        $stmtUpdate->execute([
            $passwordHash,
            (int) $_SESSION["user_id"]
        ]);

        $pesan = "Password berhasil diperbarui.";
        $jenisPesan = "success";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Thriftly</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark" style="background-color: #172554;">
    <div class="container">
        <a href="index.php" class="navbar-brand fw-bold">
            <i class="bi bi-shop"></i> Thriftly
        </a>

        <a href="profile.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali ke Profil
        </a>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock fs-1 text-primary"></i>
                        <h3 class="fw-bold mt-2">Ubah Password</h3>
                        <p class="text-muted">
                            Gunakan password baru yang kuat dan mudah Anda ingat.
                        </p>
                    </div>

                    <?php if ($pesan !== ""): ?>
                        <div class="alert alert-<?= e($jenisPesan) ?>">
                            <?= e($pesan) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Lama</label>
                            <input type="password"
                                   name="password_lama"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Baru</label>
                            <input type="password"
                                   name="password_baru"
                                   class="form-control"
                                   minlength="8"
                                   required>
                            <small class="text-muted">Minimal 8 karakter.</small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password"
                                   name="konfirmasi_password"
                                   class="form-control"
                                   minlength="8"
                                   required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save"></i> Simpan Password Baru
                        </button>

                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
