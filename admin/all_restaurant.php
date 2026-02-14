<?php
/**
 * Online Food Ordering System - Restaurant Management System
 * Beautiful, secure restaurant management interface with modern design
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
    error_log('[Restaurant Management] ' . $message);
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
        handleViewRestaurant();
        break;
    case 'list':
        handleListRestaurants();
        break;
    case 'delete':
        handleDeleteRestaurant();
        break;
    default:
        handleListRestaurants();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

/**
 * View single restaurant details
 */
function handleViewRestaurant() {
    global $db;
    
    if (!isset($_GET['restaurant_id']) || !is_numeric($_GET['restaurant_id'])) {
        renderError("Invalid Restaurant ID");
        return;
    }
    
    $restaurant_id = (int) $_GET['restaurant_id'];
    
    $stmt = mysqli_prepare($db, "SELECT * FROM restaurant WHERE rs_id = ?");
    
    if (!$stmt) {
        logError("Database prepare error: " . mysqli_error($db));
        renderError("Database error occurred. Please try again later.");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        logError("Database execute error: " . mysqli_stmt_error($stmt));
        renderError("Database error occurred. Please try again later.");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result || mysqli_num_rows($result) == 0) {
        renderError("Restaurant not found!");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $restaurant = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    // Get category name
    $category_name = 'N/A';
    if (!empty($restaurant['c_id'])) {
        $cat_stmt = mysqli_prepare($db, "SELECT c_name FROM res_category WHERE c_id = ?");
        if ($cat_stmt) {
            mysqli_stmt_bind_param($cat_stmt, "i", $restaurant['c_id']);
            mysqli_stmt_execute($cat_stmt);
            $cat_result = mysqli_stmt_get_result($cat_stmt);
            if ($cat_result && mysqli_num_rows($cat_result) > 0) {
                $cat_row = mysqli_fetch_assoc($cat_result);
                $category_name = $cat_row['c_name'];
            }
            mysqli_stmt_close($cat_stmt);
        }
    }
    
    // Get menu count
    $menu_count = 0;
    $menu_stmt = mysqli_prepare($db, "SELECT COUNT(*) as count FROM dishes WHERE rs_id = ?");
    if ($menu_stmt) {
        mysqli_stmt_bind_param($menu_stmt, "i", $restaurant_id);
        mysqli_stmt_execute($menu_stmt);
        $menu_result = mysqli_stmt_get_result($menu_stmt);
        if ($menu_result) {
            $menu_row = mysqli_fetch_assoc($menu_result);
            $menu_count = $menu_row['count'];
        }
        mysqli_stmt_close($menu_stmt);
    }
    
    // Sanitize output
    $restaurant_data = [];
    foreach ($restaurant as $key => $value) {
        $restaurant_data[$key] = htmlspecialchars((string)$value);
    }
    $restaurant_data['category_name'] = htmlspecialchars($category_name);
    $restaurant_data['menu_count'] = $menu_count;
    
    renderViewRestaurantPage($restaurant_data);
}

/**
 * List all restaurants
 */
function handleListRestaurants() {
    global $db;
    
    $stmt = mysqli_prepare($db, "SELECT rs_id, c_id, title, email, phone, url, o_hr, c_hr, o_days, address, image, date FROM restaurant ORDER BY date DESC");
    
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
    $restaurants = [];
    
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        // Get category name
        $category_name = 'N/A';
        if (!empty($row['c_id'])) {
            $cat_stmt = mysqli_prepare($db, "SELECT c_name FROM res_category WHERE c_id = ?");
            if ($cat_stmt) {
                mysqli_stmt_bind_param($cat_stmt, "i", $row['c_id']);
                mysqli_stmt_execute($cat_stmt);
                $cat_result = mysqli_stmt_get_result($cat_stmt);
                if ($cat_result && mysqli_num_rows($cat_result) > 0) {
                    $cat_row = mysqli_fetch_assoc($cat_result);
                    $category_name = $cat_row['c_name'];
                }
                mysqli_stmt_close($cat_stmt);
            }
        }
        
        // Get menu count
        $menu_count = 0;
        $menu_stmt = mysqli_prepare($db, "SELECT COUNT(*) as count FROM dishes WHERE rs_id = ?");
        if ($menu_stmt) {
            mysqli_stmt_bind_param($menu_stmt, "i", $row['rs_id']);
            mysqli_stmt_execute($menu_stmt);
            $menu_result = mysqli_stmt_get_result($menu_stmt);
            if ($menu_result) {
                $menu_row = mysqli_fetch_assoc($menu_result);
                $menu_count = $menu_row['count'];
            }
            mysqli_stmt_close($menu_stmt);
        }
        
        $restaurants[] = [
            'rs_id' => htmlspecialchars((string)$row['rs_id']),
            'c_id' => htmlspecialchars((string)$row['c_id']),
            'category_name' => htmlspecialchars($category_name),
            'title' => htmlspecialchars($row['title']),
            'email' => htmlspecialchars($row['email']),
            'phone' => htmlspecialchars($row['phone']),
            'url' => htmlspecialchars($row['url']),
            'o_hr' => htmlspecialchars($row['o_hr']),
            'c_hr' => htmlspecialchars($row['c_hr']),
            'o_days' => htmlspecialchars($row['o_days']),
            'address' => htmlspecialchars($row['address']),
            'image' => htmlspecialchars($row['image']),
            'date' => htmlspecialchars($row['date']),
            'menu_count' => $menu_count
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    renderAllRestaurantsPage($restaurants);
}

/**
 * Delete restaurant
 */
function handleDeleteRestaurant() {
    global $db;
    
    if (!isset($_GET['restaurant_id']) || !is_numeric($_GET['restaurant_id'])) {
        renderError("Invalid Restaurant ID");
        return;
    }
    
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        $restaurant_id = (int) $_GET['restaurant_id'];
        renderDeleteConfirmPage($restaurant_id);
        return;
    }
    
    $restaurant_id = (int) $_GET['restaurant_id'];
    
    // Start transaction for data integrity
    mysqli_begin_transaction($db);
    
    try {
        // Delete related dishes first
        $delete_dishes = mysqli_prepare($db, "DELETE FROM dishes WHERE rs_id = ?");
        if ($delete_dishes) {
            mysqli_stmt_bind_param($delete_dishes, "i", $restaurant_id);
            if (!mysqli_stmt_execute($delete_dishes)) {
                throw new Exception("Failed to delete restaurant dishes");
            }
            mysqli_stmt_close($delete_dishes);
        }
        
        // Delete restaurant
        $stmt = mysqli_prepare($db, "DELETE FROM restaurant WHERE rs_id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete restaurant");
            }
            mysqli_stmt_close($stmt);
        }
        
        mysqli_commit($db);
        
        $_SESSION['success_message'] = "Restaurant deleted successfully";
        header("Location: all_restaurant.php?action=list");
        exit();
        
    } catch (Exception $e) {
        mysqli_rollback($db);
        logError("Delete restaurant transaction failed: " . $e->getMessage());
        renderError("Failed to delete restaurant. Please try again later.");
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
        <a href="all_restaurant.php?action=list" class="btn">Back to Restaurants</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderViewRestaurantPage($restaurant) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restaurant: <?php echo $restaurant['title']; ?></title>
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
        
        .restaurant-details {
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
        
        .restaurant-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 20px;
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
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-utensils"></i> <?php echo $restaurant['title']; ?></h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h5 style="margin: 0; font-size: 18px; font-weight: 600;">Restaurant Information</h5>
            </div>
            <div class="restaurant-details">
                <img src="Res_img/<?php echo $restaurant['image']; ?>" alt="<?php echo $restaurant['title']; ?>" class="restaurant-image">
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Category</span>
                        <span class="detail-value"><?php echo $restaurant['category_name']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><?php echo $restaurant['email']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Phone</span>
                        <span class="detail-value"><?php echo $restaurant['phone']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Website</span>
                        <span class="detail-value"><a href="<?php echo $restaurant['url']; ?>" target="_blank"><?php echo $restaurant['url']; ?></a></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Opening Hours</span>
                        <span class="detail-value"><?php echo $restaurant['o_hr']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Closing Hours</span>
                        <span class="detail-value"><?php echo $restaurant['c_hr']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item">
                        <span class="detail-label">Operating Days</span>
                        <span class="detail-value"><?php echo $restaurant['o_days']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Total Menu Items</span>
                        <span class="detail-value" style="color: #22c55e; font-size: 20px;"><?php echo $restaurant['menu_count']; ?></span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <span class="detail-label">Address</span>
                        <span class="detail-value"><?php echo $restaurant['address']; ?></span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="all_restaurant.php?action=list" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Restaurants
                    </a>
                    <a href="update_restaurant.php?res_upd=<?php echo $restaurant['rs_id']; ?>" class="btn-primary">
                        <i class="fas fa-edit"></i> Edit Restaurant
                    </a>
                    <a href="all_restaurant.php?action=delete&restaurant_id=<?php echo $restaurant['rs_id']; ?>" class="btn-primary" style="background: linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%);">
                        <i class="fas fa-trash"></i> Delete Restaurant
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

function renderAllRestaurantsPage($restaurants) {
    $stats = [
        'total' => count($restaurants),
        'categories' => []
    ];
    
    foreach ($restaurants as $restaurant) {
        $cat = $restaurant['category_name'];
        if (!isset($stats['categories'][$cat])) {
            $stats['categories'][$cat] = 0;
        }
        $stats['categories'][$cat]++;
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Restaurants</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            overflow-x: auto;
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
        
        .restaurant-image {
            width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 6px;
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
            
            .table {
                font-size: 12px;
            }
            
            .table thead th,
            .table tbody td {
                padding: 12px 10px;
            }
            
            .restaurant-image {
                width: 70px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-utensils"></i> Restaurant Management</h1>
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
                <div class="stat-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Restaurants</p>
                </div>
            </div>
            
            <?php foreach (array_slice($stats['categories'], 0, 3) as $category => $count): ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $count; ?></h3>
                        <p><?php echo htmlspecialchars($category); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table"></i> All Restaurants</h5>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Restaurant Name</th>
                            <th>Category</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Hours</th>
                            <th>Image</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($restaurants)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <div><i class="fas fa-inbox"></i></div>
                                        <p>No restaurants found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($restaurants as $restaurant): ?>
                                <tr>
                                    <td><strong><?php echo $restaurant['title']; ?></strong></td>
                                    <td><?php echo $restaurant['category_name']; ?></td>
                                    <td><?php echo $restaurant['email']; ?></td>
                                    <td><?php echo $restaurant['phone']; ?></td>
                                    <td>
                                        <small>
                                            <div><strong><?php echo $restaurant['o_hr']; ?></strong> - <?php echo $restaurant['c_hr']; ?></div>
                                            <div style="color: #a0aec0;"><?php echo $restaurant['o_days']; ?></div>
                                        </small>
                                    </td>
                                    <td>
                                        <img src="Res_img/<?php echo $restaurant['image']; ?>" alt="<?php echo $restaurant['title']; ?>" class="restaurant-image">
                                    </td>
                                    <td><?php echo substr($restaurant['date'], 0, 10); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="all_restaurant.php?action=view&restaurant_id=<?php echo $restaurant['rs_id']; ?>" class="btn-sm btn-view" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="update_restaurant.php?res_upd=<?php echo $restaurant['rs_id']; ?>" class="btn-sm btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="all_restaurant.php?action=delete&restaurant_id=<?php echo $restaurant['rs_id']; ?>" class="btn-sm btn-delete" title="Delete" onclick="return confirm('Are you sure?');">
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

function renderDeleteConfirmPage($restaurant_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Restaurant Confirmation</title>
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
        
        .restaurant-id {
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
        
        <p>You're about to delete restaurant <span class="restaurant-id">ID #<?php echo htmlspecialchars((string)$restaurant_id); ?></span></p>
        
        <div class="danger-text">
            <i class="fas fa-times-circle"></i> This will also delete all menu items. This action cannot be undone.
        </div>
        
        <div class="confirm-actions">
            <a href="all_restaurant.php?action=delete&restaurant_id=<?php echo htmlspecialchars((string)$restaurant_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete Restaurant
            </a>
            <a href="all_restaurant.php?action=list" class="btn btn-cancel">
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