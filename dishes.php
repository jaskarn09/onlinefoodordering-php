<!DOCTYPE html>
<html lang="en">
<?php
include("connection/connect.php"); 
error_reporting(0);
session_start();
include_once 'product-action.php'; 
?>

<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Dishes || Online Food Ordering System</title>

<!-- Preload critical images -->
<link rel="preload" href="images/img/restrrr.png" as="image">

<!-- Bootstrap & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<!-- Custom CSS -->
<link href="css/index.css" rel="stylesheet">

<style>
/* === Enhanced Styles === */
.stepper { 
    font-weight: 600; 
    display: flex; 
    justify-content: space-between; 
    margin-bottom: 30px; 
    padding: 0 10px;
}
.step { 
    flex: 1; 
    text-align: center; 
    padding: 15px 10px; 
    position: relative; 
    color: #aaa; 
    z-index: 2;
    background: #fff;
}
.step.completed { color: #28a745; }
.step.active { color: #007bff; font-weight: 700; }
.step::after { 
    content: ''; 
    position: absolute; 
    top: 50%; 
    left: 75%; 
    width: 50%; 
    height: 2px; 
    background: #ddd; 
    z-index: 1; 
    transform: translateY(-50%);
}
.step:last-child::after { display: none; }

/* Responsive stepper fixes */
@media (max-width: 767.98px) {
    .stepper {
        flex-direction: column;
        gap: 10px;
    }
    .step {
        padding: 10px;
        border-left: 3px solid #ddd;
        text-align: left;
        padding-left: 15px;
    }
    .step.completed {
        border-left-color: #28a745;
    }
    .step.active {
        border-left-color: #007bff;
    }
    .step::after {
        display: none; /* Remove connecting lines on mobile */
    }
}

.inner-page-hero { 
    position:relative; 
    background-size:cover; 
    background-position:center; 
    min-height:250px; 
    border-radius:12px; 
    margin-bottom:30px;
    background-image: url('images/img/restrrr.png');
}

.profile-desc h6 { font-size:1.5rem; color:#fff; margin:0; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); }
.profile-desc p { color:#f8f9fa; margin:0; text-shadow: 1px 1px 2px rgba(0,0,0,0.5); }

.food-card:hover { transform: scale(1.03); transition: all 0.2s ease-in-out; }

.widget-cart { position: sticky; top:100px; background:#fff; padding:15px; border-radius:10px; box-shadow:0 4px 6px rgba(0,0,0,0.1);}
.title-row { display:flex; justify-content:space-between; font-weight:500; margin-bottom:8px; }

/* === UPDATED IMAGE STYLES FOR NEW DATABASE === */
.card-img-top { 
    height: 160px; 
    object-fit: cover; 
    border-radius: 8px 8px 0 0;
    background-color: #f8f9fa;
    transition: opacity 0.3s ease;
    width: 100%;
}

/* Currency symbol updated to Rupee */
.currency::before {
    content: '₹';
}

/* Price styling for Indian currency */
.indian-price {
    font-family: 'Source Sans Pro', sans-serif;
    font-weight: 600;
}

/* Responsive Image loading skeleton */
.image-skeleton {
    position: relative;
    overflow: hidden;
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
    width: 100%;
    height: 160px;
    border-radius: 8px 8px 0 0;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.image-container {
    position: relative;
    width: 100%;
    height: 160px;
    overflow: hidden;
    border-radius: 8px 8px 0 0;
    background-color: #f8f9fa;
}

.image-placeholder {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f8f9fa;
    color: #6c757d;
    flex-direction: column;
    font-size: 12px;
}

.image-placeholder i {
    font-size: 1.5rem;
    margin-bottom: 5px;
}

.lazy-image {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.lazy-image.loaded {
    opacity: 1;
}

/* Responsive Restaurant Logo */
.restaurant-logo {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    border-radius: 50%;
}

/* Mobile Image Adjustments */
@media (max-width: 575.98px) {
    .card-img-top,
    .image-skeleton,
    .image-container {
        height: 140px;
    }
    
    .image-placeholder {
        font-size: 10px;
    }
    
    .image-placeholder i {
        font-size: 1.2rem;
    }
    
    .restaurant-logo {
        width: 60px;
        height: 60px;
        border-width: 2px;
    }
}

/* Tablet Image Adjustments */
@media (min-width: 576px) and (max-width: 991.98px) {
    .card-img-top,
    .image-skeleton,
    .image-container {
        height: 170px;
    }
    
    .restaurant-logo {
        width: 100px;
        height: 100px;
    }
    
    .image-placeholder {
        font-size: 13px;
    }
    
    .image-placeholder i {
        font-size: 1.8rem;
    }
}

/* Desktop Image Adjustments */
@media (min-width: 992px) {
    .card-img-top,
    .image-skeleton,
    .image-container {
        height: 180px;
    }
    
    .restaurant-logo {
        width: 120px;
        height: 120px;
        border-width: 3px;
    }
    
    .image-placeholder {
        font-size: 14px;
    }
    
    .image-placeholder i {
        font-size: 2rem;
        margin-bottom: 8px;
    }
}

/* Loading spinner */
.spinner {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #007bff;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    animation: spin 1s linear infinite;
    margin: 5px auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Progressive enhancement for images */
.progressive-image {
    position: relative;
    overflow: hidden;
}

.progressive-image::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.5) 50%, transparent 70%);
    transform: translateX(-100%);
    animation: shimmer 2s infinite;
    z-index: 1;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

.progressive-image.loaded::before {
    display: none;
}

/* Restaurant category badge */
.restaurant-category {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75rem;
}
</style>
</head>

<body>

<header id="header">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <div class="d-flex align-items-center">
            <span class="navbar-text text-white me-2">Welcome too--></span>
            <a class="navbar-brand" href="index.php">
                <img class="img-fluid rounded" src="images/logo.png" alt="Logo" style="width: 60px;" 
                     loading="eager"
                     onerror="this.src='data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" fill=\"%23fff\"><path d=\"M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z\"/></svg>'">
            </a>
        </div>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarCollapse" aria-controls="mainNavbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="mainNavbarCollapse">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="restaurants.php">Restaurants</a>
                </li>

                <?php
                if (empty($_SESSION["user_id"])) { 
                    echo '
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="registration.php">Register</a></li>';
                } else {
                    echo '
                    <li class="nav-item"><a class="nav-link" href="your_orders.php">My Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>';
                }
                ?>
            </ul>
        </div>
    </div>
</nav>
</header>

<div class="container my-4">
    <!-- Stepper -->
    <div class="stepper">
        <div class="step completed">1. Choose Restaurant</div>
        <div class="step active">2. Pick Your Favorite Food</div>
        <div class="step">3. Order and Pay</div>
    </div>

    <?php
    $res_id = isset($_GET['res_id']) ? (int)$_GET['res_id'] : 0;
    if ($res_id > 0) {
        // Updated query to get restaurant category as well
        $ress = mysqli_query($db,"SELECT r.*, rc.c_name FROM restaurant r 
                                   LEFT JOIN res_category rc ON r.c_id = rc.c_id 
                                   WHERE r.rs_id='$res_id'");
        $rows = mysqli_fetch_array($ress);
    }
    ?>

    <?php if (isset($rows) && $rows): ?>
    <!-- Restaurant Hero Section -->
    <section class="inner-page-hero">
        <div class="profile p-3 p-md-4 d-flex align-items-center flex-column flex-sm-row text-center text-sm-start">
            <div class="profile-img mb-3 mb-sm-0 me-sm-3">
                <?php
                // Updated restaurant image path handling
                $restaurant_image = '';
   if (!empty($rows['image'])) {
                    if (file_exists('admin/Res_img/'.$rows['image'])) {
                        $restaurant_image = 'admin/Res_img/'.$rows['image'];
                    } else {
                        // Use SVG fallback instead of missing PNG
                        $restaurant_image = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><rect width="200" height="200" fill="#f8f9fa"/><rect x="50" y="50" width="100" height="60" rx="10" fill="#6c757d"/><circle cx="75" cy="80" r="8" fill="#f8f9fa"/><circle cx="125" cy="80" r="8" fill="#f8f9fa"/><rect x="60" y="95" width="80" height="3" fill="#f8f9fa"/><circle cx="100" cy="140" r="20" fill="#6c757d"/><text x="100" y="180" text-anchor="middle" fill="#6c757d" font-family="Arial" font-size="10">Restaurant</text></svg>');
                    }
                } else {
                    $restaurant_image = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><rect width="200" height="200" fill="#f8f9fa"/><rect x="50" y="50" width="100" height="60" rx="10" fill="#6c757d"/><circle cx="75" cy="80" r="8" fill="#f8f9fa"/><circle cx="125" cy="80" r="8" fill="#f8f9fa"/><rect x="60" y="95" width="80" height="3" fill="#f8f9fa"/><circle cx="100" cy="140" r="20" fill="#6c757d"/><text x="100" y="180" text-anchor="middle" fill="#6c757d" font-family="Arial" font-size="10">Restaurant</text></svg>');
                }
                ?>
         <img src="<?php echo htmlspecialchars($restaurant_image); ?>" 
                     class="rounded restaurant-logo" 
                     alt="<?php echo htmlspecialchars($rows['title']); ?> logo"
                     loading="eager"
                     onerror="this.src='data:image/svg+xml;base64,<?php echo base64_encode('<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 200 200\'><rect width=\'200\' height=\'200\' fill=\'#f8f9fa\'/><rect x=\'50\' y=\'50\' width=\'100\' height=\'60\' rx=\'10\' fill=\'#6c757d\'/><text x=\'100\' y=\'180\' text-anchor=\'middle\' fill=\'#6c757d\' font-family=\'Arial\' font-size=\'10\'>Restaurant</text></svg>'); ?>'">
            </div>
            <div class="profile-desc">
                <h6><?php echo htmlspecialchars($rows['title']); ?></h6>
                <p><?php echo htmlspecialchars($rows['address']); ?></p>
                <?php if (!empty($rows['c_name'])): ?>
                    <small class="restaurant-category"><?php echo htmlspecialchars($rows['c_name']); ?> Cuisine</small>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <div class="row">
        <!-- Cart Sidebar - Mobile: Full width, Desktop: 4 columns -->
        <div class="col-12 col-lg-4 mb-4 order-2 order-lg-1">
            <div class="widget-cart">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Your Cart</h5>
                    <span class="badge bg-primary"><?php echo !empty($_SESSION["cart_item"]) ? count($_SESSION["cart_item"]) : 0; ?></span>
                </div>
                <hr class="my-3">
                <div class="cart-items" style="max-height: 300px; overflow-y: auto;">
                    <?php
                    $item_total = 0;
                    if(!empty($_SESSION["cart_item"])) {
                        foreach($_SESSION["cart_item"] as $item) {
                            $item_total += ($item["price"]*$item["quantity"]);
                    ?>
                    <div class="cart-item mb-3 p-2 border rounded">
                        <div class="title-row">
                            <span class="fw-medium"><?php echo htmlspecialchars($item["title"]); ?></span>
                            <a href="dishes.php?res_id=<?php echo $res_id; ?>&action=remove&id=<?php echo $item["d_id"]; ?>" 
                               class="text-decoration-none">
                                <i class="fa fa-trash text-danger"></i>
                            </a>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="text-success fw-bold indian-price">₹<?php echo number_format($item["price"], 2); ?></span>
                            <small class="text-muted">Qty: <?php echo $item["quantity"]; ?></small>
                        </div>
                    </div>
                    <?php } } else { ?>
                        <div class="text-center py-4">
                            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Your cart is empty</p>
                            <small class="text-muted">Add some delicious dishes to get started!</small>
                        </div>
                    <?php } ?>
                </div>
                <hr class="my-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong>Total:</strong>
                    <strong class="text-success fs-5 indian-price">₹<?php echo number_format($item_total, 2); ?></strong>
                </div>
                <a href="checkout.php?res_id=<?php echo $res_id;?>&action=check" 
                   class="btn btn-success w-100 py-2 fw-bold <?php echo $item_total==0?'disabled':''; ?>">
                    <i class="fas fa-credit-card me-2"></i>Proceed to Checkout
                </a>
            </div>
        </div>

        <!-- Menu Items - Mobile: Full width, Desktop: 8 columns -->
        <div class="col-12 col-lg-8 order-1 order-lg-2">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold">Our Menu</h4>
                <div class="d-none d-md-block">
                    <small class="text-muted">
                        <i class="fas fa-utensils me-1"></i>
                        <?php 
                        // Get dish count
                        if ($res_id > 0) {
                            $count_stmt = $db->prepare("SELECT COUNT(*) as dish_count FROM dishes WHERE rs_id=?");
                            $count_stmt->bind_param("i", $res_id);
                            $count_stmt->execute();
                            $count_result = $count_stmt->get_result();
                            $count_row = $count_result->fetch_assoc();
                            echo $count_row['dish_count'];
                        } else {
                            echo '0';
                        }
                        ?> dishes available
                    </small>
                </div>
            </div>
            
            <div class="row g-3 g-md-4">
                <?php
                if ($res_id > 0) {
                    $stmt = $db->prepare("SELECT * FROM dishes WHERE rs_id=? ORDER BY title ASC");
                    $stmt->bind_param("i", $res_id);
                    $stmt->execute();
                    $products = $stmt->get_result();
                    
                    if ($products->num_rows > 0) {
                        $counter = 0;
                        while($product = $products->fetch_assoc()) {
                            $counter++;
                            
                            // Updated image path handling for dishes
                            $dish_image = '';
                            if (!empty($product['img'])) {
                                // Try multiple possible paths for dish images
                                $possible_paths = [
                                    'admin/Res_img/dishes/'.$product['img'],
                                    'admin/Res_img/'.$product['img'],
                                    'images/dishes/'.$product['img'],
                                    'images/'.$product['img']
                                ];
                                
                                foreach ($possible_paths as $path) {
                                    if (file_exists($path)) {
                                        $dish_image = $path;
                                        break;
                                    }
                                }
                                
               // If no image found, use SVG fallback
                                if (empty($dish_image)) {
                                    $dish_image = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 200"><rect width="300" height="200" fill="#f8f9fa"/><circle cx="150" cy="80" r="25" fill="#6c757d"/><path d="M150 120 L130 140 L170 140 Z" fill="#6c757d"/><rect x="145" y="140" width="10" height="30" fill="#6c757d"/><text x="150" y="190" text-anchor="middle" fill="#6c757d" font-family="Arial" font-size="12">No Image</text></svg>');
                                }
                            } else {
                                // Use SVG fallback instead of missing PNG
                                $dish_image = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 200"><rect width="300" height="200" fill="#f8f9fa"/><circle cx="150" cy="80" r="25" fill="#6c757d"/><path d="M150 120 L130 140 L170 140 Z" fill="#6c757d"/><rect x="145" y="140" width="10" height="30" fill="#6c757d"/><text x="150" y="190" text-anchor="middle" fill="#6c757d" font-family="Arial" font-size="12">No Image</text></svg>');
                            }
                ?>
                <div class="col-12 col-sm-6 col-lg-6 col-xl-4">
                    <div class="card h-100 food-card shadow-sm">
                        <div class="image-container progressive-image" id="image-container-<?php echo $counter; ?>">
                            <div class="image-skeleton" id="skeleton-<?php echo $counter; ?>"></div>
                            <div class="image-placeholder" id="placeholder-<?php echo $counter; ?>" style="display: none;">
                                <i class="fas fa-utensils mb-2"></i>
                                <small>No Image Available</small>
                            </div>
                            <img src="<?php echo htmlspecialchars($dish_image); ?>" 
                                 class="card-img-top lazy-image" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>"
                                 loading="lazy"
                                 data-counter="<?php echo $counter; ?>"
                                 onload="imageLoaded(this, 'skeleton-<?php echo $counter; ?>', 'image-container-<?php echo $counter; ?>')"
                                 onerror="imageError(this, 'skeleton-<?php echo $counter; ?>', 'dish', <?php echo $counter; ?>)">
                        </div>
                        <div class="card-body d-flex flex-column p-3">
                            <h6 class="card-title mb-2 fw-bold"><?php echo htmlspecialchars($product['title']); ?></h6>
                            <p class="card-text small text-muted mb-3 flex-grow-1">
                                <?php echo htmlspecialchars(substr($product['slogan'], 0, 80)) . (strlen($product['slogan']) > 80 ? '...' : ''); ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-success fw-bold fs-6 indian-price">₹<?php echo number_format($product['price'], 2); ?></span>
                                <form method="post" action="dishes.php?res_id=<?php echo $res_id; ?>&action=add&id=<?php echo $product['d_id']; ?>" 
                                      class="d-flex gap-2 align-items-center">
                                    <input type="number" name="quantity" value="1" min="1" max="10" 
                                           class="form-control form-control-sm" style="width:50px; font-size:0.8rem;">
                                    <button type="submit" class="btn btn-success btn-sm px-3 py-1">
                                        <i class="fas fa-plus d-inline d-sm-none"></i>
                                        <span class="d-none d-sm-inline">Add</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                        }
                    } else {
                        echo '<div class="col-12"><div class="alert alert-info text-center">
                                <i class="fas fa-info-circle me-2"></i>
                                No dishes available for this restaurant at the moment. Please check back later!
                              </div></div>';
                    }
                } else {
                    echo '<div class="col-12"><div class="alert alert-danger text-center">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Invalid restaurant ID. Please select a valid restaurant.
                          </div></div>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php include "include/footer.php"; ?>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// === RESPONSIVE OPTIMIZED IMAGE LOADING SCRIPT === //

// Handle successful image loads
function imageLoaded(img, skeletonId, containerId) {
    const skeleton = document.getElementById(skeletonId);
    if (skeleton) {
        skeleton.style.display = 'none';
    }
    
    img.classList.add('loaded');
    
    if (containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.classList.add('loaded');
        }
    }
}

// Handle image errors with responsive fallbacks
function imageError(img, skeletonId, type, counter) {
    const skeleton = document.getElementById(skeletonId);
    if (skeleton) {
        skeleton.style.display = 'none';
    }
    
    if (type === 'dish' && counter) {
        img.style.display = 'none';
        const placeholder = document.getElementById('placeholder-' + counter);
        if (placeholder) {
            placeholder.style.display = 'flex';
        }
    }
}

// Responsive utilities
function getScreenSize() {
    const width = window.innerWidth;
    if (width < 576) return 'xs';
    if (width < 768) return 'sm'; 
    if (width < 992) return 'md';
    if (width < 1200) return 'lg';
    return 'xl';
}

// Adjust image loading based on screen size
function adjustImageLoadingForScreenSize() {
    const screenSize = getScreenSize();
    const images = document.querySelectorAll('img[loading="lazy"]');
    
    // On mobile, load fewer images initially to save bandwidth
    if (screenSize === 'xs' || screenSize === 'sm') {
        images.forEach((img, index) => {
            if (index > 4) { // Only load first 4 images on mobile
                img.loading = 'lazy';
            }
        });
    }
}

// Enhanced DOM content loaded handler
document.addEventListener('DOMContentLoaded', function() {
    // Adjust loading strategy based on screen size
    adjustImageLoadingForScreenSize();
    
    // Enhanced Intersection Observer with responsive thresholds
    if ('IntersectionObserver' in window) {
        const screenSize = getScreenSize();
        let rootMargin = '50px 0px';
        let threshold = 0.01;
        
        // Adjust loading trigger based on screen size
        if (screenSize === 'xs' || screenSize === 'sm') {
            rootMargin = '30px 0px'; // Smaller margin on mobile
            threshold = 0.1; // Higher threshold on mobile
        }
        
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    
                    // Start loading the image
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    
                    imageObserver.unobserve(img);
                }
            });
        }, {
            rootMargin: rootMargin,
            threshold: threshold
        });

        // Observe all lazy images
        document.querySelectorAll('img[loading="lazy"]').forEach(img => {
            imageObserver.observe(img);
        });
    }

    // Handle already loaded images
    const allImages = document.querySelectorAll('img');
    allImages.forEach(img => {
        if (img.complete && img.naturalHeight !== 0) {
            img.classList.add('loaded');
            const counter = img.dataset.counter;
            if (counter) {
                const skeleton = document.getElementById('skeleton-' + counter);
                if (skeleton) {
                    skeleton.style.display = 'none';
                }
            }
        }
    });

    // Responsive cart behavior
    handleResponsiveCart();
    
    // Handle window resize
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            adjustImageLoadingForScreenSize();
            handleResponsiveCart();
        }, 250);
    });
});

// Handle responsive cart behavior
function handleResponsiveCart() {
    const cart = document.querySelector('.widget-cart');
    const screenSize = getScreenSize();
    
    if (cart) {
        if (screenSize === 'xs' || screenSize === 'sm') {
            // Make cart non-sticky on mobile
            cart.style.position = 'static';
            cart.style.top = 'auto';
        } else if (screenSize === 'lg' || screenSize === 'xl') {
            // Make cart sticky on desktop
            cart.style.position = 'sticky';
            cart.style.top = '100px';
        }
    }
}

// Mobile-specific optimizations
if ('ontouchstart' in window) {
    // Reduce hover effects on touch devices
    document.querySelectorAll('.food-card').forEach(card => {
        card.style.transform = 'none';
        card.addEventListener('touchstart', function() {
            this.style.transform = 'scale(0.98)';
        });
        card.addEventListener('touchend', function() {
            this.style.transform = 'none';
        });
    });
}

// Add quantity controls with better UX
document.querySelectorAll('input[type="number"]').forEach(input => {
    input.addEventListener('change', function() {
        if (this.value < 1) this.value = 1;
        if (this.value > 10) this.value = 10;
    });
});

// Enhanced form submission with loading states
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        const button = this.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            setTimeout(() => {
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-plus d-inline d-sm-none"></i><span class="d-none d-sm-inline">Add</span>';
            }, 1000);
        }
    });
});
<script>
// Enhanced image error handling with better SVG fallbacks
function imageError(img, skeletonId, type, counter) {
    const skeleton = document.getElementById(skeletonId);
    if (skeleton) {
        skeleton.style.display = 'none';
    }
    
    // Create better SVG fallback based on type
    let fallbackSVG = '';
    
    if (type === 'dish') {
        fallbackSVG = "data:image/svg+xml;base64," + btoa(`
            <svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 200'>
                <defs>
                    <linearGradient id='bg' x1='0%' y1='0%' x2='100%' y2='100%'>
                        <stop offset='0%' style='stop-color:#f8f9fa;stop-opacity:1' />
                        <stop offset='100%' style='stop-color:#e9ecef;stop-opacity:1' />
                    </linearGradient>
                </defs>
                <rect width='300' height='200' fill='url(#bg)'/>
                <circle cx='150' cy='80' r='25' fill='#6c757d'/>
                <path d='M150 120 L130 140 L170 140 Z' fill='#6c757d'/>
                <rect x='145' y='140' width='10' height='30' fill='#6c757d'/>
                <text x='150' y='190' text-anchor='middle' fill='#6c757d' font-family='Arial, sans-serif' font-size='12'>Food Item</text>
            </svg>
        `);
    } else if (type === 'restaurant') {
        fallbackSVG = "data:image/svg+xml;base64," + btoa(`
            <svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 200 200'>
                <defs>
                    <linearGradient id='bg' x1='0%' y1='0%' x2='100%' y2='100%'>
                        <stop offset='0%' style='stop-color:#f8f9fa;stop-opacity:1' />
                        <stop offset='100%' style='stop-color:#e9ecef;stop-opacity:1' />
                    </linearGradient>
                </defs>
                <rect width='200' height='200' fill='url(#bg)'/>
                <rect x='50' y='50' width='100' height='60' rx='10' fill='#6c757d'/>
                <circle cx='75' cy='80' r='8' fill='#f8f9fa'/>
                <circle cx='125' cy='80' r='8' fill='#f8f9fa'/>
                <rect x='60' y='95' width='80' height='3' fill='#f8f9fa'/>
                <circle cx='100' cy='140' r='20' fill='#6c757d'/>
                <text x='100' y='180' text-anchor='middle' fill='#6c757d' font-family='Arial, sans-serif' font-size='10'>Restaurant</text>
            </svg>
        `);
    }
    
    if (fallbackSVG) {
        img.src = fallbackSVG;
        img.style.display = 'block';
        img.classList.add('loaded');
        return;
    }
    
    // Fallback to placeholder div if SVG fails
    if (type === 'dish' && counter) {
        img.style.display = 'none';
        const placeholder = document.getElementById('placeholder-' + counter);
        if (placeholder) {
            placeholder.style.display = 'flex';
            placeholder.innerHTML = `
                <div style="font-size: 2rem; margin-bottom: 8px;">🍽️</div>
                <small>Food Image</small>
                <small style="color: #adb5bd;">Not Available</small>
            `;
        }
    }
}
</script>