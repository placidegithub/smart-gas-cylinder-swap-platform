<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');

// Helper function to get all image format paths (WebP, JPG, PNG, etc.)
function getImagePaths($baseUrl, $imageName, $fallbackUrl) {
    // Ensure baseUrl doesn't have trailing slash
    $baseUrl = rtrim($baseUrl, '/');
    
    // Build base path for direct file access
    $basePath = $baseUrl . '/public/assets/images/';
    $nameWithoutExt = pathinfo($imageName, PATHINFO_FILENAME);
    
    // Check which files actually exist
    $imagesDir = __DIR__ . '/../../public/assets/images/';
    $exists = [
        'webp' => file_exists($imagesDir . $nameWithoutExt . '.webp'),
        'jpg' => file_exists($imagesDir . $nameWithoutExt . '.jpg'),
        'jpeg' => file_exists($imagesDir . $nameWithoutExt . '.jpeg'),
        'png' => file_exists($imagesDir . $nameWithoutExt . '.png'),
        'gif' => file_exists($imagesDir . $nameWithoutExt . '.gif'),
    ];
    
    // Use direct paths for files that exist (like oryx-energies.webp which works)
    // Only use image.php script as absolute last resort
    $imageScript = $baseUrl . '/public/assets/images/image.php';
    
    return [
        'webp' => $exists['webp'] ? ($basePath . $nameWithoutExt . '.webp') : ($imageScript . '?img=' . $nameWithoutExt . '.webp'),
        'jpg' => $exists['jpg'] ? ($basePath . $nameWithoutExt . '.jpg') : ($imageScript . '?img=' . $nameWithoutExt . '.jpg'),
        'jpeg' => $exists['jpeg'] ? ($basePath . $nameWithoutExt . '.jpeg') : ($imageScript . '?img=' . $nameWithoutExt . '.jpeg'),
        'png' => $exists['png'] ? ($basePath . $nameWithoutExt . '.png') : ($imageScript . '?img=' . $nameWithoutExt . '.png'),
        'gif' => $exists['gif'] ? ($basePath . $nameWithoutExt . '.gif') : ($imageScript . '?img=' . $nameWithoutExt . '.gif'),
        'fallback' => $fallbackUrl
    ];
}
?>

<!-- Hero Section with Video -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 15px;">
            <div class="position-relative" style="height: 400px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <!-- Video Background -->
                <div class="position-absolute top-0 start-0 w-100 h-100" style="opacity: 0.3;">
                    <?php 
                    // Use same hero image for video poster and fallback
                    $heroPosterPath = $baseUrl . '/public/assets/images/hero-gas-cylinder.png';
                    ?>
                    <video autoplay muted loop playsinline class="w-100 h-100" style="object-fit: cover;" poster="<?= htmlspecialchars($heroPosterPath) ?>">
                        <!-- Use local video if available, otherwise use online video -->
                        <source src="<?= $baseUrl ?>/public/assets/videos/gas-cylinder-hero.mp4" type="video/mp4">
                        <source src="https://videos.pexels.com/video-files/3045163/3045163-uhd_2560_1440_25fps.mp4" type="video/mp4">
                        <!-- Fallback image if video doesn't load - use same hero image -->
                        <img src="<?= htmlspecialchars($heroPosterPath) ?>" alt="Gas Cylinder" class="w-100 h-100" style="object-fit: cover;">
                    </video>
                </div>
                <!-- Overlay Content -->
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center">
                    <div class="container text-white px-4">
                        <div class="row align-items-center">
                            <div class="col-lg-6">
                                <h1 class="display-4 fw-bold mb-3">
                                    <i class="bi bi-shield-check"></i> Smart Gas Swap Platform
                                </h1>
                                <p class="lead mb-4">
                                    Revolutionizing gas cylinder exchange across Rwanda's 30 districts using blockchain technology
                                </p>
                                <div class="d-flex gap-3 flex-wrap">
                                    <span class="badge bg-light text-dark px-3 py-2">
                                        <i class="bi bi-geo-alt"></i> 30 Districts
                                    </span>
                                    <span class="badge bg-light text-dark px-3 py-2">
                                        <i class="bi bi-building"></i> <?= (int)$stats['total_companies'] ?> Companies
                                    </span>
                                    <span class="badge bg-light text-dark px-3 py-2">
                                        <i class="bi bi-shield-lock"></i> Blockchain Secured
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-6 text-center mt-4 mt-lg-0">
                                <div class="position-relative" style="height: 250px;">
                                    <?php 
                                    // Use exact path - hero-gas-cylinder.png exists and works
                                    $heroImagePath = $baseUrl . '/public/assets/images/hero-gas-cylinder.png';
                                    ?>
                                    <img src="<?= htmlspecialchars($heroImagePath) ?>" 
                                         alt="Gas Cylinder" 
                                         class="img-fluid rounded shadow-lg" 
                                         style="max-height: 100%; object-fit: contain;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="mb-1">
                    <i class="bi bi-person-circle text-primary"></i> 
                    Welcome, <?= htmlspecialchars($user['full_name'] ?? 'Staff') ?>
                </h2>
                <p class="text-muted mb-0">
                    <i class="bi bi-clock-history"></i> Last login: <?= date('F j, Y') ?>
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="<?= $baseUrl ?>/vouchers/create" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i> Create New Voucher
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <a href="<?= $baseUrl ?>/dashboard/vouchers" class="text-decoration-none">
            <div class="card shadow-sm border-0 hover-card h-100" style="cursor: pointer; border-left: 4px solid #667eea !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-primary bg-opacity-10 rounded p-3">
                            <i class="bi bi-ticket-perforated text-primary" style="font-size: 2rem;"></i>
                        </div>
                        <span class="badge bg-primary">Total</span>
                    </div>
                    <h3 class="mb-1"><?= (int)$stats['total_vouchers'] ?></h3>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-arrow-right-circle"></i> Total Vouchers
                    </p>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= $baseUrl ?>/dashboard/vouchers/used" class="text-decoration-none">
            <div class="card shadow-sm border-0 hover-card h-100" style="cursor: pointer; border-left: 4px solid #10b981 !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-success bg-opacity-10 rounded p-3">
                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                        </div>
                        <span class="badge bg-success">Used</span>
                    </div>
                    <h3 class="mb-1 text-success"><?= (int)$stats['used_vouchers'] ?></h3>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-arrow-right-circle"></i> Redeemed Vouchers
                    </p>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= $baseUrl ?>/dashboard/companies" class="text-decoration-none">
            <div class="card shadow-sm border-0 hover-card h-100" style="cursor: pointer; border-left: 4px solid #f59e0b !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-warning bg-opacity-10 rounded p-3">
                            <i class="bi bi-building text-warning" style="font-size: 2rem;"></i>
                        </div>
                        <span class="badge bg-warning text-dark">Active</span>
                    </div>
                    <h3 class="mb-1"><?= (int)$stats['total_companies'] ?></h3>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-arrow-right-circle"></i> Gas Companies
                    </p>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6">
        <a href="<?= $baseUrl ?>/dashboard/branches" class="text-decoration-none">
            <div class="card shadow-sm border-0 hover-card h-100" style="cursor: pointer; border-left: 4px solid #8b5cf6 !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-purple bg-opacity-10 rounded p-3" style="background-color: rgba(139, 92, 246, 0.1) !important;">
                            <i class="bi bi-geo-alt text-purple" style="font-size: 2rem; color: #8b5cf6;"></i>
                        </div>
                        <span class="badge" style="background-color: #8b5cf6;">Locations</span>
                    </div>
                    <h3 class="mb-1"><?= (int)$stats['total_branches'] ?></h3>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-arrow-right-circle"></i> Service Branches
                    </p>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Gas Companies Showcase -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 pb-0">
                <h5 class="mb-0">
                    <i class="bi bi-building text-primary"></i> Supported Gas Companies in Rwanda
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <!-- Société Pétrolière (SP) -->
                    <div class="col-md-3 col-sm-6">
                        <div class="text-center p-3 border rounded hover-card">
                            <?php 
                            // Use exact path that works in browser - same as direct URL
                            $spImagePath = $baseUrl . '/public/assets/images/sp-gas.jpg';
                            ?>
                            <img src="<?= htmlspecialchars($spImagePath) ?>" 
                                 alt="SP Gas" 
                                 class="img-fluid rounded mb-2" 
                                 style="height: 80px; object-fit: cover; width: 100%;">
                            <h6 class="mb-0">Société Pétrolière</h6>
                            <small class="text-muted">63 Stations</small>
                        </div>
                    </div>
                    <!-- Oryx Energies -->
                    <div class="col-md-3 col-sm-6">
                        <div class="text-center p-3 border rounded hover-card">
                            <?php 
                            // Use exact path that works - oryx-energies.webp exists
                            $oryxImagePath = $baseUrl . '/public/assets/images/oryx-energies.webp';
                            $oryxFallback = 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?w=200&q=80';
                            ?>
                            <picture>
                                <source srcset="<?= htmlspecialchars($oryxImagePath) ?>" type="image/webp">
                                <img src="<?= htmlspecialchars($oryxFallback) ?>" 
                                     alt="Oryx Energies" 
                                     class="img-fluid rounded mb-2" 
                                     style="height: 80px; object-fit: cover; width: 100%;">
                            </picture>
                            <h6 class="mb-0">Oryx Energies</h6>
                            <small class="text-muted">17 Stations</small>
                        </div>
                    </div>
                    <!-- Tahacel Ltd -->
                    <div class="col-md-3 col-sm-6">
                        <div class="text-center p-3 border rounded hover-card">
                            <?php 
                            // Use exact path - tahacel.png exists and works
                            $tahacelImagePath = $baseUrl . '/public/assets/images/tahacel.png';
                            ?>
                            <img src="<?= htmlspecialchars($tahacelImagePath) ?>" 
                                 alt="Tahacel" 
                                 class="img-fluid rounded mb-2" 
                                 style="height: 80px; object-fit: cover; width: 100%;">
                            <h6 class="mb-0">Tahacel Ltd</h6>
                            <small class="text-muted">LPG Distributor</small>
                        </div>
                    </div>
                    <!-- Other Companies -->
                    <div class="col-md-3 col-sm-6">
                        <div class="text-center p-3 border rounded hover-card">
                            <?php 
                            // Use exact path - other-companies.jpg exists and works
                            $otherImagePath = $baseUrl . '/public/assets/images/other-companies.jpg';
                            ?>
                            <img src="<?= htmlspecialchars($otherImagePath) ?>" 
                                 alt="More Companies" 
                                 class="img-fluid rounded mb-2" 
                                 style="height: 80px; object-fit: cover; width: 100%;">
                            <h6 class="mb-0">+4 More</h6>
                            <small class="text-muted">Kigaligas, Hash Gas, Meru Gas, Jibu Gas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (($user['role'] ?? '') === 'platform_admin'): ?>
<!-- Admin Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0" style="border-left: 4px solid #dc3545 !important;">
            <div class="card-header bg-white border-0 pb-0">
                <h5 class="mb-0">
                    <i class="bi bi-shield-check text-danger"></i> Platform Administration
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/users/create" class="text-decoration-none">
                            <div class="p-3 border rounded hover-card h-100" style="cursor: pointer;">
                                <div class="d-flex align-items-center">
                                    <div class="bg-danger bg-opacity-10 rounded p-3 me-3">
                                        <i class="bi bi-person-plus text-danger" style="font-size: 1.5rem;"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Create User Account</h6>
                                        <small class="text-muted">Add new staff, company admin, or platform admin</small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/users/list" class="text-decoration-none">
                            <div class="p-3 border rounded hover-card h-100" style="cursor: pointer;">
                                <div class="d-flex align-items-center">
                                    <div class="bg-danger bg-opacity-10 rounded p-3 me-3">
                                        <i class="bi bi-people text-danger" style="font-size: 1.5rem;"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">View All Users</h6>
                                        <small class="text-muted">Manage all system users and accounts</small>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions & Features -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0">
                    <i class="bi bi-lightning-charge text-warning"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/vouchers/create" class="btn btn-primary w-100 p-3 text-start">
                            <i class="bi bi-plus-circle-fill me-2"></i>
                            <div>
                                <strong>Create Swap Voucher</strong>
                                <br>
                                <small>Generate QR code for customer</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/vouchers/redeem" class="btn btn-success w-100 p-3 text-start">
                            <i class="bi bi-qr-code-scan me-2"></i>
                            <div>
                                <strong>Redeem Voucher</strong>
                                <br>
                                <small>Process customer swap</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/vouchers/list" class="btn btn-outline-primary w-100 p-3 text-start">
                            <i class="bi bi-list-ul me-2"></i>
                            <div>
                                <strong>View All Vouchers</strong>
                                <br>
                                <small>Browse transaction history</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/payments/list" class="btn btn-outline-success w-100 p-3 text-start">
                            <i class="bi bi-credit-card me-2"></i>
                            <div>
                                <strong>Payment Management</strong>
                                <br>
                                <small>Process service charge payments</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="<?= $baseUrl ?>/dashboard/companies" class="btn btn-outline-secondary w-100 p-3 text-start">
                            <i class="bi bi-building me-2"></i>
                            <div>
                                <strong>Manage Companies</strong>
                                <br>
                                <small>View company details</small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body">
                <h5 class="mb-3">
                    <i class="bi bi-shield-check"></i> System Features
                </h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="bi bi-check-circle-fill me-2"></i> Blockchain Security
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check-circle-fill me-2"></i> QR Code Generation
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check-circle-fill me-2"></i> SMS & Email Notifications
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check-circle-fill me-2"></i> Multi-District Support
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-check-circle-fill me-2"></i> Real-time Tracking
                    </li>
                    <li>
                        <i class="bi bi-check-circle-fill me-2"></i> Audit Trail
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>


