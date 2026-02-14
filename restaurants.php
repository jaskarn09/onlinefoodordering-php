<!DOCTYPE html>
<html lang="en">
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . "/connection/connect.php";

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // set 1 if HTTPS
ini_set('session.use_strict_mode', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return !empty($_SESSION["user_id"]);
}

function getRestaurants($db) {
    $restaurants = [];
    $query = "SELECT rs_id, title, address, image FROM restaurant ORDER BY title ASC";
    if ($result = mysqli_query($db, $query)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $restaurants[] = $row;
        }
        mysqli_free_result($result);
    } else {
        die("Database query failed: " . mysqli_error($db));
    }
    return $restaurants;
}

if (!isset($db) || !$db) {
    die("Database connection not found. Please check 'connection/connect.php'.");
}

$restaurants = getRestaurants($db);
?>

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restaurants - Find Your Favorite Food</title>

<!-- CSS Links -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
<link href="css/header-fix.css" rel="stylesheet">

<style>
/* ===== Enhanced Styles ===== */
body {
    background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f0 100%);
    font-family: 'Source Sans Pro', sans-serif;
}

h1, h4 {
    color: #333;
}

.card {
    border-radius: 12px;
    transition: transform 0.2s, box-shadow 0.2s;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}

.card-title a {
    text-decoration: none;
    color: #1e1e2f;
    font-weight: 600;
}

.card-title a:hover {
    color: #667eea;
}

.card-text i {
    color: #ff6b81;
    margin-right: 6px;
}

.btn-primary {
    background-color: #667eea;
    border: none;
    transition: background 0.3s;
}

.btn-primary:hover {
    background-color: #5a67d8;
}

.restaurant-image {
    object-fit: cover;
    height: 200px;
    width: 100%;
    border-radius: 8px 8px 0 0;
}

.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border-radius: 8px;
}

/* Image placeholder styles */
.image-placeholder {
    height: 200px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: #6c757d;
    border-radius: 8px 8px 0 0;
}

.image-placeholder i {
    font-size: 2rem;
    margin-bottom: 8px;
    opacity: 0.6;
}

.image-placeholder span {
    font-size: 0.9rem;
    opacity: 0.8;
}

/* Prevent infinite loop with error state */
.img-error {
    display: none;
}
</style>
</head>

<body>
<!-- Header Section -->
<header id="header">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
<div class="container">
<div class="d-flex align-items-center">
<span class="navbar-text text-white me-2">Welcome too--> </span>
<a class="navbar-brand" href="index.php">
<img class="img-fluid rounded" src="<?php echo htmlspecialchars(asset_path('images/logo.jpg')); ?>" alt="Logo" style="width: 60px;">
</a>
</div>

<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarCollapse">
<span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse justify-content-end" id="mainNavbarCollapse">
<ul class="navbar-nav">
<li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
<li class="nav-item"><a class="nav-link active" href="restaurants.php">Restaurants</a></li>
<?php if (!isLoggedIn()): ?>
<li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
<li class="nav-item"><a class="nav-link" href="registration.php">Register</a></li>
<?php else: ?>
<li class="nav-item"><a class="nav-link" href="your_orders.php">My Orders</a></li>
<li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
<?php endif; ?>
</ul>
</div>
</div>
</nav>
</header>

<div class="container my-5 pt-5">
<h1 class="mb-4 text-center">Choose Your Restaurant</h1>

<?php if (empty($restaurants)): ?>
<div class="alert alert-warning text-center">No Restaurants Available</div>
<?php else: ?>
<div class="mb-4 text-center">
<h4><?php echo count($restaurants); ?> Restaurant<?php echo count($restaurants) !== 1 ? 's' : ''; ?> Found</h4>
</div>

<div class="row g-4">
<?php foreach ($restaurants as $restaurant): ?>
<div class="col-md-6 col-lg-4">
<div class="card h-100">
<a href="dishes.php?res_id=<?php echo (int)$restaurant['rs_id']; ?>">
<?php
// Check if image exists, otherwise show placeholder
$image_path = 'admin/Res_img/' . h($restaurant['image']);
if (!empty($restaurant['image']) && file_exists($image_path)) {
    echo '<img src="' . $image_path . '" 
          alt="' . h($restaurant['title']) . '" 
          class="restaurant-image"
          onload="this.style.display=\'block\'"
          onerror="handleImageError(this)">';
} else {
    // Show placeholder instead of broken image
    echo '<div class="image-placeholder">
            <i class="fas fa-utensils"></i>
            <span>' . h($restaurant['title']) . '</span>
          </div>';
}
?>
</a>
<div class="card-body d-flex flex-column">
<h5 class="card-title mb-2">
<a href="dishes.php?res_id=<?php echo (int)$restaurant['rs_id']; ?>">
<?php echo h($restaurant['title']); ?>
</a>
</h5>
<p class="card-text mb-3"><i class="fa fa-map-marker"></i> <?php echo h($restaurant['address']); ?></p>
<a href="dishes.php?res_id=<?php echo (int)$restaurant['rs_id']; ?>" class="btn btn-primary mt-auto">
<i class="fa fa-eye"></i> View Menu
</a>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>

<?php include "include/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Prevent infinite loop by handling image errors properly
function handleImageError(img) {
    // Hide the broken image
    img.style.display = 'none';
    
    // Create and show placeholder
    const placeholder = document.createElement('div');
    placeholder.className = 'image-placeholder';
    placeholder.innerHTML = `
        <i class="fas fa-utensils"></i>
        <span>Image not available</span>
    `;
    
    // Insert placeholder before the image
    img.parentNode.insertBefore(placeholder, img);
    
    // Prevent further error events
    img.onerror = null;
}

// Enhanced loading states
document.addEventListener('DOMContentLoaded', function() {
    // Add loading animation to images
    const images = document.querySelectorAll('.restaurant-image');
    images.forEach(img => {
        img.style.opacity = '0';
        img.style.transition = 'opacity 0.3s ease';
        
        img.onload = function() {
            this.style.opacity = '1';
        };
    });
    
    // Smooth scroll for better UX
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('fade-in');
    });
});

// Add fade-in animation
const style = document.createElement('style');
style.textContent = `
    .fade-in {
        animation: fadeInUp 0.6s ease forwards;
        opacity: 0;
        transform: translateY(20px);
    }
    
    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
`;
document.head.appendChild(style);
</script>
</body>
</html>