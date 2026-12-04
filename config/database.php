<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config from .env (Task 1.1)
$env_path = __DIR__ . '/../.env';
$env_file = @file_get_contents($env_path);
if ($env_file === false) {
    die("Error: .env file not found. Please copy .env.example to .env and edit your database credentials.");
}

// Parse .env file properly
$env_array = [];
foreach (explode("\n", $env_file) as $line) {
    $line = trim($line);
    if (!$line || $line[0] === '#') continue;
    if (strpos($line, '=') === false) continue;
    list($key, $value) = explode('=', $line, 2);
    $env_array[trim($key)] = trim($value);
}

// Validate required configuration variables
$required_config = ['DB_HOST', 'DB_USER', 'DB_NAME'];
foreach ($required_config as $config_var) {
    if (empty($env_array[$config_var])) {
        die("Error: Required configuration variable '$config_var' is not set in .env file. Please check your .env file and ensure all required variables are defined.");
    }
}

$db_port = filter_var(
    $env_array['DB_PORT'] ?? '3306',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 65535]]
);
if ($db_port === false) {
    die("Error: DB_PORT in .env must be an integer between 1 and 65535.");
}

define('DB_HOST', $env_array['DB_HOST']);
define('DB_USER', $env_array['DB_USER']);
define('DB_PASS', $env_array['DB_PASS'] ?? '');
define('DB_NAME', $env_array['DB_NAME']);
define('DB_PORT', $db_port);
define('ENVIRONMENT', $env_array['ENVIRONMENT'] ?? 'production');
define('WEB_SETUP_ENABLED', strtolower($env_array['WEB_SETUP_ENABLED'] ?? 'false') === 'true');
define('INITIAL_SUPERADMIN_PASSWORD', $env_array['INITIAL_SUPERADMIN_PASSWORD'] ?? '');
define('INITIAL_MANAGER_PASSWORD', $env_array['INITIAL_MANAGER_PASSWORD'] ?? '');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Site configuration
define('SITE_NAME', 'Meal Management System');
$http_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$document_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
$project_path = str_replace('\\', '/', dirname(__DIR__));
$base_path = $document_root !== '' ? str_replace(str_replace('\\', '/', $document_root), '', $project_path) : '';
define('BASE_URL', 'http://' . $http_host . rtrim($base_path, '/') . '/');

// Error reporting based on ENVIRONMENT (Task 1.2)
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
}

// Create connection with error handling
function getConnection(): mysqli {
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    $host = DB_HOST;
    if ($host === 'localhost') {
        $host = '127.0.0.1';
    }

    try {
        $conn = mysqli_connect($host, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($conn === false) {
            throw new mysqli_sql_exception((string) mysqli_connect_error(), mysqli_connect_errno());
        }

        mysqli_set_charset($conn, 'utf8mb4');
        mysqli_query($conn, "SET time_zone = '+00:00'");
    } catch (mysqli_sql_exception $exception) {
        error_log('Database connection failed: ' . $exception->getMessage());
        if (PHP_SAPI === 'cli') {
            throw new RuntimeException('Unable to connect to the configured database.', 0, $exception);
        }

        http_response_code(503);
        exit('The database is temporarily unavailable. Please try again later.');
    }

    return $conn;
}

// Check if tables exist
function checkDatabaseTables() {
    $conn = getConnection();
    $required_tables = ['users', 'members', 'meals', 'expenses', 'deposits'];
    $missing_tables = [];

    foreach ($required_tables as $table) {
        // Use information_schema with prepared statement instead of SHOW TABLES
        $sql = "SELECT 1 FROM information_schema.tables
                WHERE table_schema = ? AND table_name = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            $db_name = defined('DB_NAME') ? DB_NAME : 'meal_management';
            mysqli_stmt_bind_param($stmt, "ss", $db_name, $table);
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to check whether required database tables exist.');
            }
            $result = mysqli_stmt_get_result($stmt);
            if (!$result || mysqli_num_rows($result) == 0) {
                $missing_tables[] = $table;
            }
            if (!mysqli_stmt_close($stmt)) {
                throw new RuntimeException('Unable to close database metadata statement.');
            }
        } else {
            // Fallback to SHOW TABLES if prepared statement fails
            $result = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $table) . "'");
            if (!$result || mysqli_num_rows($result) == 0) {
                $missing_tables[] = $table;
            }
        }
    }

    return $missing_tables;
}

// Redirect to setup if tables are missing
$current_script = basename($_SERVER['PHP_SELF'] ?? '');
if ($current_script !== 'setup.php') {
    $missing_tables = checkDatabaseTables();
} else {
    $missing_tables = [];
}
if (!empty($missing_tables) && $current_script !== 'index.php') {
    header("Location: ../setup.php");
    exit();
}
?>
