<?php
/**
 * Deposits API
 * Handles deposit tracking CRUD
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';
$id = isset($request_parts[2]) ? (int)$request_parts[2] : null;

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            handleDepositList();
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    case 'POST':
        if ($action === 'create') {
            handleDepositCreate();
        } elseif ($action === 'batch') {
            handleDepositBatchCreate();
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'PUT':
        if ($action === 'update' && $id) {
            handleDepositUpdate($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'DELETE':
        if ($action === 'delete' && $id) {
            handleDepositDelete($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleDepositList() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    
    $deposits = $functions->getHouseDeposits($houseId, $startDate, $endDate);
    ApiResponse::success($deposits, 'Deposits retrieved');
}

function handleDepositCreate() {
    global $input;
    
    $missing = validateRequired($input, ['member_id', 'amount', 'deposit_date']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $memberId = (int)$input['member_id'];
    $amount = (float)$input['amount'];
    $depositDate = trim($input['deposit_date']);
    $description = trim($input['description'] ?? '');
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $functions = new Functions();
    $result = $functions->addDeposit($houseId, $memberId, $amount, $depositDate, $description, $createdBy);
    
    if ($result === true) {
        ApiResponse::success(null, 'Deposit recorded successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to record deposit', 400);
    }
}

function handleDepositBatchCreate() {
    global $input;
    
    $missing = validateRequired($input, ['deposit_date', 'deposits']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $depositDate = trim($input['deposit_date']);
    $depositData = $input['deposits'];
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    if (!is_array($depositData) || empty($depositData)) {
        ApiResponse::validationError(['deposits' => 'Must be a non-empty array']);
    }
    
    $functions = new Functions();
    $result = $functions->addMultipleDeposits($houseId, $depositDate, $depositData, $createdBy);
    
    if ($result['success'] === true) {
        ApiResponse::success([
            'success_count' => $result['success_count'],
            'total' => $result['total'],
        ], 'Deposits recorded successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to record deposits', 400);
    }
}

function handleDepositUpdate($depositId) {
    global $input;
    
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    // Check deposit exists and belongs to house
    $checkSql = "SELECT deposit_id FROM deposits WHERE deposit_id = ? AND house_id = ?";
    $checkStmt = mysqli_prepare($functions->conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "ii", $depositId, $houseId);
    mysqli_stmt_execute($checkStmt);
    if (mysqli_stmt_get_result($checkStmt)->num_rows === 0) {
        ApiResponse::error('Deposit not found', 404);
    }
    
    $memberId = (int)$input['member_id'];
    $amount = (float)$input['amount'];
    $depositDate = trim($input['deposit_date']);
    $description = trim($input['description']);
    $updatedBy = $_SESSION['user_id'];
    
    $sql = "UPDATE deposits SET member_id = ?, amount = ?, deposit_date = ?, description = ?, updated_at = NOW() WHERE deposit_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "idssii", $memberId, $amount, $depositDate, $description, $depositId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Deposit updated successfully');
    } else {
        ApiResponse::error('Failed to update deposit', 500);
    }
}

function handleDepositDelete($depositId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $sql = "DELETE FROM deposits WHERE deposit_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $depositId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Deposit deleted successfully');
    } else {
        ApiResponse::error('Failed to delete deposit', 500);
    }
}