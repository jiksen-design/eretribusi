<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Portal Transparansi E-Retribusi';

// Ambil data zona pasar (POLYGON)
$stmtZones = $pdo->query("SELECT zone_id, zone_name, daily_rate_kiosk, daily_rate_los, total_capacity, ST_AsText(boundary) AS boundary_wkt FROM market_zones ORDER BY zone_id ASC");
$zones = $stmtZones->fetchAll();

// Ambil data lapak pasar (POINT)
$stmtStalls = $pdo->query("
    SELECT s.stall_id, s.stall_code, s.status, ST_AsText(s.location) AS location_wkt, z.zone_name
    FROM market_stalls s
    JOIN market_zones z ON s.zone_id = z.zone_id
    ORDER BY s.stall_id ASC
");
$stalls = $stmtStalls->fetchAll();

$mapZones = [];
foreach ($zones as $z) {
    $mapZones[] = [
        'zone_name'        => $z['zone_name'],
        'daily_rate_kiosk' => formatRupiah($z['daily_rate_kiosk']),
        'daily_rate_los'   => formatRupiah($z['daily_rate_los']),
        'total_capacity'   => $z['total_capacity'],
        'coords'           => wktPolygonToLatLngs($z['boundary_wkt']),
    ];
}

$mapStalls = [];
foreach ($stalls as $s) {
    $pt = wktPointToLatLng($s['location_wkt']);
    if ($pt) {
        $mapStalls[] = [
            'stall_code' => $s['stall_code'],
            'status'     => $s['status'],
            'zone_name'  => $s['zone_name'],
            'lat'        => $pt['lat'],
            'lng'        => $pt['lng'],
        ];
    }
}

include __DIR__ . '/includes/header.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">
            <i class="bi bi-geo-alt-fill text-warning me-1"></i> E-Retribusi Pasar Pangkalpinang
        </a>
        <div class="ms-auto">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= BASE_URL ?>/pages/dashboard.php" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bi bi-speedometer2 me-1"></i> Masuk ke Dashboard
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Login Sistem
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="p-4 mb-4 bg-white rounded-3 shadow-sm border">
        <h2 class="fw-bold mb-2">Transparansi Zonasi & Tarif Resmi Retribusi Pasar</h2>
        <p class="text-muted mb-0">
            Sistem Informasi Geospasial Pasar Tradisional Kota Pangkalpinang. Pedagang dan masyarakat dapat memantau zonasi pasar, ketersediaan lapak, serta tarif resmi retribusi harian secara transparan.
        </p>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-map me-1 text-primary"></i> Peta Zonasi & Titik Lapak (OpenStreetMap)
                </div>
                <div class="card-body">
                    <div id="publicMap" class="map-container"></div>
                    <div class="mt-2 small text-muted">
                        <span class="badge bg-success">AVAILABLE</span>
                        <span class="badge bg-danger">OCCUPIED</span>
                        <span class="badge bg-warning text-dark">RESERVED</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="bi bi-receipt me-1 text-success"></i> Tarif Retribusi Resmi Harian
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Zona Pasar</th>
                                <th>Tarif Kios/Hari</th>
                                <th>Tarif Los/Hari</th>
                                <th>Kapasitas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($zones as $z): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($z['zone_name']) ?></td>
                                <td><?= formatRupiah($z['daily_rate_kiosk']) ?></td>
                                <td><?= formatRupiah($z['daily_rate_los']) ?></td>
                                <td><?= (int)$z['total_capacity'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const map = initPangkalpinangMap('publicMap', 16);
    const zones = <?= json_encode($mapZones) ?>;
    const stalls = <?= json_encode($mapStalls) ?>;

    zones.forEach(z => {
        if (z.coords.length >= 3) {
            L.polygon(z.coords, { color: '#0d6efd', fillOpacity: 0.2 })
                .bindPopup(`<b>${z.zone_name}</b><br>Kios: ${z.daily_rate_kiosk}/hari<br>Los: ${z.daily_rate_los}/hari<br>Kapasitas: ${z.total_capacity}`)
                .addTo(map);
        }
    });

    const colorMap = { AVAILABLE: '#198754', OCCUPIED: '#dc3545', RESERVED: '#ffc107' };
    stalls.forEach(s => {
        L.circleMarker([s.lat, s.lng], {
            radius: 7,
            color: '#fff',
            weight: 2,
            fillColor: colorMap[s.status] || '#0d6efd',
            fillOpacity: 0.95
        }).bindPopup(`<b>Lapak ${s.stall_code}</b><br>${s.zone_name}<br>Status: <b>${s.status}</b>`).addTo(map);
    });
});
</script>
</body>
</html>