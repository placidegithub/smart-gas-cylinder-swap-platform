<?php
use App\Config;

$baseUrl = rtrim(Config::BASE_URL, '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) ? htmlspecialchars($title) . ' | ' : '' ?>Smart Gas Cylinder Swap</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .auth-container {
            max-width: 420px;
            margin: 60px auto;
        }
        .hover-card {
            transition: all 0.3s ease;
        }
        .hover-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.15) !important;
        }
        .card {
            border-radius: 12px;
            overflow: hidden;
        }
        .badge {
            font-weight: 500;
            padding: 0.5em 0.75em;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .card {
            animation: fadeIn 0.5s ease-out;
        }
        video {
            filter: brightness(0.7);
        }
        .text-purple {
            color: #8b5cf6 !important;
        }
        .bg-purple {
            background-color: #8b5cf6 !important;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= $baseUrl ?>/dashboard">Smart Gas Swap</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if (!empty($_SESSION[\App\Config::SESSION_USER_KEY])): 
                    $currentUser = $_SESSION[\App\Config::SESSION_USER_KEY];
                ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/dashboard">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/vouchers/create">Create Voucher</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/vouchers/redeem">Redeem Voucher</a>
                    </li>
                    <?php if ($currentUser['role'] === 'platform_admin' || $currentUser['role'] === 'staff'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/payments/list">
                            <i class="bi bi-credit-card"></i> Payments
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($currentUser['role'] === 'platform_admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-shield-check"></i> Admin
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="adminDropdown">
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/users/create">
                                    <i class="bi bi-person-plus"></i> Create User
                                </a></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/users/list">
                                    <i class="bi bi-people"></i> All Users
                                </a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($currentUser['role'] === 'company_admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="companyDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-building"></i> Company
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="companyDropdown">
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/dashboard">
                                    <i class="bi bi-speedometer2"></i> Dashboard
                                </a></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/branches">
                                    <i class="bi bi-geo-alt"></i> Branches
                                </a></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/staff">
                                    <i class="bi bi-people"></i> Staff
                                </a></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/customers">
                                    <i class="bi bi-person-badge"></i> Customers
                                </a></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/payments">
                                    <i class="bi bi-credit-card"></i> Payments
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= $baseUrl ?>/company/profile">
                                    <i class="bi bi-gear"></i> Company Profile
                                </a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/logout">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/login">Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container mt-4">

