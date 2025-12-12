<?php
session_start();
include "config/db.php";

// Check if user is subvendor
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "subvendor"){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$assigned_location = $_SESSION['user']['assigned_location'] ?? 'Not Assigned';
$parent_vendor_id = $_SESSION['user']['parent_vendor_id'] ?? null;

// Get parent vendor info if available
$parent_vendor = null;
if($parent_vendor_id) {
    $parentQuery = "SELECT username FROM users WHERE id = '$parent_vendor_id'";
    $parentResult = mysqli_query($conn, $parentQuery);
    if($parentResult && mysqli_num_rows($parentResult) > 0) {
        $parent_vendor = mysqli_fetch_assoc($parentResult);
    }
}

// Fetch statistics for the sub-vendor
$stats = [];

// Today's activities (dummy data)
$stats['today_tasks'] = 8;
$stats['completed_tasks'] = 6;
$stats['pending_tasks'] = 2;
$stats['performance_score'] = 85;

// Recent activities
$activities = [
    ['time' => '15 min ago', 'action' => 'Route 101 checked and cleared', 'icon' => 'route', 'color' => 'green'],
    ['time' => '45 min ago', 'action' => 'Maintenance report submitted', 'icon' => 'tools', 'color' => 'blue'],
    ['time' => '2 hours ago', 'action' => 'Passenger count updated', 'icon' => 'users', 'color' => 'orange'],
    ['time' => '4 hours ago', 'action' => 'Fuel refill completed', 'icon' => 'gas-pump', 'color' => 'purple'],
    ['time' => '6 hours ago', 'action' => 'Morning inspection completed', 'icon' => 'clipboard-check', 'color' => 'red'],
];

// Upcoming tasks
$upcoming_tasks = [
    ['time' => '10:00 AM', 'task' => 'Route 102 inspection', 'priority' => 'high'],
    ['time' => '02:00 PM', 'task' => 'Monthly maintenance check', 'priority' => 'medium'],
    ['time' => '04:30 PM', 'task' => 'Passenger feedback collection', 'priority' => 'low'],
    ['time' => '06:00 PM', 'task' => 'End of day report', 'priority' => 'medium'],
];

// Quick actions for sub-vendor
$quick_actions = [
    ['icon' => 'clipboard-list', 'title' => 'Daily Report', 'desc' => 'Submit daily operations report', 'color' => '#FF9F43'],
    ['icon' => 'exclamation-triangle', 'title' => 'Report Issue', 'desc' => 'Report any operational issues', 'color' => '#FF4757'],
    ['icon' => 'users', 'title' => 'Passenger Count', 'desc' => 'Update passenger statistics', 'color' => '#2ED573'],
    ['icon' => 'gas-pump', 'title' => 'Fuel Log', 'desc' => 'Record fuel consumption', 'color' => '#1E90FF'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sub-Vendor Dashboard | Bus Management System</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Sub-Vendor Dashboard Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #fff9f0 0%, #fff5e6 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .subvendor-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Navigation Bar */
        .subvendor-navbar {
            background: white;
            padding: 15px 40px;
            box-shadow: 0 4px 12px rgba(255, 159, 67, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 3px solid #FF9F43;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
        }
        
        .nav-brand .logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #FF9F43 0%, #FFAF60 100%);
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
            color: #FF9F43;
            font-weight: 700;
        }
        
        .nav-brand span {
            color: #FF7B00;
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
            background: #fff9f0;
            padding: 8px 15px;
            border-radius: 25px;
            border: 1px solid #ffe8cc;
        }
        
        .user-profile i {
            color: #FF9F43;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .user-profile span {
            font-weight: 500;
            color: #333;
        }
        
        .user-role {
            background: #fff4e6;
            color: #FF9F43;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .location-badge {
            background: #fff4e6;
            color: #FF9F43;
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
            background: #fff9f0;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid #ffe8cc;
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
            color: #FF9F43;
            background: white;
        }
        
        .nav-link.active {
            background: linear-gradient(135deg, #FF9F43 0%, #FFAF60 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(255, 159, 67, 0.2);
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
        .subvendor-main {
            padding: 30px 40px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #FF9F43 0%, #FFAF60 100%);
            border-radius: 20px;
            padding: 40px;
            color: white;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(255, 159, 67, 0.2);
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
        
        .banner-stats {
            display: flex;
            gap: 30px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .banner-stat {
            text-align: center;
        }
        
        .banner-stat .number {
            font-size: 32px;
            font-weight: 700;
            display: block;
        }
        
        .banner-stat .label {
            font-size: 14px;
            opacity: 0.8;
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
            box-shadow: 0 8px 20px rgba(255, 159, 67, 0.08);
            border: 1px solid #fff0e1;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(255, 159, 67, 0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }
        
        .stat-card.orange::before {
            background: linear-gradient(to bottom, #FF9F43, #FFAF60);
        }
        
        .stat-card.green::before {
            background: linear-gradient(to bottom, #2ED573, #32FF7E);
        }
        
        .stat-card.blue::before {
            background: linear-gradient(to bottom, #1E90FF, #4DA6FF);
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
        
        .stat-icon.orange {
            background: linear-gradient(135deg, #FF9F43, #FFAF60);
        }
        
        .stat-icon.green {
            background: linear-gradient(135deg, #2ED573, #32FF7E);
        }
        
        .stat-icon.blue {
            background: linear-gradient(135deg, #1E90FF, #4DA6FF);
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
            color: #FF9F43;
        }
        
        .section-header a {
            color: #FF9F43;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .section-header a:hover {
            color: #FF7B00;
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
            box-shadow: 0 8px 20px rgba(255, 159, 67, 0.08);
            border: 1px solid #fff0e1;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(255, 159, 67, 0.15);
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
            box-shadow: 0 8px 20px rgba(255, 159, 67, 0.08);
            border: 1px solid #fff0e1;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #fff0e1;
        }
        
        .card-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: #FF9F43;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all {
            color: #FF9F43;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .view-all:hover {
            color: #FF7B00;
        }
        
        /* Activity List */
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #fff5e6;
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
        
        /* Tasks List */
        .tasks-list {
            list-style: none;
        }
        
        .task-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #fff9f0;
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid #ffe8cc;
            transition: all 0.3s ease;
        }
        
        .task-item:hover {
            background: white;
            border-color: #FF9F43;
            transform: translateX(5px);
        }
        
        .task-time {
            min-width: 80px;
            font-weight: 600;
            color: #FF9F43;
            font-size: 14px;
        }
        
        .task-details {
            flex: 1;
        }
        
        .task-details h4 {
            font-size: 15px;
            font-weight: 500;
            color: #333;
            margin-bottom: 3px;
        }
        
        .task-priority {
            font-size: 12px;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .priority-high {
            background: #ffeaea;
            color: #d32f2f;
        }
        
        .priority-medium {
            background: #fff4e6;
            color: #FF9F43;
        }
        
        .priority-low {
            background: #e8f7f0;
            color: #2e7d32;
        }
        
        /* Location Info Card */
        .location-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(255, 159, 67, 0.08);
            border: 1px solid #fff0e1;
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
            background: linear-gradient(135deg, #FF9F43, #FFAF60);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .location-info h3 {
            font-size: 22px;
            font-weight: 700;
            color: #FF9F43;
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
            background: #fff9f0;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #ffe8cc;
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
            border-top: 1px solid #ffe8cc;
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
            .subvendor-navbar {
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
            
            .subvendor-main {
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
            
            .banner-stats {
                gap: 20px;
            }
            
            .quick-actions-grid {
                grid-template-columns: 1fr;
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
<body class="subvendor-container">
    <!-- Navigation Bar -->
    <nav class="subvendor-navbar">
        <div class="nav-brand">
            <div class="logo">
                <i class="fas fa-bus"></i>
            </div>
            <h2>BusLink<span>Pro</span> <span class="panel-label">| Sub-Vendor Panel</span></h2>
        </div>
        
        <div class="nav-links">
            <a href="dashboard_subvendor.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="daily_report.php" class="nav-link"><i class="fas fa-clipboard-list"></i> Daily Report</a>
            <a href="tasks.php" class="nav-link"><i class="fas fa-tasks"></i> Tasks</a>
            <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a>
            <a href="subvendor_profile.php" class="nav-link"><i class="fas fa-user-cog"></i> Profile</a>
        </div>
        
        <div class="user-info">
            <div class="user-profile">
                <i class="fas fa-user-circle"></i>
                <span><?php echo htmlspecialchars($username); ?></span>
            </div>
            <div class="user-role">
                <i class="fas fa-user-friends"></i> Sub-Vendor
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
    <main class="subvendor-main">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="banner-content">
                <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
                <p>Operational Dashboard for <?php echo htmlspecialchars($assigned_location); ?> location</p>
                
                <div class="banner-stats">
                    <div class="banner-stat">
                        <span class="number"><?php echo $stats['today_tasks']; ?></span>
                        <span class="label">Today's Tasks</span>
                    </div>
                    <div class="banner-stat">
                        <span class="number"><?php echo $stats['completed_tasks']; ?></span>
                        <span class="label">Completed</span>
                    </div>
                    <div class="banner-stat">
                        <span class="number"><?php echo $stats['performance_score']; ?>%</span>
                        <span class="label">Performance</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card orange">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 15%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['today_tasks']; ?></div>
                <div class="stat-label">Today's Tasks</div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 8%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['completed_tasks']; ?></div>
                <div class="stat-label">Completed Tasks</div>
            </div>
            
            <div class="stat-card blue">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="trend down">
                        <i class="fas fa-arrow-down"></i> 5%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['pending_tasks']; ?></div>
                <div class="stat-label">Pending Tasks</div>
            </div>
            
            <div class="stat-card purple">
                <div class="stat-header">
                    <div class="stat-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="trend up">
                        <i class="fas fa-arrow-up"></i> 12%
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['performance_score']; ?>%</div>
                <div class="stat-label">Performance Score</div>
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
            <?php foreach($quick_actions as $action): ?>
            <a href="#" class="action-card" onclick="handleAction('<?php echo $action['title']; ?>')">
                <div class="action-icon" style="background: <?php echo $action['color']; ?>">
                    <i class="fas fa-<?php echo $action['icon']; ?>"></i>
                </div>
                <h3><?php echo $action['title']; ?></h3>
                <p><?php echo $action['desc']; ?></p>
            </a>
            <?php endforeach; ?>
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
            
            <!-- Upcoming Tasks -->
            <div class="content-card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-calendar-alt"></i>
                        Upcoming Tasks
                    </h3>
                    <a href="tasks.php" class="view-all">View All</a>
                </div>
                
                <ul class="tasks-list">
                    <?php foreach($upcoming_tasks as $task): ?>
                    <li class="task-item">
                        <div class="task-time">
                            <i class="far fa-clock"></i> <?php echo $task['time']; ?>
                        </div>
                        <div class="task-details">
                            <h4><?php echo $task['task']; ?></h4>
                            <span class="task-priority priority-<?php echo $task['priority']; ?>">
                                <?php echo ucfirst($task['priority']); ?> Priority
                            </span>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        
        <!-- Location Information -->
        <div class="location-card">
            <div class="location-header">
                <div class="location-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <div class="location-info">
                    <h3>Location Information</h3>
                    <p>Your assigned operational location details</p>
                </div>
            </div>
            
            <div class="location-details">
                <div class="detail-item">
                    <h4>Assigned Location</h4>
                    <p><?php echo htmlspecialchars($assigned_location); ?></p>
                </div>
                
                <div class="detail-item">
                    <h4>Your Role</h4>
                    <p>Sub-Vendor Operator</p>
                </div>
                
                <?php if($parent_vendor): ?>
                <div class="detail-item">
                    <h4>Parent Vendor</h4>
                    <p><?php echo htmlspecialchars($parent_vendor['username']); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <h4>Account Status</h4>
                    <p style="color: #2ED573;">Active & Operational</p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <footer class="dashboard-footer">
            <p>BusLinkPro Sub-Vendor Dashboard v2.1.4 &copy; <?php echo date('Y'); ?> | Location: <?php echo htmlspecialchars($assigned_location); ?></p>
        </footer>
    </main>
    
    <script>
        // Interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Handle quick actions
            window.handleAction = function(actionName) {
                showNotification(`Opening ${actionName} form...`, 'info');
                
                // Simulate action after delay
                setTimeout(() => {
                    showNotification(`${actionName} form is ready!`, 'success');
                }, 1000);
            };
            
            // Task item click handler
            document.querySelectorAll('.task-item').forEach(task => {
                task.addEventListener('click', function() {
                    const taskName = this.querySelector('h4').textContent;
                    showNotification(`Opening task: ${taskName}`, 'info');
                });
            });
            
            // Activity item click handler
            document.querySelectorAll('.activity-item').forEach(activity => {
                activity.addEventListener('click', function() {
                    const activityName = this.querySelector('h4').textContent;
                    showNotification(`Viewing activity: ${activityName}`, 'info');
                });
            });
            
            // Simulate real-time updates
            setInterval(() => {
                // Randomly update task counts
                const completedTasks = document.querySelector('.stat-card.green .stat-value');
                const currentCompleted = parseInt(completedTasks.textContent);
                const pendingTasks = document.querySelector('.stat-card.blue .stat-value');
                const currentPending = parseInt(pendingTasks.textContent);
                
                if (currentPending > 0 && Math.random() > 0.7) {
                    // Move one task from pending to completed
                    pendingTasks.textContent = currentPending - 1;
                    completedTasks.textContent = currentCompleted + 1;
                    
                    // Update performance score
                    const performance = document.querySelector('.stat-card.purple .stat-value');
                    const currentPerf = parseInt(performance.textContent);
                    if (currentPerf < 100) {
                        performance.textContent = currentPerf + 1 + '%';
                    }
                    
                    // Show notification
                    showNotification('Task completed automatically!', 'success');
                }
            }, 30000); // Every 30 seconds
            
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