<?php
/**
 * Expenses API
 * Handles expense tracking CRUD
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';
$id = isset($request_parts[2]) ? (int)$request_parts[2] : null;

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            handleExpenseList();
        } elseif ($action === 'breakdown') {
            handleExpenseBreakdown();
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    case 'POST':
        if ($action === 'create') {
            handleExpenseCreate();
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'PUT':
        if ($action === 'update' && $id) {
            handleExpenseUpdate($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'DELETE':
        if ($action === 'delete' && $id) {
            handleExpenseDelete($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleExpenseList() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    
    $expenses = $functions->getHouseExpenses($houseId, $startDate, $endDate);
    ApiResponse::success($expenses, 'Expenses retrieved');
}

function handleExpenseBreakdown() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $month = (int)($_GET['month'] ?? date('m'));
    $year = (int)($_GET['year'] ?? date('Y'));
    
    $breakdown = $functions->getExpenseBreakdown($houseId, $year, $month);
    ApiResponse::success($breakdown, 'Expense breakdown');
}

function handleExpenseCreate() {
    global $input;
    
    $missing = validateRequired($input, ['amount', 'category', 'expense_date']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $amount = (float)$input['amount'];
    $category = trim($input['category']);
    $description = trim($input['description'] ?? '');
    $expenseDate = trim($input['expense_date']);
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $functions = new Functions();
    $result = $functions->addExpense($houseId, $amount, $category, $description, $expenseDate, $createdBy);
    
    if ($result === true) {
        ApiResponse::success(null, 'Expense recorded successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to record expense', 400);
    }
}

function handleExpenseUpdate($expenseId) {
    global $input;
    
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    // Check expense exists and belongs to house
    $checkSql = "SELECT expense_id FROM expenses WHERE expense_id = ? AND house_id = ?";
    $checkStmt = mysqli_prepare($functions->conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "ii", $expenseId, $houseId);
    mysqli_stmt_execute($checkStmt);
    if (mysqli_stmt_get_result($checkStmt)->num_rows === 0) {
        ApiResponse::error('Expense not found', 404);
    }
    
    $amount = (float)$input['amount'];
    $category = trim($input['category']);
    $description = trim($input['description']);
    $expenseDate = trim($input['expense_date']);
    $updatedBy = $_SESSION['user_id'];
    
    $sql = "UPDATE expenses SET amount = ?, category = ?, description = ?, expense_date = ?, updated_by = ?, updated_at = NOW() WHERE expense_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "dssssii", $amount, $category, $description, $expenseDate, $updatedBy, $expenseId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Expense updated successfully');
    } else {
        ApiResponse::error('Failed to update expense', 500);
    }
}

function handleExpenseDelete($expenseId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $sql = "DELETE FROM expenses WHERE expense_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $expenseId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Expense deleted successfully');
    } else {
        ApiResponse::error('Failed to delete expense', 500);
    }
}