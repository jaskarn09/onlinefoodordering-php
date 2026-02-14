<?php
/**
 * Online Food Ordering System - Category Management System
 * Beautiful, secure category add/update interface with modern design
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
    error_log('[Category Management] ' . $message);
}

function getVal($arr, $key, $default = '') {
    return isset($arr[$key]) ? $arr[$key] : $default;
}

// ==============================================
// ROUTE HANDLING
// ==============================================

requireAdminLogin();

$action = getVal($_GET, 'action', 'list');
$category_id = getVal($_GET, 'category_id', 0);

switch ($action) {
    case 'add':
        handleAddCategory();
        break;
    case 'update':
        handleUpdateCategory();
        break;
    case 'delete':
        handleDeleteCategory();
        break;
    case 'list':
        handleListCategories();
        break;
    default:
        handleListCategories();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

/**
 * Handle add category
 */
function handleAddCategory() {
    global $db;
    
    $error = '';
    $success = '';
    $form_data = [];
    
    if (isset($_POST['submit'])) {
        $error = validateCategoryForm($_POST);
        
        if (empty($error)) {
            $c_name = trim($_POST['c_name']);
            
            $stmt = mysqli_prepare($db, "INSERT INTO res_category (c_name) VALUES (?)");
            
            if (!$stmt) {
                logError("Database prepare error: " . mysqli_error($db));
                $error = 'Database error occurred. Please try again later.';
            } else {
                mysqli_stmt_bind_param($stmt, "s", $c_name);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Category added successfully!';
                    $form_data = [];
                } else {
                    logError("Insert failed: " . mysqli_stmt_error($stmt));
                    $error = 'Failed to add category. Please try again.';
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderCategoryForm('add', $error, $success, $form_data);
}

/**
 * Handle update category
 */
function handleUpdateCategory() {
    global $db;
    
    if (!isset($_GET['category_id']) || !is_numeric($_GET['category_id'])) {
        renderError("Invalid Category ID");
        return;
    }
    
    $category_id = (int) $_GET['category_id'];
    
    // Fetch existing category
    $stmt = mysqli_prepare($db, "SELECT * FROM res_category WHERE c_id = ?");
    if (!$stmt) {
        renderError("Database error occurred");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        renderError("Category not found");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $category = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    $error = '';
    $success = '';
    $form_data = $category;
    
    if (isset($_POST['submit'])) {
        $error = validateCategoryForm($_POST);
        
        if (empty($error)) {
            $c_name = trim($_POST['c_name']);
            
            $stmt = mysqli_prepare($db, "UPDATE res_category SET c_name = ? WHERE c_id = ?");
            
            if (!$stmt) {
                logError("Database prepare error: " . mysqli_error($db));
                $error = 'Database error occurred. Please try again later.';
            } else {
                mysqli_stmt_bind_param($stmt, "si", $c_name, $category_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Category updated successfully!';
                    $form_data = array_merge($category, $_POST);
                } else {
                    logError("Update failed: " . mysqli_stmt_error($stmt));
                    $error = 'Failed to update category. Please try again.';
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderCategoryForm('update', $error, $success, $form_data, $category_id);
}

/**
 * Handle list categories
 */
function handleListCategories() {
    global $db;
    
    $stmt = mysqli_prepare($db, "SELECT c_id, c_name FROM res_category ORDER BY c_name ASC");
    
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
    $categories = [];
    
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        // Get restaurant count for this category
        $count_stmt = mysqli_prepare($db, "SELECT COUNT(*) as count FROM restaurant WHERE c_id = ?");
        $rest_count = 0;
        if ($count_stmt) {
            mysqli_stmt_bind_param($count_stmt, "i", $row['c_id']);
            mysqli_stmt_execute($count_stmt);
            $count_result = mysqli_stmt_get_result($count_stmt);
            if ($count_result) {
                $count_row = mysqli_fetch_assoc($count_result);
                $rest_count = $count_row['count'];
            }
            mysqli_stmt_close($count_stmt);
        }
        
        $categories[] = [
            'c_id' => htmlspecialchars((string)$row['c_id']),
            'c_name' => htmlspecialchars($row['c_name']),
            'restaurant_count' => $rest_count
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    renderCategoriesListPage($categories);
}

/**
 * Handle delete category
 */
function handleDeleteCategory() {
    global $db;
    
    if (!isset($_GET['category_id']) || !is_numeric($_GET['category_id'])) {
        renderError("Invalid Category ID");
        return;
    }
    
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        $category_id = (int) $_GET['category_id'];
        renderDeleteConfirmPage($category_id);
        return;
    }
    
    $category_id = (int) $_GET['category_id'];
    
    // Start transaction
    mysqli_begin_transaction($db);
    
    try {
        // Get restaurants with this category
        $get_rests = mysqli_prepare($db, "SELECT rs_id FROM restaurant WHERE c_id = ?");
        if ($get_rests) {
            mysqli_stmt_bind_param($get_rests, "i", $category_id);
            mysqli_stmt_execute($get_rests);
            $rest_result = mysqli_stmt_get_result($get_rests);
            
            while ($rest_row = mysqli_fetch_assoc($rest_result)) {
                // Delete dishes for each restaurant
                $del_dishes = mysqli_prepare($db, "DELETE FROM dishes WHERE rs_id = ?");
                if ($del_dishes) {
                    mysqli_stmt_bind_param($del_dishes, "i", $rest_row['rs_id']);
                    mysqli_stmt_execute($del_dishes);
                    mysqli_stmt_close($del_dishes);
                }
            }
            mysqli_stmt_close($get_rests);
        }
        
        // Delete restaurants with this category
        $delete_rests = mysqli_prepare($db, "DELETE FROM restaurant WHERE c_id = ?");
        if ($delete_rests) {
            mysqli_stmt_bind_param($delete_rests, "i", $category_id);
            if (!mysqli_stmt_execute($delete_rests)) {
                throw new Exception("Failed to delete restaurants");
            }
            mysqli_stmt_close($delete_rests);
        }
        
        // Delete category
        $stmt = mysqli_prepare($db, "DELETE FROM res_category WHERE c_id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $category_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to delete category");
            }
            mysqli_stmt_close($stmt);
        }
        
        mysqli_commit($db);
        
        $_SESSION['success_message'] = "Category deleted successfully";
        header("Location: category_management.php?action=list");
        exit();
        
    } catch (Exception $e) {
        mysqli_rollback($db);
        logError("Delete transaction failed: " . $e->getMessage());
        renderError("Failed to delete category. Please try again later.");
    }
}

// ==============================================
// HELPER FUNCTIONS
// ==============================================

/**
 * Validate category form
 */
function validateCategoryForm($post) {
    if (empty($post['c_name'])) {
        return 'Category name is required!';
    }
    
    $c_name = trim($post['c_name']);
    
    if (strlen($c_name) < 2 || strlen($c_name) > 100) {
        return 'Category name must be between 2 and 100 characters!';
    }
    
    return '';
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
        <a href="category_management.php?action=list" class="btn">Back to Categories</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderCategoryForm($mode, $error, $success, $form_data = [], $category_id = 0) {
    $defaults = [
        'c_name' => ''
    ];
    
    $form_data = array_merge($defaults, $form_data);
    $page_title = ($mode === 'add') ? 'Add Category' : 'Update Category';
    $page_icon = ($mode === 'add') ? 'fa-plus-circle' : 'fa-edit';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($page_title); ?></title>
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
            max-width: 700px;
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
        
        .card-header h5 {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 600;
        }
        
        .form-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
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
        
        .alert {
            border: none;
            border-radius: 8px;
            padding: 16px 20px;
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
        
        .alert-danger {
            background: #ffebee;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #388e3c;
            border-left: 4px solid #388e3c;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn-submit {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-cancel {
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
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }
        
        .btn-cancel:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas <?php echo $page_icon; ?>"></i> <?php echo htmlspecialchars($page_title); ?></h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-folder"></i> Category Information</h5>
            </div>
            <div class="form-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="post">
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="c_name" class="form-control" value="<?php echo htmlspecialchars($form_data['c_name']); ?>" placeholder="e.g., Italian, Chinese, Fast Food" required maxlength="100">
                        <small class="form-text text-muted">Enter a descriptive category name (2-100 characters)</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Save Category
                        </button>
                        <a href="category_management.php?action=list" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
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

function renderCategoriesListPage($categories) {
    $stats = [
        'total' => count($categories),
        'empty' => 0
    ];
    
    foreach ($categories as $category) {
        if ($category['restaurant_count'] == 0) {
            $stats['empty']++;
        }
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Categories</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h5 {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 600;
        }
        
        .btn-add {
            padding: 10px 20px;
            background: white;
            color: #667eea;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-add:hover {
            background: #f0f0ff;
            transform: translateY(-2px);
            text-decoration: none;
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
        
        .badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 12px;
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
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas fa-folder-open"></i> Category Management</h1>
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
                    <i class="fas fa-folder"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Categories</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['empty']; ?></h3>
                    <p>Empty Categories</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table"></i> All Categories</h5>
                <a href="category_management.php?action=add" class="btn-add">
                    <i class="fas fa-plus"></i> Add Category
                </a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Restaurants</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">
                                        <div><i class="fas fa-inbox"></i></div>
                                        <p>No categories found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><strong><?php echo $category['c_name']; ?></strong></td>
                                    <td><span class="badge"><?php echo $category['restaurant_count']; ?></span></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="category_management.php?action=update&category_id=<?php echo $category['c_id']; ?>" class="btn-sm btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="category_management.php?action=delete&category_id=<?php echo $category['c_id']; ?>" class="btn-sm btn-delete" title="Delete" onclick="return confirm('Are you sure?');">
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

function renderDeleteConfirmPage($category_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Category</title>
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
        
        .category-id {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            color: #d32f2f;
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
        
        <p>You're about to delete category <span class="category-id">ID #<?php echo htmlspecialchars((string)$category_id); ?></span></p>
        
        <div class="danger-text">
            <i class="fas fa-times-circle"></i> This will also delete all restaurants and menu items in this category. This action cannot be undone.
        </div>
        
        <div class="confirm-actions">
            <a href="category_management.php?action=delete&category_id=<?php echo htmlspecialchars((string)$category_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete Category
            </a>
            <a href="category_management.php?action=list" class="btn btn-cancel">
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