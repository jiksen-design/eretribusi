<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'TRADER';
?>
<div class="d-flex flex-column flex-lg-row min-vh-100">
    <!-- Sidebar -->
    <nav class="sidebar bg-dark text-white p-3 d-flex flex-column">
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
            <i class="bi bi-geo-alt-fill fs-4 text-warning me-2"></i>
            <div>
                <div class="fw-bold lh-sm">E-Retribusi</div>
                <small class="text-secondary">Kota Pangkalpinang</small>
            </div>
        </a>
        <hr class="border-secondary">
        <ul class="nav nav-pills flex-column mb-auto gap-1">
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/dashboard.php" class="nav-link text-white <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard & Peta
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/zones.php" class="nav-link text-white <?= $currentPage === 'zones.php' ? 'active' : '' ?>">
                    <i class="bi bi-bounding-box me-2"></i> Zona Pasar
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/stalls.php" class="nav-link text-white <?= $currentPage === 'stalls.php' ? 'active' : '' ?>">
                    <i class="bi bi-shop me-2"></i> Lapak Pasar
                </a>
            </li>
            <?php if (in_array($role, ['ADMIN', 'OFFICER'], true)): ?>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/traders.php" class="nav-link text-white <?= $currentPage === 'traders.php' ? 'active' : '' ?>">
                    <i class="bi bi-people me-2"></i> Pedagang
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/retributions.php" class="nav-link text-white <?= $currentPage === 'retributions.php' ? 'active' : '' ?>">
                    <i class="bi bi-cash-coin me-2"></i> Sesi Retribusi
                </a>
            </li>
            <?php if ($role === 'ADMIN'): ?>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>/pages/users.php" class="nav-link text-white <?= $currentPage === 'users.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-gear me-2"></i> Kelola Pengguna
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item mt-2">
                <a href="<?= BASE_URL ?>/index.php" class="nav-link text-info">
                    <i class="bi bi-globe me-2"></i> Portal Publik
                </a>
            </li>
        </ul>
        <hr class="border-secondary">
        <div class="d-flex align-items-center justify-content-between">
            <div class="small">
                <div class="fw-semibold"><?= e($_SESSION['full_name'] ?? '') ?></div>
                <span class="badge bg-warning text-dark"><?= e($role) ?></span>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline-danger" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </nav>

    <!-- Main Content Wrapper -->
    <main class="flex-grow-1 p-3 p-md-4">
        <?php if ($flash = getFlash()): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>