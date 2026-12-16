<?php
/**
 * House Management API
 * Handles house CRUD and house info
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';
$id = isset($request_parts[2]) ? (int)$request_parts[2] : null;

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            handleHouseList();
        } elseif ($action === 'info' && $id) {
            handleHouseInfo($id);
        } elseif ($action === 'my-house') {
            handleMyHouse();
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    case 'POST':
        if ($action === 'create') {
            handleHouseCreate();
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'PUT':
        if ($action === 'update' && $id) {
            handleHouseUpdate($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleHouseList() {
    $functions = new Functions();
    $houses = $functions->getAllHouses();
    ApiResponse::success($houses, 'Houses retrieved');
}

function handleHouseInfo($houseId) {
    $functions = new Functions();
    $house = $functions->getHouseInfo($houseId);
    
    if (!$house) {
        ApiResponse::error('House not found', 404);
    }
    
    ApiResponse::success($house, 'House info');
}

function handleMyHouse() {
    if (!isset($_SESSION['house_id'])) {
        ApiResponse::error('No house assigned', 404);
    }
    
    $functions = new Functions();
    $house = $functions->getHouseInfo($_SESSION['house_id']);
    
    ApiResponse::success($house, 'My house');
}

function handleHouseCreate() {
    global $input;
    
    $missing = validateRequired($input, ['house_name', 'house_code']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $houseName = trim($input['house_name']);
    $houseCode = trim(strtoupper($input['house_code']));
    $description = trim($input['description'] ?? '');
    $createdBy = $_SESSION['user_id'];
    
    $functions = new Functions();
    
    // Check if house code exists
    $checkSql = "SELECT house_id FROM houses WHERE house_code = ? LIMIT 1";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $houseCode);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        ApiResponse::error('House code already exists', 409);
    }
    
    $sql = "INSERT INTO houses (house_name, house_code, description, created_by, created_at, is_active, is_open_for_join) 
            VALUES (?, ?, ?, ?, NOW(), 1, 1)";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssi", $houseName, $houseCode, $description, $createdBy);
    
    if (mysqli_stmt_execute($stmt)) {
        $houseId = mysqli_insert_id($functions->conn);
        
        // Update user's house_id
        $updateSql = "UPDATE users SET house_id = ? WHERE user_id = ?";
        $updateStmt = mysqli_prepare($functions->conn, $updateSql);
        mysqli_stmt_bind_param($updateStmt, "ii", $houseId, $createdBy);
        mysqli_stmt_execute($updateStmt);
        
        $_SESSION['house_id'] = $houseId;
        $_SESSION['house_name'] = $houseName;
        $_SESSION['house_code'] = $houseCode;
        
        ApiResponse::success([
            'house_id' => $houseId,
            'house_name' => $houseName,
            'house_code' => $houseCode,
        ], 'House created successfully', 201);
    } else {
        ApiResponse::error('Failed to create house', 500);
    }
}

function handleHouseUpdate($houseId) {
    global $input;
    
    $functions = new Functions();
    $house = $functions->getHouseInfo($houseId);
    
    if (!$house) {
        ApiResponse::error('House not found', 404);
    }
    
    $houseName = trim($input['house_name'] ?? $house['house_name']);
    $description = trim($input['description'] ?? $house['description']);
    $isActive = isset($input['is_active']) ? (int)$input['is_active'] : $house['is_active'];
    $isOpenForJoin = isset($input['is_open_for_join']) ? (int)$input['is_open_for_join'] : $house['is_open_for_join'];
    
    $sql = "UPDATE houses SET house_name = ?, description = ?, is_active = ?, is_open_for_join = ? WHERE house_id = ?";
    $stmt = mysqli_prepare($functions->conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssiii", $houseName, $description, $isActive, $isOpenForJoin, $houseId);
    
    if (mysqli_stmt_execute($stmt)) {
        ApiResponse::success(null, 'House updated successfully');
    } else {
        ApiResponse::error('Failed to update house', 500);
    }
}