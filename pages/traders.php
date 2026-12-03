<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(['ADMIN', 'OFFICER']);

$pageTitle = 'Kelola Pedagang';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $pdo->prepare('DELETE FROM traders WHERE trader_id = ?')->execute([$id]);
        setFlash('success', 'Data pedagang berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Gagal menghapus pedagang: ' . $e->getMessage());
    }
    header('Location: traders.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $traderId = (int)($_POST['trader_id'] ?? 0);
    $userId = (int)($_POST['user_id'] ?? 0);
    $nik = trim($_POST['nik'] ?? '');
    $businessType = trim($_POST['business_type'] ?? '');

    if ($userId <= 0 || !preg_match('/^\d{16}$/', $nik) || $businessType === '') {
        setFlash('danger', 'Pilih pengguna, masukkan NIK valid (16 digit angka), dan isi jenis usaha.');
    } else {
        try {
            if ($traderId > 0) {
                $pdo->prepare("UPDATE traders SET user_id = ?, nik = ?, business_type = ? WHERE trader_id = ?")
                    ->execute([$userId, $nik, $businessType, $traderId]);
                setFlash('success', 'Data pedagang berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO traders (user_id, nik, business_type) VALUES (?, ?, ?)")
                    ->execute([$userId, $nik, $businessType]);
                setFlash('success', 'Pedagang baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menyimpan (pastikan NIK belum terdaftar): ' . $e->getMessage());
        }
    }
    header('Location: traders.php');
    exit;
}

$traderUsers = $pdo->query("SELECT user_id, full_name, phone_number FROM users WHERE role = 'TRADER' ORDER BY full_name ASC")->fetchAll();
$traders = $pdo->query("
    SELECT t.trader_id, t.user_id, t.nik, t.business_type, u.full_name, u.phone_number
    FROM traders t
    JOIN users u ON t.user_id = u.user_id
    ORDER BY t.trader_id DESC
")->fetchAll();

$editTrader = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM traders WHERE trader_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editTrader = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Manajemen Pedagang</h3>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><?= $editTrader ? 'Edit Pedagang' : 'Tambah Pedagang' ?></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="trader_id" value="<?= (int)($editTrader['trader_id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Akun Pengguna (Role TRADER)</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Pilih Akun --</option>
                        <?php foreach ($traderUsers as $tu): ?>
                            <option value="<?= (int)$tu['user_id'] ?>" <?= ($editTrader['user_id'] ?? 0) == $tu['user_id'] ? 'selected' : '' ?>>
                                <?= e($tu['full_name']) ?> (<?= e($tu['phone_number']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">NIK (16 Digit)</label>
                    <input type="text" name="nik" maxlength="16" class="form-control" value="<?= e($editTrader['nik'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Jenis Dagangan / Usaha</label>
                    <input type="text" name="business_type" class="form-control" placeholder="Contoh: Sembako, Ikan Segar" value="<?= e($editTrader['business_type'] ?? '') ?>" required>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <?php if ($editTrader): ?>
                    <a href="traders.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Daftar Pedagang</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Pedagang</th>
                    <th>No. HP</th>
                    <th>NIK</th>
                    <th>Jenis Usaha</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($traders as $t): ?>
                <tr>
                    <td><?= (int)$t['trader_id'] ?></td>
                    <td class="fw-semibold"><?= e($t['full_name']) ?></td>
                    <td><?= e($t['phone_number']) ?></td>
                    <td><?= e($t['nik']) ?></td>
                    <td><?= e($t['business_type']) ?></td>
                    <td>
                        <a href="traders.php?edit=<?= (int)$t['trader_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="traders.php?delete=<?= (int)$t['trader_id'] ?>" class="btn btn-sm btn-danger btn-delete"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>