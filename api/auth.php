<?php
/**
 * Authentication API Endpoints
 * Handles login, register, logout, forgot password, reset password
 */

require_once __DIR__ . '/config.php';

$resource = $request_parts[0] ?? '';
$action = $request_parts[1] ?? '';

if ($method !== 'POST') {
    ApiResponse::error('Method not allowed', 405);
}

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'forgot-password':
        handleForgotPassword();
        break;
    case 'reset-password':
        handleResetPassword();
        break;
    case 'me':
        handleMe();
        break;
    default:
        ApiResponse::error('Unknown action', 404);
}

function handleLogin() {
    global $input;
    
    $missing = validateRequired($input, ['username', 'password']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $username = trim($input['username']);
    $password = $input['password'];
    
    $auth = new Auth();
    $result = $auth->login($username, $password);
    
    if ($result === true) {
        // Get user info
        $user = [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role'],
            'house_id' => $_SESSION['house_id'],
            'house_name' => $_SESSION['house_name'],
            'house_code' => $_SESSION['house_code'],
            'member_id' => $_SESSION['member_id'],
        ];
        
        ApiResponse::success($user, 'Login successful');
    } else {
        ApiResponse::error('Invalid username or password', 401);
    }
}

function handleRegister() {
    global $input;
    
    $missing = validateRequired($input, [
        'username',
        'email',
        'password',
        'security_question',
        'security_answer',
    ]);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $username = trim($input['username']);
    $email = trim($input['email']);
    $password = $input['password'];
    $securityQuestion = trim($input['security_question']);
    $securityAnswer = trim($input['security_answer']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ApiResponse::validationError(['email' => 'Invalid email format']);
    }

    if (strlen($password) < 6) {
        ApiResponse::validationError(['password' => 'Password must be at least 6 characters']);
    }
    if (strlen($securityAnswer) < 3) {
        ApiResponse::validationError(['security_answer' => 'Answer must be at least 3 characters']);
    }

    $auth = new Auth();
    if (!in_array($securityQuestion, $auth->getSecurityQuestions(), true)) {
        ApiResponse::validationError(['security_question' => 'Select a valid security question']);
    }

    if ($auth->register($username, $email, $password, 'manager', $securityQuestion, $securityAnswer)) {
        ApiResponse::success(null, 'Registration successful. You can now sign in.', 201);
    }

    ApiResponse::error('Username or email already exists', 409);
}

function handleLogout() {
    session_destroy();
    ApiResponse::success(null, 'Logged out successfully');
}

function handleMe() {
    if (!isset($_SESSION['user_id'])) {
        ApiResponse::error('Not authenticated', 401);
    }
    
    $user = [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'house_id' => $_SESSION['house_id'],
        'house_name' => $_SESSION['house_name'] ?? null,
        'house_code' => $_SESSION['house_code'] ?? null,
        'member_id' => $_SESSION['member_id'],
    ];
    
    ApiResponse::success($user, 'User profile');
}

function handleForgotPassword() {
    global $input;
    
    $missing = validateRequired($input, ['email']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $email = trim($input['email']);
    
    $auth = new Auth();
    $result = $auth->generateResetToken($email);
    
    if ($result === true) {
        ApiResponse::success(null, 'If an account exists with this email, a reset link has been sent');
    } else {
        ApiResponse::error('Email not found', 404);
    }
}

function handleResetPassword() {
    global $input;
    
    $missing = validateRequired($input, ['token', 'new_password']);
    if (!empty($missing)) {
        ApiResponse::validationError(array_fill_keys($missing, 'This field is required'));
    }
    
    $token = trim($input['token']);
    $newPassword = $input['new_password'];
    
    if (strlen($newPassword) < 6) {
        ApiResponse::validationError(['new_password' => 'Password must be at least 6 characters']);
    }
    
    $auth = new Auth();
    $result = $auth->resetPassword($email ?? '', $token, $newPassword);
    
    if ($result === true) {
        ApiResponse::success(null, 'Password reset successful');
    } else {
        ApiResponse::error('Invalid or expired token', 400);
    }
}