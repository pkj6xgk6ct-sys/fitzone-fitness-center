<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Fetch user's information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Fetch user's active membership
$stmt = $pdo->prepare("SELECT m.*, um.start_date, um.end_date 
                      FROM user_memberships um 
                      JOIN memberships m ON um.membership_id = m.id 
                      WHERE um.user_id = ? AND um.status = 'active'");
$stmt->execute([$_SESSION['user_id']]);
$membership = $stmt->fetch();

// Handle class registration deletion
if (isset($_POST['delete_registration'])) {
    $class_id = $_POST['class_id'];
    $stmt = $pdo->prepare("DELETE FROM class_registrations WHERE user_id = ? AND class_id = ?");
    $stmt->execute([$_SESSION['user_id'], $class_id]);
    header('Location: dashboard.php');
    exit();
}

// Fetch user's upcoming classes with class details
$stmt = $pdo->prepare("SELECT c.*, cr.registration_date, u.full_name as instructor_name
                      FROM class_registrations cr 
                      JOIN classes c ON cr.class_id = c.id 
                      JOIN users u ON c.instructor_id = u.id
                      WHERE cr.user_id = ? 
                      AND c.schedule > NOW() 
                      ORDER BY c.schedule ASC");
$stmt->execute([$_SESSION['user_id']]);
$upcoming_classes = $stmt->fetchAll();

// Fetch user's booked trainer sessions with trainer details
$stmt = $pdo->prepare("SELECT ts.*, t.specialization, t.experience_years, u.full_name as trainer_name
                      FROM trainer_sessions ts 
                      JOIN trainers t ON ts.trainer_id = t.id
                      JOIN users u ON t.user_id = u.id
                      WHERE ts.user_id = ? 
                      AND CONCAT(ts.session_date, ' ', ts.session_time) > NOW() 
                      ORDER BY ts.session_date ASC, ts.session_time ASC");
$stmt->execute([$_SESSION['user_id']]);
$upcoming_sessions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - FitZone Fitness Center</title>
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

        .welcome-section {
            background-color: white;
            padding: 2.5rem;
            border-radius: 20px;
            margin-bottom: 2.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .welcome-title {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            position: relative;
        }

        .welcome-title::after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background-color: var(--primary-color);
            margin-top: 1rem;
            border-radius: 2px;
        }

        .membership-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background-color: var(--light-color);
            border-radius: 15px;
        }

        .membership-name {
            font-weight: bold;
            color: var(--primary-color);
            font-size: 1.2rem;
        }

        .membership-dates {
            color: var(--dark-color);
            font-size: 0.9rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
        }

        .dashboard-card {
            background-color: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .card-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 0.8rem;
        }

        .class-list, .session-list {
            list-style: none;
        }

        .class-item, .session-item {
            padding: 1.2rem 0;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .class-item:hover, .session-item:hover {
            background-color: var(--light-color);
            border-radius: 10px;
            padding: 1.2rem;
        }

        .class-item:last-child, .session-item:last-child {
            border-bottom: none;
        }

        .class-name, .trainer-name {
            font-weight: bold;
            color: var(--dark-color);
            font-size: 1.1rem;
        }

        .class-time, .session-time {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        .btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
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

            .membership-info {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="nav">
            <div class="logo">FitZone</div>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="../classes.php">Classes</a></li>
                <li><a href="../trainers.php">Trainers</a></li>
                <li><a href="../membership.php">Membership</a></li>
                <li><a href="../blog.php">Blog</a></li>
                <li><a href="../contact.php">Contact</a></li>
                <li><a href="profile.php">View Profile</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="welcome-section">
            <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
            
            <?php if ($membership): ?>
                <div class="membership-info">
                    <div>
                        <span class="membership-name"><?php echo htmlspecialchars($membership['name']); ?></span>
                        <p><?php echo htmlspecialchars($membership['description']); ?></p>
                    </div>
                    <div class="membership-dates">
                        Valid from <?php echo date('M j, Y', strtotime($membership['start_date'])); ?> to 
                        <?php echo date('M j, Y', strtotime($membership['end_date'])); ?>
                    </div>
                </div>
            <?php else: ?>
                <p>You don't have an active membership. <a href="../membership.php" class="btn">Purchase a Membership</a></p>
            <?php endif; ?>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2 class="card-title">Upcoming Classes</h2>
                <?php if ($upcoming_classes): ?>
                    <ul class="class-list">
                        <?php foreach ($upcoming_classes as $class): ?>
                            <li class="class-item">
                                <div class="class-name"><?php echo htmlspecialchars($class['name']); ?></div>
                                <div class="class-instructor">Instructor: <?php echo htmlspecialchars($class['instructor_name']); ?></div>
                                <div class="class-time">
                                    <?php echo date('M j, Y g:i A', strtotime($class['schedule'])); ?>
                                </div>
                                <div class="class-duration">Duration: <?php echo $class['duration']; ?> minutes</div>
                                <div class="class-price">Price: Rs.<?php echo number_format($class['price'], 2); ?></div>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                    <button type="submit" name="delete_registration" class="btn btn-danger" onclick="return confirm('Are you sure you want to cancel this class registration?')">Cancel Registration</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No upcoming classes scheduled.</p>
                <?php endif; ?>
                <div class="action-buttons">
                    <a href="../classes.php" class="btn">Browse Classes</a>
                </div>
            </div>

            <div class="dashboard-card">
                <h2 class="card-title">Upcoming Trainer Sessions</h2>
                <?php if ($upcoming_sessions): ?>
                    <ul class="session-list">
                        <?php foreach ($upcoming_sessions as $session): ?>
                            <li class="session-item">
                                <div class="trainer-name"><?php echo htmlspecialchars($session['trainer_name']); ?></div>
                                <div class="trainer-specialization"><?php echo htmlspecialchars($session['specialization']); ?></div>
                                <div class="session-time">
                                    <?php echo date('M j, Y', strtotime($session['session_date'])); ?> at 
                                    <?php echo date('g:i A', strtotime($session['session_time'])); ?>
                                </div>
                                <div class="session-duration">Duration: <?php echo $session['duration']; ?> minutes</div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No upcoming trainer sessions scheduled.</p>
                <?php endif; ?>
                <div class="action-buttons">
                    <a href="../trainers.php" class="btn">Book a Trainer</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 