<?php
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Dashboard';

// Statistik ringkasan
$totalZones = (int)$pdo->query("SELECT COUNT(*) FROM market_zones")->fetchColumn();
$totalStalls = (int)$pdo->query("SELECT COUNT(*) FROM market_stalls")->fetchColumn();
$totalTraders = (int)$pdo->query("SELECT COUNT(*) FROM traders")->fetchColumn();
$totalPaid = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM retribution_sessions WHERE payment_status = 'PAID'")->fetchColumn();

// Data peta
$zones = $pdo->query("SELECT zone_id, zone_name, daily_rate_kiosk, daily_rate_los, total_capacity, ST_AsText(boundary) AS boundary_wkt FROM market_zones")->fetchAll();
$stalls = $pdo->query("SELECT s.stall_code, s.status, ST_AsText(s.location) AS location_wkt, z.zone_name FROM market_stalls s JOIN market_zones z ON s.zone_id = z.zone_id")->fetchAll();

$mapZones = [];
foreach ($zones as $z) {
    $mapZones[] = [
        'zone_name'        => $z['zone_name'],
        'daily_rate_kiosk' => formatRupiah($z['daily_rate_kiosk']),
        'daily_rate_los'   => formatRupiah($z['daily_rate_los']),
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

// 5 transaksi terakhir
$recentSql = "
    SELECT rs.session_id, rs.payment_date, rs.amount, rs.payment_status,
           u.full_name AS trader_name, ms.stall_code
    FROM retribution_sessions rs
    JOIN traders t ON rs.trader_id = t.trader_id
    JOIN users u ON t.user_id = u.user_id
    JOIN market_stalls ms ON rs.stall_id = ms.stall_id
    ORDER BY rs.payment_date DESC
    LIMIT 5
";
$recentSessions = $pdo->query($recentSql)->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<h3 class="fw-bold mb-4">Dashboard E-Retribusi Pasar</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm stat-card border-primary">
            <div class="card-body">
                <div class="text-muted small">Zona Pasar</div>
                <div class="fs-3 fw-bold"><?= $totalZones ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm stat-card border-success">
            <div class="card-body">
                <div class="text-muted small">Total Lapak</div>
                <div class="fs-3 fw-bold"><?= $totalStalls ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm stat-card border-warning">
            <div class="card-body">
                <div class="text-muted small">Pedagang Terdaftar</div>
                <div class="fs-3 fw-bold"><?= $totalTraders ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card shadow-sm stat-card border-info">
            <div class="card-body">
                <div class="text-muted small">Penerimaan PAD (PAID)</div>
                <div class="fs-4 fw-bold text-success"><?= formatRupiah($totalPaid) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-map me-1 text-primary"></i> Peta Geospasial Pasar Pangkalpinang
            </div>
            <div class="card-body">
                <div id="dashMap" class="map-container"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-clock-history me-1 text-success"></i> Aktivitas Retribusi Terbaru
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Pedagang</th>
                            <th>Lapak</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSessions as $r): ?>
                        <tr>
                            <td><?= e($r['trader_name']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($r['stall_code']) ?></span></td>
                            <td><?= formatRupiah($r['amount']) ?></td>
                            <td>
                                <?php
                                $badge = $r['payment_status'] === 'PAID' ? 'success' : ($r['payment_status'] === 'PENDING' ? 'warning text-dark' : 'danger');
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= e($r['payment_status']) ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$recentSessions): ?>
                        <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const map = initPangkalpinangMap('dashMap', 16);
    const zones = <?= json_encode($mapZones) ?>;
    const stalls = <?= json_encode($mapStalls) ?>;

    zones.forEach(z => {
        if (z.coords.length >= 3) {
            L.polygon(z.coords, { color: '#0d6efd', fillOpacity: 0.2 })
                .bindPopup(`<b>${z.zone_name}</b><br>Kios: ${z.daily_rate_kiosk}<br>Los: ${z.daily_rate_los}`)
                .addTo(map);
        }
    });

    const colors = { AVAILABLE: '#198754', OCCUPIED: '#dc3545', RESERVED: '#ffc107' };
    stalls.forEach(s => {
        L.circleMarker([s.lat, s.lng], {
            radius: 7, color: '#fff', weight: 2,
            fillColor: colors[s.status] || '#0d6efd', fillOpacity: 0.95
        }).bindPopup(`<b>${s.stall_code}</b> (${s.status})<br>${s.zone_name}`).addTo(map);
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>