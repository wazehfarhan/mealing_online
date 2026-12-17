<?php
// header.php - UPDATED WITH HOUSE TRANSFER NOTIFICATIONS

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// FIXED: Check both logged_in and user_id for compatibility
$is_logged_in = false;

// Method 1: Check logged_in (your original method)
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $is_logged_in = true;
}

// Method 2: Check user_id (what update_profile.php uses)
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $is_logged_in = true;
    // Set logged_in for backward compatibility
    if (!isset($_SESSION['logged_in'])) {
        $_SESSION['logged_in'] = true;
    }
}

// If not logged in by either method, redirect to login
if (!$is_logged_in) {
    header("Location: ../auth/login.php");
    exit();
}

// Check if user has a house (for house-dependent pages)
$excluded_pages = ['setup_house.php', 'logout.php', 'approve_requests.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $excluded_pages)) {
    if (!isset($_SESSION['house_id'])) {
        // Check database for house_id
        require_once __DIR__ . '/../config/database.php';
        $conn = getConnection();
        
        $sql = "SELECT house_id, member_id FROM users WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            if ($row['house_id']) {
                $_SESSION['house_id'] = $row['house_id'];
                
                // Also set member_id if not already set
                if (!isset($_SESSION['member_id']) && !empty($row['member_id'])) {
                    $_SESSION['member_id'] = $row['member_id'];
                }
            } else {
                // No house, redirect to setup
                header("Location: setup_house.php");
                exit();
            }
        } else {
            // User not found in database, logout
            session_destroy();
            header("Location: ../auth/login.php");
            exit();
        }
        // Note: Do NOT close the connection here — it's a shared singleton from getConnection()
    }
}

// Load shared dependencies once
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Check for pending house requests (for members)
if (isset($_SESSION['role']) && $_SESSION['role'] === 'member' && isset($_SESSION['member_id'])) {
    $functions = new Functions();
    $member_id = $_SESSION['member_id'];
    
    // Get member house status
    $member_status = $functions->getMemberHouseStatus($member_id);
    
    if ($member_status) {
        $_SESSION['house_status'] = $member_status['house_status'];
        $_SESSION['requested_house_id'] = $member_status['requested_house_id'];
    }
    
    // Check if member's house is active (only for members)
    // IMPORTANT: Do NOT logout the member if their house is inactive
    // Just show them a warning - they should still be able to access their account
    if (isset($_SESSION['house_id'])) {
        $conn = getConnection();
        
        $house_check_sql = "SELECT is_active FROM houses WHERE house_id = ?";
        $house_check_stmt = mysqli_prepare($conn, $house_check_sql);
        mysqli_stmt_bind_param($house_check_stmt, "i", $_SESSION['house_id']);
        mysqli_stmt_execute($house_check_stmt);
        $house_check_result = mysqli_stmt_get_result($house_check_stmt);
        $house_check = mysqli_fetch_assoc($house_check_result);
        mysqli_stmt_close($house_check_stmt);
        
        // Store house active status in session
        $_SESSION['house_is_active'] = $house_check['is_active'] ?? 1;
        
        // If house is inactive and member's status is active, set to house_inactive
        // BUT DO NOT LOG THEM OUT - just update the status for display purposes
        if ($house_check['is_active'] == 0 && ($_SESSION['house_status'] ?? 'active') == 'active') {
            $_SESSION['house_status'] = 'house_inactive';
        }
    }
}

// Check for pending approval count (for managers)
if (isset($_SESSION['role']) && $_SESSION['role'] === 'manager') {
    if (!isset($functions)) {
        $functions = new Functions();
    }
    $pending_count = $functions->countPendingRequests();
    $_SESSION['pending_requests'] = $pending_count;
}

$page_title = isset($page_title) ? $page_title : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' | ' . (defined('SITE_NAME') ? SITE_NAME : 'Meal System'); ?></title>
    <link rel="icon" type="image/png" href="../image/icon.png">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --purple-color: #6f42c1;
            --orange-color: #fd7e14;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, #1a2530 100%);
            min-height: 100vh;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            z-index: 1000;
        }

        .sidebar-menu {
            flex: 1;
        }

        .sidebar-toggle {
            display: none;
        }
        
        .sidebar .nav-link {
            color: #bdc3c7;
            padding: 12px 20px;
            margin: 2px 0;
            border-radius: 5px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: rgba(52, 152, 219, 0.2);
            color: white;
        }
        
        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 0;
            min-height: 100vh;
            min-width: 0;
        }
        
        .navbar-top {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 15px 30px;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .content-wrapper {
            padding: 30px;
            min-width: 0;
        }
        
        .stat-card {
            border-radius: 10px;
            transition: transform 0.3s;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .card-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .btn-primary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
        }
        
        .content-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        
        .page-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
            margin-bottom: 0;
        }
        
        .form-control:focus,
        .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .alert {
            border: none;
            border-radius: 8px;
        }

        .alert-su {          
           border-radius: 8px;
            padding: 1.5rem; /* Internal padding */
            margin: 1rem 0; 
        }
        
        .balance-positive {
            color: var(--success-color);
            font-weight: bold;
        }
        
        .balance-negative {
            color: var(--danger-color);
            font-weight: bold;
        }
        
        .badge {
            padding: 6px 12px;
            font-weight: 500;
        }
        
        /* CUSTOM BADGE COLORS - ADDED FOR CONSISTENCY */
        .badge.bg-purple {
            background-color: var(--purple-color) !important;
            color: white !important;
        }
        .badge.bg-orange {
            background-color: var(--orange-color) !important;
            color: white !important;
        }
        .badge.bg-light {
            color: #212529 !important; /* Dark text for light background */
        }
        
        /* Make all badges have white text by default (except light) */
        .badge.bg-primary,
        .badge.bg-secondary,
        .badge.bg-success,
        .badge.bg-danger,
        .badge.bg-warning,
        .badge.bg-info,
        .badge.bg-dark,
        .badge.bg-purple,
        .badge.bg-orange {
            color: white !important;
        }
        
        /* Optional: Add purple and orange for other elements too */
        .bg-purple { background-color: var(--purple-color) !important; }
        .bg-orange { background-color: var(--orange-color) !important; }
        .text-purple { color: var(--purple-color) !important; }
        .text-orange { color: var(--orange-color) !important; }
        
        @media (min-width: 769px) {
            .sidebar .sidebar-menu.collapse:not(.show) {
                display: flex !important;
                flex-direction: column;
            }
        }

        @media (max-width: 768px) {
            body {
                background-color: #f3f6fb;
            }

            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            
            .main-content {
                margin-left: 0;
            }

            .sidebar-heading {
                padding: 14px 16px !important;
            }

            .sidebar-heading h4 {
                font-size: 1.1rem;
            }

            .sidebar-toggle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .sidebar-menu {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                z-index: 1001;
                max-height: calc(100vh - 74px);
                overflow-y: auto;
                background: linear-gradient(180deg, var(--primary-color) 0%, #1a2530 100%);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.18);
            }

            .sidebar .nav-link {
                padding: 10px 16px;
            }

            .navbar-top {
                padding: 12px 16px;
            }

            .navbar-top > .d-flex {
                flex-wrap: wrap;
                gap: 12px;
            }

            .navbar-top .page-title {
                font-size: 1.1rem;
                overflow-wrap: anywhere;
            }

            .navbar-top .dropdown-toggle {
                max-width: 48vw;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .content-wrapper {
                padding: 18px 14px 28px;
            }

            .content-wrapper > .row {
                --bs-gutter-x: 0.85rem;
                --bs-gutter-y: 0.25rem;
            }

            .content-wrapper .row.mobile-summary-grid > [class*="col-"] {
                flex: 0 0 50%;
                max-width: 50%;
                padding-left: calc(var(--bs-gutter-x) * 0.5);
                padding-right: calc(var(--bs-gutter-x) * 0.5);
            }

            .content-wrapper .mobile-summary-grid > [class*="col-"] > .card,
            .content-wrapper .mobile-summary-grid > [class*="col-"] > .alert-su {
                height: 100%;
            }

            .content-wrapper .mobile-summary-grid h2,
            .content-wrapper .mobile-summary-grid h3 {
                font-size: clamp(1rem, 4.2vw, 1.35rem);
                overflow-wrap: anywhere;
            }

            .content-wrapper .row > [class*="col-"] {
                min-width: 0;
            }

            .content-wrapper .card {
                border: 1px solid rgba(31, 45, 61, 0.06);
                border-radius: 14px;
                box-shadow: 0 5px 18px rgba(31, 45, 61, 0.07) !important;
            }

            .content-wrapper .card-header {
                padding: 14px 16px !important;
                border-bottom-color: rgba(31, 45, 61, 0.07);
            }

            .content-wrapper .card-header h5,
            .content-wrapper .card-header h6 {
                font-size: 0.98rem;
                line-height: 1.35;
            }

            .content-wrapper .card-body {
                padding: 16px;
            }

            .content-wrapper .stat-card {
                transform: none;
            }

            .content-wrapper .stat-card .card-body {
                padding: 16px 12px;
            }

            .content-wrapper .stat-card h3,
            .content-wrapper .stat-card .h3 {
                font-size: clamp(1.15rem, 5vw, 1.5rem);
                overflow-wrap: anywhere;
            }

            .content-wrapper .content-header {
                padding-bottom: 12px;
                margin-bottom: 18px;
            }

            .content-wrapper h1.page-title,
            .content-wrapper h2.page-title,
            .content-wrapper h3.page-title,
            .content-wrapper h4.page-title {
                font-size: 1.3rem;
                line-height: 1.3;
            }

            .content-wrapper .btn {
                min-height: 42px;
                white-space: normal;
            }

            .content-wrapper .btn-group {
                flex-wrap: wrap;
                gap: 6px;
            }

            .content-wrapper .btn-group > .btn {
                border-radius: 8px !important;
                margin-left: 0 !important;
            }

            .content-wrapper form .form-control,
            .content-wrapper form .form-select {
                min-height: 46px;
                border-radius: 9px;
            }

            .content-wrapper form.row.g-3 > [class*="col-md-"] {
                flex: 0 0 50%;
                max-width: 50%;
            }

            .content-wrapper form textarea.form-control {
                min-height: 110px;
            }

            .content-wrapper .input-group > .form-control,
            .content-wrapper .input-group > .form-select,
            .content-wrapper .input-group > .input-group-text,
            .content-wrapper .input-group > .btn {
                min-height: 46px;
            }

            .content-wrapper .form-label {
                margin-bottom: 6px;
                font-weight: 600;
            }

            .content-wrapper .form-text,
            .content-wrapper .mobile-instructions,
            .content-wrapper .security-note {
                display: none !important;
            }

            .content-wrapper .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                border-radius: 10px;
            }

            .content-wrapper .table th,
            .content-wrapper .table td {
                white-space: nowrap;
                vertical-align: middle;
                padding: 10px 12px;
            }

            .content-wrapper .table {
                margin-bottom: 0;
                font-size: 0.9rem;
            }

            .content-wrapper .dataTables_wrapper > .row {
                row-gap: 10px;
                margin-left: 0;
                margin-right: 0;
            }

            .content-wrapper .dataTables_wrapper > .row > [class*="col-"] {
                flex: 0 0 100%;
                max-width: 100%;
                padding-left: 0;
                padding-right: 0;
            }

            .content-wrapper .dataTables_wrapper .dataTables_length,
            .content-wrapper .dataTables_wrapper .dataTables_filter {
                width: 100%;
                text-align: left !important;
            }

            .content-wrapper .dataTables_wrapper .dataTables_length label {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 0;
            }

            .content-wrapper .dataTables_wrapper .dataTables_filter label {
                display: block;
                margin-bottom: 0;
            }

            .content-wrapper .dataTables_wrapper .dataTables_filter input {
                display: block;
                width: 100% !important;
                margin: 6px 0 0 !important;
            }

            .content-wrapper .dataTables_wrapper .dataTables_info {
                padding-top: 0;
                white-space: normal;
            }

            .content-wrapper .dataTables_wrapper .dataTables_paginate {
                overflow-x: auto;
                text-align: left !important;
            }

            .content-wrapper .members-page-header {
                display: block !important;
            }

            .content-wrapper .members-page-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                width: 100%;
                margin-top: 12px;
            }

            .content-wrapper .members-page-actions .btn {
                width: 100%;
                margin: 0 !important;
                padding: 8px 10px;
            }

            .content-wrapper .members-directory-table {
                min-width: 620px;
            }

            .content-wrapper .members-directory-table th:nth-child(1),
            .content-wrapper .members-directory-table td:nth-child(1),
            .content-wrapper .members-directory-table th:nth-child(7),
            .content-wrapper .members-directory-table td:nth-child(7),
            .content-wrapper .members-directory-table th:nth-child(8),
            .content-wrapper .members-directory-table td:nth-child(8) {
                display: none;
            }

            .content-wrapper .members-directory-table th:nth-child(3),
            .content-wrapper .members-directory-table td:nth-child(3) {
                min-width: 150px;
                max-width: 190px;
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .content-wrapper .members-directory-table td:last-child {
                min-width: 125px;
            }

            .content-wrapper .card-header > .d-flex,
            .content-wrapper .row > .col-12 > .d-flex.justify-content-between {
                flex-wrap: wrap;
                gap: 8px;
            }

            .content-wrapper .alert {
                padding: 12px 14px;
                border-radius: 10px;
                overflow-wrap: anywhere;
            }

            .content-wrapper .alert p:last-child,
            .content-wrapper .alert ul:last-child {
                margin-bottom: 0;
            }

            .content-wrapper .dropdown-menu {
                max-width: calc(100vw - 28px);
            }
        }

        @media (max-width: 420px) {
            .navbar-top {
                padding: 10px 12px;
            }

            .content-wrapper {
                padding: 14px 10px 24px;
            }

            .content-wrapper .card-body {
                padding: 14px;
            }

            .content-wrapper .btn-group {
                width: 100%;
            }

            .content-wrapper .btn-group > .btn {
                flex: 1 1 auto;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="sidebar-heading p-4 d-flex align-items-center justify-content-between">
            <div>
            <h4 class="text-white mb-0">
                <i class="fas fa-utensils me-2"></i>
                <?php echo isset($_SESSION['role']) && $_SESSION['role'] === 'manager' ? 'Manager Panel' : 'Member Panel'; ?>
            </h4>
            <small class="text-muted">
                <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest'; ?>
                <?php if (isset($_SESSION['role'])): ?>
                <span class="badge bg-<?php echo $_SESSION['role'] === 'manager' ? 'primary' : 'success'; ?> text-white ms-2">
                    <?php echo $_SESSION['role']; ?>
                </span>
                <?php endif; ?>
                <?php if (isset($_SESSION['house_status']) && $_SESSION['house_status'] != 'active'): ?>
                <span class="badge bg-<?php echo $_SESSION['house_status'] == 'house_inactive' ? 'danger' : 'warning'; ?> ms-2">
                    <?php 
                    if ($_SESSION['house_status'] == 'house_inactive') {
                        echo 'House Inactive';
                    } else {
                        echo $_SESSION['house_status'] == 'pending_leave' ? 'Leaving' : 'Joining';
                    }
                    ?>
                </span>
                <?php endif; ?>
            </small>
            </div>
            <button class="btn btn-outline-light sidebar-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-menu collapse" id="sidebarMenu">
        <ul class="nav flex-column px-3 flex-grow-1">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
            <!-- Manager Menu -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                   href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'members.php' ? 'active' : ''; ?>" 
                   href="members.php">
                    <i class="fas fa-users"></i> Members
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'meals.php' ? 'active' : ''; ?>" 
                   href="meals.php">
                    <i class="fas fa-utensil-spoon"></i> Meals
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'expenses.php' ? 'active' : ''; ?>" 
                   href="expenses.php">
                    <i class="fas fa-money-bill-wave"></i> Expenses
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'deposits.php' ? 'active' : ''; ?>" 
                   href="deposits.php">
                    <i class="fas fa-wallet"></i> Deposits
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
                   href="reports.php">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'generate_link.php' ? 'active' : ''; ?>" 
                   href="generate_link.php">
                    <i class="fas fa-link"></i> Generate Join Link
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'approve_requests.php' ? 'active' : ''; ?>" 
                   href="approve_requests.php">
                    <i class="fas fa-clipboard-check"></i> Approve Requests
                    <?php if (isset($_SESSION['pending_requests']) && $_SESSION['pending_requests'] > 0): ?>
                    <span class="badge bg-danger ms-2"><?php echo $_SESSION['pending_requests']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <?php else: ?>
            <!-- Member Menu -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                   href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" 
                   href="profile.php">
                    <i class="fas fa-user"></i> My Profile
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'report.php' ? 'active' : ''; ?>" 
                   href="report.php">
                    <i class="fas fa-file-alt"></i> My Report
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Common Menu -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" 
                   href="settings.php">
                    <i class="fas fa-cog"></i> Settings
                    <?php if (isset($_SESSION['house_status']) && $_SESSION['house_status'] != 'active'): ?>
                    <span class="badge bg-warning ms-2">
                        <i class="fas fa-clock"></i>
                    </span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
        
        <div class="p-4 border-top border-dark">
            <a class="nav-link text-danger" href="../auth/logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
            <div class="text-center text-muted mt-3">
                <small>&copy; <?php echo date('Y'); ?> Meal System</small>
            </div>
        </div>
        </div>
    </div>
    
    <div class="main-content">
        <nav class="navbar-top">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div>
                    <h4 class="page-title mb-0"><?php echo $page_title; ?></h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
                        </ol>
                    </nav>
                </div>
                <div class="d-flex align-items-center">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-2"></i>
                            <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest'; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><a class="dropdown-item" href="../auth/change_password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <div class="content-wrapper">
            <!-- Flash Messages -->
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); endif; ?>
            
            <!-- House Inactive Warning Alert -->
            <?php if (isset($_SESSION['house_status']) && $_SESSION['house_status'] == 'house_inactive'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                    <div>
                        <strong>Your house is currently inactive!</strong>
                        <p class="mb-0 mt-1">Please contact your house manager for more information. You can still view your history but cannot perform any activities.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
