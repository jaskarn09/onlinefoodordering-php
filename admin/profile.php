<?php
ob_start();
session_start();
require_once("../connection/connect.php");

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;
$user = null;
$success = '';
$error = '';

// Fetch user
$stmt = mysqli_prepare($db, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// =======================
// AVATAR UPLOAD
// =======================
if (isset($_POST['upload_avatar'])) {

    if (!empty($_FILES['avatar']['name'])) {

        $target_dir = "uploads/avatars/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = time() . "_" . basename($_FILES["avatar"]["name"]);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','gif'];

        if (!in_array($imageFileType, $allowed)) {
            $error = "Only JPG, JPEG, PNG & GIF files allowed.";
        } else {

            if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {

                $update = mysqli_prepare($db, "UPDATE users SET avatar = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($update, "si", $target_file, $user_id);
                mysqli_stmt_execute($update);
                mysqli_stmt_close($update);

                $success = "Profile photo updated successfully!";
                $user['avatar'] = $target_file;
            } else {
                $error = "Upload failed.";
            }
        }
    } else {
        $error = "Please select an image.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Profile</title>

<link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
body { background:#f8f9fa; font-family:sans-serif; }

.header {
    background:linear-gradient(135deg,#667eea,#764ba2);
    color:white;
    padding:30px;
    margin-bottom:30px;
}

.card {
    border:none;
    border-radius:12px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
    margin-bottom:30px;
}

.avatar-box {
    text-align:center;
}

.avatar-img {
    width:140px;
    height:140px;
    border-radius:50%;
    object-fit:cover;
    border:4px solid #667eea;
    margin-bottom:15px;
}

.btn-primary {
    background:#667eea;
    border:none;
}

.btn-primary:hover {
    background:#5563c1;
}

.switch-btn {
    background:#d32f2f;
    color:white;
    padding:12px 24px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    display:inline-block;
    margin-top:20px;
}

.switch-btn:hover {
    background:#b71c1c;
    color:white;
}
</style>
</head>

<body>

<div class="header">
    <div class="container">
        <h2><i class="fas fa-user-circle"></i> My Profile</h2>
    </div>
</div>

<div class="container">

<?php if($error): ?>
<div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if($success): ?>
<div class="alert alert-success"><?php echo e($success); ?></div>
<?php endif; ?>

<div class="card">
<div class="card-body">

<div class="avatar-box">

<?php
$avatar = !empty($user['avatar']) ? $user['avatar'] : 'https://via.placeholder.com/140';
?>

<img src="<?php echo e($avatar); ?>" class="avatar-img">

<form method="post" enctype="multipart/form-data">
    <div class="mb-3">
        <input type="file" name="avatar" class="form-control" required>
    </div>
    <button type="submit" name="upload_avatar" class="btn btn-primary">
        <i class="fas fa-upload"></i> Upload Photo
    </button>
</form>

</div>

<hr>

<div class="row mt-4">
    <div class="col-md-6">
        <strong>Username:</strong> <?php echo e($user['username'] ?? ''); ?>
    </div>
    <div class="col-md-6">
        <strong>Email:</strong> <?php echo e($user['email'] ?? ''); ?>
    </div>
    <div class="col-md-6 mt-3">
        <strong>Phone:</strong> <?php echo e($user['phone'] ?? ''); ?>
    </div>
    <div class="col-md-6 mt-3">
        <strong>City:</strong> <?php echo e($user['city'] ?? ''); ?>
    </div>
</div>

</div>
</div>

<!-- Switch Admin Button -->
<div style="text-align:center;">
    <a href="logout.php" class="switch-btn">
        <i class="fas fa-exchange-alt"></i> Switch Admin?
    </a>
</div>

</div>

<script src="js/lib/jquery/jquery.min.js"></script>
<script src="js/lib/bootstrap/js/bootstrap.min.js"></script>

</body>
</html>

<?php ob_end_flush(); ?>
