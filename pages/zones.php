<?php
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Kelola Zona Pasar';
$isAdminOrOfficer = in_array($_SESSION['role'], ['ADMIN', 'OFFICER'], true);

// Proses Hapus (Admin/Officer)
if (isset($_GET['delete']) && $isAdminOrOfficer) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare('DELETE FROM market_zones WHERE zone_id = ?');
        $stmt->execute([$id]);
        setFlash('success', 'Zona pasar berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('danger', 'Gagal menghapus zona: ' . $e->getMessage());
    }
    header('Location: zones.php');
    exit;
}

// Proses Simpan / Update (Admin/Officer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdminOrOfficer) {
    $zoneId = (int)($_POST['zone_id'] ?? 0);
    $zoneName = trim($_POST['zone_name'] ?? '');
    $rateKiosk = (float)($_POST['daily_rate_kiosk'] ?? 0);
    $rateLos = (float)($_POST['daily_rate_los'] ?? 0);
    $capacity = (int)($_POST['total_capacity'] ?? 0);
    $boundaryJson = $_POST['boundary_json'] ?? '';

    $wktPolygon = jsonToWktPolygon($boundaryJson);

    if ($zoneName === '' || $rateKiosk <= 0 || $rateLos <= 0 || $capacity <= 0 || !$wktPolygon) {
        setFlash('danger', 'Semua field wajib diisi dengan benar dan poligon minimal memiliki 3 titik pada peta.');
    } else {
        try {
            if ($zoneId > 0) {
                $sql = "UPDATE market_zones SET zone_name = ?, daily_rate_kiosk = ?, daily_rate_los = ?, total_capacity = ?, boundary = ST_GeomFromText(?) WHERE zone_id = ?";
                $pdo->prepare($sql)->execute([$zoneName, $rateKiosk, $rateLos, $capacity, $wktPolygon, $zoneId]);
                setFlash('success', 'Zona pasar berhasil diperbarui.');
            } else {
                $sql = "INSERT INTO market_zones (zone_name, daily_rate_kiosk, daily_rate_los, total_capacity, boundary) VALUES (?, ?, ?, ?, ST_GeomFromText(?))";
                $pdo->prepare($sql)->execute([$zoneName, $rateKiosk, $rateLos, $capacity, $wktPolygon]);
                setFlash('success', 'Zona pasar baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            setFlash('danger', 'Kesalahan database: ' . $e->getMessage());
        }
    }
    header('Location: zones.php');
    exit;
}

// Ambil semua zona
$zones = $pdo->query("SELECT zone_id, zone_name, daily_rate_kiosk, daily_rate_los, total_capacity, ST_AsText(boundary) AS boundary_wkt, created_at FROM market_zones ORDER BY zone_id DESC")->fetchAll();

// Jika mode edit
$editZone = null;
if (isset($_GET['edit']) && $isAdminOrOfficer) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT zone_id, zone_name, daily_rate_kiosk, daily_rate_los, total_capacity, ST_AsText(boundary) AS boundary_wkt FROM market_zones WHERE zone_id = ?");
    $stmt->execute([$editId]);
    $editZone = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Manajemen Zona Pasar (POLYGON)</h3>

<?php if ($isAdminOrOfficer): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        <?= $editZone ? 'Edit Zona Pasar' : 'Tambah Zona Pasar Baru' ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="zone_id" value="<?= (int)($editZone['zone_id'] ?? 0) ?>">
            <input type="hidden" name="boundary_json" id="boundary_json" value='<?= e(json_encode($editZone ? wktPolygonToLatLngs($editZone['boundary_wkt']) : [])) ?>'>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Zona</label>
                    <input type="text" name="zone_name" class="form-control" value="<?= e($editZone['zone_name'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Tarif Kios (Rp)</label>
                    <input type="number" step="100" name="daily_rate_kiosk" class="form-control" value="<?= e($editZone['daily_rate_kiosk'] ?? '5000') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Tarif Los (Rp)</label>
                    <input type="number" step="100" name="daily_rate_los" class="form-control" value="<?= e($editZone['daily_rate_los'] ?? '3000') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Kapasitas</label>
                    <input type="number" name="total_capacity" class="form-control" value="<?= e($editZone['total_capacity'] ?? '50') ?>" required>
                </div>

                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold mb-0">Gambar Batas Zona (Klik minimal 3 titik di peta)</label>
                        <button type="button" id="resetPoly" class="btn btn-sm btn-outline-secondary">Reset Titik Poligon</button>
                    </div>
                    <div id="zoneMap" class="map-picker"></div>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> <?= $editZone ? 'Simpan Perubahan' : 'Simpan Zona' ?>
                </button>
                <?php if ($editZone): ?>
                    <a href="zones.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold">Daftar Zona Pasar</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Nama Zona</th>
                    <th>Tarif Kios</th>
                    <th>Tarif Los</th>
                    <th>Kapasitas</th>
                    <?php if ($isAdminOrOfficer): ?><th>Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($zones as $z): ?>
                <tr>
                    <td><?= (int)$z['zone_id'] ?></td>
                    <td class="fw-semibold"><?= e($z['zone_name']) ?></td>
                    <td><?= formatRupiah($z['daily_rate_kiosk']) ?></td>
                    <td><?= formatRupiah($z['daily_rate_los']) ?></td>
                    <td><?= (int)$z['total_capacity'] ?></td>
                    <?php if ($isAdminOrOfficer): ?>
                    <td>
                        <a href="zones.php?edit=<?= (int)$z['zone_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="zones.php?delete=<?= (int)$z['zone_id'] ?>" class="btn btn-sm btn-danger btn-delete"><i class="bi bi-trash"></i></a>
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
    const map = initPangkalpinangMap('zoneMap', 16);
    const input = document.getElementById('boundary_json');
    let points = [];
    try {
        const initial = JSON.parse(input.value || '[]');
        if (Array.isArray(initial) && initial.length > 0) {
            // Hapus titik penutup duplikat jika ada saat edit
            points = initial.slice();
        }
    } catch (e) {}

    let polyLayer = null;
    let markers = [];

    function redraw() {
        if (polyLayer) map.removeLayer(polyLayer);
        markers.forEach(m => map.removeLayer(m));
        markers = [];

        points.forEach(pt => {
            markers.push(L.circleMarker(pt, { radius: 5, color: '#dc3545' }).addTo(map));
        });
        if (points.length >= 3) {
            polyLayer = L.polygon(points, { color: '#0d6efd', fillOpacity: 0.25 }).addTo(map);
        }
        input.value = JSON.stringify(points);
    }

    redraw();

    map.on('click', (e) => {
        points.push([parseFloat(e.latlng.lat.toFixed(6)), parseFloat(e.latlng.lng.toFixed(6))]);
        redraw();
    });

    document.getElementById('resetPoly').addEventListener('click', () => {
        points = [];
        redraw();
    });
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>