<?php
session_start();
include "config/db.php";

// Check if user is vendor
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "vendor"){
    header("Location: login.php");
    exit();
}

$vendor_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$assigned_location = $_SESSION['user']['assigned_location'] ?? 'Not Assigned';

// Fetch statistics
$stats = [];

// Total sub-vendors
$query = "SELECT COUNT(*) as total FROM users WHERE parent_vendor_id = '$vendor_id' AND role = 'subvendor'";
$result = mysqli_query($conn, $query);
if($result && $row = mysqli_fetch_assoc($result)) {
    $stats['total_subvendors'] = $row['total'];
} else {
    $stats['total_subvendors'] = 0;
}

// Active sub-vendors (dummy data for now)
$stats['active_subvendors'] = $stats['total_subvendors'];

// Today's reports (dummy data)
$stats['today_reports'] = 5;

// Performance rating (dummy data)
$stats['performance_rating'] = 92;

// Recent activities
$activities = [
    ['time' => '30 min ago', 'action' => 'New sub-vendor "RouteOperator1" created', 'icon' => 'user-plus', 'color' => 'green'],
    ['time' => '2 hours ago', 'action' => 'Monthly performance report generated', 'icon' => 'chart-bar', 'color' => 'blue'],
    ['time' => '4 hours ago', 'action' => 'Location inventory updated', 'icon' => 'clipboard-check', 'color' => 'orange'],
    ['time' => '6 hours ago', 'action' => 'Maintenance schedule reviewed', 'icon' => 'tools', 'color' => 'purple'],
    ['time' => 'Yesterday', 'action' => 'Quarterly meeting with admin completed', 'icon' => 'users', 'color' => 'red'],
];

// Recent sub-vendors
$recentSubvendors = [];
$recentQuery = "SELECT id, username, assigned_location FROM users 
                WHERE parent_vendor_id = '$vendor_id' AND role = 'subvendor' 
                ORDER BY id DESC LIMIT 5";
$recentResult = mysqli_query($conn, $recentQuery);
if($recentResult && mysqli_num_rows($recentResult) > 0) {
    while($row = mysqli_fetch_assoc($recentResult)) {
        $recentSubvendors[] = $row;
    }
}

// Quick reports
$quick_reports = [
    ['title' => 'Daily Operations', 'icon' => 'clipboard-list', 'count' => 3, 'color' => '#2ED573'],
    ['title' => 'Maintenance Logs', 'icon' => 'tools', 'count' => 7, 'color' => '#1E90FF'],
    ['title' => 'Passenger Stats', 'icon' => 'users', 'count' => 42, 'color' => '#9C88FF'],
    ['title' => 'Fuel Consumption', 'icon' => 'gas-pump', 'count' => 15, 'color' => '#FF9F43'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard | Bus Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Vendor Dashboard Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f0fff4 0%, #e6fff0 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .vendor-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Navigation Bar */
        .vendor-navbar {
            background: white;
            padding: 15px 40px;
            box-shadow: 0 4px 12px rgba(46, 213, 115, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 3px solid #2ED573;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
        }
        
        .nav-brand .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #2ED573 0%, #32FF7E 100%);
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
            color: #2ED573;
            font-weight: 700;
        }
        
        .nav-brand span {
            color: #00C853;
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
            background: #f0fff4;
            padding: 8px 15px;
            border-radius: 25px;
            border: 1px solid #c8e6c9;
        }
        
        .user-profile i {
            color: #2ED573;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .user-profile span {
            font-weight: 500;
            color: #333;
        }
        
        .user-role {
            background: #e8f7f0;
            color: #2ED573;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .location-badge {
            background: #e8f7f0;
            color: #2ED573;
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
            background: #f0fff4;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid #c8e6c9;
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
            color: #2ED573;
            background: white;
        }
        
        .nav-link.active {
            background: linear-gradient(135deg, #2ED573 0%, #32FF7E 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(46, 213, 115, 0.2);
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
        .vendor-main {
            padding: 30px 40px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #2ED573 0%, #32FF7E 100%);
            border-radius: 20px;
            padding: 40px;
            color: white;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(46, 213, 115, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .welcome-banner::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .banner-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
        }
        
        .banner-content h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .banner-content p {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .banner-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .banner-btn {
            padding: 12px 25px;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            backdrop-filter: blur(10px);
        }
        
        .banner-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-3px);
        }
        
        .banner-btn.primary {
            background: white;
            color: #2ED573;
            border-color: white;
        }
        
        .banner-btn.primary:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        
        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(46, 213, 115, 0.08);
            border: 1px solid #e8f7f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(46, 213, 115, 0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.green::before {
            background: linear-gradient(to bottom, #2ED573, #32FF7E);
        }
        
        .stat-card.blue::before {
            background: linear-gradient(to bottom, #1E90FF, #4DA6FF);
        }
        
        .stat-card.orange::before {
            background: linear-gradient(to bottom, #FF9F43, #FFAF60);
        }
        
        .stat-card.purple::before {
            background: linear-gradient(to bottom, #9C88FF, #AEA2FF);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #2ED573, #32FF7E);
        }
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #1E90FF, #4DA6FF);
        }
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #FF9F43, #FFAF60);
        }
        
        .stat-icon.purple {
            background: linear-gradient(135deg, #9C88FF, #AEA2FF);
        }
        
        .trend {
            font-size: 14px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .trend.up {
            background: #e8f7f0;
            color: #2e7d32;
        }
        
        .trend.down {
            background: #ffeaea;
            color: #d32f2f;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Quick Actions */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 40px 0 25px;
        }
        
        .section-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #2ED573;
        }
        
        .section-header a {
            color: #2ED573;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .section-header a:hover {
            color: #00C853;
            gap: 12px;
        }
        
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(46, 213, 115, 0.08);
            border: 1px solid #e8f7f0;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(46, 213, 115, 0.15);
        }
        
        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 20px;
        }
        
        .action-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .action-card p {
            color: #6c757d;
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(46, 213, 115, 0.08);
            border: 1px solid #e8f7f0;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e8f7f0;
        }
        
        .card-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #2ED573;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all {
            color: #2ED573;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .view-all:hover {
            color: #00C853;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0fff4;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            flex-shrink: 0;
        }
        
        .activity-icon.green {
            background: linear-gradient(135deg, #2ED573, #32FF7E);
        }
        
        .activity-icon.blue {
            background: linear-gradient(135deg, #1E90FF, #4DA6FF);
        }
        
        .activity-icon.orange {
            background: linear-gradient(135deg, #FF9F43, #FFAF60);
        }
        
        .activity-icon.purple {
            background: linear-gradient(135deg, #9C88FF, #AEA2FF);
        }
        
        .activity-icon.red {
            background: linear-gradient(135deg, #FF4757, #FF6B81);
        }
        
        .activity-content h4 {
            font-size: 15px;
            font-weight: 500;
            color: #333;
            margin-bottom: 5px;
        }
        
        .activity-time {
            font-size: 13px;
            color: #8a9bb2;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Sub-vendors List */
        .subvendors-list {
            list-style: none;
        }
        
        .subvendor-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f0fff4;
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid #c8e6c9;
            transition: all 0.3s ease;
        }
        
        .subvendor-item:hover {
            background: white;
            border-color: #2ED573;
            transform: translateX(5px);
        }
        
        .subvendor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2ED573, #32FF7E);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
            font-weight: 600;
        }
        
        .subvendor-info {
            flex: 1;
        }
        
        .subvendor-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        
        .subvendor-info p {
            font-size: 12px;
            color: #6c757d;
        }
        
        /* Reports Grid */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .report-item {
            background: #f0fff4;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 1px solid #c8e6c9;
            transition: all 0.3s ease;
        }
        
        .report-item:hover {
            background: white;
            border-color: #2ED573;
            transform: translateY(-3px);
        }
        
        .report-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin: 0 auto 15px;
        }
        
        .report-item h4 {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .report-count {
            font-size: 24px;
            font-weight: 700;
            color: #2ED573;
        }
        
        /* Location Info Card */
        .location-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(46, 213, 115, 0.08);
            border: 1px solid #e8f7f0;
            margin-top: 30px;
        }
        
        .location-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .location-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: linear-gradient(135deg, #2ED573, #32FF7E);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .location-info h3 {
            font-size: 22px;
            font-weight: 700;
            color: #2ED573;
            margin-bottom: 5px;
        }
        
        .location-info p {
            color: #6c757d;
            font-size: 14px;
        }
        
        .location-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .detail-item {
            background: #f0fff4;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #c8e6c9;
        }
        
        .detail-item h4 {
            font-size: 14px;
            color: #8a9bb2;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .detail-item p {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        
        /* Footer */
        .dashboard-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #c8e6c9;
            color: #8a9bb2;
            font-size: 14px;
            text-align: center;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .vendor-navbar {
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
            
            .vendor-main {
                padding: 20px;
            }
            
            .welcome-banner {
                padding: 30px 20px;
            }
            
            .banner-content h1 {
                font-size: 28px;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }
            
            .banner-actions {
                flex-direction: column;
            }
            
            .banner-btn {
                width: 100%;
                justify-content: center;
            }
            
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
            
            .reports-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stat-card, .action-card, .content-card, .location-card {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body class="vendor-container">
    <!-- Navigation Bar -->
    <nav class="vendor-navbar">
        <div class="nav-brand">
            <div class="logo">
                <i class="fas fa-bus"></i>
            </div>
            <h2>BusLink<span>Pro</span> <span class="panel-label">| Vendor Panel</span></h2>
        </div>
        
        <div class="nav-links">
            <a href="dashboard_vendor.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="vendor_create_subuser.php" class="nav-link"><i class="fas fa-user-plus"></i> Create Sub-Vendor</a>
            <a href="manage_subvendors.php" class="nav-link"><i class="fas fa-users-cog"></i> Manage Sub-Vendors</a>
            <a href="vendor_reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a>
            <a href="vendor_profile.php" class="nav-link"><i class="fas fa-user-cog"></i> Profile</a>
        </div>
        
        <div class="user-info">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($username); ?></span>
            </div>
            <div class="user-role">
                <i class="fas fa-store"></i> Vendor
            </div>
            <div class="location-badge">
                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($assigned_location); ?>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="vendor-main">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="banner-content">
                <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
                <p>Vendor Dashboard for <?php echo htmlspecialchars($assigned_location); ?> location management</p>
                
                <div class="banner-actions">
                    <a href="vendor_create_subuser.php" class="banner-btn primary">
                        <i class="fas fa-user-plus"></i> Create New Sub-Vendor
                    </a>
                    <a href="vendor_reports.php" class="banner-btn">
                        <i class="fas fa-chart-bar"></i> View Reports
                    </a>
                    <a href="manage_subvendors.php" class="banner-btn">
                        <i class="fas fa-users-cog"></i> Manage Sub-Vendors
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card green">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 12%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_subvendors']; ?></div>
                <div class="stat-label">Total Sub-Vendors</div>
            </div>
            
            <div class="stat-card blue">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 8%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['active_subvendors']; ?></div>
                <div class="stat-label">Active Sub-Vendors</div>
            </div>
            
            <div class="stat-card orange">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 15%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['today_reports']; ?></div>
                <div class="stat-label">Today's Reports</div>
            </div>
            
            <div class="stat-card purple">
                <div class="stat-header">
                    <div class="stat-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 5%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['performance_rating']; ?>%</div>
                <div class="stat-label">Performance Rating</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="section-header">
            <h2>Quick Actions</h2>
            <a href="#">
                View All Actions
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="quick-actions-grid">
            <a href="vendor_create_subuser.php" class="action-card" onclick="handleAction('Create Sub-Vendor')">
                <div class="action-icon" style="background: #2ED573">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h3>Create Sub-Vendor</h3>
                <p>Add new sub-vendor accounts under your management</p>
            </a>
            
            <a href="manage_subvendors.php" class="action-card" onclick="handleAction('Manage Sub-Vendors')">
                <div class="action-icon" style="background: #1E90FF">
                    <i class="fas fa-users-cog"></i>
                </div>
                <h3>Manage Sub-Vendors</h3>
                <p>View and manage all your sub-vendor accounts</p>
            </a>
            
            <a href="vendor_reports.php" class="action-card" onclick="handleAction('Generate Reports')">
                <div class="action-icon" style="background: #FF9F43">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <h3>Generate Reports</h3>
                <p>Create performance and operational reports</p>
            </a>
            
            <a href="vendor_profile.php" class="action-card" onclick="handleAction('Update Profile')">
                <div class="action-icon" style="background: #9C88FF">
                    <i class="fas fa-user-cog"></i>
                </div>
                <h3>Update Profile</h3>
                <p>Manage your vendor profile and settings</p>
            </a>
        </div>
        
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Activity -->
            <div class="content-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-history"></i>
                        Recent Activity
                    </h3>
                    <a href="#" class="view-all">View All</a>
                </div>
                
                <ul class="activity-list">
                    <?php foreach($activities as $activity): ?>
                    <li class="activity-item">
                        <div class="activity-icon <?php echo $activity['color']; ?>">
                            <i class="fas fa-<?php echo $activity['icon']; ?>"></i>
                        </div>
                        <div class="activity-content">
                            <h4><?php echo $activity['action']; ?></h4>
                            <div class="activity-time">
                                <i class="far fa-clock"></i>
                                <?php echo $activity['time']; ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Recent Sub-Vendors -->
            <div class="content-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-user-friends"></i>
                        Recent Sub-Vendors
                    </h3>
                    <a href="manage_subvendors.php" class="view-all">View All</a>
                </div>
                
                <ul class="subvendors-list">
                    <?php if(!empty($recentSubvendors)): ?>
                        <?php foreach($recentSubvendors as $subvendor): ?>
                        <li class="subvendor-item" onclick="viewSubvendor(<?php echo $subvendor['id']; ?>)">
                            <div class="subvendor-avatar">
                                <?php echo strtoupper(substr($subvendor['username'], 0, 1)); ?>
                            </div>
                            <div class="subvendor-info">
                                <h4><?php echo htmlspecialchars($subvendor['username']); ?></h4>
                                <p>Location: <?php echo htmlspecialchars($subvendor['assigned_location']); ?></p>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li style="text-align: center; padding: 30px; color: #8a9bb2;">
                            <i class="fas fa-user-friends" style="font-size: 24px; margin-bottom: 10px; display: block; opacity: 0.5;"></i>
                            No sub-vendors yet. Create your first one!
                        </li>
                    <?php endif; ?>
                </ul>
                
                <!-- Quick Reports -->
                <div class="card-header" style="margin-top: 30px;">
                    <h3>
                        <i class="fas fa-chart-pie"></i>
                        Quick Reports
                    </h3>
                </div>
                
                <div class="reports-grid">
                    <?php foreach($quick_reports as $report): ?>
                    <div class="report-item" onclick="viewReport('<?php echo $report['title']; ?>')">
                        <div class="report-icon" style="background: <?php echo $report['color']; ?>">
                            <i class="fas fa-<?php echo $report['icon']; ?>"></i>
                        </div>
                        <h4><?php echo $report['title']; ?></h4>
                        <div class="report-count"><?php echo $report['count']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Location Information -->
        <div class="location-card">
            <div class="location-header">
                <div class="location-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="location-info">
                    <h3>Location Management</h3>
                    <p>Your assigned location and operational details</p>
                </div>
            </div>
            
            <div class="location-details">
                <div class="detail-item">
                    <h4>Assigned Location</h4>
                    <p><?php echo htmlspecialchars($assigned_location); ?></p>
                </div>
                
                <div class="detail-item">
                    <h4>Your Role</h4>
                    <p>Vendor Manager</p>
                </div>
                
                <div class="detail-item">
                    <h4>Sub-Vendors Managed</h4>
                    <p><?php echo $stats['total_subvendors']; ?> Accounts</p>
                </div>
                
                <div class="detail-item">
                    <h4>Account Status</h4>
                    <p style="color: #2ED573;">Active & Managing</p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <footer class="dashboard-footer">
            <p>BusLinkPro Vendor Dashboard v2.1.4 &copy; <?php echo date('Y'); ?> | Location: <?php echo htmlspecialchars($assigned_location); ?></p>
        </footer>
    </main>
    
    <script>
        // Interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Handle quick actions
            window.handleAction = function(actionName) {
                showNotification(`Opening ${actionName}...`, 'info');
                
                // Simulate action after delay
                setTimeout(() => {
                    if(actionName === 'Create Sub-Vendor') {
                        window.location.href = 'vendor_create_subuser.php';
                    }
                }, 500);
            };
            
            // View sub-vendor details
            window.viewSubvendor = function(subvendorId) {
                showNotification(`Loading sub-vendor details (ID: ${subvendorId})...`, 'info');
                
                // In a real application, this would navigate to sub-vendor details page
                setTimeout(() => {
                    showNotification(`Sub-vendor details page coming soon!`, 'info');
                }, 1000);
            };
            
            // View report
            window.viewReport = function(reportName) {
                showNotification(`Generating ${reportName} report...`, 'info');
                
                // Simulate report generation
                setTimeout(() => {
                    showNotification(`${reportName} report is ready!`, 'success');
                }, 1500);
            };
            
            // Activity item click handler
            document.querySelectorAll('.activity-item').forEach(activity => {
                activity.addEventListener('click', function() {
                    const activityName = this.querySelector('h4').textContent;
                    showNotification(`Viewing activity: ${activityName}`, 'info');
                });
            });
            
            // Simulate real-time updates
            setInterval(() => {
                // Randomly update report counts
                const reportItems = document.querySelectorAll('.report-count');
                reportItems.forEach(item => {
                    const currentCount = parseInt(item.textContent);
                    if(Math.random() > 0.8) {
                        const newCount = currentCount + Math.floor(Math.random() * 3) + 1;
                        item.textContent = newCount;
                        
                        // Update today's reports stat
                        const todayReports = document.querySelector('.stat-card.orange .stat-value');
                        const currentReports = parseInt(todayReports.textContent);
                        todayReports.textContent = currentReports + 1;
                        
                        showNotification('New report submitted by sub-vendor!', 'success');
                    }
                });
            }, 45000); // Every 45 seconds
            
            // Notification function
            function showNotification(message, type) {
                // Remove existing notifications
                const existing = document.querySelectorAll('.custom-notification');
                existing.forEach(note => note.remove());
                
                // Create notification element
                const notification = document.createElement('div');
                notification.className = `custom-notification notification-${type}`;
                notification.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'info' ? 'info-circle' : 'exclamation-circle'}"></i>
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
                    background: ${type === 'success' ? '#e8f7f0' : type === 'info' ? '#e8f4ff' : '#ffeaea'};
                    color: ${type === 'success' ? '#2e7d32' : type === 'info' ? '#0052D4' : '#d32f2f'};
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                    z-index: 10000;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease-out;
                    border-left: 4px solid ${type === 'success' ? '#2e7d32' : type === 'info' ? '#0052D4' : '#d32f2f'};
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