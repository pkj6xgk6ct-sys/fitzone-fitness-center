<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle query deletion
if (isset($_POST['delete_query'])) {
    $query_id = $_POST['query_id'];
    $stmt = $pdo->prepare("DELETE FROM contact_queries WHERE id = ?");
    $stmt->execute([$query_id]);
    header('Location: contact-queries.php');
    exit();
}

// Handle query status update
if (isset($_POST['update_status'])) {
    $query_id = $_POST['query_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE contact_queries SET status = ? WHERE id = ?");
    $stmt->execute([$status, $query_id]);
    header('Location: contact-queries.php');
    exit();
}

// Fetch all contact queries
$queries = $pdo->query("SELECT * FROM contact_queries ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Queries - FitZone Fitness Center</title>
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

        .card {
            background-color: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card:hover {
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

        .query-item {
            border: 1px solid #eee;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            background-color: white;
        }

        .query-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .query-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .query-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .query-name {
            font-weight: 600;
            color: var(--dark-color);
            font-size: 1.1rem;
        }

        .query-email {
            color: var(--dark-color);
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .query-date {
            color: var(--dark-color);
            font-size: 0.8rem;
            opacity: 0.6;
        }

        .query-subject {
            font-weight: 600;
            margin: 1rem 0;
            color: var(--dark-color);
            font-size: 1.1rem;
        }

        .query-message {
            color: var(--dark-color);
            line-height: 1.6;
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .query-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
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
        }

        .btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-danger {
            background-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .status-pending {
            background-color: var(--warning-color);
            color: var(--dark-color);
        }

        .status-replied {
            background-color: var(--success-color);
            color: white;
        }

        .status-closed {
            background-color: var(--dark-color);
            color: white;
        }

        .status-select {
            padding: 0.5rem;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            background-color: var(--light-color);
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .status-select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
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

            .query-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .query-actions {
                width: 100%;
            }

            .btn {
                flex: 1;
                text-align: center;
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
        <div class="card">
            <h2 class="card-title">Contact Queries</h2>
            <?php foreach ($queries as $query): ?>
                <div class="query-item">
                    <div class="query-header">
                        <div class="query-info">
                            <div class="query-name"><?php echo htmlspecialchars($query['name']); ?></div>
                            <div class="query-email"><?php echo htmlspecialchars($query['email']); ?></div>
                            <div class="query-date"><?php echo date('M d, Y H:i', strtotime($query['created_at'])); ?></div>
                        </div>
                        <span class="status-badge status-<?php echo strtolower($query['status']); ?>">
                            <?php echo ucfirst($query['status']); ?>
                        </span>
                    </div>
                    <div class="query-subject"><?php echo htmlspecialchars($query['subject']); ?></div>
                    <div class="query-message"><?php echo nl2br(htmlspecialchars($query['message'])); ?></div>
                    <div class="query-actions">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="query_id" value="<?php echo $query['id']; ?>">
                            <select name="status" class="status-select" onchange="this.form.submit()">
                                <option value="pending" <?php echo $query['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="replied" <?php echo $query['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                <option value="closed" <?php echo $query['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                            <input type="hidden" name="update_status" value="1">
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="query_id" value="<?php echo $query['id']; ?>">
                            <button type="submit" name="delete_query" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this query?')">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html> 