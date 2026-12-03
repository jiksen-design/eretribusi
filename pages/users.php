<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['ADMIN']);

$pageTitle = 'Kelola Pengguna';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$_SESSION['user_id']) {
        setFlash('danger', 'Tidak dapat menghapus akun yang sedang login.');
    } else {
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$id]);
        setFlash('success', 'Pengguna berhasil dihapus.');
    }
    header('Location: users.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $role = $_POST['role'] ?? 'TRADER';
    $password = $_POST['password'] ?? '';

    $validRoles = ['TRADER', 'OFFICER', 'ADMIN'];

    if ($fullName === '' || $phone === '' || !in_array($role, $validRoles, true)) {
        setFlash('danger', 'Nama lengkap, nomor HP, dan role wajib diisi.');
    } elseif ($userId === 0 && strlen($password) < 6) {
        setFlash('danger', 'Password minimal 6 karakter untuk pengguna baru.');
    } else {
        try {
            if ($userId > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $pdo->prepare("UPDATE users SET full_name = ?, phone_number = ?, role = ?, password = ? WHERE user_id = ?")
                        ->execute([$fullName, $phone, $role, $hash, $userId]);
                } else {
                    $pdo->prepare("UPDATE users SET full_name = ?, phone_number = ?, role = ? WHERE user_id = ?")
                        ->execute([$fullName, $phone, $role, $userId]);
                }
                setFlash('success', 'Data pengguna berhasil diperbarui.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (full_name, phone_number, password, role) VALUES (?, ?, ?, ?)")
                    ->execute([$fullName, $phone, $hash, $role]);
                setFlash('success', 'Pengguna baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menyimpan pengguna (nomor HP mungkin sudah terdaftar): ' . $e->getMessage());
        }
    }
    header('Location: users.php');
    exit;
}

$users = $pdo->query("SELECT user_id, full_name, phone_number, role, created_at FROM users ORDER BY user_id DESC")->fetchAll();
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT user_id, full_name, phone_number, role FROM users WHERE user_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Manajemen Pengguna Sistem</h3>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="user_id" value="<?= (int)($editUser['user_id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Nama Lengkap</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($editUser['full_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Nomor HP</label>
                    <input type="text" name="phone_number" class="form-control" value="<?= e($editUser['phone_number'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Role</label>
                    <select name="role" class="form-select" required>
                        <?php foreach (['TRADER', 'OFFICER', 'ADMIN'] as $r): ?>
                            <option value="<?= $r ?>" <?= ($editUser['role'] ?? 'TRADER') === $r ? 'selected' : '' ?>><?= $r ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Password <?= $editUser ? '<small class="text-muted">(Opsional)</small>' : '' ?></label>
                    <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?>>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <?php if ($editUser): ?>
                    <a href="users.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Daftar Pengguna</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Lengkap</th>
                    <th>No. HP</th>
                    <th>Role</th>
                    <th>Dibuat Pada</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int)$u['user_id'] ?></td>
                    <td class="fw-semibold"><?= e($u['full_name']) ?></td>
                    <td><?= e($u['phone_number']) ?></td>
                    <td><span class="badge bg-dark"><?= e($u['role']) ?></span></td>
                    <td><?= e($u['created_at']) ?></td>
                    <td>
                        <a href="users.php?edit=<?= (int)$u['user_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="users.php?delete=<?= (int)$u['user_id'] ?>" class="btn btn-sm btn-danger btn-delete"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>