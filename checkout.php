<!DOCTYPE html>
<html lang="en">
<?php
include("connection/connect.php");
include_once 'product-action.php';
error_reporting(0);
session_start();

function function_alert() { 


echo "<script>alert('Thank you. Your Order has been placed!');</script>"; 
echo "<script>window.location.replace('your_orders.php');</script>"; 
} 

if(empty($_SESSION["user_id"]))
{
header('location:login.php');
}
else{


foreach ($_SESSION["cart_item"] as $item)
{

$item_total += ($item["price"]*$item["quantity"]);

if($_POST['submit'])
{

$SQL="insert into users_orders(u_id,title,quantity,price) values('".$_SESSION["user_id"]."','".$item["title"]."','".$item["quantity"]."','".$item["price"]."')";

mysqli_query($db,$SQL);


unset($_SESSION["cart_item"]);
unset($item["title"]);
unset($item["quantity"]);
unset($item["price"]);
$success = "Thank you. Your order has been placed!";

function_alert();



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
<title>Checkout || Online Food Ordering System - Code Camp BD</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="css/animsition.min.css" rel="stylesheet">
<link href="css/animate.css" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
</head>

<body>
<div class="site-wrapper">
<header id="header" class="header-scroll top-header headrom">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <span class="navbar-text text-white ms-3 me-4">Hii GUYS ENJOY :)</span>
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img class="img-fluid rounded" src="<?php echo htmlspecialchars(asset_path('images/logo.jpg')); ?>" alt="Logo" style="width: 60px;">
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

</header>
<div class="page-wrapper">
<div class="top-links">
<div class="container">
<ul class="row links">

<li class="col-xs-12 col-sm-4 link-item"><span>1</span><a href="restaurants.php">Choose Restaurant</a></li>
<li class="col-xs-12 col-sm-4 link-item "><span>2</span><a href="#">Pick Your favorite food</a></li>
<li class="col-xs-12 col-sm-4 link-item active"><span>3</span><a href="checkout.php">Order and Pay</a></li>
</ul>
</div>
</div>

<div class="container">

<span style="color:green;">
<?php echo $success; ?>
</span>

</div>


<div class="container m-t-30">
<form action="" method="post">
<div class="widget clearfix">

<div class="widget-body">
<form method="post" action="#">
<div class="row">

<div class="col-sm-12">
<div class="cart-totals margin-b-20">
<div class="cart-totals-title">
<h4>Cart Summary</h4>
</div>
<div class="cart-totals-fields">

<table class="table">
<tbody>

<tr>
<td>Cart Subtotal</td>
<td> <?php echo "$".$item_total; ?></td>
</tr>
<tr>
<td>Delivery Charges</td>
<td>Free</td>
</tr>
<tr>
<td class="text-color"><strong>Total</strong></td>
<td class="text-color"><strong> <?php echo "$".$item_total; ?></strong></td>
</tr>
</tbody>

</table>
</div>
</div>
<div class="payment-option">
<ul class=" list-unstyled">
<li>
<label class="custom-control custom-radio  m-b-20">
<input name="mod" id="radioStacked1" checked value="COD" type="radio" class="custom-control-input"> <span class="custom-control-indicator"></span> <span class="custom-control-description">Cash on Delivery</span>
</label>
</li>
<li>
<label class="custom-control custom-radio  m-b-10">
<input name="mod" type="radio" value="paypal" disabled class="custom-control-input"> <span class="custom-control-indicator"></span> <span class="custom-control-description">Paypal <img src="images/paypal.jpg" alt="" width="90"></span> </label>
</li>
</ul>
<p class="text-xs-center"> <input type="submit" onclick="return confirm('Do you want to confirm the order?');" name="submit" class="btn btn-success btn-block" value="Order Now"> </p>
</div>
</form>
</div>
</div>

</div>
</div>
</form>
</div>

<?php include "include/footer.php" ?>
</div>
</div>

<script src="js/jquery.min.js"></script>
<script src="js/bootstrap.min.js"></script>
</body>

</html>
<?php
}
?>
