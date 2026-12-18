
<?php
session_start();
require_once "config/database.php";

$pesan = "";
$jenisPesan = "danger";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    if ($nama === "" || $email === "" || $password === "") {
        $pesan = "Nama, email, dan password wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak cocok.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $pesan = "Email sudah terdaftar. Silakan gunakan email lain.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users
                (nama, email, password, no_hp, alamat, role)
                VALUES (?, ?, ?, ?, ?, 'pelanggan')
            ");

            $stmt->execute([
                $nama,
                $email,
                $passwordHash,
                $no_hp,
                $alamat
            ]);

            $jenisPesan = "success";
            $pesan = "Registrasi berhasil. Silakan login.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Thriftly</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h3 class="text-center fw-bold mb-2">Thriftly</h3>
                    <p class="text-center text-muted mb-4">
                        Buat akun pelanggan baru
                    </p>

                    <?php if ($pesan !== ""): ?>
                        <div class="alert alert-<?= $jenisPesan ?>">
                            <?= htmlspecialchars($pesan) ?>

                            <?php if ($jenisPesan === "success"): ?>
                                <br>
                                <a href="login.php">Masuk ke akun sekarang</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama"
                                class="form-control" required
                                value="<?= htmlspecialchars($_POST["nama"] ?? "") ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email"
                                class="form-control" required
                                value="<?= htmlspecialchars($_POST["email"] ?? "") ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor HP</label>
                            <input type="text" name="no_hp"
                                class="form-control"
                                value="<?= htmlspecialchars($_POST["no_hp"] ?? "") ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control"
                                rows="3"><?= htmlspecialchars($_POST["alamat"] ?? "") ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password"
                                class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="konfirmasi"
                                class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Daftar Sekarang
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">
                        Sudah punya akun?
                        <a href="login.php">Login</a>
                    </p>

                    <p class="text-center mt-2 mb-0">
                        <a href="index.php" class="text-muted">
                            Kembali ke Beranda
                        </a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
