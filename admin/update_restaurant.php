<?php
/**
 * Online Food Ordering System - Restaurant Management System
 * Beautiful, secure restaurant add/update/delete interface with modern design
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

// File upload configuration
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
$max_file_size = 1024000; // 1MB in bytes
$upload_dir = __DIR__ . '/Res_img/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ==============================================
// ROUTE HANDLING
// ==============================================

requireAdminLogin();

$action = getVal($_GET, 'action', 'add');
$restaurant_id = getVal($_GET, 'restaurant_id', 0);

switch ($action) {
    case 'add':
        handleAddRestaurant();
        break;
    case 'update':
        handleUpdateRestaurant();
        break;
    case 'delete':
        handleDeleteRestaurant();
        break;
    default:
        handleAddRestaurant();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

/**
 * Handle add restaurant
 */
function handleAddRestaurant() {
    global $db, $upload_dir, $allowed_extensions, $max_file_size;
    
    $error = '';
    $success = '';
    $form_data = [];
    
    if (isset($_POST['submit'])) {
        $error = validateRestaurantForm($_POST);
        
        if (empty($error)) {
            // Sanitize input
            $c_id = (int) $_POST['c_name'];
            $title = trim($_POST['res_name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $url = trim($_POST['url']);
            $o_hr = trim($_POST['o_hr']);
            $c_hr = trim($_POST['c_hr']);
            $o_days = trim($_POST['o_days']);
            $address = trim($_POST['address']);
            
            $image = '';
            
            // Handle file upload
            if (isset($_FILES['file']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
                $upload_error = handleFileUpload($_FILES['file']);
                if ($upload_error) {
                    $error = $upload_error;
                } else {
                    $image = $_FILES['file']['name'];
                }
            }
            
            if (empty($error)) {
                $stmt = mysqli_prepare($db, "INSERT INTO restaurant (c_id, title, email, phone, url, o_hr, c_hr, o_days, address, image, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                
                if (!$stmt) {
                    logError("Database prepare error: " . mysqli_error($db));
                    $error = 'Database error occurred. Please try again later.';
                } else {
                    mysqli_stmt_bind_param($stmt, "isssssssss", $c_id, $title, $email, $phone, $url, $o_hr, $c_hr, $o_days, $address, $image);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Restaurant added successfully!';
                        $form_data = [];
                    } else {
                        logError("Insert failed: " . mysqli_stmt_error($stmt));
                        $error = 'Failed to add restaurant. Please try again.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderRestaurantForm('add', $error, $success, $form_data);
}

/**
 * Handle update restaurant
 */
function handleUpdateRestaurant() {
    global $db, $upload_dir, $allowed_extensions, $max_file_size;
    
    if (!isset($_GET['restaurant_id']) || !is_numeric($_GET['restaurant_id'])) {
        renderError("Invalid Restaurant ID");
        return;
    }
    
    $restaurant_id = (int) $_GET['restaurant_id'];
    
    // Fetch existing restaurant
    $stmt = mysqli_prepare($db, "SELECT * FROM restaurant WHERE rs_id = ?");
    if (!$stmt) {
        renderError("Database error occurred");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        renderError("Restaurant not found");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $restaurant = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    $error = '';
    $success = '';
    $form_data = $restaurant;
    
    if (isset($_POST['submit'])) {
        $error = validateRestaurantForm($_POST);
        
        if (empty($error)) {
            // Sanitize input
            $c_id = (int) $_POST['c_name'];
            $title = trim($_POST['res_name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $url = trim($_POST['url']);
            $o_hr = trim($_POST['o_hr']);
            $c_hr = trim($_POST['c_hr']);
            $o_days = trim($_POST['o_days']);
            $address = trim($_POST['address']);
            
            $image = $restaurant['image']; // Keep existing image by default
            
            // Handle file upload if provided
            if (isset($_FILES['file']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
                $upload_error = handleFileUpload($_FILES['file']);
                if ($upload_error) {
                    $error = $upload_error;
                } else {
                    $image = $_FILES['file']['name'];
                }
            }
            
            if (empty($error)) {
                $stmt = mysqli_prepare($db, "UPDATE restaurant SET c_id = ?, title = ?, email = ?, phone = ?, url = ?, o_hr = ?, c_hr = ?, o_days = ?, address = ?, image = ? WHERE rs_id = ?");
                
                if (!$stmt) {
                    logError("Database prepare error: " . mysqli_error($db));
                    $error = 'Database error occurred. Please try again later.';
                } else {
                    mysqli_stmt_bind_param($stmt, "issssssssi", $c_id, $title, $email, $phone, $url, $o_hr, $c_hr, $o_days, $address, $image, $restaurant_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Restaurant updated successfully!';
                        $form_data = array_merge($restaurant, $_POST);
                    } else {
                        logError("Update failed: " . mysqli_stmt_error($stmt));
                        $error = 'Failed to update restaurant. Please try again.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderRestaurantForm('update', $error, $success, $form_data, $restaurant_id);
}

/**
 * Handle delete restaurant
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
    
    // Start transaction
    mysqli_begin_transaction($db);
    
    try {
        // Delete related dishes
        $delete_dishes = mysqli_prepare($db, "DELETE FROM dishes WHERE rs_id = ?");
        if ($delete_dishes) {
            mysqli_stmt_bind_param($delete_dishes, "i", $restaurant_id);
            if (!mysqli_stmt_execute($delete_dishes)) {
                throw new Exception("Failed to delete dishes");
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
        header("Location: all_restaurant.php");
        exit();
        
    } catch (Exception $e) {
        mysqli_rollback($db);
        logError("Delete transaction failed: " . $e->getMessage());
        renderError("Failed to delete restaurant. Please try again later.");
    }
}

// ==============================================
// HELPER FUNCTIONS
// ==============================================

/**
 * Validate restaurant form
 */
function validateRestaurantForm($post) {
    if (empty($post['c_name']) || empty($post['res_name']) || empty($post['email']) || 
        empty($post['phone']) || empty($post['url']) || empty($post['o_hr']) || 
        empty($post['c_hr']) || empty($post['o_days']) || empty($post['address'])) {
        return 'All fields must be filled!';
    }
    
    $res_name = trim($post['res_name']);
    $email = trim($post['email']);
    $phone = trim($post['phone']);
    $url = trim($post['url']);
    $address = trim($post['address']);
    
    if (strlen($res_name) < 2 || strlen($res_name) > 100) {
        return 'Restaurant name must be between 2 and 100 characters!';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email format!';
    }
    
    if (!preg_match('/^[0-9\s\-\+\(\)]+$/', $phone) || strlen($phone) < 10) {
        return 'Invalid phone number format!';
    }
    
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return 'Invalid URL format!';
    }
    
    if (strlen($address) < 10 || strlen($address) > 500) {
        return 'Address must be between 10 and 500 characters!';
    }
    
    return '';
}

/**
 * Handle file upload
 */
function handleFileUpload($file) {
    global $upload_dir, $allowed_extensions, $max_file_size;
    
    if ($file['size'] > $max_file_size) {
        return 'Max image size is 1MB!';
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowed_extensions)) {
        return 'Only JPG, PNG, and GIF files are allowed!';
    }
    
    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];
    
    if (!in_array($mime_type, $allowed_mimes)) {
        return 'Invalid file type! File must be a valid image.';
    }
    
    // Generate secure filename
    $filename = uniqid('restaurant_', true) . '.' . $extension;
    $filepath = $upload_dir . basename($filename);
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'File upload failed!';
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
        <a href="all_restaurant.php" class="btn">Back to Restaurants</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderRestaurantForm($mode, $error, $success, $form_data = [], $restaurant_id = 0) {
    global $db;
    
    // Default form data
    $defaults = [
        'res_name' => '',
        'email' => '',
        'phone' => '',
        'url' => '',
        'o_hr' => '',
        'c_hr' => '',
        'o_days' => '',
        'address' => '',
        'c_name' => '',
        'image' => ''
    ];
    
    $form_data = array_merge($defaults, $form_data);
    $page_title = ($mode === 'add') ? 'Add Restaurant' : 'Update Restaurant';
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
        
        .custom-select {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .custom-select:focus {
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
        
        .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .row.full {
            grid-template-columns: 1fr;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-top: 30px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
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
                <h5><i class="fas fa-utensils"></i> Restaurant Information</h5>
            </div>
            <div class="form-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="form-group">
                            <label>Restaurant Name *</label>
                            <input type="text" name="res_name" class="form-control" value="<?php echo htmlspecialchars($form_data['res_name']); ?>" placeholder="Restaurant Name" required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label>Business Email *</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($form_data['email']); ?>" placeholder="example@gmail.com" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label>Phone *</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($form_data['phone']); ?>" placeholder="1-(555)-555-5555" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Website URL *</label>
                            <input type="url" name="url" class="form-control" value="<?php echo htmlspecialchars($form_data['url']); ?>" placeholder="http://example.com" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label>Opening Hours *</label>
                            <select name="o_hr" class="form-control custom-select" required>
                                <option value="">-- Select Hours --</option>
                                <option value="6am" <?php echo ($form_data['o_hr'] == '6am') ? 'selected' : ''; ?>>6 AM</option>
                                <option value="7am" <?php echo ($form_data['o_hr'] == '7am') ? 'selected' : ''; ?>>7 AM</option>
                                <option value="8am" <?php echo ($form_data['o_hr'] == '8am') ? 'selected' : ''; ?>>8 AM</option>
                                <option value="9am" <?php echo ($form_data['o_hr'] == '9am') ? 'selected' : ''; ?>>9 AM</option>
                                <option value="10am" <?php echo ($form_data['o_hr'] == '10am') ? 'selected' : ''; ?>>10 AM</option>
                                <option value="11am" <?php echo ($form_data['o_hr'] == '11am') ? 'selected' : ''; ?>>11 AM</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Closing Hours *</label>
                            <select name="c_hr" class="form-control custom-select" required>
                                <option value="">-- Select Hours --</option>
                                <option value="3pm" <?php echo ($form_data['c_hr'] == '3pm') ? 'selected' : ''; ?>>3 PM</option>
                                <option value="4pm" <?php echo ($form_data['c_hr'] == '4pm') ? 'selected' : ''; ?>>4 PM</option>
                                <option value="5pm" <?php echo ($form_data['c_hr'] == '5pm') ? 'selected' : ''; ?>>5 PM</option>
                                <option value="6pm" <?php echo ($form_data['c_hr'] == '6pm') ? 'selected' : ''; ?>>6 PM</option>
                                <option value="7pm" <?php echo ($form_data['c_hr'] == '7pm') ? 'selected' : ''; ?>>7 PM</option>
                                <option value="8pm" <?php echo ($form_data['c_hr'] == '8pm') ? 'selected' : ''; ?>>8 PM</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label>Operating Days *</label>
                            <select name="o_days" class="form-control custom-select" required>
                                <option value="">-- Select Days --</option>
                                <option value="mon-tue" <?php echo ($form_data['o_days'] == 'mon-tue') ? 'selected' : ''; ?>>Monday - Tuesday</option>
                                <option value="mon-wed" <?php echo ($form_data['o_days'] == 'mon-wed') ? 'selected' : ''; ?>>Monday - Wednesday</option>
                                <option value="mon-thu" <?php echo ($form_data['o_days'] == 'mon-thu') ? 'selected' : ''; ?>>Monday - Thursday</option>
                                <option value="mon-fri" <?php echo ($form_data['o_days'] == 'mon-fri') ? 'selected' : ''; ?>>Monday - Friday</option>
                                <option value="mon-sat" <?php echo ($form_data['o_days'] == 'mon-sat') ? 'selected' : ''; ?>>Monday - Saturday</option>
                                <option value="24hr-x7" <?php echo ($form_data['o_days'] == '24hr-x7') ? 'selected' : ''; ?>>24 Hours, 7 Days</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="c_name" class="form-control custom-select" required>
                                <option value="">-- Select Category --</option>
                                <?php
                                $stmt = mysqli_prepare($db, "SELECT c_id, c_name FROM res_category ORDER BY c_name ASC");
                                if ($stmt) {
                                    mysqli_stmt_execute($stmt);
                                    $res = mysqli_stmt_get_result($stmt);
                                    
                                    while ($cat = mysqli_fetch_assoc($res)) {
                                        $selected = ($cat['c_id'] == $form_data['c_name']) ? 'selected' : '';
                                        echo '<option value="' . htmlspecialchars($cat['c_id']) . '" ' . $selected . '>' . htmlspecialchars($cat['c_name']) . '</option>';
                                    }
                                    mysqli_stmt_close($stmt);
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label>Restaurant Image (<?php echo ($mode === 'update') ? 'Optional - Leave blank to keep current' : 'Optional'; ?>)</label>
                            <input type="file" name="file" class="form-control" accept="image/jpeg,image/png,image/gif">
                            <small class="form-text text-muted">Max 1MB. JPG, PNG, GIF only.</small>
                            <?php if ($mode === 'update' && !empty($form_data['image'])): ?>
                                <div style="margin-top: 10px;">
                                    <small class="text-muted">Current image: <?php echo htmlspecialchars($form_data['image']); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-section-title">Restaurant Address</div>
                    
                    <div class="row full">
                        <div class="form-group">
                            <label>Address *</label>
                            <textarea name="address" class="form-control" placeholder="Enter complete address" required maxlength="500"><?php echo htmlspecialchars($form_data['address']); ?></textarea>
                            <small class="form-text text-muted">Maximum 500 characters</small>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Save Restaurant
                        </button>
                        <a href="all_restaurant.php" class="btn-cancel">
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

function renderDeleteConfirmPage($restaurant_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Restaurant</title>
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
            <a href="restaurant_management.php?action=delete&restaurant_id=<?php echo htmlspecialchars((string)$restaurant_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete Restaurant
            </a>
            <a href="all_restaurant.php" class="btn btn-cancel">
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