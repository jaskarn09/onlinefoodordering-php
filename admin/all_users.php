<?php
/**
 * Online Food Ordering System - User Management System
 * Beautiful, secure user management interface with modern design
 */

ob_start();
session_start();
require_once("../connection/connect.php");

// ==============================================
// SECURITY FUNCTIONS
// ==============================================

function requireAdminLogin() {
    if (empty($_SESSION['adm_id'])) {
        header('Location: index.php');
        exit();
    }
}

function logError($message) {
    error_log('[User Management] ' . $message);
}

function getVal($arr, $key, $default = '') {
    return isset($arr[$key]) ? $arr[$key] : $default;
}

// ==============================================
// ROUTE HANDLING
// ==============================================

requireAdminLogin();

$action = getVal($_GET, 'action', 'list');

switch ($action) {
    case 'view':
        handleViewUser();
        break;
    case 'list':
        handleListUsers();
        break;
    case 'delete':
        handleDeleteUser();
        break;
    default:
        handleListUsers();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

/**
 * View single user details
 */
function handleViewUser() {
    global $db;
    
    if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
        renderError("Invalid User ID");
        return;
    }
    
    $user_id = (int) $_GET['user_id'];
    
    $stmt = mysqli_prepare($db, "SELECT * FROM users WHERE u_id = ?");
    
    if (!$stmt) {
        logError("Database prepare error: " . mysqli_error($db));
        renderError("Database error occurred. Please try again later.");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        logError("Database execute error: " . mysqli_stmt_error($stmt));
        renderError("Database error occurred. Please try again later.");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result || mysqli_num_rows($result) == 0) {
        renderError("User not found!");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $user = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    // Get order count for this user
    $order_stmt = mysqli_prepare($db, "SELECT COUNT(*) as order_count FROM users_orders WHERE user_id = ?");
    $order_count = 0;
    if ($order_stmt) {
        mysqli_stmt_bind_param($order_stmt, "i", $user_id);
        mysqli_stmt_execute($order_stmt);
        $order_result = mysqli_stmt_get_result($order_stmt);
        if ($order_result) {
            $order_row = mysqli_fetch_assoc($order_result);
            $order_count = $order_row['order_count'];
        }
        mysqli_stmt_close($order_stmt);
    }
    
    // Sanitize output
    $user_data = [];
    foreach ($user as $key => $value) {
        $user_data[$key] = htmlspecialchars((string)$value);
    }
    $user_data['order_count'] = $order_count;
    
    renderViewUserPage($user_data);
}

/**
 * List all users
 */
function handleListUsers() {
    global $db;
    
    $stmt = mysqli_prepare($db, "SELECT user_id, username, email, phone, address, city, state, created_at, is_active FROM users ORDER BY created_at DESC");
    
    if (!$stmt) {
        logError("Database prepare error: " . mysqli_error($db));
        renderError("Database error occurred. Please try again later.");
        return;
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        logError("Database execute error: " . mysqli_stmt_error($stmt));
        renderError("Database error occurred. Please try again later.");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $result = mysqli_stmt_get_result($stmt);
    $users = [];
    
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        // Get order count
        $order_stmt = mysqli_prepare($db, "SELECT COUNT(*) as count FROM users_orders WHERE user_id = ?");
        $order_count = 0;
        if ($order_stmt) {
            mysqli_stmt_bind_param($order_stmt, "i", $row['u_id']);
            mysqli_stmt_execute($order_stmt);
            $order_result = mysqli_stmt_get_result($order_stmt);
            if ($order_result) {
                $order_row = mysqli_fetch_assoc($order_result);
                $order_count = $order_row['count'];
            }
            mysqli_stmt_close($order_stmt);
        }
        
        $users[] = [
            'user_id' => htmlspecialchars((string)$row['user_id']),
            'username' => htmlspecialchars($row['username']),
            'email' => htmlspecialchars($row['email']),
            'phone' => htmlspecialchars($row['phone']),
            'address' => htmlspecialchars($row['address']),
            'city' => htmlspecialchars($row['city']),
            'state' => htmlspecialchars($row['state']),
            'created_at' => htmlspecialchars($row['created_at']),
            'is_active' => htmlspecialchars($row['is_active']),
            'order_count' => $order_count
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    renderAllUsersPage($users);
}

/**
 * Delete user
 */
function handleDeleteUser() {
    global $db;
    
    if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
        renderError("Invalid User ID");
        return;
    }
    
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        $user_id = (int) $_GET['user_id'];
        renderDeleteConfirmPage($user_id);
        return;
    }
    
    $user_id = (int) $_GET['user_id'];
    
    // Start transaction for data integrity
    mysqli_begin_transaction($db);
    
    try {
        // Delete related orders first
        $delete_orders = mysqli_prepare($db, "DELETE FROM users_orders WHERE user_id = ?");
        if ($delete_orders) {
            mysqli_stmt_bind_param($delete_orders, "i", $user_id);
            if (!mysqli_stmt_execute($delete_orders)) {
                throw new Exception("Failed to delete user orders");
            }
            mysqli_stmt_close($delete_orders);
        }
        
        // Delete user
        $stmt = mysqli_prepare($db, "DELETE FROM users WHERE u_id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete user");
            }
            mysqli_stmt_close($stmt);
        }
        
        mysqli_commit($db);
        
        $_SESSION['success_message'] = "User deleted successfully";
        header("Location: all_users.php?action=list");
        exit();
        
    } catch (Exception $e) {
        mysqli_rollback($db);
        logError("Delete user transaction failed: " . $e->getMessage());
        renderError("Failed to delete user. Please try again later.");
    }
}

// ==============================================
// RENDERING FUNCTIONS
// ==============================================

function renderError($message) {
    ob_end_clean();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Sora:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Sora', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .error-container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .error-icon {
            width: 60px;
            height: 60px;
            background: #ff6b6b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            margin: 0 auto 20px;
        }
        
        h4 {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            color: #2d3748;
            margin-bottom: 12px;
            text-align: center;
        }
        
        p {
            color: #718096;
            text-align: center;
            line-height: 1.6;
            margin-bottom: 30px;
            font-size: 15px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            width: 100%;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 15px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
            text-decoration: none;
            color: white;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">✕</div>
        <h4>Oops!</h4>
        <p><?php echo htmlspecialchars($message); ?></p>
        <a href="all_users.php?action=list" class="btn">Back to Users</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderViewUserPage($user) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User: <?php echo $user['username']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Sora:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Sora', sans-serif;
            background: #f8f9fa;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        
        .header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            margin: 0;
        }
        
        .container {
            max-width: 900px;
        }
        
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
        }
        
        .user-details {
            padding: 30px;
        }
        
        .detail-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            font-weight: 600;
            color: #a0aec0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .detail-value {
            font-size: 16px;
            color: #2d3748;
            font-weight: 500;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            width: fit-content;
        }
        
        .status-active {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .status-inactive {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn-primary {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
            text-decoration: none;
            color: white;
        }
        
        .btn-secondary {
            padding: 12px 24px;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            text-decoration: none;
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .detail-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-user"></i> User Profile: <?php echo $user['username']; ?></h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h5 style="margin: 0; font-size: 18px; font-weight: 600;">User Information</h5>
            </div>
            <div class="user-details">
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Username</span>
                        <span class="detail-value"><?php echo $user['username']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><?php echo $user['email']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Phone</span>
                        <span class="detail-value"><?php echo $user['phone']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">City</span>
                        <span class="detail-value"><?php echo $user['city']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">State</span>
                        <span class="detail-value"><?php echo $user['state']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Total Orders</span>
                        <span class="detail-value" style="color: #22c55e; font-size: 20px;"><?php echo $user['order_count']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Address</span>
                        <span class="detail-value"><?php echo $user['address']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Status</span>
                        <?php
                        $is_active = $user['is_active'];
                        $status_class = ($is_active == '1' || $is_active == 'active') ? 'status-active' : 'status-inactive';
                        $status_text = ($is_active == '1' || $is_active == 'active') ? 'Active' : 'Inactive';
                        ?>
                        <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Member Since</span>
                        <span class="detail-value"><?php echo $user['created_at']; ?></span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="all_users.php?action=list" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Users
                    </a>
                    <a href="all_users.php?action=delete&user_id=<?php echo $user['user_id']; ?>" class="btn-primary" style="background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%);">
                        <i class="fas fa-trash"></i> Delete User
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/lib/jquery/jquery.min.js"></script>
    <script src="js/lib/bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
    <?php
    ob_end_flush();
}

function renderAllUsersPage($users) {
    $stats = [
        'total' => count($users),
        'active' => 0,
        'inactive' => 0
    ];
    
    foreach ($users as $user) {
        if ($user['is_active'] == '1' || $user['is_active'] == 'active') {
            $stats['active']++;
        } else {
            $stats['inactive']++;
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Users</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Sora:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Sora', sans-serif;
            background: #f8f9fa;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }
        
        .header h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 36px;
            font-weight: 700;
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            animation: fadeInUp 0.5s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon.total {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-icon.active {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
        }
        
        .stat-icon.inactive {
            background: linear-gradient(135deg, #d32f2f 0%, #c62828 100%);
        }
        
        .stat-content h3 {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
        }
        
        .stat-content p {
            margin: 5px 0 0 0;
            color: #a0aec0;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
            border: none;
        }
        
        .card-header h5 {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 600;
        }
        
        .table-responsive {
            padding: 0;
        }
        
        .table {
            margin: 0;
            font-size: 14px;
        }
        
        .table thead th {
            background: #f8f9fa;
            color: #2d3748;
            font-weight: 600;
            border: none;
            padding: 18px 20px;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            font-family: 'Poppins', sans-serif;
        }
        
        .table tbody td {
            padding: 16px 20px;
            vertical-align: middle;
            border: none;
            border-bottom: 1px solid #e2e8f0;
            color: #4a5568;
        }
        
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .badge {
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .badge-active {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .badge-inactive {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-sm {
            width: 35px;
            height: 35px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-view {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .btn-view:hover {
            background: #1976d2;
            color: white;
        }
        
        .btn-delete {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .btn-delete:hover {
            background: #d32f2f;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .success-message {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
            color: white;
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 24px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table {
                font-size: 12px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 12px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-users"></i> User Management</h1>
        </div>
    </div>
    
    <div class="container">
        <?php if (!empty($_SESSION['success_message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message']); ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['active']; ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon inactive">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['inactive']; ?></h3>
                    <p>Inactive Users</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table"></i> All Users</h5>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>City</th>
                            <th>Orders</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div><i class="fas fa-inbox"></i></div>
                                        <p>No users found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <?php 
                                    $is_active = ($user['is_active'] == '1' || $user['is_active'] == 'active');
                                    $badge_class = $is_active ? 'badge-active' : 'badge-inactive';
                                    $status_text = $is_active ? 'Active' : 'Inactive';
                                ?>
                                <tr>
                                    <td><strong><?php echo $user['username']; ?></strong></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['phone']; ?></td>
                                    <td><?php echo $user['city']; ?></td>
                                    <td><span style="background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 4px; font-weight: 600;"><?php echo $user['order_count']; ?></span></td>
                                    <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></td>
                                    <td><?php echo substr($user['created_at'], 0, 10); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="all_users.php?action=view&user_id=<?php echo $user['user_id']; ?>" class="btn-sm btn-view" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="all_users.php?action=delete&user_id=<?php echo $user['user_id']; ?>" class="btn-sm btn-delete" title="Delete" onclick="return confirm('Are you sure?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="js/lib/jquery/jquery.min.js"></script>
    <script src="js/lib/bootstrap/js/bootstrap.min.js"></script>
</body>
</html>
    <?php
    ob_end_flush();
}

function renderDeleteConfirmPage($user_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete User Confirmation</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Sora:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Sora', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .confirm-container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .warning-icon {
            width: 70px;
            height: 70px;
            background: #fff3e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #f57c00;
            font-size: 36px;
            margin: 0 auto 20px;
        }
        
        h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 12px;
        }
        
        p {
            color: #718096;
            line-height: 1.6;
            margin-bottom: 12px;
            font-size: 15px;
        }
        
        .user-number {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: #d32f2f;
            font-size: 16px;
        }
        
        .danger-text {
            color: #d32f2f;
            margin: 20px 0;
            padding: 12px;
            background: #ffebee;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .confirm-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }
        
        .btn-danger {
            background: #d32f2f;
            color: white;
        }
        
        .btn-danger:hover {
            background: #b71c1c;
            transform: translateY(-2px);
            text-decoration: none;
            color: white;
        }
        
        .btn-cancel {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-cancel:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            text-decoration: none;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="confirm-container">
        <div class="warning-icon">
            <i class="fas fa-exclamation"></i>
        </div>
        
        <h3>Are You Sure?</h3>
        
        <p>You're about to delete user <span class="user-number">ID #<?php echo htmlspecialchars((string)$user_id); ?></span></p>
        
        <div class="danger-text">
            <i class="fas fa-times-circle"></i> This will also delete all their orders. This action cannot be undone.
        </div>
        
        <div class="confirm-actions">
            <a href="all_users.php?action=delete&user_id=<?php echo htmlspecialchars((string)$user_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete User
            </a>
            <a href="all_users.php?action=list" class="btn btn-cancel">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </div>
</body>
</html>
    <?php
    ob_end_flush();
}

ob_end_flush();
?>