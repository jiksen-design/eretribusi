<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($phone === '' || $password === '') {
        $error = 'Nomor HP dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, full_name, phone_number, password, role FROM users WHERE phone_number = ? LIMIT 1');
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['phone_number'] = $user['phone_number'];
            $_SESSION['role'] = $user['role'];

            setFlash('success', 'Selamat datang, ' . $user['full_name'] . '!');
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        } else {
            $error = 'Nomor HP atau password salah.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card shadow-sm border-0" style="max-width: 420px; width: 100%;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="bi bi-geo-alt-fill fs-1 text-primary"></i>
                <h4 class="fw-bold mt-2">Login E-Retribusi</h4>
                <p class="text-muted small">Pasar Tradisional Kota Pangkalpinang</p>
            </div>

            <?php if ($flash = getFlash()): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor HP</label>
                    <input type="text" name="phone_number" class="form-control" placeholder="081234567890" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                </button>
            </form>

            <div class="mt-3 p-2 bg-light rounded small border">
                <div class="fw-bold mb-1">Akun Demo (Password: <code>password</code>):</div>
                <div>Admin: <code>081234567890</code></div>
                <div>Petugas (Officer): <code>081234567891</code></div>
                <div>Pedagang (Trader): <code>081234567892</code></div>
            </div>

            <div class="text-center mt-3">
                <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none small">
                    <i class="bi bi-arrow-left"></i> Kembali ke Portal Publik
                </a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>