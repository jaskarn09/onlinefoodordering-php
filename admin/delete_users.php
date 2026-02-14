<?php
session_start();
require_once("../connection/connect.php");

// Check admin login
if(empty($_SESSION["adm_id"])) {
    header("Location: index.php");
    exit();
}

// Validate ID
if(isset($_GET['user_del']) && is_numeric($_GET['user_del'])) {

    $id = (int) $_GET['user_del'];

    $stmt = mysqli_prepare($db, "DELETE FROM users WHERE u_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);
}

header("Location: all_users.php");
exit();
?>
