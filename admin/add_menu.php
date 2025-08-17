<?php
// add_menu.php
session_start();
require_once("../connection/connect.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$error = $success = "";

// --- CSRF token setup ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Helper: sanitize output ---
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // CSRF check
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception("Invalid request. Please refresh and try again.");
        }

        // Collect and trim inputs
        $d_name = isset($_POST['d_name']) ? trim($_POST['d_name']) : '';
        $about  = isset($_POST['about']) ? trim($_POST['about']) : '';
        $price  = isset($_POST['price']) ? trim($_POST['price']) : '';
        $res_id = isset($_POST['res_name']) ? trim($_POST['res_name']) : '';

        // Basic validations
        if ($d_name === '' || $about === '' || $price === '' || $res_id === '' || $res_id === '--Select Restaurant--') {
            throw new Exception("All fields must be filled.");
        }

        if (!is_numeric($price) || $price < 0) {
            throw new Exception("Price must be a valid non-negative number.");
        }

        if (!ctype_digit($res_id)) {
            throw new Exception("Please select a valid restaurant.");
        }

        // Verify restaurant exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM restaurant WHERE rs_id = ?");
        $stmt->bind_param("i", $res_id);
        $stmt->execute();
        $stmt->bind_result($exists);
        $stmt->fetch();
        $stmt->close();

        if (!$exists) {
            throw new Exception("Selected restaurant does not exist.");
        }

        // File validations
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Please select a valid image to upload.");
        }

        $file      = $_FILES['file'];
        $maxSize   = 1024 * 1024; // 1MB
        $allowed   = ['jpg','jpeg','png','gif'];

        if ($file['size'] > $maxSize) {
            throw new Exception("Max image size is 1MB. Try a different image.");
        }

        // Validate extension and MIME
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new Exception("Invalid extension. Only JPG, JPEG, PNG, and GIF are accepted.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $validMimes = ['image/jpeg','image/png','image/gif'];
        if (!in_array($mime, $validMimes, true)) {
            throw new Exception("Uploaded file is not a valid image.");
        }

        // Create destination (ensure directory exists)
        $dir = __DIR__ . "/Res_img/dishes";
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new Exception("Failed to create image directory.");
            }
        }

        $newName = bin2hex(random_bytes(16)) . '.' . $ext;
        $storeRel = "Res_img/dishes/" . $newName;
        $storeAbs = $dir . "/" . $newName;

        if (!move_uploaded_file($file['tmp_name'], $storeAbs)) {
            throw new Exception("Image upload failed. Please try again.");
        }

        // Insert dish using prepared statements
        $stmt = $db->prepare("INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (?, ?, ?, ?, ?)");
        // price stored as string in original schema; if numeric/decimal, change type accordingly
        $stmt->bind_param("issss", $res_id, $d_name, $about, $price, $newName);
        $stmt->execute();
        $stmt->close();

        $success = "New dish added successfully.";
        // Reset old inputs on success
        $d_name = $about = $price = '';
        $res_id = '';
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

// Fetch restaurants for dropdown
$restaurants = [];
$res = $db->query("SELECT rs_id, title FROM restaurant ORDER BY title ASC");
while ($row = $res->fetch_assoc()) {
    $restaurants[] = $row;
}
$res->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add Menu</title>
<link rel="icon" type="image/png" sizes="16x16" href="images/favicon.png">
<link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="css/helper.css" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
<style>
    .img-preview{
        display:none;
        width: 180px;
        height: 120px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        margin-top: .5rem;
    }
    .required:after { content:" *"; color:#dc3545; }
</style>
</head>
<body class="fix-header">
<div class="preloader">
  <svg class="circular" viewBox="25 25 50 50">
    <circle class="path" cx="50" cy="50" r="20" fill="none" stroke-width="2" stroke-miterlimit="10" />
  </svg>
</div>

<div id="main-wrapper">
  <!-- Header -->
  <div class="header">
   <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <span class="navbar-text text-white ms-3 me-4">Hii GUYS ENJOY :)</span>
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img class="img-fluid rounded" src="images/logo.png" alt="Logo" style="width: 60px;">
        </a>

        <!-- Toggler button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarCollapse" aria-controls="mainNavbarCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar links -->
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
  </div>

  <!-- Sidebar -->
  <div class="left-sidebar">
    <div class="scroll-sidebar">
      <nav class="sidebar-nav">
        <ul id="sidebarnav">
          <li class="nav-devider"></li>
          <li class="nav-label">Home</li>
          <li><a href="dashboard.php"><i class="fa fa-tachometer"></i><span>Dashboard</span></a></li>
          <li class="nav-label">Log</li>
          <li><a href="all_users.php"><span><i class="fa fa-user f-s-20 "></i></span><span>Users</span></a></li>
          <li><a class="has-arrow" href="#" aria-expanded="false"><i class="fa fa-archive f-s-20 color-warning"></i><span class="hide-menu">Restaurant</span></a>
            <ul aria-expanded="false" class="collapse">
              <li><a href="all_restaurant.php">All Restaurants</a></li>
              <li><a href="add_category.php">Add Category</a></li>
              <li><a href="add_restaurant.php">Add Restaurant</a></li>
            </ul>
          </li>
          <li><a class="has-arrow" href="#" aria-expanded="false"><i class="fa fa-cutlery" aria-hidden="true"></i><span class="hide-menu">Menu</span></a>
            <ul aria-expanded="false" class="collapse">
              <li><a href="all_menu.php">All Menus</a></li>
              <li><a href="add_menu.php">Add Menu</a></li>
            </ul>
          </li>
          <li><a href="all_orders.php"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span>Orders</span></a></li>
        </ul>
      </nav>
    </div>
  </div>

  <!-- Page Content -->
  <div class="page-wrapper">
    <div class="container-fluid">
      <!-- Optional banner (replaces marquee) -->
      <div class="alert alert-info d-flex align-items-center" role="alert">
        <i class="fa fa-info-circle mr-2"></i>
        <div>Tip: Use clear dish names (e.g., “Paneer Tikka (Half)”) and upload a small, high-quality image (≤1MB).</div>
      </div>

      <!-- Alerts -->
      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?php echo e($error); ?>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?php echo e($success); ?>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
      <?php endif; ?>

      <div class="col-lg-12">
        <div class="card card-outline-primary">
          <div class="card-header">
            <h4 class="m-b-0 text-white">Add Menu</h4>
          </div>
          <div class="card-body">
            <form action="" method="post" enctype="multipart/form-data" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">
              <div class="form-body">
                <hr>
                <div class="row p-t-20">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label required">Dish Name</label>
                      <input type="text" name="d_name" class="form-control" placeholder="e.g., Chicken Biryani (Full)" value="<?php echo isset($d_name)?e($d_name):''; ?>" required>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label required">Description</label>
                      <input type="text" name="about" class="form-control" placeholder="Short description (max 120 chars)" maxlength="120" value="<?php echo isset($about)?e($about):''; ?>" required>
                    </div>
                  </div>
                </div>

                <div class="row p-t-20">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label required">Price</label>
                      <input type="number" name="price" class="form-control" placeholder="₹" step="0.01" min="0" value="<?php echo isset($price)?e($price):''; ?>" required>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="control-label required">Image</label>
                      <input type="file" name="file" id="dishImage" class="form-control" accept=".jpg,.jpeg,.png,.gif,image/*" required>
                      <img id="preview" class="img-preview" alt="Preview">
                      <small class="form-text text-muted">Accepted: JPG, JPEG, PNG, GIF. Max 1MB.</small>
                    </div>
                  </div>
                </div>

                <div class="row p-t-10">
                  <div class="col-md-12">
                    <div class="form-group">
                      <label class="control-label required">Select Restaurant</label>
                      <select name="res_name" class="form-control custom-select" required>
                        <option value="">--Select Restaurant--</option>
                        <?php foreach ($restaurants as $r): ?>
                          <option value="<?php echo e($r['rs_id']); ?>" <?php echo (isset($res_id) && (string)$res_id===(string)$r['rs_id'])?'selected':''; ?>>
                            <?php echo e($r['title']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" name="submit" class="btn btn-primary">
                  <i class="fa fa-save"></i> Save
                </button>
                <a href="add_menu.php" class="btn btn-inverse">Cancel</a>
              </div>
            </form>
          </div>
        </div>
      </div>

      <?php include "include/footer.php"; ?>
    </div>
  </div>
</div>

<script src="js/lib/jquery/jquery.min.js"></script>
<script src="js/lib/bootstrap/js/popper.min.js"></script>
<script src="js/lib/bootstrap/js/bootstrap.min.js"></script>
<script src="js/jquery.slimscroll.js"></script>
<script src="js/sidebarmenu.js"></script>
<script src="js/lib/sticky-kit-master/dist/sticky-kit.min.js"></script>
<script src="js/custom.min.js"></script>
<script>
  // Image preview + light client-side checks
  (function(){
    var input = document.getElementById('dishImage');
    var preview = document.getElementById('preview');
    if (!input) return;

    input.addEventListener('change', function(e){
      var file = e.target.files && e.target.files[0];
      if (!file) { preview.style.display = 'none'; return; }

      // size check (1MB)
      if (file.size > 1024 * 1024) {
        alert('Max image size is 1MB.');
        input.value = '';
        preview.style.display = 'none';
        return;
      }

      // extension / mime hint
      var ok = /(\.jpg|\.jpeg|\.png|\.gif)$/i.test(file.name);
      if (!ok) {
        alert('Only JPG, JPEG, PNG, GIF allowed.');
        input.value = '';
        preview.style.display = 'none';
        return;
      }

      var reader = new FileReader();
      reader.onload = function(evt){
        preview.src = evt.target.result;
        preview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    }, false);
  })();
</script>
</body>
</html>
