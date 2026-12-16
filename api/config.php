<?php
/**
 * API Configuration and Bootstrap
 * Handles database connection, authentication middleware, and request parsing
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/response.php';

header('Content-Type: application/json; charset=utf-8');

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$api_path_offset = strpos($request_uri, '/api/');
$request_path = $api_path_offset === false
    ? $request_uri
    : substr($request_uri, $api_path_offset + strlen('/api/'));
$request_parts = explode('/', trim($request_path, '/'));

// Support direct PHP endpoint URLs under both the web root and subdirectories.
if (count($request_parts) === 1 && substr($request_parts[0], -4) === '.php') {
    $request_parts[0] = substr($request_parts[0], 0, -4);
    $request_parts[1] = $_GET['action'] ?? '';
    if (isset($_GET['id'])) {
        $request_parts[2] = $_GET['id'];
    }
}

// Get raw input
$input = json_decode(file_get_contents('php://input'), true);

// Global auth check (skip for login and register endpoints)
$public_endpoints = [
    ['auth', 'login'],
    ['auth', 'register'],
    ['auth', 'forgot-password'],
    ['auth', 'reset-password'],
];

$isPublic = false;
foreach ($public_endpoints as $endpoint) {
    if (count($request_parts) >= count($endpoint)) {
        $match = true;
        foreach ($endpoint as $i => $part) {
            if (!isset($request_parts[$i]) || $request_parts[$i] !== $part) {
                $match = false;
                break;
            }
        }
        if ($match) {
            $isPublic = true;
            break;
        }
    }
}

// Authentication is maintained by the PHP session cookie set during login.
if (!$isPublic && !isset($_SESSION['user_id'])) {
    ApiResponse::error('Authentication required - please login', 401);
}

// Helper to get current user
function getCurrentUser() {
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'house_id' => $_SESSION['house_id'] ?? null,
        'member_id' => $_SESSION['member_id'] ?? null,
    ];
}

// Helper to validate required fields
function validateRequired($input, $fields) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            $missing[] = $field;
        }
    }
    return $missing;
}