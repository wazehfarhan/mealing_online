<?php
// =========================
// INCLUDES AND SETUP
// =========================
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$auth = new Auth();
$functions = new Functions();

// Only manager can access
$auth->requireRole('manager');

// Get manager's house_id
$user_id = $_SESSION['user_id'];
$house_id = $auth->getUserHouseId($user_id);

$page_title = "All Expenses";

$conn = getConnection();

// =========================
// HANDLE FILTERS - FIXED
// =========================
// Only set defaults if no filters are specified
// Check if month/year parameters exist in URL (even if empty)
$has_month_filter = isset($_GET['month']);
$has_year_filter = isset($_GET['year']);

if ($has_month_filter) {
    $filter_month = $_GET['month'] !== '' ? intval($_GET['month']) : '';
} else {
    // Default to current month only on first load (no filter parameters)
    $filter_month = date('m');
}

if ($has_year_filter) {
    $filter_year = $_GET['year'] !== '' ? intval($_GET['year']) : '';
} else {
    // Default to current year only on first load (no filter parameters)
    $filter_year = date('Y');
}

$filter_category = isset($_GET['category']) ? $_GET['category'] : '';

// Validate filter values
if ($filter_month !== '' && $filter_month !== 0) {
    $filter_month = max(1, min(12, $filter_month)); // Ensure month is 1-12
}

if ($filter_year !== '' && $filter_year !== 0) {
    $filter_year = max(2000, min(2100, $filter_year)); // Ensure reasonable year
}


// =========================
// HANDLE DELETION (BEFORE ANY OUTPUT)
// =========================
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $expense_id = intval($_GET['delete']);
    
    // Verify the expense belongs to manager's house
    $verify_sql = "SELECT house_id, amount, category, expense_date FROM expenses WHERE expense_id = ?";
    $verify_stmt = mysqli_prepare($conn, $verify_sql);
    mysqli_stmt_bind_param($verify_stmt, "i", $expense_id);
    mysqli_stmt_execute($verify_stmt);
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    $expense = mysqli_fetch_assoc($verify_result);
    
    if (!$expense || $expense['house_id'] != $house_id) {
        audit_log_event('manager.expense.delete.rejected', [
            'expense_id' => $expense_id,
            'reason' => 'not_found_or_wrong_house',
        ]);
        $_SESSION['error'] = "Unauthorized access or expense not found";
        header("Location: expenses.php");
        exit();
    }
    
    $delete_sql = "DELETE FROM expenses WHERE expense_id = ? AND house_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "ii", $expense_id, $house_id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        $_SESSION['success'] = "Expense deleted successfully";
        audit_log_event('manager.expense.delete.success', [
            'expense_id' => $expense_id,
            'amount' => number_format((float) $expense['amount'], 2, '.', ''),
            'category' => $expense['category'],
            'expense_date' => $expense['expense_date'],
        ]);
    } else {
        $_SESSION['error'] = "Error deleting expense";
        audit_log_event('manager.expense.delete.error', [
            'expense_id' => $expense_id,
            'database_error_code' => mysqli_errno($conn),
        ]);
    }
    
    // Redirect back with filters
    $redirect_url = "expenses.php";
    $redirect_params = [];
    if ($filter_month !== '') $redirect_params[] = "month=$filter_month";
    if ($filter_year !== '') $redirect_params[] = "year=$filter_year";
    if ($filter_category) $redirect_params[] = "category=" . urlencode($filter_category);
    if (isset($_GET['page']) && $_GET['page'] > 1) $redirect_params[] = "page=" . intval($_GET['page']);
    
    if (!empty($redirect_params)) {
        $redirect_url .= "?" . implode("&", $redirect_params);
    }
    
    header("Location: $redirect_url");
    exit();
}

// Now include the header AFTER potential redirects
require_once __DIR__ . '/../includes/header.php';

// Build WHERE clause for queries using MySQL functions for flexible filtering
$where_conditions = ["e.house_id = ?"];
$params = [$house_id];
$param_types = "i";

if ($filter_month !== '' && $filter_month !== 0) {
    $where_conditions[] = "MONTH(e.expense_date) = ?";
    $params[] = $filter_month;
    $param_types .= "i";
}

if ($filter_year !== '' && $filter_year !== 0) {
    $where_conditions[] = "YEAR(e.expense_date) = ?";
    $params[] = $filter_year;
    $param_types .= "i";
}

if ($filter_category) {
    $where_conditions[] = "e.category = ?";
    $params[] = $filter_category;
    $param_types .= "s";
}

$where_clause = implode(" AND ", $where_conditions);

// =========================
// TOTAL RECORDS
// =========================
$count_sql = "SELECT COUNT(*) as total FROM expenses e WHERE $where_clause";
$count_stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row ? $count_row['total'] : 0;

// =========================
// PAGINATION
// =========================
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;
$total_pages = ceil($total_records / $per_page);

// =========================
// FETCH EXPENSES - updated_by may not exist in schema (handled below)
// =========================
$sql = "SELECT e.*, u.username as created_by_name
        FROM expenses e 
        LEFT JOIN users u ON e.created_by = u.user_id 
        WHERE $where_clause
        ORDER BY e.expense_date DESC, e.created_at DESC 
        LIMIT ? OFFSET ?";

$params_with_limit = $params; // preserve original params for summary/breakdown
$param_types_with_limit = $param_types;

// Add LIMIT and OFFSET
$params_with_limit[] = $per_page;
$params_with_limit[] = $offset;
$param_types_with_limit .= "ii";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $param_types_with_limit, ...$params_with_limit);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$expenses = mysqli_fetch_all($result, MYSQLI_ASSOC);

// =========================
// EXPENSE CATEGORIES
// =========================
$categories = ['Rice', 'Fish', 'Meat', 'Vegetables', 'Spices', 'Oil', 'Food', 'Others'];

// =========================
// SUMMARY
// =========================
$summary_sql = "SELECT 
                SUM(e.amount) as total_amount,
                COUNT(*) as total_expenses,
                AVG(e.amount) as avg_expense
                FROM expenses e 
                WHERE $where_clause";

$summary_stmt = mysqli_prepare($conn, $summary_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($summary_stmt, $param_types, ...$params);
}
mysqli_stmt_execute($summary_stmt);
$summary_result = mysqli_stmt_get_result($summary_stmt);
$summary_row = mysqli_fetch_assoc($summary_result);
$summary = $summary_row ?: [
    'total_amount' => 0,
    'total_expenses' => 0,
    'avg_expense' => 0
];

// =========================
// CATEGORY BREAKDOWN
// =========================
$breakdown_sql = "SELECT category, SUM(amount) as total, COUNT(*) as count 
                  FROM expenses e
                  WHERE $where_clause 
                  GROUP BY category 
                  ORDER BY total DESC";

$breakdown_stmt = mysqli_prepare($conn, $breakdown_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($breakdown_stmt, $param_types, ...$params);
}
mysqli_stmt_execute($breakdown_stmt);
$breakdown_result = mysqli_stmt_get_result($breakdown_stmt);
$category_breakdown = $breakdown_result ? mysqli_fetch_all($breakdown_result, MYSQLI_ASSOC) : [];
?>
<!-- =========================
     PAGE HEADER
========================= -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="page-title mb-0">Expense Management</h4>
                <p class="text-muted mb-0">Total: <?php echo $total_records; ?> expense records</p>
            </div>
            <div>
                <a href="add_expense.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Expense
                </a>
            </div>
        </div>
    </div>
</div>

<!-- =========================
     FILTERS
========================= -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter me-2"></i>Filter Expenses</h6>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label for="month" class="form-label">Month</label>
                        <select name="month" id="month" class="form-select">
                            <option value="">All Months</option>
                            <?php
                            $months = ['January','February','March','April','May','June',
                                       'July','August','September','October','November','December'];
                            foreach ($months as $index => $month_name):
                                $month_num = $index + 1;
                            ?>
                            <option value="<?php echo $month_num; ?>" <?php echo $month_num == $filter_month ? 'selected' : ''; ?>>
                                <?php echo $month_name; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="year" class="form-label">Year</label>
                        <select name="year" id="year" class="form-select">
                            <option value="">All Years</option>
                            <?php
                            $current_year = date('Y');
                            for ($y = $current_year; $y >= $current_year - 5; $y--):
                            ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $filter_year ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="category" class="form-label">Category</label>
                        <select name="category" id="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $cat == $filter_category ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="d-grid w-100">
                            <button type="submit" class="btn btn-primary mb-2">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                            <?php if ($filter_month !== '' || $filter_year !== '' || $filter_category): ?>
                            <a href="expenses.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Hidden field to preserve current page if needed -->
                    <?php if (isset($_GET['page']) && $_GET['page'] > 1): ?>
                    <input type="hidden" name="page" value="<?php echo intval($_GET['page']); ?>">
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- =========================
     SUMMARY CARDS
========================= -->
<div class="row mb-4 mobile-summary-grid">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2">Total Expenses</h6>
                <h3 class="text-primary mb-0"><?php echo $functions->formatCurrency($summary['total_amount'] ?: 0); ?></h3>
                <small class="text-muted">Total amount</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2">Total Records</h6>
                <h3 class="text-success mb-0"><?php echo $summary['total_expenses'] ?: 0; ?></h3>
                <small class="text-muted">Expense entries</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2">Average Expense</h6>
                <h3 class="text-warning mb-0"><?php echo $functions->formatCurrency($summary['avg_expense'] ?: 0); ?></h3>
                <small class="text-muted">Per entry</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2">Filtered Results</h6>
                <h3 class="text-info mb-0"><?php echo count($expenses); ?></h3>
                <small class="text-muted">Showing <?php echo $per_page; ?> per page</small>
            </div>
        </div>
    </div>
</div>

<!-- =========================
     EXPENSE TABLE
========================= -->
<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-money-bill-wave me-2"></i>Expense List</h6>
            </div>
            <div class="card-body">
                <?php if (empty($expenses)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                    <h5>No Expenses Found</h5>
                    <p class="text-muted">
                        <?php if ($filter_month !== '' || $filter_year !== '' || $filter_category): ?>
                        Try adjusting your filters or
                        <?php endif; ?>
                        Add your first expense to get started
                    </p>
                    <?php if ($filter_month !== '' || $filter_year !== '' || $filter_category): ?>
                    <a href="expenses.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-times me-2"></i>Clear Filters
                    </a>
                    <?php endif; ?>
                    <a href="add_expense.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add First Expense
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th class="text-end">Amount</th>
                                <th>Created By</th>
                                <th>Last Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = ($page - 1) * $per_page + 1; ?>
                            <?php foreach ($expenses as $expense): ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td><?php echo $functions->formatDate($expense['expense_date']); ?></td>
                                <td>
                                    <?php
                                    $badge_color = getCategoryColor($expense['category']);
                                    $badge_text_color = ($badge_color == 'warning' || $badge_color == 'light') ? 'text-dark' : 'text-white';
                                    ?>
                                    <span class="badge bg-<?php echo $badge_color; ?> <?php echo $badge_text_color; ?>">
                                        <?php echo $expense['category']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($expense['description'] ?: '-'); ?></td>
                                <td class="text-end"><strong class="text-warning"><?php echo $functions->formatCurrency($expense['amount']); ?></strong></td>
                                <td>
                                    <?php echo $expense['created_by_name'] ?: 'System'; ?>
                                    <br>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($expense['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($expense['updated_at'] && $expense['updated_at'] != $expense['created_at']): ?>
                                        <span class="text-muted">Last updated</span>
                                        <br>
                                        <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($expense['updated_at'])); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Not updated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="edit_expense.php?id=<?php echo $expense['expense_id']; ?>" class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-danger" 
                                                onclick="confirmDelete(<?php echo $expense['expense_id']; ?>, '<?php echo addslashes($expense['category']); ?>', '<?php echo $expense['expense_date']; ?>')" 
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- =========================
                     PAGINATION
                ========================= -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" 
                               href="?page=<?php echo $page-1; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&category=<?php echo urlencode($filter_category); ?>">
                                Previous
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        for ($p = $start_page; $p <= $end_page; $p++):
                        ?>
                        <li class="page-item <?php echo $p == $page ? 'active' : ''; ?>">
                            <a class="page-link" 
                               href="?page=<?php echo $p; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&category=<?php echo urlencode($filter_category); ?>">
                                <?php echo $p; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" 
                               href="?page=<?php echo $page+1; ?>&month=<?php echo $filter_month; ?>&year=<?php echo $filter_year; ?>&category=<?php echo urlencode($filter_category); ?>">
                                Next
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; // end if expenses empty check ?>
            </div>
        </div>
    </div>

    <!-- =========================
         CATEGORY BREAKDOWN & EXPORT
    ========================= -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-pie me-2"></i>Category Breakdown</h6>
            </div>
            <div class="card-body">
                <?php if (empty($category_breakdown)): ?>
                <div class="text-center text-muted py-3">No expenses to show</div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($category_breakdown as $item): 
                        $percentage = $summary['total_amount'] > 0 ? ($item['total'] / $summary['total_amount'] * 100) : 0;
                        $badge_color = getCategoryColor($item['category']);
                        $badge_text_color = ($badge_color == 'warning' || $badge_color == 'light') ? 'text-dark' : 'text-white';
                    ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <span class="badge bg-<?php echo $badge_color; ?> <?php echo $badge_text_color; ?> me-2">
                                <?php echo $item['category']; ?>
                            </span>
                            <small class="text-muted">(<?php echo $item['count']; ?> entries)</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold"><?php echo $functions->formatCurrency($item['total']); ?></div>
                            <small class="text-muted"><?php echo number_format($percentage, 1); ?>%</small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Category Chart -->
                <div class="mt-4">
                    <canvas id="categoryChart" height="200"></canvas>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// =========================
// HELPER FUNCTION - UPDATED WITH PROPER COLORS
// =========================
function getCategoryColor($category) {
    $colors = [
        'Rice' => 'primary',        // Blue
        'Fish' => 'info',           // Cyan
        'Meat' => 'danger',         // Red
        'Vegetables' => 'success',  // Green
        'Spices' => 'warning',      // Yellow
        'Oil' => 'purple',          // Purple
        'Food' => 'orange',         // Orange
        'Others' => 'secondary'     // Gray
    ];
    return $colors[$category] ?? 'secondary';
}

// Helper function to get hex colors for chart
function getCategoryHexColor($category) {
    $hex_colors = [

        'Rice' => '#007bff',        // Blue
        'Fish' => '#17a2b8',        // Cyan
        'Meat' => '#dc3545',        // Red
        'Vegetables' => '#28a745',  // Green
        'Spices' => '#ffc107',      // Yellow
        'Oil' => '#6f42c1',         // Purple
        'Food' => '#fd7e14',        // Orange
        'Others' => '#6c757d'       // Gray
    ];
    return $hex_colors[$category] ?? '#6c757d';
}
?>

<!-- =========================
     JAVASCRIPT
========================= -->
<script>
function confirmDelete(expenseId, category, date) {
    if (confirm('Are you sure you want to delete expense "' + category + '" from ' + date + '?')) {
        let url = 'expenses.php?delete=' + expenseId;
        
        // Add current filter parameters
        const month = <?php echo $filter_month !== '' ? "'$filter_month'" : "''"; ?>;
        const year = <?php echo $filter_year !== '' ? "'$filter_year'" : "''"; ?>;
        const categoryFilter = <?php echo $filter_category ? "'" . addslashes($filter_category) . "'" : "''"; ?>;
        const page = <?php echo $page; ?>;
        
        if (month) url += '&month=' + month;
        if (year) url += '&year=' + year;
        if (categoryFilter) url += '&category=' + encodeURIComponent(categoryFilter);
        if (page > 1) url += '&page=' + page;
        
        window.location.href = url;
    }
}

<?php if (!empty($category_breakdown)): ?>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    
    // Prepare data for chart
    const labels = [
        <?php foreach ($category_breakdown as $item): ?>
        '<?php echo $item['category']; ?>',
        <?php endforeach; ?>
    ];
    
    const data = [
        <?php foreach ($category_breakdown as $item): ?>
        <?php echo $item['total']; ?>,
        <?php endforeach; ?>
    ];
    
    const backgroundColors = [
        <?php foreach ($category_breakdown as $item): ?>
        '<?php echo getCategoryHexColor($item['category']); ?>',
        <?php endforeach; ?>
    ];
    
    const categoryChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: backgroundColors,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 15
                    }
                }
            }
        }
    });
});
<?php endif; ?>
</script>

<?php 
mysqli_close($conn);
require_once __DIR__ . '/../includes/footer.php'; 
?>
