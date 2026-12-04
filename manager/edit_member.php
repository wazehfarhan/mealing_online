<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/csrf.php';

$auth = new Auth();
$functions = new Functions();

$auth->requireRole('manager');

// Get current user's house_id
$user_id = $_SESSION['user_id'];
$house_id = $_SESSION['house_id'] ?? null;

// Check if user has a house
if (!$house_id) {
    $_SESSION['error'] = "You need to set up a house first";
    header("Location: setup_house.php");
    exit();
}

$page_title = "Edit Member";

$conn = getConnection();

// Check if member ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid member ID";
    header("Location: members.php");
    exit();
}

$member_id = intval($_GET['id']);

// Get member details with house check
$sql = "SELECT m.*, h.house_name FROM members m 
        LEFT JOIN houses h ON m.house_id = h.house_id 
        WHERE m.member_id = ? AND m.house_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $member_id, $house_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$member = mysqli_fetch_assoc($result);

if (!$member) {
    $_SESSION['error'] = "Member not found or you don't have permission to edit this member";
    header("Location: members.php");
    exit();
}

$error = '';
$success = '';
$join_url = '';

// Handle form submission
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Security validation failed. Please try again.";
        audit_log_event('manager.member.update.rejected', [
            'member_id' => $member_id,
            'reason' => 'invalid_csrf_token',
        ]);
    } else {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $join_date = trim($_POST['join_date']);
        $status = trim($_POST['status']);
    
    // Check if regenerate token requested
    if (isset($_POST['regenerate_token'])) {
        $new_token = bin2hex(random_bytes(32));
        $token_expiry = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        $token_sql = "UPDATE members SET join_token = ?, token_expiry = ? WHERE member_id = ? AND house_id = ?";
        $token_stmt = mysqli_prepare($conn, $token_sql);
        mysqli_stmt_bind_param($token_stmt, "ssii", $new_token, $token_expiry, $member_id, $house_id);
        
        if (mysqli_stmt_execute($token_stmt)) {
            $base_url = str_replace($_SERVER['DOCUMENT_ROOT'], '', str_replace('\\', '/', dirname(__DIR__)));
            $join_url = 'http://' . $_SERVER['HTTP_HOST'] . $base_url . '/member/join.php?token=' . $new_token;
            $success = "Join token regenerated successfully!";
            audit_log_event('manager.member.invite.regenerated', [
                'member_id' => $member_id,
                'expires_at' => $token_expiry,
            ]);
        } else {
            $error = "Error regenerating token: " . mysqli_error($conn);
            audit_log_event('manager.member.invite.error', [
                'member_id' => $member_id,
                'database_error_code' => mysqli_errno($conn),
            ]);
        }
    } else {
        // Update member details
        if (empty($name)) {
            $error = "Name is required";
        } elseif (empty($join_date)) {
            $error = "Join date is required";
        } else {
            if ($status === 'inactive') {
                $manager_check_sql = "SELECT user_id FROM users
                                      WHERE member_id = ? AND house_id = ? AND role = 'manager'
                                      LIMIT 1";
                $manager_check_stmt = mysqli_prepare($conn, $manager_check_sql);
                mysqli_stmt_bind_param($manager_check_stmt, "ii", $member_id, $house_id);
                mysqli_stmt_execute($manager_check_stmt);
                $manager_account = mysqli_fetch_assoc(mysqli_stmt_get_result($manager_check_stmt));
                mysqli_stmt_close($manager_check_stmt);

                if ($manager_account) {
                    $error = "Change this account to a member before deactivating it.";
                }
            }

            // Check for duplicate phone/email in the same house (excluding current member)
            if ($error === '' && (!empty($phone) || !empty($email))) {
                $check_sql = "SELECT member_id FROM members WHERE house_id = ? AND (phone = ? OR email = ?) AND member_id != ?";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($check_stmt, "issi", $house_id, $phone, $email, $member_id);
                mysqli_stmt_execute($check_stmt);
                mysqli_stmt_store_result($check_stmt);
                
                if (mysqli_stmt_num_rows($check_stmt) > 0) {
                    $error = "Another member with same phone or email already exists in this house";
                }
            }
            
            if (empty($error)) {
                // IMPORTANT: When setting status to inactive, we should NOT automatically set house_status to 'left'
                // The proper way is to either:
                // 1. If member has a pending leave request, approve it (set to 'left')
                // 2. If no pending request, just set status to inactive but keep house_status as is
                
                if ($status == 'inactive' && $member['status'] == 'active') {
                    // Check if member has pending leave request
                    if ($member['house_status'] == 'pending_leave') {
                        // If pending leave, approve it and set to 'left'
                        $update_sql = "UPDATE members SET name = ?, phone = ?, email = ?, join_date = ?, status = ?, 
                                      house_status = 'left', leave_request_date = NULL 
                                      WHERE member_id = ? AND house_id = ?";
                        
                        // Log the approval
                        $log_sql = "INSERT INTO house_transfers_log 
                                    (member_id, from_house_id, action, performed_by, notes)
                                    VALUES (?, ?, 'leave_approved', ?, 'Manager approved leave request via edit')";
                    } else {
                        // No pending leave request, just set status to inactive but keep house_status
                        $update_sql = "UPDATE members SET name = ?, phone = ?, email = ?, join_date = ?, status = ? 
                                      WHERE member_id = ? AND house_id = ?";
                    }
                } else {
                    // Regular update without status change to inactive
                    $update_sql = "UPDATE members SET name = ?, phone = ?, email = ?, join_date = ?, status = ? 
                                  WHERE member_id = ? AND house_id = ?";
                }
                
                $update_stmt = mysqli_prepare($conn, $update_sql);
                
                if ($status == 'inactive' && $member['status'] == 'active' && $member['house_status'] == 'pending_leave') {
                    // For approving pending leave request (7 parameters + 2 for WHERE = 9 total)
                    mysqli_stmt_bind_param($update_stmt, "sssssii", $name, $phone, $email, $join_date, $status, $member_id, $house_id);
                } else {
                    // Regular update (5 parameters + 2 for WHERE = 7 total)
                    mysqli_stmt_bind_param($update_stmt, "sssssii", $name, $phone, $email, $join_date, $status, $member_id, $house_id);
                }
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $success = "Member updated successfully!";
                    audit_log_event('manager.member.update.success', [
                        'member_id' => $member_id,
                        'changed_fields' => ['name', 'phone', 'email', 'join_date', 'status'],
                        'status' => $status,
                        'approved_leave' => $status === 'inactive'
                            && $member['status'] === 'active'
                            && $member['house_status'] === 'pending_leave',
                    ]);
                    
                    // If we approved a pending leave request, log it
                    if ($status == 'inactive' && $member['status'] == 'active' && $member['house_status'] == 'pending_leave') {
                        $log_stmt = mysqli_prepare($conn, $log_sql);
                        mysqli_stmt_bind_param($log_stmt, "iiii", $member_id, $house_id, $user_id, $house_id);
                        mysqli_stmt_execute($log_stmt);
                        mysqli_stmt_close($log_stmt);
                        
                        // Archive member data to previous_houses table
                        $archive_sql = "INSERT INTO previous_houses 
                                       (member_id, house_id, joined_at, left_at, total_deposits, total_meals, final_balance, is_active)
                                       SELECT ?, ?, join_date, NOW(), 
                                              COALESCE((SELECT SUM(amount) FROM deposits WHERE member_id = ?), 0),
                                              COALESCE((SELECT SUM(meal_count) FROM meals WHERE member_id = ?), 0),
                                              0, 0
                                       FROM members WHERE member_id = ?";
                        $archive_stmt = mysqli_prepare($conn, $archive_sql);
                        mysqli_stmt_bind_param($archive_stmt, "iiiiii", $member_id, $house_id, $member_id, $member_id, $member_id);
                        mysqli_stmt_execute($archive_stmt);
                        mysqli_stmt_close($archive_stmt);
                    }
                    
                    // If member has an account, update their email in users table
                    if (!empty($email)) {
                        $update_user_sql = "UPDATE users SET email = ? WHERE member_id = ? AND house_id = ?";
                        $update_user_stmt = mysqli_prepare($conn, $update_user_sql);
                        mysqli_stmt_bind_param($update_user_stmt, "sii", $email, $member_id, $house_id);
                        mysqli_stmt_execute($update_user_stmt);
                    }
                } else {
                    $error = "Error updating member: " . mysqli_error($conn);
                    audit_log_event('manager.member.update.error', [
                        'member_id' => $member_id,
                        'database_error_code' => mysqli_errno($conn),
                    ]);
                }
            }
        }
    }
    if ($error !== '' && !str_contains($error, 'Error updating member:')
        && !str_contains($error, 'Error regenerating token:')) {
        audit_log_event('manager.member.update.rejected', [
            'member_id' => $member_id,
            'reason' => 'validation_or_duplicate_contact',
        ]);
    }
    
    // Refresh member data
    $sql = "SELECT m.*, h.house_name FROM members m
            LEFT JOIN houses h ON m.house_id = h.house_id
            WHERE m.member_id = ? AND m.house_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $member_id, $house_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $member = mysqli_fetch_assoc($result);
    }
}

// Handle member deletion (separate from edit form)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // Check if member belongs to current house
    $check_sql = "SELECT m.house_id, m.status, m.house_status,
                         (SELECT COUNT(*) FROM users u
                          WHERE u.member_id = m.member_id AND u.house_id = m.house_id AND u.role = 'manager') AS manager_account_count
                  FROM members m
                  WHERE m.member_id = ? AND m.house_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "ii", $delete_id, $house_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $delete_member = mysqli_fetch_assoc($check_result);
    
    if (!$delete_member) {
        audit_log_event('manager.member.delete.rejected', [
            'member_id' => $delete_id,
            'reason' => 'not_found_or_wrong_house',
        ]);
        $_SESSION['error'] = "Member not found or you don't have permission to delete this member";
        header("Location: members.php");
        exit();
    }

    if ((int) $delete_member['manager_account_count'] > 0) {
        audit_log_event('manager.member.delete.rejected', [
            'member_id' => $delete_id,
            'reason' => 'manager_role_must_be_changed_first',
        ]);
        $_SESSION['error'] = "Change this account to a member before deactivating or removing it.";
        header("Location: members.php");
        exit();
    }
    
    // Check if member has any records
    $has_records_sql = "SELECT 
        (SELECT COUNT(*) FROM meals WHERE member_id = ?) as meal_count,
        (SELECT COUNT(*) FROM deposits WHERE member_id = ?) as deposit_count";
    $has_records_stmt = mysqli_prepare($conn, $has_records_sql);
    mysqli_stmt_bind_param($has_records_stmt, "ii", $delete_id, $delete_id);
    mysqli_stmt_execute($has_records_stmt);
    $has_records_result = mysqli_stmt_get_result($has_records_stmt);
    $has_records = mysqli_fetch_assoc($has_records_result);
    
    if ($has_records['meal_count'] > 0 || $has_records['deposit_count'] > 0) {
        // Has records - mark as inactive but don't change house_status automatically
        $update_sql = "UPDATE members SET status = 'inactive' WHERE member_id = ? AND house_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ii", $delete_id, $house_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $_SESSION['success'] = "Member marked as inactive (has existing records)";
            audit_log_event('manager.member.delete.success', [
                'member_id' => $delete_id,
                'result' => 'marked_inactive',
                'has_meals' => (int) $has_records['meal_count'] > 0,
                'has_deposits' => (int) $has_records['deposit_count'] > 0,
            ]);
        } else {
            $_SESSION['error'] = "Error updating member status";
            audit_log_event('manager.member.delete.error', [
                'member_id' => $delete_id,
                'database_error_code' => mysqli_errno($conn),
            ]);
        }
    } else {
        // No records - can delete
        $delete_sql = "DELETE FROM members WHERE member_id = ? AND house_id = ?";
        $delete_stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($delete_stmt, "ii", $delete_id, $house_id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            $_SESSION['success'] = "Member deleted successfully (no records found)";
            audit_log_event('manager.member.delete.success', [
                'member_id' => $delete_id,
                'result' => 'deleted',
            ]);
        } else {
            $_SESSION['error'] = "Error deleting member";
            audit_log_event('manager.member.delete.error', [
                'member_id' => $delete_id,
                'database_error_code' => mysqli_errno($conn),
            ]);
        }
    }
    
    header("Location: members.php");
    exit();
}

// Now include the header AFTER all processing
require_once '../includes/header.php';
?>
<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card shadow">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Member</h5>
                <span class="badge bg-primary">House: <?php echo htmlspecialchars($member['house_name']); ?></span>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                    
                    <?php if ($join_url): ?>
                    <div class="mt-3">
                        <h6><i class="fas fa-link me-2"></i>New Join Link:</h6>
                        <div class="input-group">
                            <input type="text" class="form-control" id="joinLink" value="<?php echo $join_url; ?>" readonly>
                            <button class="btn btn-outline-secondary" type="button" onclick="copyJoinLink()">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <small class="text-muted">This link expires in 7 days. Share it with the member.</small>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo $_SESSION['error']; ?>
                </div>
                <?php unset($_SESSION['error']); endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($member['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone"
                                   value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>">
                            <small class="text-muted">If member has an account, this will update their login email</small>
                        </div>
                        <div class="col-md-6">
                            <label for="join_date" class="form-label">Join Date *</label>
                            <input type="date" class="form-control" id="join_date" name="join_date" 
                                   value="<?php echo $member['join_date']; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo $member['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $member['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <div class="form-text">
                                <?php if ($member['house_status'] == 'pending_leave'): ?>
                                <span class="text-warning">⚠️ Member has pending leave request. Setting to inactive will approve their leave.</span>
                                <?php else: ?>
                                Inactive members cannot login. This does NOT automatically mark them as having left the house.
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">House Status</label>
                            <div class="form-control" style="background-color: #f8f9fa;">
                                <?php 
                                $status_colors = [
                                    'active' => 'success',
                                    'pending_leave' => 'warning',
                                    'pending_join' => 'info',
                                    'left' => 'secondary'
                                ];
                                $color = $status_colors[$member['house_status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $color; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $member['house_status'])); ?>
                                </span>
                                <?php if ($member['leave_request_date']): ?>
                                <small class="d-block text-muted mt-1">
                                    Leave requested: <?php echo date('M d, Y', strtotime($member['leave_request_date'])); ?>
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" name="update" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Member
                        </button>
                        <?php if (empty($member['join_token']) || strtotime($member['token_expiry']) < time()): ?>
                        <button type="submit" name="regenerate_token" class="btn btn-warning">
                            <i class="fas fa-sync me-2"></i>Generate Join Link
                        </button>
                        <?php else: ?>
                        <button type="submit" name="regenerate_token" class="btn btn-warning">
                            <i class="fas fa-sync me-2"></i>Regenerate Join Link
                        </button>
                        <?php endif; ?>
                        <a href="members.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </form>
                
                <!-- Current Join Link -->
                <?php if ($member['join_token'] && strtotime($member['token_expiry']) > time()): ?>
                <?php
                $base_url = str_replace($_SERVER['DOCUMENT_ROOT'], '', str_replace('\\', '/', dirname(__DIR__)));
                $current_join_url = 'http://' . $_SERVER['HTTP_HOST'] . $base_url . '/member/join.php?token=' . $member['join_token'];
                ?>
                <div class="mt-4 pt-4 border-top">
                    <h6><i class="fas fa-link me-2"></i>Current Join Link</h6>
                    <div class="input-group">
                        <input type="text" class="form-control" id="currentJoinLink" value="<?php echo $current_join_url; ?>" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="copyCurrentJoinLink()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <small class="text-muted">
                        Expires: <?php echo date('M d, Y h:i A', strtotime($member['token_expiry'])); ?>
                    </small>
                </div>
                <?php elseif ($member['join_token']): ?>
                <div class="mt-4 pt-4 border-top">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Previous join link expired on <?php echo date('M d, Y h:i A', strtotime($member['token_expiry'])); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Member Statistics -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Member Statistics</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get member statistics for this house
                        $stats_sql = "SELECT 
                            (SELECT COUNT(*) FROM meals WHERE member_id = ? AND house_id = ?) as total_meals,
                            (SELECT COUNT(DISTINCT DATE_FORMAT(meal_date, '%Y-%m')) FROM meals WHERE member_id = ? AND house_id = ?) as active_months,
                            (SELECT SUM(amount) FROM deposits WHERE member_id = ? AND house_id = ?) as total_deposits";
                        $stats_stmt = mysqli_prepare($conn, $stats_sql);
                        mysqli_stmt_bind_param($stats_stmt, "iiiiii", $member_id, $house_id, $member_id, $house_id, $member_id, $house_id);
                        mysqli_stmt_execute($stats_stmt);
                        $stats_result = mysqli_stmt_get_result($stats_stmt);
                        $stats = mysqli_fetch_assoc($stats_result);
                        ?>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Total Meals
                                <span class="badge bg-primary rounded-pill"><?php echo $stats['total_meals'] ?: 0; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Active Months
                                <span class="badge bg-success rounded-pill"><?php echo $stats['active_months'] ?: 0; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Total Deposits
                                <span class="badge bg-warning rounded-pill"><?php echo $functions->formatCurrency($stats['total_deposits'] ?: 0); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Account Status
                                <span class="badge bg-<?php echo ($member['join_token'] && strtotime($member['token_expiry']) > time()) ? 'warning' : ($member['join_token'] ? 'danger' : 'success'); ?> rounded-pill">
                                    <?php echo ($member['join_token'] && strtotime($member['token_expiry']) > time()) ? 'Invited' : ($member['join_token'] ? 'Expired' : 'Linked'); ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0"><i class="fas fa-user-check me-2"></i>Account Status</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        // Check if member has user account
                        $user_sql = "SELECT u.username, u.email, u.last_login, u.is_active 
                                     FROM users u 
                                     WHERE u.member_id = ? AND u.house_id = ?";
                        $user_stmt = mysqli_prepare($conn, $user_sql);
                        mysqli_stmt_bind_param($user_stmt, "ii", $member_id, $house_id);
                        mysqli_stmt_execute($user_stmt);
                        $user_result = mysqli_stmt_get_result($user_stmt);
                        $user_account = mysqli_fetch_assoc($user_result);
                        ?>
                        
                        <?php if ($user_account): ?>
                        <div class="alert alert-success">
                            <h6><i class="fas fa-check-circle me-2"></i>Account Created</h6>
                            <p class="mb-1"><strong>Username:</strong> <?php echo htmlspecialchars($user_account['username']); ?></p>
                            <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($user_account['email']); ?></p>
                            <p class="mb-1"><strong>Status:</strong> 
                                <span class="badge bg-<?php echo $user_account['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $user_account['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </p>
                            <p class="mb-0"><strong>Last Login:</strong> 
                                <?php echo $user_account['last_login'] ? date('M d, Y h:i A', strtotime($user_account['last_login'])) : 'Never'; ?>
                            </p>
                        </div>
                        <?php elseif ($member['join_token'] && strtotime($member['token_expiry']) > time()): ?>
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-clock me-2"></i>Pending Account Creation</h6>
                            <p class="mb-2">Member has not created their account yet.</p>
                            <p class="mb-1">Invite link is active.</p>
                            <p class="mb-0">Share the join link above for them to create their account.</p>
                        </div>
                        <?php elseif ($member['join_token']): ?>
                        <div class="alert alert-danger">
                            <h6><i class="fas fa-exclamation-circle me-2"></i>Invite Expired</h6>
                            <p class="mb-2">The join link has expired.</p>
                            <p class="mb-0">Regenerate a new join link to invite this member.</p>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>No Account Link</h6>
                            <p class="mb-2">This member was added before the join system was implemented.</p>
                            <p class="mb-0">Generate a join link to create an account for them.</p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!$user_account && ($member['join_token'] && strtotime($member['token_expiry']) > time())): ?>
                        <div class="mt-3">
                            <a href="#" class="btn btn-sm btn-outline-primary" onclick="copyCurrentJoinLink()">
                                <i class="fas fa-copy me-1"></i>Copy Join Link
                            </a>
                            <a href="#" class="btn btn-sm btn-outline-warning" onclick="shareJoinLink()">
                                <i class="fas fa-share me-1"></i>Share Link
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyJoinLink() {
    const joinLink = document.getElementById('joinLink');
    if (joinLink) {
        joinLink.select();
        joinLink.setSelectionRange(0, 99999);
        
        try {
            document.execCommand('copy');
            alert('Join link copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy: ', err);
        }
    }
}

function copyCurrentJoinLink() {
    const joinLink = document.getElementById('currentJoinLink');
    if (joinLink) {
        joinLink.select();
        joinLink.setSelectionRange(0, 99999);
        
        try {
            document.execCommand('copy');
            alert('Join link copied to clipboard!');
        } catch (err) {
            console.error('Failed to copy: ', err);
        }
    }
}

function shareJoinLink() {
    const joinLink = document.getElementById('currentJoinLink')?.value || document.getElementById('joinLink')?.value;
    if (joinLink && navigator.share) {
        navigator.share({
            title: 'Join Our Meal System',
            text: 'Click the link to join our meal management system',
            url: joinLink
        }).catch(console.error);
    } else if (joinLink) {
        alert('Share this link:\n\n' + joinLink);
    }
}

// Auto-focus on name field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('name').focus();
});
</script>

<?php 
mysqli_close($conn);
require_once '../includes/footer.php'; 
?>