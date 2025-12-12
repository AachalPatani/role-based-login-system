<?php
session_start();
include "config/db.php";

// Check if user is admin
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "admin"){
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Check if the users table has created_at column
$checkColumnQuery = "SHOW COLUMNS FROM users LIKE 'created_at'";
$columnResult = mysqli_query($conn, $checkColumnQuery);
$hasCreatedAtColumn = mysqli_num_rows($columnResult) > 0;

// Initialize statistics variables
$total_vendors = 0;
$active_locations = 0;
$month_total = 0;

// Fetch statistics with error handling
try {
    // Total vendors
    $totalQuery = "SELECT COUNT(*) as total FROM users WHERE role = 'vendor'";
    $totalResult = mysqli_query($conn, $totalQuery);
    if($totalResult && mysqli_num_rows($totalResult) > 0) {
        $totalData = mysqli_fetch_assoc($totalResult);
        $total_vendors = $totalData['total'] ?? 0;
    }
    
    // Active locations
    $locationsQuery = "SELECT COUNT(DISTINCT assigned_location) as locations FROM users WHERE role = 'vendor' AND assigned_location IS NOT NULL AND assigned_location != ''";
    $locationsResult = mysqli_query($conn, $locationsQuery);
    if($locationsResult && mysqli_num_rows($locationsResult) > 0) {
        $locationsData = mysqli_fetch_assoc($locationsResult);
        $active_locations = $locationsData['locations'] ?? 0;
    }
    
    // This month's vendors - Adjust query based on column existence
    if($hasCreatedAtColumn) {
        $monthQuery = "SELECT COUNT(*) as month_total FROM users WHERE role = 'vendor' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
    } else {
        $monthQuery = "SELECT COUNT(*) as month_total FROM users WHERE role = 'vendor'";
    }
    $monthResult = mysqli_query($conn, $monthQuery);
    if($monthResult && mysqli_num_rows($monthResult) > 0) {
        $monthData = mysqli_fetch_assoc($monthResult);
        $month_total = $monthData['month_total'] ?? 0;
    }
} catch(Exception $e) {
    // Silently fail - statistics are not critical
    error_log("Error fetching statistics: " . $e->getMessage());
}

// Handle vendor creation
if(isset($_POST['create'])){
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = mysqli_real_escape_string($conn, $_POST['password'] ?? '');
    $location = mysqli_real_escape_string($conn, $_POST['location'] ?? '');
    
    // Validation
    if(empty($username) || empty($password) || empty($location)) {
        $error = "All fields are required!";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        // Check if username already exists
        $checkQuery = "SELECT id FROM users WHERE username = '$username'";
        $checkResult = mysqli_query($conn, $checkQuery);
        
        if($checkResult && mysqli_num_rows($checkResult) > 0){
            $error = "Username already exists! Please choose a different username.";
        } else {
            // Create vendor with or without created_at column
            if($hasCreatedAtColumn) {
                $query = "INSERT INTO users(username, password, role, assigned_location, created_at)
                          VALUES ('$username', '$password', 'vendor', '$location', NOW())";
            } else {
                $query = "INSERT INTO users(username, password, role, assigned_location)
                          VALUES ('$username', '$password', 'vendor', '$location')";
            }
            
            if(mysqli_query($conn, $query)){
                $success = "Vendor account created successfully!";
                
                // Refresh statistics
                $total_vendors++;
                
                // Clear form fields
                $_POST = array();
            } else {
                $error = "Error creating vendor: " . mysqli_error($conn);
                // Debug: Show the actual query
                // $error .= "<br>Query: " . $query;
            }
        }
    }
}

// Get recent vendors
$recentVendors = [];
if($hasCreatedAtColumn) {
    $recentQuery = "SELECT id, username, assigned_location, created_at FROM users 
                    WHERE role = 'vendor' ORDER BY created_at DESC LIMIT 5";
} else {
    $recentQuery = "SELECT id, username, assigned_location FROM users 
                    WHERE role = 'vendor' ORDER BY id DESC LIMIT 5";
}
$recentResult = mysqli_query($conn, $recentQuery);
if($recentResult && mysqli_num_rows($recentResult) > 0) {
    while($row = mysqli_fetch_assoc($recentResult)) {
        $recentVendors[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Vendor | Bus Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Admin Dashboard Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f9ff 0%, #e8f1ff 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .admin-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Navigation Bar */
        .admin-navbar {
            background: white;
            padding: 15px 40px;
            box-shadow: 0 4px 12px rgba(0, 82, 212, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
        }
        
        .nav-brand .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #0052D4 0%, #1A7CFF 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            margin-right: 15px;
        }
        
        .nav-brand h2 {
            font-size: 22px;
            color: #0052D4;
            font-weight: 700;
        }
        
        .nav-brand span {
            color: #1A7CFF;
        }
        
        .nav-brand .panel-label {
            font-size: 14px;
            color: #6c757d;
            margin-left: 10px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            background: #f9fbff;
            padding: 8px 15px;
            border-radius: 25px;
            border: 1px solid #e1e9ff;
        }
        
        .user-profile i {
            color: #0052D4;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .user-profile span {
            font-weight: 500;
            color: #333;
        }
        
        .user-role {
            background: #e8f4ff;
            color: #0052D4;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .nav-links {
            display: flex;
            gap: 5px;
            background: #f9fbff;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid #e1e9ff;
        }
        
        .nav-link {
            padding: 10px 20px;
            text-decoration: none;
            color: #6c757d;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-link:hover {
            color: #0052D4;
            background: white;
        }
        
        .nav-link.active {
            background: linear-gradient(135deg, #0052D4 0%, #1A7CFF 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 82, 212, 0.2);
        }
        
        .logout-btn {
            background: #ffeaea;
            color: #d32f2f;
            border: none;
            padding: 8px 18px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: #ffd6d6;
        }
        
        /* Main Content */
        .admin-main {
            padding: 30px 40px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: #0052D4;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .page-header p {
            color: #6c757d;
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Layout Container */
        .layout-container {
            display: flex;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .left-column {
            flex: 1;
            max-width: 800px;
        }
        
        .right-column {
            flex: 1;
            max-width: 400px;
        }
        
        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            transition: all 0.3s ease;
            text-align: center;
            border-left: 4px solid #0052D4;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 82, 212, 0.12);
        }
        
        .stat-card i {
            font-size: 32px;
            color: #0052D4;
            margin-bottom: 15px;
            display: block;
        }
        
        .stat-card h3 {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Create Vendor Card */
        .create-vendor-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            margin-bottom: 40px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .create-vendor-header {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .create-vendor-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: #0052D4;
            margin-bottom: 10px;
        }
        
        .create-vendor-header p {
            color: #6c757d;
            font-size: 15px;
        }
        
        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            font-size: 15px;
            animation: slideDown 0.3s ease-out;
        }
        
        .alert-success {
            background: #e8f7f0;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .alert-success i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        .alert-error {
            background: #ffeaea;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }
        
        .alert-error i {
            margin-right: 10px;
            font-size: 18px;
        }
        
        /* Form Styles */
        .vendor-form {
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 15px;
        }
        
        .form-label .required {
            color: #d32f2f;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #0052D4;
            font-size: 18px;
            z-index: 1;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 16px 16px 50px;
            border: 1.5px solid #e1e9ff;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 400;
            color: #333;
            background: #f9fbff;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #0052D4;
            background: white;
            box-shadow: 0 0 0 3px rgba(0, 82, 212, 0.1);
        }
        
        .form-control::placeholder {
            color: #8a9bb2;
        }
        
        .form-hint {
            font-size: 13px;
            color: #6c757d;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #f9fbff;
            border-radius: 8px;
            border-left: 3px solid #1A7CFF;
        }
        
        .form-hint i {
            color: #1A7CFF;
        }
        
        .password-strength {
            margin-top: 10px;
            height: 4px;
            background: #e1e9ff;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .strength-weak { background: #d32f2f; width: 25%; }
        .strength-fair { background: #ff9800; width: 50%; }
        .strength-good { background: #4caf50; width: 75%; }
        .strength-strong { background: #2e7d32; width: 100%; }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 35px;
        }
        
        .btn {
            padding: 16px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #0052D4 0%, #1A7CFF 100%);
            color: white;
            box-shadow: 0 5px 15px rgba(0, 82, 212, 0.2);
            flex: 1;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #0042b0 0%, #0066ff 100%);
            box-shadow: 0 8px 20px rgba(0, 82, 212, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: white;
            color: #0052D4;
            border: 1.5px solid #e1e9ff;
        }
        
        .btn-secondary:hover {
            background: #f9fbff;
            border-color: #0052D4;
        }
        
        /* Recent Vendors Card */
        .recent-vendors-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            height: fit-content;
        }
        
        .recent-vendors-card h3 {
            font-size: 24px;
            font-weight: 700;
            color: #0052D4;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .recent-vendors-card h3 i {
            font-size: 20px;
        }
        
        /* Quick Actions */
        .quick-actions-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            margin-top: 30px;
        }
        
        .quick-actions-card h3 {
            font-size: 24px;
            font-weight: 700;
            color: #0052D4;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quick-actions-card h3 i {
            font-size: 20px;
        }
        
        .quick-actions-list {
            list-style: none;
        }
        
        .quick-action-item {
            margin-bottom: 15px;
        }
        
        .quick-action-link {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #f9fbff;
            border-radius: 12px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid #e1e9ff;
        }
        
        .quick-action-link:hover {
            background: white;
            border-color: #0052D4;
            transform: translateX(5px);
        }
        
        .quick-action-link i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #0052D4 0%, #1A7CFF 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            margin-right: 15px;
        }
        
        .quick-action-link span {
            font-weight: 500;
            font-size: 15px;
        }
        
        /* Vendors List */
        .vendors-list {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .vendor-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #f1f5ff;
            transition: all 0.3s ease;
        }
        
        .vendor-item:hover {
            background: #f9fbff;
            border-radius: 10px;
        }
        
        .vendor-item:last-child {
            border-bottom: none;
        }
        
        .vendor-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0052D4, #1A7CFF);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            font-weight: 600;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .vendor-info {
            flex: 1;
        }
        
        .vendor-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .vendor-id {
            font-size: 12px;
            color: #8a9bb2;
            background: #f1f5ff;
            padding: 2px 8px;
            border-radius: 10px;
        }
        
        .vendor-location {
            font-size: 13px;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .vendor-location i {
            color: #1A7CFF;
            font-size: 12px;
        }
        
        .vendor-date {
            font-size: 12px;
            color: #8a9bb2;
            margin-top: 3px;
        }
        
        .no-vendors {
            text-align: center;
            padding: 40px 20px;
            color: #8a9bb2;
        }
        
        .no-vendors i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .layout-container {
                flex-direction: column;
            }
            
            .left-column, .right-column {
                max-width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .admin-navbar {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                order: 3;
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
            
            .admin-main {
                padding: 20px;
            }
            
            .create-vendor-card {
                padding: 25px 20px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .page-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body class="admin-container">
    <!-- Navigation Bar -->
    <nav class="admin-navbar">
        <div class="nav-brand">
            <div class="logo">
                <i class="fas fa-bus"></i>
            </div>
            <h2>BusLink<span>Pro</span> <span class="panel-label">| Admin Panel</span></h2>
        </div>
        
        <div class="nav-links">
            <a href="dashboard_admin.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="admin_create_vendor.php" class="nav-link active"><i class="fas fa-user-plus"></i> Create Vendor</a>
            <a href="manage_vendors.php" class="nav-link"><i class="fas fa-users-cog"></i> Manage Vendors</a>
            <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> Settings</a>
        </div>
        
        <div class="user-info">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['user']['username'] ?? 'Admin'); ?></span>
            </div>
            <div class="user-role">
                <i class="fas fa-shield-alt"></i> <?php echo htmlspecialchars($_SESSION['user']['role'] ?? 'admin'); ?>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="admin-main">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Create New Vendor</h1>
            <p>Add new vendor accounts to the BusLinkPro system</p>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo $total_vendors; ?></h3>
                <p>Total Vendors</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-map-marker-alt"></i>
                <h3><?php echo $active_locations; ?></h3>
                <p>Active Locations</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-plus"></i>
                <h3><?php echo $month_total; ?></h3>
                <p>Total Vendors</p>
            </div>
        </div>
        
        <!-- Main Layout -->
        <div class="layout-container">
            <!-- Left Column: Create Vendor Form -->
            <div class="left-column">
                <div class="create-vendor-card">
                    <div class="create-vendor-header">
                        <h2>Add New Vendor Account</h2>
                        <p>Fill in the details below to create a new vendor account</p>
                    </div>
                    
                    <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="vendor-form">
                        <div class="form-group">
                            <label class="form-label">Vendor Username <span class="required">*</span></label>
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" name="username" class="form-control" 
                                       placeholder="Enter unique username" required
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-info-circle"></i>
                                Choose a unique username for the vendor
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Password <span class="required">*</span></label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" name="password" id="password" class="form-control" 
                                       placeholder="Enter secure password" required>
                            </div>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="passwordStrength"></div>
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-shield-alt"></i>
                                Password must be at least 6 characters long
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Assign Location <span class="required">*</span></label>
                            <div class="input-with-icon">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" name="location" class="form-control" 
                                       placeholder="e.g., Downtown Terminal, North Station, etc." required
                                       value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
                            </div>
                            <div class="form-hint">
                                <i class="fas fa-lightbulb"></i>
                                Common locations: Downtown Terminal, North Station, West Bus Depot, Central Hub
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="create" class="btn btn-primary">
                                <i class="fas fa-plus-circle"></i> Create Vendor Account
                            </button>
                            <button type="reset" class="btn btn-secondary" id="clearForm">
                                <i class="fas fa-redo"></i> Clear Form
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Right Column: Recent Vendors & Quick Actions -->
            <div class="right-column">
                <!-- Recent Vendors -->
                <div class="recent-vendors-card">
                    <h3><i class="fas fa-history"></i> Recent Vendors</h3>
                    
                    <div class="vendors-list">
                        <?php if(!empty($recentVendors)): ?>
                            <?php foreach($recentVendors as $vendor): ?>
                            <div class="vendor-item">
                                <div class="vendor-avatar">
                                    <?php echo strtoupper(substr($vendor['username'], 0, 1)); ?>
                                </div>
                                <div class="vendor-info">
                                    <div class="vendor-name">
                                        <?php echo htmlspecialchars($vendor['username']); ?>
                                        <span class="vendor-id">#<?php echo $vendor['id']; ?></span>
                                    </div>
                                    <div class="vendor-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($vendor['assigned_location']); ?>
                                    </div>
                                    <?php if(isset($vendor['created_at'])): ?>
                                    <div class="vendor-date">
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('M d, Y', strtotime($vendor['created_at'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-vendors">
                                <i class="fas fa-user-slash"></i>
                                <h4>No vendors yet</h4>
                                <p>Create your first vendor to get started</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions-card">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    
                    <ul class="quick-actions-list">
                        <li class="quick-action-item">
                            <a href="manage_vendors.php" class="quick-action-link">
                                <i class="fas fa-users-cog"></i>
                                <span>Manage All Vendors</span>
                            </a>
                        </li>
                        <li class="quick-action-item">
                            <a href="reports.php" class="quick-action-link">
                                <i class="fas fa-chart-bar"></i>
                                <span>Generate Reports</span>
                            </a>
                        </li>
                        <li class="quick-action-item">
                            <a href="settings.php" class="quick-action-link">
                                <i class="fas fa-cog"></i>
                                <span>System Settings</span>
                            </a>
                        </li>
                        <li class="quick-action-item">
                            <a href="dashboard_admin.php" class="quick-action-link">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Back to Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password strength indicator
            const passwordInput = document.getElementById('password');
            const strengthBar = document.getElementById('passwordStrength');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                // Length check
                if (password.length >= 6) strength++;
                if (password.length >= 8) strength++;
                
                // Complexity checks
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                // Update strength bar
                strengthBar.className = 'password-strength-bar';
                if (password.length === 0) {
                    strengthBar.style.width = '0%';
                } else if (strength <= 2) {
                    strengthBar.className += ' strength-weak';
                } else if (strength === 3) {
                    strengthBar.className += ' strength-fair';
                } else if (strength === 4) {
                    strengthBar.className += ' strength-good';
                } else {
                    strengthBar.className += ' strength-strong';
                }
            });
            
            // Clear form button
            document.getElementById('clearForm').addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelector('form').reset();
                strengthBar.style.width = '0%';
                strengthBar.className = 'password-strength-bar';
                
                // Show notification
                showNotification('Form cleared successfully!', 'success');
            });
            
            // Form validation
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const username = document.querySelector('input[name="username"]').value.trim();
                const password = document.querySelector('input[name="password"]').value;
                const location = document.querySelector('input[name="location"]').value.trim();
                
                let errors = [];
                
                if (!username) errors.push('Username is required');
                if (!password) errors.push('Password is required');
                if (!location) errors.push('Location is required');
                
                if (password.length < 6) errors.push('Password must be at least 6 characters');
                
                if (errors.length > 0) {
                    e.preventDefault();
                    showNotification(errors.join('<br>'), 'error');
                }
            });
            
            // Notification function
            function showNotification(message, type) {
                // Remove existing notifications
                const existing = document.querySelectorAll('.custom-notification');
                existing.forEach(note => note.remove());
                
                // Create notification element
                const notification = document.createElement('div');
                notification.className = `custom-notification notification-${type}`;
                notification.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                    <div>${message}</div>
                    <button class="close-notification"><i class="fas fa-times"></i></button>
                `;
                
                // Add styles
                notification.style.cssText = `
                    position: fixed;
                    top: 100px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 10px;
                    background: ${type === 'success' ? '#e8f7f0' : '#ffeaea'};
                    color: ${type === 'success' ? '#2e7d32' : '#d32f2f'};
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                    z-index: 10000;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease-out;
                    border-left: 4px solid ${type === 'success' ? '#2e7d32' : '#d32f2f'};
                `;
                
                // Close button
                const closeBtn = notification.querySelector('.close-notification');
                closeBtn.style.cssText = `
                    background: none;
                    border: none;
                    color: inherit;
                    cursor: pointer;
                    margin-left: auto;
                    opacity: 0.7;
                    transition: opacity 0.3s ease;
                `;
                closeBtn.addEventListener('mouseenter', () => closeBtn.style.opacity = '1');
                closeBtn.addEventListener('mouseleave', () => closeBtn.style.opacity = '0.7');
                closeBtn.addEventListener('click', () => {
                    notification.style.animation = 'slideOutRight 0.3s ease-out forwards';
                    setTimeout(() => notification.remove(), 300);
                });
                
                // Add animation keyframes
                if (!document.querySelector('#notification-animations')) {
                    const style = document.createElement('style');
                    style.id = 'notification-animations';
                    style.textContent = `
                        @keyframes slideInRight {
                            from { transform: translateX(100%); opacity: 0; }
                            to { transform: translateX(0); opacity: 1; }
                        }
                        @keyframes slideOutRight {
                            from { transform: translateX(0); opacity: 1; }
                            to { transform: translateX(100%); opacity: 0; }
                        }
                    `;
                    document.head.appendChild(style);
                }
                
                document.body.appendChild(notification);
                
                // Auto-remove after 5 seconds
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.style.animation = 'slideOutRight 0.3s ease-out forwards';
                        setTimeout(() => notification.remove(), 300);
                    }
                }, 5000);
            }
        });
    </script>
</body>
</html>