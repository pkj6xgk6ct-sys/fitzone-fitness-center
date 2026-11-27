<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Fetch statistics
$stats = [
    'total_members' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'active_memberships' => $pdo->query("SELECT COUNT(*) FROM user_memberships WHERE status = 'active'")->fetchColumn(),
    'upcoming_classes' => $pdo->query("SELECT COUNT(*) FROM classes WHERE schedule > NOW()")->fetchColumn(),
    'pending_bookings' => $pdo->query("SELECT COUNT(*) FROM trainer_sessions WHERE status = 'pending'")->fetchColumn()
];

// Fetch recent members
$recent_members = $pdo->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Fetch recent contact queries
$recent_queries = $pdo->query("SELECT * FROM contact_queries ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FitZone Fitness Center</title>
    <style>
        :root {
            --primary-color: #4CAF50;
            --secondary-color: #2196F3;
            --accent-color: #FF9800;
            --dark-color: #2C3E50;
            --light-color: #ECF0F1;
            --success-color: #4CAF50;
            --warning-color: #FFC107;
            --danger-color: #F44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--light-color);
            min-height: 100vh;
        }

        .header {
            background-color: var(--dark-color);
            color: white;
            padding: 1.2rem;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-color);
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .nav-links a:hover {
            background-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .container {
            max-width: 1200px;
            margin: 6rem auto 2rem;
            padding: 0 1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background-color: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .stat-title {
            color: var(--dark-color);
            font-size: 1rem;
            margin-bottom: 0.8rem;
            font-weight: 500;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2.5rem;
        }

        .dashboard-card {
            background-color: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease-out;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .card-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            position: relative;
            padding-bottom: 1rem;
        }

        .card-title::after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background-color: var(--primary-color);
            position: absolute;
            bottom: 0;
            left: 0;
            border-radius: 2px;
        }

        .list {
            list-style: none;
        }

        .list-item {
            padding: 1.2rem 0;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .list-item:hover {
            background-color: var(--light-color);
            padding-left: 1rem;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .list-item div:first-child {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.3rem;
        }

        .list-item div:last-child {
            color: #666;
            font-size: 0.9rem;
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
            margin-top: 1.5rem;
        }

        .btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .nav {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }

            .container {
                margin-top: 8rem;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="nav">
            <div class="logo">FitZone Admin</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="members.php">Members</a></li>
                <li><a href="classes.php">Classes</a></li>
                <li><a href="trainers.php">Trainers</a></li>
                <li><a href="memberships.php">Memberships</a></li>
                <li><a href="blog.php">Blog</a></li>
                <li><a href="contact-queries.php">Contact Queries</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">Total Members</div>
                <div class="stat-value"><?php echo $stats['total_members']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Active Memberships</div>
                <div class="stat-value"><?php echo $stats['active_memberships']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Upcoming Classes</div>
                <div class="stat-value"><?php echo $stats['upcoming_classes']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Pending Bookings</div>
                <div class="stat-value"><?php echo $stats['pending_bookings']; ?></div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2 class="card-title">Recent Members</h2>
                <ul class="list">
                    <?php foreach ($recent_members as $member): ?>
                        <li class="list-item">
                            <div><?php echo htmlspecialchars($member['full_name']); ?></div>
                            <div><?php echo htmlspecialchars($member['email']); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="members.php" class="btn">View All Members</a>
            </div>

            <div class="dashboard-card">
                <h2 class="card-title">Recent Contact Queries</h2>
                <ul class="list">
                    <?php foreach ($recent_queries as $query): ?>
                        <li class="list-item">
                            <div><?php echo htmlspecialchars($query['name']); ?></div>
                            <div><?php echo htmlspecialchars($query['subject']); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="contact-queries.php" class="btn">View All Queries</a>
            </div>
        </div>
    </div>
</body>
</html> 