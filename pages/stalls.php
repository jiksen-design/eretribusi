<?php
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Kelola Lapak Pasar';
$isAdminOrOfficer = in_array($_SESSION['role'], ['ADMIN', 'OFFICER'], true);

if (isset($_GET['delete']) && $isAdminOrOfficer) {
    $id = (int)$_GET['delete'];
    try {
        $pdo->prepare('DELETE FROM market_stalls WHERE stall_id = ?')->execute([$id]);
        setFlash('success', 'Data lapak berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Gagal menghapus lapak: ' . $e->getMessage());
    }
    header('Location: stalls.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdminOrOfficer) {
    $stallId = (int)($_POST['stall_id'] ?? 0);
    $zoneId = (int)($_POST['zone_id'] ?? 0);
    $stallCode = strtoupper(trim($_POST['stall_code'] ?? ''));
    $status = $_POST['status'] ?? 'AVAILABLE';
    $lat = $_POST['lat'] ?? '';
    $lng = $_POST['lng'] ?? '';

    $validStatuses = ['AVAILABLE', 'OCCUPIED', 'RESERVED'];
    $wktPoint = latLngToWktPoint($lat, $lng);

    if ($zoneId <= 0 || $stallCode === '' || !in_array($status, $validStatuses, true) || !$wktPoint) {
        setFlash('danger', 'Lengkapi semua field dan pilih titik lokasi lapak di peta.');
    } else {
        try {
            if ($stallId > 0) {
                $sql = "UPDATE market_stalls SET zone_id = ?, stall_code = ?, status = ?, location = ST_GeomFromText(?) WHERE stall_id = ?";
                $pdo->prepare($sql)->execute([$zoneId, $stallCode, $status, $wktPoint, $stallId]);
                setFlash('success', 'Lapak berhasil diperbarui.');
            } else {
                $sql = "INSERT INTO market_stalls (zone_id, stall_code, status, location) VALUES (?, ?, ?, ST_GeomFromText(?))";
                $pdo->prepare($sql)->execute([$zoneId, $stallCode, $status, $wktPoint]);
                setFlash('success', 'Lapak baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Gagal menyimpan lapak (pastikan kode lapak unik): ' . $e->getMessage());
        }
    }
    header('Location: stalls.php');
    exit;
}

$zones = $pdo->query("SELECT zone_id, zone_name FROM market_zones ORDER BY zone_name ASC")->fetchAll();
$stalls = $pdo->query("
    SELECT s.stall_id, s.zone_id, s.stall_code, s.status, ST_AsText(s.location) AS location_wkt, z.zone_name
    FROM market_stalls s
    JOIN market_zones z ON s.zone_id = z.zone_id
    ORDER BY s.stall_id DESC
")->fetchAll();

$editStall = null;
$editCoords = ['lat' => -2.1305, 'lng' => 106.1160];
if (isset($_GET['edit']) && $isAdminOrOfficer) {
    $stmt = $pdo->prepare("SELECT stall_id, zone_id, stall_code, status, ST_AsText(location) AS location_wkt FROM market_stalls WHERE stall_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editStall = $stmt->fetch();
    if ($editStall) {
        $pt = wktPointToLatLng($editStall['location_wkt']);
        if ($pt) $editCoords = $pt;
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Manajemen Titik Lapak Pasar (POINT)</h3>

<?php if ($isAdminOrOfficer): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= $editStall ? 'Edit Lapak' : 'Tambah Lapak Baru' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="stall_id" value="<?= (int)($editStall['stall_id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Zona Pasar</label>
                    <select name="zone_id" class="form-select" required>
                        <option value="">-- Pilih Zona --</option>
                        <?php foreach ($zones as $z): ?>
                            <option value="<?= (int)$z['zone_id'] ?>" <?= ($editStall['zone_id'] ?? 0) == $z['zone_id'] ? 'selected' : '' ?>>
                                <?= e($z['zone_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Kode Lapak</label>
                    <input type="text" name="stall_code" class="form-control" placeholder="Contoh: PP-K05" value="<?= e($editStall['stall_code'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select name="status" class="form-select" required>
                        <?php foreach (['AVAILABLE', 'OCCUPIED', 'RESERVED'] as $st): ?>
                            <option value="<?= $st ?>" <?= ($editStall['status'] ?? 'AVAILABLE') === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label fw-semibold">Lat</label>
                    <input type="text" name="lat" id="lat" class="form-control form-control-sm" value="<?= e($editCoords['lat']) ?>" readonly required>
                </div>
                <div class="col-md-1">
                    <label class="form-label fw-semibold">Lng</label>
                    <input type="text" name="lng" id="lng" class="form-control form-control-sm" value="<?= e($editCoords['lng']) ?>" readonly required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Klik pada peta untuk menentukan titik lokasi lapak</label>
                    <div id="stallMap" class="map-picker"></div>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Lapak</button>
                <?php if ($editStall): ?>
                    <a href="stalls.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Daftar Lapak Pasar</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Kode Lapak</th>
                    <th>Zona</th>
                    <th>Status</th>
                    <th>Koordinat (Lat, Lng)</th>
                    <?php if ($isAdminOrOfficer): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stalls as $s): $pt = wktPointToLatLng($s['location_wkt']); ?>
                <tr>
                    <td><?= (int)$s['stall_id'] ?></td>
                    <td class="fw-bold"><?= e($s['stall_code']) ?></td>
                    <td><?= e($s['zone_name']) ?></td>
                    <td>
                        <?php $bg = $s['status'] === 'AVAILABLE' ? 'success' : ($s['status'] === 'OCCUPIED' ? 'danger' : 'warning text-dark'); ?>
                        <span class="badge bg-<?= $bg ?>"><?= e($s['status']) ?></span>
                    </td>
                    <td class="small"><?= $pt ? e($pt['lat'] . ', ' . $pt['lng']) : '-' ?></td>
                    <?php if ($isAdminOrOfficer): ?>
                    <td>
                        <a href="stalls.php?edit=<?= (int)$s['stall_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="stalls.php?delete=<?= (int)$s['stall_id'] ?>" class="btn btn-sm btn-danger btn-delete"><i class="bi bi-trash"></i></a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdminOrOfficer): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const initLat = parseFloat(document.getElementById('lat').value);
    const initLng = parseFloat(document.getElementById('lng').value);
    const map = initPangkalpinangMap('stallMap', 17);
    map.setView([initLat, initLng], 17);

    let marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    function updateInputs(latlng) {
        document.getElementById('lat').value = latlng.lat.toFixed(6);
        document.getElementById('lng').value = latlng.lng.toFixed(6);
    }

    map.on('click', (e) => {
        marker.setLatLng(e.latlng);
        updateInputs(e.latlng);
    });

    marker.on('dragend', () => updateInputs(marker.getLatLng()));
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>