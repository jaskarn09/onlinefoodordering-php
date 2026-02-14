<?php
session_start();
require_once("../connection/connect.php");

if(empty($_SESSION["adm_id"])) {
    header("Location: index.php");
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Modern Admin Dashboard">
    <title>Admin Dashboard</title>
    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #818cf8;
            --accent: #ec4899;
            --accent-light: #f472b6;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark-bg: #0f172a;
            --dark-secondary: #1e293b;
            --dark-tertiary: #334155;
            --dark-border: #475569;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-tertiary: #94a3b8;
            --glassmorphism: rgba(15, 23, 42, 0.7);
            --transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #1a1f35 100%);
            color: var(--text-primary);
            font-family: 'Outfit', sans-serif;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* ============ HEADER ============ */
        .header {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.95) 0%, rgba(30, 41, 59, 0.95) 100%);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            padding: 1.2rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--text-primary);
            transition: var(--transition);
        }

        .logo-container:hover {
            opacity: 0.8;
        }

        .logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            box-shadow: 0 8px 16px rgba(99, 102, 241, 0.2);
        }

        .logo-text {
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .profile-section {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .profile-avatar {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border: 2px solid rgba(99, 102, 241, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
            transition: var(--transition);
        }

        .profile-section:hover .profile-avatar {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3);
        }

        .profile-dropdown {
            display: none;
            position: absolute;
            top: 70px;
            right: 0;
            background: linear-gradient(135deg, var(--dark-secondary) 0%, var(--dark-tertiary) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            min-width: 200px;
            z-index: 2000;
            overflow: hidden;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .profile-dropdown.active {
            display: block;
        }

        .profile-dropdown a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: var(--text-primary);
            text-decoration: none;
            border-bottom: 1px solid rgba(148, 163, 184, 0.05);
            transition: var(--transition);
            font-size: 0.95rem;
        }

        .profile-dropdown a:last-child {
            border-bottom: none;
        }

        .profile-dropdown a:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-light);
            padding-left: 22px;
        }

        /* ============ SIDEBAR ============ */
        .sidebar {
            position: fixed;
            left: 0;
            top: 70px;
            width: 250px;
            height: calc(100vh - 70px);
            background: linear-gradient(180deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.8) 100%);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(148, 163, 184, 0.1);
            padding-top: 30px;
            z-index: 100;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(99, 102, 241, 0.3) transparent;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, 0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(99, 102, 241, 0.5);
        }

        .sidebar-section {
            margin-bottom: 25px;
        }

        .sidebar-title {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--text-tertiary);
            text-transform: uppercase;
            padding: 0 20px;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin: 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.95rem;
            transition: var(--transition);
            border-left: 3px solid transparent;
            position: relative;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-light);
            border-left-color: var(--primary);
            padding-left: 24px;
        }

        .sidebar-menu i {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        /* Submenu */
        .submenu {
            list-style: none;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .submenu.active {
            max-height: 500px;
        }

        .submenu li a {
            padding-left: 50px;
            font-size: 0.9rem;
            color: var(--text-tertiary);
        }

        .submenu li a:hover {
            color: var(--primary-light);
            background: rgba(99, 102, 241, 0.05);
        }

        .menu-toggle {
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .menu-toggle::after {
            content: '▼';
            font-size: 0.7rem;
            transition: transform 0.3s ease;
            color: var(--text-tertiary);
        }

        .menu-toggle.active::after {
            transform: rotate(180deg);
        }

        /* ============ MAIN CONTENT ============ */
        .main-content {
            margin-left: 250px;
            margin-top: 70px;
            padding: 40px;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header {
            margin-bottom: 40px;
            animation: slideInDown 0.5s ease-out 0.1s both;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
            background: linear-gradient(135deg, var(--text-primary) 0%, var(--text-secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            color: var(--text-tertiary);
            font-size: 0.95rem;
            margin-top: 8px;
        }

        /* ============ DASHBOARD GRID ============ */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .dashboard-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.6) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 16px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            animation: cardFadeIn 0.5s ease-out;
            animation-fill-mode: both;
        }

        .dashboard-card:nth-child(1) { animation-delay: 0.1s; }
        .dashboard-card:nth-child(2) { animation-delay: 0.15s; }
        .dashboard-card:nth-child(3) { animation-delay: 0.2s; }
        .dashboard-card:nth-child(4) { animation-delay: 0.25s; }
        .dashboard-card:nth-child(5) { animation-delay: 0.3s; }
        .dashboard-card:nth-child(6) { animation-delay: 0.35s; }
        .dashboard-card:nth-child(7) { animation-delay: 0.4s; }
        .dashboard-card:nth-child(8) { animation-delay: 0.45s; }
        .dashboard-card:nth-child(9) { animation-delay: 0.5s; }
        .dashboard-card:nth-child(10) { animation-delay: 0.55s; }

        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            opacity: 0;
            transition: var(--transition);
        }

        .dashboard-card:hover::before {
            opacity: 1;
            top: -30%;
            right: -30%;
        }

        .dashboard-card:hover {
            border-color: rgba(99, 102, 241, 0.3);
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.95) 0%, rgba(15, 23, 42, 0.8) 100%);
            transform: translateY(-8px);
            box-shadow: 0 20px 50px rgba(99, 102, 241, 0.1), 0 0 40px rgba(99, 102, 241, 0.05);
        }

        .card-header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            position: relative;
            z-index: 1;
        }

        /* Icon color variants */
        .dashboard-card:nth-child(1) .stat-icon {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2) 0%, rgba(129, 140, 248, 0.1) 100%);
            color: var(--primary-light);
        }

        .dashboard-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.2) 0%, rgba(244, 114, 182, 0.1) 100%);
            color: var(--accent-light);
        }

        .dashboard-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2) 0%, rgba(96, 165, 250, 0.1) 100%);
            color: #60a5fa;
        }

        .dashboard-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(52, 211, 153, 0.1) 100%);
            color: var(--success);
        }

        .dashboard-card:nth-child(5) .stat-icon {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.2) 0%, rgba(251, 191, 36, 0.1) 100%);
            color: var(--warning);
        }

        .dashboard-card:nth-child(6) .stat-icon {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(248, 113, 113, 0.1) 100%);
            color: var(--danger);
        }

        .dashboard-card:nth-child(7) .stat-icon {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.2) 0%, rgba(196, 131, 254, 0.1) 100%);
            color: #c483fe;
        }

        .dashboard-card:nth-child(8) .stat-icon {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(74, 222, 128, 0.1) 100%);
            color: #4ade80;
        }

        .dashboard-card:nth-child(9) .stat-icon {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.2) 0%, rgba(56, 189, 248, 0.1) 100%);
            color: #38bdf8;
        }

        .dashboard-card:nth-child(10) .stat-icon {
            background: linear-gradient(135deg, rgba(251, 146, 60, 0.2) 0%, rgba(253, 186, 116, 0.1) 100%);
            color: #fdba74;
        }

        .stat-content {
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            line-height: 1;
            letter-spacing: -1px;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--text-tertiary);
            margin: 8px 0 0 0;
            font-weight: 500;
        }

        .stat-change {
            font-size: 0.8rem;
            margin-top: 8px;
            padding: 4px 12px;
            border-radius: 6px;
            display: inline-block;
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .stat-change.negative {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                width: 280px;
                z-index: 999;
                box-shadow: 2px 0 20px rgba(0, 0, 0, 0.3);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .dashboard-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 16px;
            }

            .dashboard-card {
                padding: 20px;
            }

            .stat-value {
                font-size: 1.8rem;
            }

            .logo-text {
                display: none;
            }

            .header {
                padding: 1rem;
            }

            .header-left {
                gap: 1rem;
            }
        }

        /* ============ ANIMATIONS ============ */
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        .loading {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* ============ ALERT STYLING ============ */
        .alert {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 16px 20px;
            color: #fca5a5;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        /* ============ FOOTER ============ */
        footer {
            margin-left: 250px;
            padding: 30px 40px;
            text-align: center;
            color: var(--text-tertiary);
            font-size: 0.85rem;
            border-top: 1px solid rgba(148, 163, 184, 0.1);
            background: linear-gradient(180deg, transparent 0%, rgba(99, 102, 241, 0.05) 100%);
        }

        @media (max-width: 768px) {
            footer {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <div class="header-left">
        <a href="index.php" class="logo-container">
        <img class="logo" src="/images/logo.jpg" alt="Logo">
            <span class="logo-text">Admin</span>
        </a>
    </div>
    <div class="header-right">
        <div class="profile-section" onclick="toggleProfileDropdown()">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
        </div>

        <div class="profile-dropdown" id="profileDropdown">
            <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-section">
        <div class="sidebar-title">HOME</div>
        <ul class="sidebar-menu">
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
        </ul>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-title">MANAGEMENT</div>
        <ul class="sidebar-menu">
            <li><a href="all_users.php"><i class="fas fa-users"></i> Users</a></li>
            
            <li>
                <a class="menu-toggle" onclick="toggleSubmenu(event, 'restaurantMenu')">
                    <i class="fas fa-utensils"></i> <span>Restaurant</span>
                </a>
                <ul class="submenu" id="restaurantMenu">
                    <li><a href="all_restaurant.php"><i class="fas fa-store"></i> All Restaurants</a></li>
                    <li><a href="update_category.php"><i class="fas fa-tag"></i> Add Category</a></li>
                    <li><a href="update_restaurant.php"><i class="fas fa-plus"></i> Add Restaurant</a></li>
                </ul>
            </li>

            <li>
                <a class="menu-toggle" onclick="toggleSubmenu(event, 'menuMenu')">
                    <i class="fas fa-list"></i> <span>Menu</span>
                </a>
                <ul class="submenu" id="menuMenu">
                    <li><a href="all_menu.php"><i class="fas fa-utensils"></i> All Menu</a></li>
                    <li><a href="add_menu.php"><i class="fas fa-plus"></i> Add Menu</a></li>
                </ul>
            </li>

            <li><a href="orders_management.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
        </ul>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Welcome back! Here's your business overview.</p>
    </div>

    <!-- Dashboard Stats Grid -->
    <div class="dashboard-grid">
        <?php
        // Count Restaurants
        $sql = "SELECT COUNT(*) as count FROM restaurant LIMIT 1";
        $result = mysqli_query($db, $sql);
        $restaurant_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-store"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $restaurant_count; ?></p>
                <p class="stat-label">Restaurants</p>
            </div>
        </div>

        <?php
        // Count Dishes
        $sql = "SELECT COUNT(*) as count FROM dishes LIMIT 1";
        $result = mysqli_query($db, $sql);
        $dishes_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-bowl-food"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $dishes_count; ?></p>
                <p class="stat-label">Dishes</p>
            </div>
        </div>

        <?php
        // Count Users
        $sql = "SELECT COUNT(*) as count FROM users LIMIT 1";
        $result = mysqli_query($db, $sql);
        $users_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $users_count; ?></p>
                <p class="stat-label">Total Users</p>
            </div>
        </div>

        <?php
        // Count Orders
        $sql = "SELECT COUNT(*) as count FROM users_orders LIMIT 1";
        $result = mysqli_query($db, $sql);
        $orders_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $orders_count; ?></p>
                <p class="stat-label">Total Orders</p>
            </div>
        </div>

        <?php
        // Count Categories
        $sql = "SELECT COUNT(*) as count FROM res_category LIMIT 1";
        $result = mysqli_query($db, $sql);
        $category_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-th-large"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $category_count; ?></p>
                <p class="stat-label">Categories</p>
            </div>
        </div>

        <?php
        // Count Processing Orders
        $sql = "SELECT COUNT(*) as count FROM users_orders WHERE status = 'in process' LIMIT 1";
        $result = mysqli_query($db, $sql);
        $processing_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-spinner"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $processing_count; ?></p>
                <p class="stat-label">Processing</p>
            </div>
        </div>

        <?php
        // Count Delivered Orders
        $sql = "SELECT COUNT(*) as count FROM users_orders WHERE status = 'closed' LIMIT 1";
        $result = mysqli_query($db, $sql);
        $delivered_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $delivered_count; ?></p>
                <p class="stat-label">Delivered</p>
            </div>
        </div>

        <?php
        // Count Cancelled Orders
        $sql = "SELECT COUNT(*) as count FROM users_orders WHERE status = 'rejected' LIMIT 1";
        $result = mysqli_query($db, $sql);
        $cancelled_count = ($result && $row = mysqli_fetch_assoc($result)) ? $row['count'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value"><?php echo $cancelled_count; ?></p>
                <p class="stat-label">Cancelled</p>
            </div>
        </div>

        <?php
        // Calculate Total Earnings
        $sql = "SELECT COALESCE(SUM(price), 0) as total_earnings FROM users_orders WHERE status = 'closed'";
        $result = mysqli_query($db, $sql);
        $total_earnings = ($result && $row = mysqli_fetch_assoc($result)) ? (float)$row['total_earnings'] : 0;
        ?>
        <div class="dashboard-card">
            <div class="card-header-top">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
            </div>
            <div class="stat-content">
                <p class="stat-value">$<?php echo number_format($total_earnings, 2); ?></p>
                <p class="stat-label">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer>
    <p>&copy; 2024 Admin Dashboard. All rights reserved.</p>
</footer>

<script src="js/lib/jquery/jquery.min.js"></script>
<script src="js/lib/bootstrap/js/popper.min.js"></script>
<script src="js/lib/bootstrap/js/bootstrap.min.js"></script>

<script>
    // Toggle Profile Dropdown
    function toggleProfileDropdown() {
        var dropdown = document.getElementById('profileDropdown');
        dropdown.classList.toggle('active');
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        var dropdown = document.getElementById('profileDropdown');
        var profileSection = document.querySelector('.profile-section');
        
        if (!profileSection.contains(event.target) && !dropdown.contains(event.target)) {
            dropdown.classList.remove('active');
        }
    });

    // Toggle submenu function
    function toggleSubmenu(event, menuId) {
        event.preventDefault();
        var submenu = document.getElementById(menuId);
        var toggle = event.currentTarget;
        
        submenu.classList.toggle('active');
        toggle.classList.toggle('active');
    }

    // Sidebar mobile toggle
    function toggleSidebar() {
        var sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        var sidebar = document.getElementById('sidebar');
        var hamburger = document.querySelector('.hamburger');
        
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(event.target) && !hamburger?.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        }
    });
</script>

</body>
</html>