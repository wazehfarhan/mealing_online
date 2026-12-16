<?php
/**
 * Meals API
 * Handles meal tracking CRUD
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';
$id = isset($request_parts[2]) ? (int)$request_parts[2] : null;

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            handleMealList();
        } elseif ($action === 'detail' && $id) {
            handleMealDetail($id);
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    case 'POST':
        if ($action === 'create') {
            handleMealCreate();
        } elseif ($action === 'batch') {
            handleMealBatchCreate();
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'PUT':
        if ($action === 'update' && $id) {
            handleMealUpdate($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'DELETE':
        if ($action === 'delete' && $id) {
            handleMealDelete($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleMealList() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $startDate = $_GET['start_date'] ?? date('Y-m-01');
    $endDate = $_GET['end_date'] ?? date('Y-m-t');
    
    $meals = $functions->getHouseMeals($houseId, $startDate, $endDate);
    ApiResponse::success($meals, 'Meals retrieved');
}

function handleMealDetail($mealId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    // Get meal by ID
    $sql = "SELECT * FROM meals WHERE meal_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $mealId, $houseId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $meal = mysqli_fetch_assoc($result);
    
    if (!$meal) {
        ApiResponse::error('Meal not found', 404);
    }
    
    ApiResponse::success($meal, 'Meal details');
}

function handleMealCreate() {
    global $input;
    
    $missing = validateRequired($input, ['member_id', 'meal_date', 'meal_count']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $memberId = (int)$input['member_id'];
    $mealDate = trim($input['meal_date']);
    $mealCount = (float)$input['meal_count'];
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['user_id'] ? $_SESSION['house_id'] : null;
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $functions = new Functions();
    $result = $functions->addMeal($houseId, $memberId, $mealDate, $mealCount, $createdBy);
    
    if ($result === true) {
        ApiResponse::success(null, 'Meal recorded successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to record meal', 400);
    }
}

function handleMealBatchCreate() {
    global $input;
    
    $missing = validateRequired($input, ['meal_date', 'meals']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $mealDate = trim($input['meal_date']);
    $mealData = $input['meal_data'] ?? $input['meals']; // Support both key names
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    if (!is_array($mealData) || empty($mealData)) {
        ApiResponse::validationError(['meals' => 'Must be a non-empty array']);
    }
    
    $functions = new Functions();
    $result = $functions->addMultipleMeals($houseId, $mealDate, $mealData, $createdBy);
    
    if ($result['success'] === true) {
        ApiResponse::success([
            'success_count' => $result['success_count'],
            'total' => $result['total'],
        ], 'Meals recorded successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to record meals', 400);
    }
}

function handleMealUpdate($mealId) {
    global $input;
    
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    // Check meal exists and belongs to house
    $checkSql = "SELECT meal_id FROM meals WHERE meal_id = ? AND house_id = ?";
    $checkStmt = mysqli_prepare($functions->conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "ii", $mealId, $houseId);
    mysqli_stmt_execute($checkStmt);
    if (mysqli_stmt_get_result($checkStmt)->num_rows === 0) {
        ApiResponse::error('Meal not found', 404);
    }
    
    $mealCount = (float)$input['meal_count'];
    $updatedBy = $_SESSION['user_id'];
    
    $sql = "UPDATE meals SET meal_count = ?, updated_by = ?, updated_at = NOW() WHERE meal_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "diii", $mealCount, $updatedBy, $mealId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Meal updated successfully');
    } else {
        ApiResponse::error('Failed to update meal', 500);
    }
}

function handleMealDelete($mealId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $sql = "DELETE FROM meals WHERE meal_id = ? AND house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $mealId, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'Meal deleted successfully');
    } else {
        ApiResponse::error('Failed to delete meal', 500);
    }
}