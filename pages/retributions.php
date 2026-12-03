<?php
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Sesi Retribusi';
$role = $_SESSION['role'];
$isAdminOrOfficer = in_array($role, ['ADMIN', 'OFFICER'], true);

if (isset($_GET['delete']) && $isAdminOrOfficer) {
    $id = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM retribution_sessions WHERE session_id = ?')->execute([$id]);
    setFlash('success', 'Sesi retribusi berhasil dihapus.');
    header('Location: retributions.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdminOrOfficer) {
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $traderId = (int)($_POST['trader_id'] ?? 0);
    $stallId = (int)($_POST['stall_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $status = $_POST['payment_status'] ?? 'PENDING';

    $validStatus = ['PENDING', 'PAID', 'CANCELLED'];

    if ($traderId <= 0 || $stallId <= 0 || $amount <= 0 || !in_array($status, $validStatus, true)) {
        setFlash('danger', 'Semua field sesi retribusi wajib diisi dengan benar.');
    } else {
        try {
            if ($sessionId > 0) {
                $pdo->prepare("UPDATE retribution_sessions SET trader_id = ?, stall_id = ?, amount = ?, payment_status = ? WHERE session_id = ?")
                    ->execute([$traderId, $stallId, $amount, $status, $sessionId]);
                setFlash('success', 'Sesi retribusi berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO retribution_sessions (trader_id, stall_id, amount, payment_status) VALUES (?, ?, ?, ?)")
                    ->execute([$traderId, $stallId, $amount, $status]);
                setFlash('success', 'Tagihan / sesi retribusi berhasil dibuat.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menyimpan sesi retribusi: ' . $e->getMessage());
        }
    }
    header('Location: retributions.php');
    exit;
}

$tradersList = $pdo->query("SELECT t.trader_id, u.full_name, t.nik FROM traders t JOIN users u ON t.user_id = u.user_id ORDER BY u.full_name ASC")->fetchAll();
$stallsList = $pdo->query("SELECT s.stall_id, s.stall_code, z.zone_name, z.daily_rate_kiosk, z.daily_rate_los FROM market_stalls s JOIN market_zones z ON s.zone_id = z.zone_id ORDER BY s.stall_code ASC")->fetchAll();

if ($isAdminOrOfficer) {
    $sessions = $pdo->query("
        SELECT rs.*, u.full_name AS trader_name, ms.stall_code, mz.zone_name
        FROM retribution_sessions rs
        JOIN traders t ON rs.trader_id = t.trader_id
        JOIN users u ON t.user_id = u.user_id
        JOIN market_stalls ms ON rs.stall_id = ms.stall_id
        JOIN market_zones mz ON ms.zone_id = mz.zone_id
        ORDER BY rs.payment_date DESC
    ")->fetchAll();
} else {
    // TRADER hanya melihat riwayat retribusi miliknya sendiri
    $stmt = $pdo->prepare("
        SELECT rs.*, u.full_name AS trader_name, ms.stall_code, mz.zone_name
        FROM retribution_sessions rs
        JOIN traders t ON rs.trader_id = t.trader_id
        JOIN users u ON t.user_id = u.user_id
        JOIN market_stalls ms ON rs.stall_id = ms.stall_id
        JOIN market_zones mz ON ms.zone_id = mz.zone_id
        WHERE t.user_id = ?
        ORDER BY rs.payment_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $sessions = $stmt->fetchAll();
}

$editSession = null;
if (isset($_GET['edit']) && $isAdminOrOfficer) {
    $stmt = $pdo->prepare("SELECT * FROM retribution_sessions WHERE session_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editSession = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Manajemen Sesi Retribusi</h3>

<?php if ($isAdminOrOfficer): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><?= $editSession ? 'Edit Sesi Retribusi' : 'Catat Retribusi Baru' ?></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="session_id" value="<?= (int)($editSession['session_id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Pedagang</label>
                    <select name="trader_id" class="form-select" required>
                        <option value="">-- Pilih Pedagang --</option>
                        <?php foreach ($tradersList as $tl): ?>
                            <option value="<?= (int)$tl['trader_id'] ?>" <?= ($editSession['trader_id'] ?? 0) == $tl['trader_id'] ? 'selected' : '' ?>>
                                <?= e($tl['full_name']) ?> (<?= e($tl['nik']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Lapak</label>
                    <select name="stall_id" id="stallSelect" class="form-select" required>
                        <option value="">-- Pilih Lapak --</option>
                        <?php foreach ($stallsList as $sl): ?>
                            <option value="<?= (int)$sl['stall_id'] ?>"
                                    data-kiosk="<?= e($sl['daily_rate_kiosk']) ?>"
                                    <?= ($editSession['stall_id'] ?? 0) == $sl['stall_id'] ? 'selected' : '' ?>>
                                <?= e($sl['stall_code']) ?> - <?= e($sl['zone_name']) ?> (Kios: <?= formatRupiah($sl['daily_rate_kiosk']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Nominal (Rp)</label>
                    <input type="number" step="100" name="amount" id="amountInput" class="form-control" value="<?= e($editSession['amount'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Status Bayar</label>
                    <select name="payment_status" class="form-select" required>
                        <?php foreach (['PENDING', 'PAID', 'CANCELLED'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($editSession['payment_status'] ?? 'PENDING') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <?php if ($editSession): ?>
                    <a href="retributions.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Riwayat Pembayaran Retribusi</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Pedagang</th>
                    <th>Lapak / Zona</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <?php if ($isAdminOrOfficer): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                <tr>
                    <td>#<?= (int)$s['session_id'] ?></td>
                    <td><?= e($s['payment_date']) ?></td>
                    <td class="fw-semibold"><?= e($s['trader_name']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($s['stall_code']) ?></span> <small class="text-muted"><?= e($s['zone_name']) ?></small></td>
                    <td class="fw-semibold"><?= formatRupiah($s['amount']) ?></td>
                    <td>
                        <?php $bg = $s['payment_status'] === 'PAID' ? 'success' : ($s['payment_status'] === 'PENDING' ? 'warning text-dark' : 'danger'); ?>
                        <span class="badge bg-<?= $bg ?>"><?= e($s['payment_status']) ?></span>
                    </td>
                    <?php if ($isAdminOrOfficer): ?>
                    <td>
                        <a href="retributions.php?edit=<?= (int)$s['session_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="retributions.php?delete=<?= (int)$s['session_id'] ?>" class="btn btn-sm btn-danger btn-delete"><i class="bi bi-trash"></i></a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (!$sessions): ?>
                <tr><td colspan="7" class="text-center text-muted">Belum ada data retribusi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdminOrOfficer): ?>
<script>
document.getElementById('stallSelect')?.addEventListener('change', function () {
    const selected = this.options[this.selectedIndex];
    const rate = selected.getAttribute('data-kiosk');
    const amountInput = document.getElementById('amountInput');
    if (rate && !amountInput.value) {
        amountInput.value = parseFloat(rate);
    }
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>