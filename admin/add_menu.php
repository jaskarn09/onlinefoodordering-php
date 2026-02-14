<?php
/**
 * Online Food Ordering System - Menu Management System
 * Beautiful, secure dish/menu add/update/delete/list interface with modern design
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
    error_log('[Menu Management] ' . $message);
}

function getVal($arr, $key, $default = '') {
    return isset($arr[$key]) ? $arr[$key] : $default;
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// File upload configuration
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
$max_file_size = 1024000; // 1MB in bytes
$upload_dir = __DIR__ . '/Res_img/dishes/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ==============================================
// ROUTE HANDLING
// ==============================================

requireAdminLogin();

$action = getVal($_GET, 'action', 'list');

switch ($action) {
    case 'add':
        handleAddDish();
        break;
    case 'update':
        handleUpdateDish();
        break;
    case 'delete':
        handleDeleteDish();
        break;
    case 'list':
        handleListDishes();
        break;
    default:
        handleListDishes();
}

// ==============================================
// ACTION HANDLERS
// ==============================================

/**
 * Handle add dish
 */
function handleAddDish() {
    global $db, $upload_dir, $allowed_extensions, $max_file_size;
    
    $error = '';
    $success = '';
    $form_data = [];
    
    if (isset($_POST['submit'])) {
        $error = validateDishForm($_POST);
        
        if (empty($error)) {
            // Sanitize input
            $rs_id = (int) $_POST['res_name'];
            $title = trim($_POST['d_name']);
            $slogan = trim($_POST['about']);
            $price = trim($_POST['price']);
            
            $img = '';
            
            // Handle file upload
            if (isset($_FILES['file']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
                $upload_error = handleFileUpload($_FILES['file']);
                if ($upload_error) {
                    $error = $upload_error;
                } else {
                    $img = $_FILES['file']['name'];
                }
            } else {
                $error = 'Please upload a dish image!';
            }
            
            if (empty($error)) {
                $stmt = mysqli_prepare($db, "INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (?, ?, ?, ?, ?)");
                
                if (!$stmt) {
                    logError("Database prepare error: " . mysqli_error($db));
                    $error = 'Database error occurred. Please try again later.';
                } else {
                    mysqli_stmt_bind_param($stmt, "issss", $rs_id, $title, $slogan, $price, $img);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Dish added successfully!';
                        $form_data = [];
                    } else {
                        logError("Insert failed: " . mysqli_stmt_error($stmt));
                        $error = 'Failed to add dish. Please try again.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderDishForm('add', $error, $success, $form_data);
}

/**
 * Handle update dish
 */
function handleUpdateDish() {
    global $db, $upload_dir, $allowed_extensions, $max_file_size;
    
    if (!isset($_GET['dish_id']) || !is_numeric($_GET['dish_id'])) {
        renderError("Invalid Dish ID");
        return;
    }
    
    $dish_id = (int) $_GET['dish_id'];
    
    // Fetch existing dish
    $stmt = mysqli_prepare($db, "SELECT * FROM dishes WHERE d_id = ?");
    if (!$stmt) {
        renderError("Database error occurred");
        return;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $dish_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) == 0) {
        renderError("Dish not found");
        mysqli_stmt_close($stmt);
        return;
    }
    
    $dish = mysqli_fetch_array($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    $error = '';
    $success = '';
    $form_data = $dish;
    
    if (isset($_POST['submit'])) {
        $error = validateDishForm($_POST);
        
        if (empty($error)) {
            // Sanitize input
            $rs_id = (int) $_POST['res_name'];
            $title = trim($_POST['d_name']);
            $slogan = trim($_POST['about']);
            $price = trim($_POST['price']);
            
            $img = $dish['img']; // Keep existing image by default
            
            // Handle file upload if provided
            if (isset($_FILES['file']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
                $upload_error = handleFileUpload($_FILES['file']);
                if ($upload_error) {
                    $error = $upload_error;
                } else {
                    $img = $_FILES['file']['name'];
                }
            }
            
            if (empty($error)) {
                $stmt = mysqli_prepare($db, "UPDATE dishes SET rs_id = ?, title = ?, slogan = ?, price = ?, img = ? WHERE d_id = ?");
                
                if (!$stmt) {
                    logError("Database prepare error: " . mysqli_error($db));
                    $error = 'Database error occurred. Please try again later.';
                } else {
                    mysqli_stmt_bind_param($stmt, "issssi", $rs_id, $title, $slogan, $price, $img, $dish_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Dish updated successfully!';
                        $form_data = array_merge($dish, $_POST);
                    } else {
                        logError("Update failed: " . mysqli_stmt_error($stmt));
                        $error = 'Failed to update dish. Please try again.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            $form_data = $_POST;
        }
    }
    
    renderDishForm('update', $error, $success, $form_data, $dish_id);
}

/**
 * Handle list dishes
 */
function handleListDishes() {
    global $db;
    
    $stmt = mysqli_prepare($db, "SELECT d.d_id, d.rs_id, d.title, d.slogan, d.price, d.img, r.title as restaurant_name FROM dishes d LEFT JOIN restaurant r ON d.rs_id = r.rs_id ORDER BY d.title ASC");
    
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
    $dishes = [];
    
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        $dishes[] = [
            'd_id' => htmlspecialchars((string)$row['d_id']),
            'rs_id' => htmlspecialchars((string)$row['rs_id']),
            'title' => htmlspecialchars($row['title']),
            'slogan' => htmlspecialchars($row['slogan']),
            'price' => htmlspecialchars((string)$row['price']),
            'img' => htmlspecialchars($row['img']),
            'restaurant_name' => htmlspecialchars($row['restaurant_name'])
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    renderDishesListPage($dishes);
}

/**
 * Handle delete dish
 */
function handleDeleteDish() {
    global $db;
    
    if (!isset($_GET['dish_id']) || !is_numeric($_GET['dish_id'])) {
        renderError("Invalid Dish ID");
        return;
    }
    
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        $dish_id = (int) $_GET['dish_id'];
        renderDeleteConfirmPage($dish_id);
        return;
    }
    
    $dish_id = (int) $_GET['dish_id'];
    
    $stmt = mysqli_prepare($db, "DELETE FROM dishes WHERE d_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $dish_id);
        if (!mysqli_stmt_execute($stmt)) {
            logError("Delete failed: " . mysqli_stmt_error($stmt));
            renderError("Failed to delete dish. Please try again later.");
            mysqli_stmt_close($stmt);
            return;
        }
        mysqli_stmt_close($stmt);
    }
    
    $_SESSION['success_message'] = "Dish deleted successfully";
    header("Location: add_menu.php?action=list");
    exit();
}

// ==============================================
// HELPER FUNCTIONS
// ==============================================

/**
 * Validate dish form
 */
function validateDishForm($post) {
    if (empty($post['d_name']) || empty($post['about']) || empty($post['price']) || empty($post['res_name'])) {
        return 'All fields must be filled!';
    }
    
    $title = trim($post['d_name']);
    $price = trim($post['price']);
    
    if (strlen($title) < 2 || strlen($title) > 100) {
        return 'Dish name must be between 2 and 100 characters!';
    }
    
    if (!is_numeric($price) || $price < 0) {
        return 'Price must be a valid non-negative number!';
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
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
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
        <p><?php echo e($message); ?></p>
        <a href="add_menu.php?action=list" class="btn">Back to Menu</a>
    </div>
</body>
</html>
    <?php
    exit();
}

function renderDishForm($mode, $error, $success, $form_data = [], $dish_id = 0) {
    global $db;
    
    $defaults = [
        'd_name' => '',
        'about' => '',
        'price' => '',
        'res_name' => '',
        'img' => ''
    ];
    
    $form_data = array_merge($defaults, $form_data);
    $page_title = ($mode === 'add') ? 'Add Dish' : 'Update Dish';
    $page_icon = ($mode === 'add') ? 'fa-plus-circle' : 'fa-edit';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title); ?></title>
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
            max-width: 800px;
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
        
        .required:after {
            content: " *";
            color: #d32f2f;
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
            min-height: 80px;
        }
        
        .img-preview {
            display: none;
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1><i class="fas <?php echo $page_icon; ?>"></i> <?php echo e($page_title); ?></h1>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-utensils"></i> Dish Information</h5>
            </div>
            <div class="form-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="form-group">
                            <label class="required">Dish Name</label>
                            <input type="text" name="d_name" class="form-control" value="<?php echo e($form_data['d_name']); ?>" placeholder="e.g., Paneer Tikka (Half)" required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Description</label>
                            <input type="text" name="about" class="form-control" value="<?php echo e($form_data['about']); ?>" placeholder="Short description" required maxlength="255">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="form-group">
                            <label class="required">Price</label>
                            <input type="number" name="price" class="form-control" value="<?php echo e($form_data['price']); ?>" placeholder="₹" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Restaurant</label>
                            <select name="res_name" class="form-control custom-select" required>
                                <option value="">-- Select Restaurant --</option>
                                <?php
                                $stmt = mysqli_prepare($db, "SELECT rs_id, title FROM restaurant ORDER BY title ASC");
                                if ($stmt) {
                                    mysqli_stmt_execute($stmt);
                                    $res = mysqli_stmt_get_result($stmt);
                                    
                                    while ($res_row = mysqli_fetch_assoc($res)) {
                                        $selected = ($res_row['rs_id'] == $form_data['res_name']) ? 'selected' : '';
                                        echo '<option value="' . e($res_row['rs_id']) . '" ' . $selected . '>' . e($res_row['title']) . '</option>';
                                    }
                                    mysqli_stmt_close($stmt);
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row full">
                        <div class="form-group">
                            <label <?php echo ($mode === 'add') ? 'class="required"' : ''; ?>>Dish Image <?php echo ($mode === 'update') ? '(Optional - Leave blank to keep current)' : ''; ?></label>
                            <input type="file" name="file" id="dishImage" class="form-control" accept="image/jpeg,image/png,image/gif" <?php echo ($mode === 'add') ? 'required' : ''; ?>>
                            <img id="preview" class="img-preview" alt="Preview">
                            <small class="form-text text-muted">Max 1MB. JPG, PNG, GIF only.</small>
                            <?php if ($mode === 'update' && !empty($form_data['img'])): ?>
                                <div style="margin-top: 10px;">
                                    <small class="text-muted">Current image: <?php echo e($form_data['img']); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Save Dish
                        </button>
                        <a href="add_menu.php?action=list" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="js/lib/jquery/jquery.min.js"></script>
    <script src="js/lib/bootstrap/js/bootstrap.min.js"></script>
    <script>
        // Image preview
        document.getElementById('dishImage').addEventListener('change', function(e) {
            var file = e.target.files && e.target.files[0];
            var preview = document.getElementById('preview');
            
            if (!file) {
                preview.style.display = 'none';
                return;
            }
            
            // Size check (1MB)
            if (file.size > 1024 * 1024) {
                alert('Max image size is 1MB.');
                e.target.value = '';
                preview.style.display = 'none';
                return;
            }
            
            // Extension check
            var ok = /(\.jpg|\.jpeg|\.png|\.gif)$/i.test(file.name);
            if (!ok) {
                alert('Only JPG, JPEG, PNG, GIF allowed.');
                e.target.value = '';
                preview.style.display = 'none';
                return;
            }
            
            var reader = new FileReader();
            reader.onload = function(evt) {
                preview.src = evt.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    </script>
</body>
</html>
    <?php
    ob_end_flush();
}

function renderDishesListPage($dishes) {
    $stats = [
        'total' => count($dishes),
        'by_restaurant' => []
    ];
    
    foreach ($dishes as $dish) {
        $rest = $dish['restaurant_name'] ?: 'Unknown';
        if (!isset($stats['by_restaurant'][$rest])) {
            $stats['by_restaurant'][$rest] = 0;
        }
        $stats['by_restaurant'][$rest]++;
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Dishes</title>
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
        
        .dish-image {
            width: 80px;
            height: 60px;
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
        
        .price-badge {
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
            <h1><i class="fas fa-utensils"></i> Menu Management</h1>
        </div>
    </div>
    
    <div class="container">
        <?php if (!empty($_SESSION['success_message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo e($_SESSION['success_message']); ?>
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
                    <p>Total Dishes</p>
                </div>
            </div>
            
            <?php foreach (array_slice($stats['by_restaurant'], 0, 3) as $restaurant => $count): ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $count; ?></h3>
                        <p><?php echo e($restaurant); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-table"></i> All Dishes</h5>
                <a href="add_menu.php?action=add" class="btn-add">
                    <i class="fas fa-plus"></i> Add Dish
                </a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Dish Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Restaurant</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dishes)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div><i class="fas fa-inbox"></i></div>
                                        <p>No dishes found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dishes as $dish): ?>
                                <tr>
                                    <td><img src="Res_img/dishes/<?php echo $dish['img']; ?>" alt="<?php echo $dish['title']; ?>" class="dish-image"></td>
                                    <td><strong><?php echo $dish['title']; ?></strong></td>
                                    <td><?php echo $dish['slogan']; ?></td>
                                    <td><span class="price-badge">₹<?php echo $dish['price']; ?></span></td>
                                    <td><?php echo $dish['restaurant_name'] ?: 'Unknown'; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="add_menu.php?action=update&dish_id=<?php echo $dish['d_id']; ?>" class="btn-sm btn-edit" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="add_menu.php?action=delete&dish_id=<?php echo $dish['d_id']; ?>" class="btn-sm btn-delete" title="Delete" onclick="return confirm('Are you sure?');">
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

function renderDeleteConfirmPage($dish_id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Dish</title>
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
        
        .dish-id {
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
        
        <p>You're about to delete dish <span class="dish-id">ID #<?php echo htmlspecialchars((string)$dish_id); ?></span></p>
        
        <div class="danger-text">
            <i class="fas fa-times-circle"></i> This action cannot be undone.
        </div>
        
        <div class="confirm-actions">
            <a href="add_menu.php?action=delete&dish_id=<?php echo htmlspecialchars((string)$dish_id); ?>&confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Delete Dish
            </a>
            <a href="add_menu.php?action=list" class="btn btn-cancel">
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