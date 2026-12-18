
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

$stmt = $conn->prepare("
    SELECT nama, email, no_hp, alamat
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$idUser]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $noHp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");

    if ($nama === "" || $email === "") {
        $pesan = "Nama dan email wajib diisi.";
        $jenisPesan = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $jenisPesan = "danger";
    } else {
        $stmtCek = $conn->prepare("
            SELECT id FROM users
            WHERE email = ? AND id != ?
        ");
        $stmtCek->execute([$email, $idUser]);

        if ($stmtCek->fetch()) {
            $pesan = "Email sudah digunakan akun lain.";
            $jenisPesan = "danger";
        } else {
            $stmtUpdate = $conn->prepare("
                UPDATE users
                SET nama = ?, email = ?, no_hp = ?, alamat = ?
                WHERE id = ?
            ");

            $stmtUpdate->execute([
                $nama,
                $email,
                $noHp,
                $alamat,
                $idUser
            ]);

            $_SESSION["user_nama"] = $nama;
            $_SESSION["user_email"] = $email;

            $pesan = "Profil berhasil diperbarui.";

            $user = [
                "nama" => $nama,
                "email" => $email,
                "no_hp" => $noHp,
                "alamat" => $alamat
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Thriftly</title>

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
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div class="text-center mb-4">
                        <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center"
                             style="width: 75px; height: 75px;">
                            <i class="bi bi-person-fill fs-1 text-primary"></i>
                        </div>

                        <h3 class="fw-bold mt-3">Profil Saya</h3>
                        <p class="text-muted">
                            Kelola informasi akun Thriftly Anda.
                        </p>
                    </div>

                    <?php if ($pesan !== ""): ?>
                        <div class="alert alert-<?= e($jenisPesan) ?>">
                            <?= e($pesan) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text"
                                   name="nama"
                                   class="form-control"
                                   value="<?= e($user["nama"]) ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   value="<?= e($user["email"]) ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nomor HP</label>
                            <input type="text"
                                   name="no_hp"
                                   class="form-control"
                                   value="<?= e($user["no_hp"]) ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Alamat</label>
                            <textarea name="alamat"
                                      class="form-control"
                                      rows="4"><?= e($user["alamat"]) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>

                        <a href="ubah_password.php" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="bi bi-key"></i> Ubah Password
                        </a>
                        
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
