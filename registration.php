<!DOCTYPE html>
<html lang="en">
<?php
session_start();
error_reporting(0);
include("connection/connect.php");

if (isset($_POST['submit'])) {
// Validate input fields
$fields = ['firstname', 'lastname', 'email', 'phone', 'password', 'cpassword', 'username', 'address'];
$isEmpty = false;

foreach ($fields as $field) {
if (empty($_POST[$field])) {
$isEmpty = true;
break;
}
}

if ($isEmpty) {
$message = "All fields must be required!";
} else {
// Check for existing username and email
$check_username = mysqli_query($db, "SELECT username FROM users WHERE username = '" . mysqli_real_escape_string($db, $_POST['username']) . "'");
$check_email = mysqli_query($db, "SELECT email FROM users WHERE email = '" . mysqli_real_escape_string($db, $_POST['email']) . "'");

// Validate password and email
if ($_POST['password'] != $_POST['cpassword']) {
echo "<script>alert('Passwords do not match');</script>";
} elseif (strlen($_POST['password']) < 6) {
echo "<script>alert('Password must be at least 6 characters');</script>";
} elseif (strlen($_POST['phone']) < 10) {
echo "<script>alert('Invalid phone number!');</script>";
} elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
echo "<script>alert('Invalid email address!');</script>";
} elseif (mysqli_num_rows($check_username) > 0) {
echo "<script>alert('Username already exists!');</script>";
} elseif (mysqli_num_rows($check_email) > 0) {
echo "<script>alert('Email already exists!');</script>";
} else {
// Insert new user into the database
$mql = "INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (
'" . mysqli_real_escape_string($db, $_POST['username']) . "',
'" . mysqli_real_escape_string($db, $_POST['firstname']) . "',
'" . mysqli_real_escape_string($db, $_POST['lastname']) . "',
'" . mysqli_real_escape_string($db, $_POST['email']) . "',
'" . mysqli_real_escape_string($db, $_POST['phone']) . "',
'" . md5($_POST['password']) . "',
'" . mysqli_real_escape_string($db, $_POST['address']) . "'
)";
mysqli_query($db, $mql);
header("Location: login.php");
exit();
}
}
}
?>
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<meta name="description" content="">
<meta name="author" content="">
<link rel="icon" href="#">
<title>Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
<link href="css/header-fix.css" rel="stylesheet">
<style>
body {
background-color: #f8f9fa;
}
.registration-form {
background: #ffffff;
padding: 30px;
border-radius: 8px;
box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}
.registration-form h2 {
margin-bottom: 20px;
font-weight: 600;
color: #333;
}
.form-control {
border-radius: 5px;
}
.btn.theme-btn {
background-color: #764ba2;
color: #fff;
border-radius: 5px;
}
.btn.theme-btn:hover {
background-color: #5a3e8c;
}
</style>
</head>

<body>
<div style="background-image: url('images/img/pimg.jpg');">
<header id="header" class="header-scroll top-header headrom">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
<div class="container">
<div class="d-flex align-items-center">
<span class="navbar-text text-white me-2">Welcome too--></span>
<a class="navbar-brand" href="index.php">
<img class="img-fluid rounded" src="images/logo.png" alt="Logo" style="width: 60px;">
</a>
</div>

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
</header>

<div class="page-wrapper">
<div class="container">
<section class="contact-page inner-page">
<div class="row justify-content-center">
<div class="col-md-8">
<div class="registration-form">
<h2>Create an Account</h2>
<form action="" method="post">
<div class="row">
<div class="form-group col-sm-12">
<label for="username">User  Name</label>
<input class="form-control" type="text" name="username" id="username" required>
</div>
<div class="form-group col-sm-6">
<label for="firstname">First Name</label>
<input class="form-control" type="text" name="firstname" id="firstname" required>
</div>
<div class="form-group col-sm-6">
<label for="lastname">Last Name</label>
<input class="form-control" type="text" name="lastname" id="lastname" required>
</div>
<div class="form-group col-sm-6">
<label for="email">Email Address</label>
<input type="email" class="form-control" name="email" id="email" required>
</div>
<div class="form-group col-sm-6">
<label for="phone">Phone Number</label>
<input class="form-control" type="tel" name="phone" id="phone" required>
</div>
<div class="form-group col-sm-6">
<label for="password">Password</label>
<input type="password" class="form-control" name="password" id="password" required>
</div>
<div class="form-group col-sm-6">
<label for="cpassword">Confirm Password</label>
<input type="password" class="form-control" name="cpassword" id="cpassword" required>
</div>
<div class="form-group col-sm-12">
<label for="address">Delivery Address</label>
<textarea class="form-control" id="address" name="address" rows="3" required></textarea>
</div>
</div>

<div class="row">
<div class="col-sm-12 text-center">
<input type="submit" value="Register" name="submit" class="btn theme-btn">
</div>
</div>
</form>
</div>
</div>
</div>
</section>

<?php include "include/footer.php"; ?>
</div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
</div>
</body>
</html>
