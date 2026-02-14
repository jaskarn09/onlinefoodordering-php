<?php
/**
 * Online Food Ordering System - Order Management System (Beautiful UI Version)
 * Single consolidated file with beautiful, modern interface design
 */

ob_start();
session_start();
require_once("../connection/connect.php");

// ==============================================
// SECURITY HELPER FUNCTIONS
// ==============================================

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireLogin() {
    if (empty($_SESSION['user_id']) && empty($_SESSION['adm_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

function isAdmin() {
    return !empty($_SESSION['adm_id']);
}

function logError($message) {
    error_log('[Order Management] ' . $message);
}

function getVal($arr, $key, $default = '') {
    return isset($arr[$key]) ? $arr[$key] : $default;
}

// ==============================================
// ROUTE HANDLING
// ==============================================

requireLogin();

$action = getVal($_GET, 'action', 'list');

switch ($action) {
    case 'view':
        handleViewOrder();
        break;
    case 'list':
        handleListOrders();
        break;
    case 'update':
        handleUpdateOrder();
        break;
    case 'delete':
        handleDeleteOrder();
        break;
    default:
        handleListOrders();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

function handleViewOrder() {
    global $db;
    
    if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
        renderError("Invalid Order ID");
        return;
    }
    
    $order_id = (int) $_GET['order_id'];
    
    $stmt = mysqli_prepare($db, "SELECT * FROM users_orders WHERE order_id = ?");
    
    if (!$stmt) {
        logError("Database prepare error: " . mysqli_error($db));
        renderError("Database error occurred. Please try again later.");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        logError("Database execute error: " . mysqli_stmt_error($stmt));
        renderError("Database error occurred. Please try again later.");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result || mysqli_num_rows($result) == 0) {
        renderError("Order not found!");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $order = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    $restaurant_name = 'N/A';
    $user_name = 'N/A';
    
    if (!empty($order['restaurant_id'])) {
        $rest_stmt = mysqli_prepare($db, "SELECT name FROM restaurant WHERE id = ?");
        if ($rest_stmt) {
            mysqli_stmt_bind_param($rest_stmt, "i", $order['restaurant_id']);
            mysqli_stmt_execute($rest_stmt);
            $rest_result = mysqli_stmt_get_result($rest_stmt);
            if ($rest_result && mysqli_num_rows($rest_result) > 0) {
                $rest_row = mysqli_fetch_assoc($rest_result);
                $restaurant_name = $rest_row['name'];
            }
            mysqli_stmt_close($rest_stmt);
        }
    }
    
    if (!empty($order['user_id'])) {
        $user_stmt = mysqli_prepare($db, "SELECT username FROM users WHERE u_id = ?");
        if ($user_stmt) {
            mysqli_stmt_bind_param($user_stmt, "i", $order['user_id']);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            if ($user_result && mysqli_num_rows($user_result) > 0) {
                $user_row = mysqli_fetch_assoc($user_result);
                $user_name = $user_row['username'];
            }
            mysqli_stmt_close($user_stmt);
        }
    }
    
    $order_data = [];
    foreach ($order as $key => $value) {
        $order_data[$key] = htmlspecialchars((string)$value);
    }
    $order_data['restaurant_name'] = htmlspecialchars($restaurant_name);
    $order_data['user_name'] = htmlspecialchars($user_name);
    
    renderViewOrderPage($order_data);
}

function handleListOrders() {
    global $db;
    
    if (!isAdmin()) {
        renderError("Access denied. Admin privileges required.");
        return;
    }
    
    $stmt = mysqli_prepare($db, "SELECT order_id, user_id, restaurant_id, order_date, delivery_date, price, quantity, status, delivery_address, created_at FROM users_orders ORDER BY order_date DESC");
    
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
    $orders = [];
    
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $restaurant_name = 'N/A';
        if (!empty($row['restaurant_id'])) {
            $rest_stmt = mysqli_prepare($db, "SELECT name FROM restaurant WHERE id = ?");
            if ($rest_stmt) {
                mysqli_stmt_bind_param($rest_stmt, "i", $row['restaurant_id']);
                mysqli_stmt_execute($rest_stmt);
                $rest_result = mysqli_stmt_get_result($rest_stmt);
                if ($rest_result && mysqli_num_rows($rest_result) > 0) {
                    $rest_row = mysqli_fetch_assoc($rest_result);
                    $restaurant_name = $rest_row['name'];
                }
                mysqli_stmt_close($rest_stmt);
            }
        }
        
        $user_name = 'N/A';
        if (!empty($row['user_id'])) {
            $user_stmt = mysqli_prepare($db, "SELECT username FROM users WHERE u_id = ?");
            if ($user_stmt) {
                mysqli_stmt_bind_param($user_stmt, "i", $row['user_id']);
                mysqli_stmt_execute($user_stmt);
                $user_result = mysqli_stmt_get_result($user_stmt);
                if ($user_result && mysqli_num_rows($user_result) > 0) {
                    $user_row = mysqli_fetch_assoc($user_result);
                    $user_name = $user_row['username'];
                }
                mysqli_stmt_close($user_stmt);
            }
        }
        
        $orders[] = [
            'order_id' => htmlspecialchars((string)$row['order_id']),
            'user_id' => htmlspecialchars((string)$row['user_id']),
            'user_name' => htmlspecialchars($user_name),
            'restaurant_id' => htmlspecialchars((string)$row['restaurant_id']),
            'restaurant_name' => htmlspecialchars($restaurant_name),
            'order_date' => htmlspecialchars($row['order_date']),
            'delivery_date' => htmlspecialchars($row['delivery_date']),
            'price' => htmlspecialchars((string)$row['price']),
            'quantity' => htmlspecialchars((string)$row['quantity']),
            'status' => htmlspecialchars($row['status']),
            'delivery_address' => htmlspecialchars($row['delivery_address']),
            'created_at' => htmlspecialchars($row['created_at'])
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    renderAllOrdersPage($orders);
}

function handleUpdateOrder() {
    global $db;
    
    if (!isAdmin()) {
        renderError("Access denied. Admin privileges required.");
        return;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            renderError("Security validation failed. Please try again.");
            return;
        }
        
        if (!isset($_POST['order_id']) || !is_numeric($_POST['order_id'])) {
            renderError("Invalid Order ID");
            return;
        }
        
        $order_id = (int) $_POST['order_id'];
        $status = trim(getVal($_POST, 'status', ''));
        $remark = trim(getVal($_POST, 'remark', ''));
        
        $allowed_statuses = ['pending', 'in process', 'closed', 'rejected', 'delivered', 'cancelled'];
        if (empty($status) || !in_array($status, $allowed_statuses)) {
            renderError("Invalid status selected");
            return;
        }
        
        if (empty($remark) || strlen($remark) > 1000) {
            renderError("Remark is required and must be less than 1000 characters");
            return;
        }
        
        $stmt_remark = mysqli_prepare($db, "INSERT INTO remark (frm_id, status, remark) VALUES (?, ?, ?)");
        if ($stmt_remark) {
            mysqli_stmt_bind_param($stmt_remark, "iss", $order_id, $status, $remark);
            if (!mysqli_stmt_execute($stmt_remark)) {
                logError("Remark insert failed: " . mysqli_stmt_error($stmt_remark));
            }
            mysqli_stmt_close($stmt_remark);
        }
        
        $stmt_update = mysqli_prepare($db, "UPDATE users_orders SET status = ?, updated_at = NOW() WHERE order_id = ?");
        if ($stmt_update) {
            mysqli_stmt_bind_param($stmt_update, "si", $status, $order_id);
            if (!mysqli_stmt_execute($stmt_update)) {
                logError("Order update failed: " . mysqli_stmt_error($stmt_update));
                renderError("Failed to update order. Please try again later.");
                mysqli_stmt_close($stmt_update);
                return;
            }
            mysqli_stmt_close($stmt_update);
        }
        
        $_SESSION['success_message'] = "Order updated successfully";
        header("Location: orders_management.php?action=list");
        exit();
    }
    
    if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
        renderError("Invalid Order ID");
        return;
    }
    
    $order_id = (int) $_GET['order_id'];
    renderUpdateOrderPage($order_id);
}

function handleDeleteOrder() {
    global $db;
    
    if (!isAdmin()) {
        renderError("Access denied. Admin privileges required.");
        return;
    }
    
    if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
        renderError("Invalid Order ID");
        return;
    }
    
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        $order_id = (int) $_GET['order_id'];
        renderDeleteConfirmPage($order_id);
        return;
    }
    
    $order_id = (int) $_GET['order_id'];
    
    $stmt = mysqli_prepare($db, "DELETE FROM users_orders WHERE order_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        if (!mysqli_stmt_execute($stmt)) {
            logError("Delete failed: " . mysqli_stmt_error($stmt));
            renderError("Failed to delete order. Please try again later.");
            mysqli_stmt_close($stmt);
            return;
        }
        mysqli_stmt_close($stmt);
    }
    
    $_SESSION['success_message'] = "Order deleted successfully";
    header("Location: orders_management.php?action=list");
    exit();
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
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">✕</div>
        <h4>Oops!</h4>
        <p><?php echo htmlspecialchars($message); ?></p>
        <a href="orders_management.php?action=list" class="btn">Back to Orders</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderViewOrderPage($order) {
    $csrf_token = generateCSRFToken();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order #<?php echo $order['order_id']; ?> Details</title>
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
        
        .order-details {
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
        
        .status-pending {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .status-process {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .status-delivered {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .status-cancelled {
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-receipt"></i> Order #<?php echo $order['order_id']; ?> Details</h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h5 style="margin: 0; font-size: 18px; font-weight: 600;">Order Information</h5>
            </div>
            <div class="order-details">
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Customer Name</span>
                        <span class="detail-value"><?php echo $order['user_name']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Restaurant</span>
                        <span class="detail-value"><?php echo $order['restaurant_name']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Quantity</span>
                        <span class="detail-value"><?php echo $order['quantity']; ?> items</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Total Price</span>
                        <span class="detail-value" style="color: #22c55e; font-size: 20px;">$<?php echo $order['price']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Order Date</span>
                        <span class="detail-value"><?php echo $order['order_date']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Delivery Date</span>
                        <span class="detail-value"><?php echo !empty($order['delivery_date']) ? $order['delivery_date'] : 'Pending'; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Delivery Address</span>
                        <span class="detail-value"><?php echo $order['delivery_address']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Status</span>
                        <?php
                        $status = strtolower($order['status']);
                        $status_class = 'status-pending';
                        if (strpos($status, 'process') !== false) {
                            $status_class = 'status-process';
                        } elseif (strpos($status, 'closed') !== false || strpos($status, 'delivered') !== false) {
                            $status_class = 'status-delivered';
                        } elseif (strpos($status, 'reject') !== false || strpos($status, 'cancel') !== false) {
                            $status_class = 'status-cancelled';
                        }
                        ?>
                        <span class="status-badge <?php echo $status_class; ?>"><?php echo ucfirst($order['status']); ?></span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="orders_management.php?action=list" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                    <a href="orders_management.php?action=update&order_id=<?php echo $order['order_id']; ?>" class="btn-primary">
                        <i class="fas fa-edit"></i> Update Status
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

function renderAllOrdersPage($orders) {
    $csrf_token = generateCSRFToken();
    $stats = [
        'total' => count($orders),
        'pending' => 0,
        'processing' => 0,
        'delivered' => 0,
        'cancelled' => 0
    ];
    
    foreach ($orders as $order) {
        $status = strtolower($order['status']);
        if (strpos($status, 'process') !== false) {
            $stats['processing']++;
        } elseif (strpos($status, 'closed') !== false || strpos($status, 'delivered') !== false) {
            $stats['delivered']++;
        } elseif (strpos($status, 'reject') !== false || strpos($status, 'cancel') !== false) {
            $stats['cancelled']++;
        } else {
            $stats['pending']++;
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Orders</title>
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
        
        .stat-icon.pending {
            background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
        }
        
        .stat-icon.processing {
            background: linear-gradient(135deg, #f57c00 0%, #e65100 100%);
        }
        
        .stat-icon.delivered {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
        }
        
        .stat-icon.cancelled {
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
        
        .badge-pending {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-processing {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .badge-delivered {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .badge-cancelled {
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
        
        .btn-edit {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .btn-edit:hover {
            background: #388e3c;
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
            <h1><i class="fas fa-shopping-bag"></i> Order Management</h1>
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
                    <i class="fas fa-list"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-hourglass-start"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon processing">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['processing']; ?></h3>
                    <p>Processing</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon delivered">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['delivered']; ?></h3>
                    <p>Delivered</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon cancelled">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['cancelled']; ?></h3>
                    <p>Cancelled</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table"></i> All Orders</h5>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Restaurant</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Order Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div><i class="fas fa-inbox"></i></div>
                                        <p>No orders found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <?php 
                                    $status = strtolower($order['status']);
                                    $badge_class = 'badge-pending';
                                    if (strpos($status, 'process') !== false) {
                                        $badge_class = 'badge-processing';
                                    } elseif (strpos($status, 'closed') !== false || strpos($status, 'delivered') !== false) {
                                        $badge_class = 'badge-delivered';
                                    } elseif (strpos($status, 'reject') !== false || strpos($status, 'cancel') !== false) {
                                        $badge_class = 'badge-cancelled';
                                    }
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                                    <td><?php echo $order['user_name']; ?></td>
                                    <td><?php echo $order['restaurant_name']; ?></td>
                                    <td><?php echo $order['quantity']; ?></td>
                                    <td><strong>$<?php echo $order['price']; ?></strong></td>
                                    <td><?php echo substr($order['order_date'], 0, 10); ?></td>
                                    <td><span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="orders_management.php?action=view&order_id=<?php echo $order['order_id']; ?>" class="btn-sm btn-view" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="orders_management.php?action=update&order_id=<?php echo $order['order_id']; ?>" class="btn-sm btn-edit" title="Update">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="orders_management.php?action=delete&order_id=<?php echo $order['order_id']; ?>" class="btn-sm btn-delete" title="Delete" onclick="return confirm('Are you sure?');">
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

function renderUpdateOrderPage($order_id) {
    $csrf_token = generateCSRFToken();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update Order Status</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .form-container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            max-width: 600px;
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
        
        h3 {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 10px;
            display: block;
            font-size: 14px;
        }
        
        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 14px;
            font-family: 'Sora', sans-serif;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-control:disabled {
            background: #f8f9fa;
            color: #a0aec0;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            flex: 1;
            min-width: 150px;
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-secondary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h3><i class="fas fa-edit"></i> Update Order Status</h3>
        
        <form method="post" action="orders_management.php?action=update">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars((string)$order_id); ?>">
            
            <div class="form-group">
                <label for="order_id_display">Order ID</label>
                <input type="text" class="form-control" id="order_id_display" value="<?php echo htmlspecialchars((string)$order_id); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label for="status">Select Status *</label>
                <select name="status" id="status" class="form-control" required>
                    <option value="">-- Choose Status --</option>
                    <option value="pending">Pending</option>
                    <option value="in process">In Process</option>
                    <option value="closed">Delivered</option>
                    <option value="rejected">Cancelled</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="remark">Remark/Message *</label>
                <textarea name="remark" id="remark" class="form-control" placeholder="Enter your message..." required maxlength="1000"></textarea>
                <small style="color: #a0aec0; margin-top: 5px; display: block;">Maximum 1000 characters</small>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Order
                </button>
                <button type="button" class="btn btn-secondary" onclick="window.history.back();">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</body>
</html>
    <?php
    ob_end_flush();
}

function renderDeleteConfirmPage($order_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Order Confirmation</title>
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
        
        .order-number {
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
        
        <p>You're about to delete order <span class="order-number">#<?php echo htmlspecialchars((string)$order_id); ?></span></p>
        
        <div class="danger-text">
            <i class="fas fa-times-circle"></i> This action cannot be undone
        </div>
        
        <div class="confirm-actions">
            <a href="orders_management.php?action=delete&order_id=<?php echo htmlspecialchars((string)$order_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete Order
            </a>
            <a href="orders_management.php?action=list" class="btn btn-cancel">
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