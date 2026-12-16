<?php
/**
 * Members API
 * Handles member CRUD operations
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';
$id = isset($request_parts[2]) ? (int)$request_parts[2] : null;

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            handleMemberList();
        } elseif ($action === 'detail' && $id) {
            handleMemberDetail($id);
        } else {
            ApiResponse::error('Not found', 404);
        }
        break;
    case 'POST':
        if ($action === 'create') {
            handleMemberCreate();
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'PUT':
        if ($action === 'update' && $id) {
            handleMemberUpdate($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    case 'DELETE':
        if ($action === 'delete' && $id) {
            handleMemberDelete($id);
        } else {
            ApiResponse::error('Method not allowed', 405);
        }
        break;
    default:
        ApiResponse::error('Method not allowed', 405);
}

function handleMemberList() {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $members = $functions->getAllMembers($houseId);
    ApiResponse::success($members, 'Members retrieved');
}

function handleMemberDetail($memberId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $member = $functions->getHouseMember($memberId, $houseId);
    
    if (!$member) {
        ApiResponse::error('Member not found', 404);
    }
    
    ApiResponse::success($member, 'Member details');
}

function handleMemberCreate() {
    global $input;
    
    $missing = validateRequired($input, ['name', 'phone', 'join_date']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $name = trim($input['name']);
    $phone = trim($input['phone']);
    $email = trim($input['email'] ?? '');
    $joinDate = trim($input['join_date']);
    $createdBy = $_SESSION['user_id'];
    $houseId = $_SESSION['house_id'];
    
    if (!$houseId) {
        ApiResponse::error('No house assigned', 400);
    }
    
    $functions = new Functions();
    $result = $functions->addMember($houseId, $name, $phone, $email, $joinDate, $createdBy);
    
    if ($result === true || $result['success'] === true) {
        $memberId = $result['member_id'] ?? 0;
        ApiResponse::success([
            'member_id' => $memberId,
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
        ], 'Member created successfully', 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to create member', 400);
    }
}

function handleMemberUpdate($memberId) {
    global $input;
    
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $member = $functions->getHouseMember($memberId, $houseId);
    if (!$member) {
        ApiResponse::error('Member not found', 404);
    }
    
    $name = trim($input['name'] ?? $member['name']);
    $phone = trim($input['phone'] ?? $member['phone']);
    $email = trim($input['email'] ?? $member['email']);
    $status = trim($input['status'] ?? $member['status']);
    
    $result = $functions->updateMember($memberId, $houseId, $name, $phone, $email, $status);
    
    if ($result === true || $result['success'] === true) {
        ApiResponse::success(null, 'Member updated successfully');
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to update member', 400);
    }
}

function handleMemberDelete($memberId) {
    $functions = new Functions();
    $houseId = $_SESSION['house_id'];
    
    $result = $functions->deleteMember($memberId, $houseId);
    
    if ($result === true || $result['success'] === true) {
        ApiResponse::success(null, 'Member deleted successfully');
    } else {
        ApiResponse::error($result['error'] ?? 'Failed to delete member', 400);
    }
}