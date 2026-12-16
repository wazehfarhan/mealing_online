<?php
/**
 * Reports API
 * Handles dashboard stats and monthly reports
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'dashboard') {
            handleDashboardStats();
        } elseif ($action === 'monthly') {
            handleMonthlyReport();
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleDashboardStats() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $month = (int)($_GET['month'] ?? date('m'));
    $year = (int)($_GET['year'] ?? date('Y'));
    
    $stats = $functions->getDashboardStats($month, $year, $houseId);
    ApiResponse::success($stats, 'Dashboard stats');
}

function handleMonthlyReport() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $month = (int)($_GET['month'] ?? date('m'));
    $year = (int)($_GET['year'] ?? date('Y'));
    
    $report = $functions->calculateMonthlyReport($month, $year, $houseId);
    ApiResponse::success($report, 'Monthly report');
}