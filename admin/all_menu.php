<?php
/**
 * Online Food Ordering System - All Menu Listing
 * Beautiful, secure menu/dish listing interface with modern design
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
    error_log('[Menu Listing] ' . $message);
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// ==============================================
// MAIN LOGIC
// ==============================================

requireAdminLogin();

// Fetch all dishes with restaurant information
$stmt = mysqli_prepare($db, "
    SELECT d.d_id, d.rs_id, d.title, d.slogan, d.price, d.img, r.title as restaurant_name 
    FROM dishes d 
    LEFT JOIN restaurant r ON d.rs_id = r.rs_id 
    ORDER BY d.d_id DESC
");

if (!$stmt) {
    logError("Database prepare error: " . mysqli_error($db));
    $dishes = [];
} else {
    if (!mysqli_stmt_execute($stmt)) {
        logError("Database execute error: " . mysqli_stmt_error($stmt));
        $dishes = [];
    } else {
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
                'restaurant_name' => htmlspecialchars($row['restaurant_name'] ?: 'Unknown')
            ];
        }
    }
    mysqli_stmt_close($stmt);
}

// Count statistics
$stats = [
    'total' => count($dishes),
    'by_restaurant' => []
];

foreach ($dishes as $dish) {
    $rest = $dish['restaurant_name'];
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
    <title>All Menu Items</title>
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
            width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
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
        
        .price-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 12px;
        }
        
        .container {
            max-width: 1200px;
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
            
            .dish-image {
                width: 70px;
                height: 60px;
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
            <h1><i class="fas fa-utensils"></i> All Menu Items</h1>
        </div>
    </div>
    
    <div class="container">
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
                    <i class="fas fa-plus"></i> Add New Dish
                </a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Restaurant</th>
                            <th>Dish Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Image</th>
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
                                    <td><strong><?php echo $dish['restaurant_name']; ?></strong></td>
                                    <td><?php echo $dish['title']; ?></td>
                                    <td><?php echo $dish['slogan']; ?></td>
                                    <td><span class="price-badge">₹<?php echo $dish['price']; ?></span></td>
                                    <td>
                                        <img src="Res_img/dishes/<?php echo $dish['img']; ?>" alt="<?php echo $dish['title']; ?>" class="dish-image">
                                    </td>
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
?>