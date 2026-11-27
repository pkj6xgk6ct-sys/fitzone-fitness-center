<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Handle class registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_class'])) {
    $class_id = $_POST['class_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO class_registrations (user_id, class_id, registration_date) VALUES (?, ?, NOW())");
        $stmt->execute([$user_id, $class_id]);
        $success = "Successfully registered for the class!";
    } catch (PDOException $e) {
        $error = "You are already registered for this class.";
    }
}

// Fetch all classes
$stmt = $pdo->query("SELECT c.*, u.full_name as instructor_name 
                     FROM classes c 
                     LEFT JOIN users u ON c.instructor_id = u.id 
                     ORDER BY c.schedule ASC");
$classes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classes - FitZone Fitness Center</title>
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

        .page-title {
            text-align: center;
            margin-bottom: 3rem;
            color: var(--dark-color);
            font-size: 2.5rem;
            position: relative;
        }

        .page-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background-color: var(--primary-color);
            margin: 1rem auto;
            border-radius: 2px;
        }

        .filter-section {
            background-color: white;
            padding: 2.5rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .form-group {
            margin-bottom: 0;
        }

        label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
            font-weight: 500;
        }

        select, input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: var(--light-color);
        }

        select:focus, input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
            background-color: white;
        }

        .classes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
        }

        .class-card {
            background-color: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .class-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .class-image {
            height: 250px;
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .class-image::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 50%;
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
        }

        .class-content {
            padding: 2rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .class-title {
            font-size: 1.8rem;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
            font-weight: 600;
        }

        .class-instructor {
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .class-schedule {
            color: #666;
            margin-bottom: 1.2rem;
            font-size: 0.9rem;
        }

        .class-price {
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
        }

        .class-description {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
            flex-grow: 1;
        }

        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: none;
            cursor: pointer;
            width: 100%;
            text-align: center;
            margin-top: auto;
        }

        .btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2.5rem;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease-out;
            position: relative;
        }

        /* Custom scrollbar styling */
        .modal-content::-webkit-scrollbar {
            width: 8px;
        }

        .modal-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .modal-content::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        .modal-content::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }

        /* Ensure modal buttons stay at bottom */
        .modal-buttons {
            position: sticky;
            bottom: 0;
            background: white;
            padding-top: 1.5rem;
            margin-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
            display: flex;
            justify-content: center;
            gap: 1.5rem;
        }

        .modal-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .modal-btn.confirm {
            background-color: var(--primary-color);
            color: white;
        }

        .modal-btn.cancel {
            background-color: var(--light-color);
            color: var(--dark-color);
        }

        .modal-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .success-message {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success-color);
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--success-color);
        }

        .error-message {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--danger-color);
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--danger-color);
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

            .filter-form {
                grid-template-columns: 1fr;
            }

            .classes-grid {
                grid-template-columns: 1fr;
            }

            .class-card {
                margin-bottom: 2rem;
            }

            .modal-content {
                width: 95%;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="nav">
            <div class="logo">FitZone</div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="classes.php">Classes</a></li>
                <li><a href="trainers.php">Trainers</a></li>
                <li><a href="membership.php">Membership</a></li>
                <li><a href="blog.php">Blog</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="member/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1 class="page-title">Our Classes</h1>

        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="filter-section">
            <form class="filter-form" method="GET" action="">
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All Categories</option>
                        <option value="cardio">Cardio</option>
                        <option value="strength">Strength Training</option>
                        <option value="yoga">Yoga</option>
                        <option value="hiit">HIIT</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="instructor">Instructor</label>
                    <select id="instructor" name="instructor">
                        <option value="">All Instructors</option>
                        <?php
                        $stmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'staff'");
                        while ($instructor = $stmt->fetch()) {
                            echo "<option value='{$instructor['id']}'>{$instructor['full_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date">
                </div>

                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn">Filter</button>
                </div>
            </form>
        </div>

        <div class="classes-grid">
            <?php foreach ($classes as $class): ?>
                <div class="class-card">
                    <div class="class-image" style="background-image: url('images/classes/<?php echo strtolower(str_replace(' ', '-', $class['name'])); ?>.jpg');"></div>
                    <div class="class-content">
                        <div class="instructor-info">
                            <img src="img/classes.webp" alt="<?php echo htmlspecialchars($class['instructor_name']); ?>" class="instructor-image">
                            <div class="instructor-details">
                                <h2 class="class-title"><?php echo htmlspecialchars($class['name']); ?></h2>
                                <p class="class-instructor">Instructor: <?php echo htmlspecialchars($class['instructor_name']); ?></p>
                            </div>
                        </div>
                        <div class="class-schedule">
                            <span><?php echo date('D, M j, Y', strtotime($class['schedule'])); ?></span>
                            <span><?php echo date('g:i A', strtotime($class['schedule'])); ?></span>
                        </div>
                        <div class="class-price">Rs.<?php echo number_format($class['price'], 2); ?></div>
                        <p class="class-description"><?php echo htmlspecialchars($class['description']); ?></p>
                        <?php if (isLoggedIn()): ?>
                            <button onclick="showConfirmation(<?php echo $class['id']; ?>)" class="btn">Register Now</button>
                        <?php else: ?>
                            <a href="login.php" class="btn">Login to Register</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Registration Confirmation Modal -->
    <div id="registrationModal" class="modal">
        <div class="modal-content">
            <h2>Confirm Registration</h2>
            <p>Are you sure you want to register for this class?</p>
            <div class="modal-buttons">
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="class_id" id="modalClassId">
                    <button type="submit" name="register_class" class="modal-btn confirm">Confirm</button>
                </form>
                <button onclick="closeModal()" class="modal-btn cancel">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        function showConfirmation(classId) {
            document.getElementById('modalClassId').value = classId;
            document.getElementById('registrationModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('registrationModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('registrationModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html> 