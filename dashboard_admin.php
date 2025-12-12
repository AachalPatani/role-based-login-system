<?php
session_start();
include "config/db.php";

// Check if user is admin
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "admin"){
    header("Location: login.php");
    exit();
}

// Fetch statistics from database
$stats = [];

// Total vendors
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'vendor'");
if($result && $row = mysqli_fetch_assoc($result)) {
    $stats['total_vendors'] = $row['total'];
} else {
    $stats['total_vendors'] = 0;
}

// Total sub-vendors
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'subvendor'");
if($result && $row = mysqli_fetch_assoc($result)) {
    $stats['total_subvendors'] = $row['total'];
} else {
    $stats['total_subvendors'] = 0;
}

// Active locations
$result = mysqli_query($conn, "SELECT COUNT(DISTINCT assigned_location) as total FROM users WHERE role = 'vendor' AND assigned_location IS NOT NULL AND assigned_location != ''");
if($result && $row = mysqli_fetch_assoc($result)) {
    $stats['active_locations'] = $row['total'];
} else {
    $stats['active_locations'] = 0;
}

// Today's activities (dummy data for now)
$stats['today_activities'] = 12;
$stats['pending_approvals'] = 3;

// Recent activities
$activities = [
    ['time' => '10 min ago', 'action' => 'New vendor "CityTransport" created', 'icon' => 'user-plus', 'color' => 'blue'],
    ['time' => '30 min ago', 'action' => 'Schedule updated for Route 101', 'icon' => 'route', 'color' => 'green'],
    ['time' => '1 hour ago', 'action' => 'System maintenance completed', 'icon' => 'tools', 'color' => 'orange'],
    ['time' => '2 hours ago', 'action' => 'Performance report generated', 'icon' => 'chart-bar', 'color' => 'purple'],
    ['time' => '3 hours ago', 'action' => 'User permissions updated', 'icon' => 'shield-alt', 'color' => 'red'],
];

// Recent vendors
$recentVendors = [];
$recentQuery = "SELECT id, username, assigned_location FROM users WHERE role = 'vendor' ORDER BY id DESC LIMIT 5";
$recentResult = mysqli_query($conn, $recentQuery);
if($recentResult && mysqli_num_rows($recentResult) > 0) {
    while($row = mysqli_fetch_assoc($recentResult)) {
        $recentVendors[] = $row;
    }
}

// Recent sub-vendors
$recentSubvendors = [];
$subvendorQuery = "SELECT id, username, assigned_location FROM users WHERE role = 'subvendor' ORDER BY id DESC LIMIT 3";
$subvendorResult = mysqli_query($conn, $subvendorQuery);
if($subvendorResult && mysqli_num_rows($subvendorResult) > 0) {
    while($row = mysqli_fetch_assoc($subvendorResult)) {
        $recentSubvendors[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Bus Management System</title>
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
        
        .admin-dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0052D4 0%, #1A7CFF 100%);
            color: white;
            padding: 25px 0;
            box-shadow: 0 0 25px rgba(0, 82, 212, 0.15);
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: all 0.3s ease;
        }
        
        .sidebar-header {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .logo {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .brand-name {
            font-size: 20px;
            font-weight: 700;
        }
        
        .brand-name span {
            color: #6CFFE6;
            font-weight: 800;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            margin-top: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6CFFE6 0%, #1A7CFF 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 600;
        }
        
        .user-info h4 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 3px;
        }
        
        .user-info p {
            font-size: 12px;
            opacity: 0.9;
            background: rgba(255, 255, 255, 0.15);
            padding: 3px 10px;
            border-radius: 20px;
            display: inline-block;
        }
        
        /* Navigation Menu */
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.7;
            padding: 0 25px 10px;
        }
        
        .nav-item {
            list-style: none;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #6CFFE6;
        }
        
        .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-left-color: #6CFFE6;
            font-weight: 600;
        }
        
        .nav-link i {
            font-size: 18px;
            width: 24px;
        }
        
        .badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 11px;
            margin-left: auto;
        }
        
        /* Main Content Area */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 25px;
            transition: all 0.3s ease;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 82, 212, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: #0052D4;
            margin-bottom: 5px;
        }
        
        .page-title p {
            color: #6c757d;
            font-size: 15px;
        }
        
        .top-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding: 12px 15px 12px 45px;
            border: 1.5px solid #e1e9ff;
            border-radius: 12px;
            width: 300px;
            font-size: 14px;
            color: #333;
            background: #f9fbff;
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #0052D4;
            background: white;
            box-shadow: 0 0 0 3px rgba(0, 82, 212, 0.1);
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #8a9bb2;
        }
        
        .notification-btn {
            position: relative;
            background: #f9fbff;
            border: 1.5px solid #e1e9ff;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0052D4;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .notification-btn:hover {
            background: #e8f1ff;
            border-color: #0052D4;
        }
        
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff4757;
            color: white;
            font-size: 10px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 82, 212, 0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.blue::before {
            background: linear-gradient(to bottom, #0052D4, #1A7CFF);
        }
        
        .stat-card.green::before {
            background: linear-gradient(to bottom, #00b894, #00d8a7);
        }
        
        .stat-card.orange::before {
            background: linear-gradient(to bottom, #ff9f43, #ffaf60);
        }
        
        .stat-card.purple::before {
            background: linear-gradient(to bottom, #a55eea, #b57bee);
        }
        
        .stat-card.red::before {
            background: linear-gradient(to bottom, #ff4757, #ff6b81);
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
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #0052D4, #1A7CFF);
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #00b894, #00d8a7);
        }
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #ff9f43, #ffaf60);
        }
        
        .stat-icon.purple {
            background: linear-gradient(135deg, #a55eea, #b57bee);
        }
        
        .stat-icon.red {
            background: linear-gradient(135deg, #ff4757, #ff6b81);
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
        
        .trend.neutral {
            background: #f0f0f0;
            color: #666;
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
            color: #0052D4;
        }
        
        .section-header a {
            color: #1A7CFF;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .section-header a:hover {
            color: #0052D4;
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
            box-shadow: 0 8px 20px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 82, 212, 0.15);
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
        
        .action-card:nth-child(1) .action-icon {
            background: linear-gradient(135deg, #0052D4, #1A7CFF);
        }
        
        .action-card:nth-child(2) .action-icon {
            background: linear-gradient(135deg, #00b894, #00d8a7);
        }
        
        .action-card:nth-child(3) .action-icon {
            background: linear-gradient(135deg, #ff9f43, #ffaf60);
        }
        
        .action-card:nth-child(4) .action-icon {
            background: linear-gradient(135deg, #a55eea, #b57bee);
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
            box-shadow: 0 8px 20px rgba(0, 82, 212, 0.08);
            border: 1px solid #eef5ff;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .card-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #0052D4;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all {
            color: #1A7CFF;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .view-all:hover {
            color: #0052D4;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5ff;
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
        
        .activity-icon.blue {
            background: linear-gradient(135deg, #0052D4, #1A7CFF);
        }
        
        .activity-icon.green {
            background: linear-gradient(135deg, #00b894, #00d8a7);
        }
        
        .activity-icon.orange {
            background: linear-gradient(135deg, #ff9f43, #ffaf60);
        }
        
        .activity-icon.purple {
            background: linear-gradient(135deg, #a55eea, #b57bee);
        }
        
        .activity-icon.red {
            background: linear-gradient(135deg, #ff4757, #ff6b81);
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
        
        /* Recent Vendors Table */
        .vendors-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .vendors-table thead tr {
            background: #f9fbff;
            border-radius: 10px;
        }
        
        .vendors-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e1e9ff;
        }
        
        .vendors-table td {
            padding: 15px;
            border-bottom: 1px solid #f1f5ff;
            color: #555;
        }
        
        .vendor-name {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .vendor-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0052D4, #1A7CFF);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            font-weight: 600;
        }
        
        .location-badge {
            background: #e8f4ff;
            color: #0052D4;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #e8f7f0;
            color: #2e7d32;
        }
        
        .status-pending {
            background: #fff4e5;
            color: #ff9800;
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
            background: #f9fbff;
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid #e1e9ff;
        }
        
        .subvendor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00b894, #00d8a7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
            font-weight: 600;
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
        
        /* Footer */
        .dashboard-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e1e9ff;
            color: #8a9bb2;
            font-size: 14px;
            text-align: center;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
                padding: 25px 0;
            }
            
            .sidebar-header {
                padding: 0 15px 30px;
            }
            
            .logo-container span, .user-info, .nav-title, .nav-link span, .badge {
                display: none;
            }
            
            .brand-name {
                font-size: 0;
            }
            
            .logo-container {
                justify-content: center;
            }
            
            .logo {
                width: 40px;
                height: 40px;
                font-size: 20px;
                margin: 0;
            }
            
            .user-profile {
                padding: 10px;
                justify-content: center;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 16px;
            }
            
            .nav-link {
                padding: 15px;
                justify-content: center;
            }
            
            .nav-link i {
                font-size: 20px;
            }
            
            .main-content {
                margin-left: 80px;
            }
            
            .search-box input {
                width: 200px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stat-card, .action-card, .content-card {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body>
    <div class="admin-dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <div class="logo">
                        <i class="fas fa-bus"></i>
                    </div>
                    <div class="brand-name">BusLink<span>Pro</span></div>
                </div>
                
                <div class="user-profile">
                    <div class="user-avatar">
                        <?php 
                        $initial = strtoupper(substr($_SESSION['user']['username'], 0, 1));
                        echo $initial;
                        ?>
                    </div>
                    <div class="user-info">
                        <h4><?php echo htmlspecialchars($_SESSION['user']['username']); ?></h4>
                        <p>Administrator</p>
                    </div>
                </div>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-title">Main Menu</div>
                <ul>
                    <li class="nav-item">
                        <a href="dashboard_admin.php" class="nav-link active">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admin_create_vendor.php" class="nav-link">
                            <i class="fas fa-user-plus"></i>
                            <span>Create Vendor</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_vendors.php" class="nav-link">
                            <i class="fas fa-users-cog"></i>
                            <span>Manage Vendors</span>
                            <span class="badge"><?php echo $stats['total_vendors']; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_subvendors.php" class="nav-link">
                            <i class="fas fa-user-friends"></i>
                            <span>Sub-vendors</span>
                            <span class="badge"><?php echo $stats['total_subvendors']; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="routes.php" class="nav-link">
                            <i class="fas fa-route"></i>
                            <span>Bus Routes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="schedules.php" class="nav-link">
                            <i class="fas fa-clock"></i>
                            <span>Schedules</span>
                        </a>
                    </li>
                </ul>
                
                <div class="nav-title" style="margin-top: 30px;">System</div>
                <ul>
                    <li class="nav-item">
                        <a href="reports.php" class="nav-link">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="settings.php" class="nav-link">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <header class="top-bar">
                <div class="page-title">
                    <h1>Admin Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user']['username']); ?>! Here's what's happening today.</p>
                </div>
                
                <div class="top-actions">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search vendors, routes, reports...">
                    </div>
                    
                    <div class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-count"><?php echo $stats['pending_approvals']; ?></span>
                    </div>
                </div>
            </header>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-header">
                        <div class="stat-icon blue">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="trend up">
                            <i class="fas fa-arrow-up"></i> 12%
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_vendors']; ?></div>
                    <div class="stat-label">Total Vendors</div>
                </div>
                
                <div class="stat-card green">
                    <div class="stat-header">
                        <div class="stat-icon green">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <div class="trend up">
                            <i class="fas fa-arrow-up"></i> 8%
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stats['total_subvendors']; ?></div>
                    <div class="stat-label">Sub-vendors</div>
                </div>
                
                <div class="stat-card orange">
                    <div class="stat-header">
                        <div class="stat-icon orange">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="trend neutral">
                            <i class="fas fa-minus"></i> 0%
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stats['active_locations']; ?></div>
                    <div class="stat-label">Active Locations</div>
                </div>
                
                <div class="stat-card purple">
                    <div class="stat-header">
                        <div class="stat-icon purple">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="trend up">
                            <i class="fas fa-arrow-up"></i> 15%
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $stats['today_activities']; ?></div>
                    <div class="stat-label">Today's Activities</div>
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
                <a href="admin_create_vendor.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h3>Create Vendor</h3>
                    <p>Add new vendor accounts to the system</p>
                </a>
                
                <a href="manage_vendors.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <h3>Manage Vendors</h3>
                    <p>Edit, update or remove vendor accounts</p>
                </a>
                
                <a href="reports.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3>Generate Report</h3>
                    <p>Create system performance reports</p>
                </a>
                
                <a href="schedules.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Update Schedule</h3>
                    <p>Modify bus routes and timings</p>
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
                
                <!-- Recent Vendors -->
                <div class="content-card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-user-plus"></i>
                            Recent Vendors
                        </h3>
                        <a href="manage_vendors.php" class="view-all">View All</a>
                    </div>
                    
                    <table class="vendors-table">
                        <thead>
                            <tr>
                                <th>Vendor</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($recentVendors)): ?>
                                <?php foreach($recentVendors as $vendor): ?>
                                <tr>
                                    <td>
                                        <div class="vendor-name">
                                            <div class="vendor-avatar">
                                                <?php echo strtoupper(substr($vendor['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($vendor['username']); ?></strong>
                                                <div style="font-size: 12px; color: #8a9bb2;">ID: #<?php echo $vendor['id']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="location-badge"><?php echo htmlspecialchars($vendor['assigned_location']); ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-active">Active</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 30px; color: #8a9bb2;">
                                        <i class="fas fa-user-slash" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                                        No vendors found. Create your first vendor!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Sub-vendors -->
                <div class="content-card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-user-friends"></i>
                            Recent Sub-vendors
                        </h3>
                        <a href="manage_subvendors.php" class="view-all">View All</a>
                    </div>
                    
                    <ul class="subvendors-list">
                        <?php if(!empty($recentSubvendors)): ?>
                            <?php foreach($recentSubvendors as $subvendor): ?>
                            <li class="subvendor-item">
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
                                No sub-vendors found
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Footer -->
            <footer class="dashboard-footer">
                <p>BusLinkPro Admin Dashboard v2.1.4 &copy; <?php echo date('Y'); ?> | System Status: <span style="color: #2e7d32; font-weight: 600;">All Systems Operational</span></p>
            </footer>
        </main>
    </div>
    
    <script>
        // Interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Notification button
            const notificationBtn = document.querySelector('.notification-btn');
            notificationBtn.addEventListener('click', function() {
                showNotification('You have <?php echo $stats["pending_approvals"]; ?> pending approvals.', 'info');
            });
            
            // Search functionality
            const searchInput = document.querySelector('.search-box input');
            searchInput.addEventListener('keypress', function(e) {
                if(e.key === 'Enter') {
                    if(this.value.trim() !== '') {
                        showNotification(`Searching for: "${this.value}"`, 'info');
                    }
                }
            });
            
            // Action cards hover effects
            const actionCards = document.querySelectorAll('.action-card');
            actionCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(-5px)';
                });
            });
            
            // Stat cards click effects
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('click', function() {
                    const label = this.querySelector('.stat-label').textContent;
                    showNotification(`Viewing details for: ${label}`, 'info');
                });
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
                    <i class="fas fa-${type === 'info' ? 'info-circle' : 'exclamation-circle'}"></i>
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
                    background: ${type === 'info' ? '#e8f4ff' : type === 'success' ? '#e8f7f0' : '#ffeaea'};
                    color: ${type === 'info' ? '#0052D4' : type === 'success' ? '#2e7d32' : '#d32f2f'};
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                    z-index: 10000;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease-out;
                    border-left: 4px solid ${type === 'info' ? '#0052D4' : type === 'success' ? '#2e7d32' : '#d32f2f'};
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
            
            // Simulate real-time updates
            setInterval(() => {
                // Randomly update activity count
                const activitiesCount = document.querySelector('.stat-card.purple .stat-value');
                const currentCount = parseInt(activitiesCount.textContent);
                if (Math.random() > 0.7) {
                    activitiesCount.textContent = currentCount + 1;
                }
            }, 30000); // Every 30 seconds
        });
    </script>
</body>
</html>