<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Handle trainer booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_trainer'])) {
    $trainer_id = $_POST['trainer_id'];
    $user_id = $_SESSION['user_id'];
    $session_date = $_POST['session_date'];
    $session_time = $_POST['session_time'];
    $duration = $_POST['duration'];
    
    try {
        // Insert booking into database
        $stmt = $pdo->prepare("INSERT INTO trainer_sessions (user_id, trainer_id, session_date, session_time, duration) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $trainer_id, $session_date, $session_time, $duration]);
        $success = "Successfully booked the training session!";
    } catch (PDOException $e) {
        $error = "Error booking the session. Please try again.";
    }
}

// Fetch all trainers with their user information
$stmt = $pdo->query("SELECT t.*, u.full_name, u.email, u.phone 
                     FROM trainers t 
                     JOIN users u ON t.user_id = u.id 
                     ORDER BY t.experience_years DESC");
$trainers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainers - FitZone Fitness Center</title>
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

        .trainers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
        }

        .trainer-card {
            background-color: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .trainer-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .trainer-image {
            height: 300px;
            background-size: cover;
            background-position: center;
        }

        .trainer-content {
            padding: 2rem;
        }

        .trainer-name {
            font-size: 1.8rem;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
        }

        .trainer-specialization {
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .trainer-experience {
            color: #666;
            margin-bottom: 1.2rem;
            font-size: 0.9rem;
        }

        .trainer-certification {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .trainer-rate {
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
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
        }

        .modal-title {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            text-align: center;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
            font-weight: 500;
        }

        input, select {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        input:focus, select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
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

            .trainers-grid {
                grid-template-columns: 1fr;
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
        <h1 class="page-title">Our Expert Trainers</h1>

        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="filter-section">
            <form class="filter-form" method="GET" action="">
                <div class="form-group">
                    <label for="specialization">Specialization</label>
                    <select id="specialization" name="specialization">
                        <option value="">All Specializations</option>
                        <option value="strength">Strength Training</option>
                        <option value="cardio">Cardio</option>
                        <option value="yoga">Yoga</option>
                        <option value="hiit">HIIT</option>
                        <option value="nutrition">Nutrition</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="experience">Experience</label>
                    <select id="experience" name="experience">
                        <option value="">All Experience Levels</option>
                        <option value="1-3">1-3 Years</option>
                        <option value="4-6">4-6 Years</option>
                        <option value="7+">7+ Years</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="trainers-grid">
            <?php foreach ($trainers as $trainer): ?>
                <div class="trainer-card">
                    <img src="img/trainer.png" alt="<?php echo htmlspecialchars($trainer['full_name']); ?>">
                    <div class="trainer-image" style="background-image: url('images/trainers/<?php echo strtolower(str_replace(' ', '-', $trainer['full_name'])); ?>.jpg');"></div>
                    <div class="trainer-content">
                        <h2 class="trainer-name"><?php echo htmlspecialchars($trainer['full_name']); ?></h2>
                        <span class="trainer-specialization"><?php echo htmlspecialchars($trainer['specialization']); ?></span>
                        
                        <div class="trainer-info">
                            <p class="trainer-experience">Experience: <?php echo $trainer['experience_years']; ?> years</p>
                            <p class="trainer-certification"><?php echo htmlspecialchars($trainer['certification']); ?></p>
                        </div>

                        <p class="trainer-rate">Rate: Rs.<?php echo number_format($trainer['hourly_rate'], 2); ?>/hour</p>

                        <?php if (isLoggedIn()): ?>
                            <button onclick="showBookingModal(<?php echo $trainer['id']; ?>)" class="btn">Book Session</button>
                        <?php else: ?>
                            <a href="login.php" class="btn">Login to Book</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <h2 class="modal-title">Book Training Session</h2>
            <form method="POST" action="" class="booking-form">
                <input type="hidden" name="trainer_id" id="modalTrainerId">
                <input type="hidden" name="book_trainer" value="1">
                
                <div class="form-group">
                    <label for="session_date">Session Date</label>
                    <input type="date" id="session_date" name="session_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label for="session_time">Session Time</label>
                    <input type="time" id="session_time" name="session_time" required>
                </div>

                <div class="form-group">
                    <label for="duration">Duration (minutes)</label>
                    <select id="duration" name="duration" required>
                        <option value="30">30 minutes</option>
                        <option value="45">45 minutes</option>
                        <option value="60">1 hour</option>
                        <option value="90">1.5 hours</option>
                        <option value="120">2 hours</option>
                    </select>
                </div>

                <div class="modal-buttons">
                    <button type="submit" class="modal-btn confirm-btn">Confirm Booking</button>
                    <button type="button" onclick="closeModal()" class="modal-btn cancel-btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showBookingModal(trainerId) {
            document.getElementById('modalTrainerId').value = trainerId;
            document.getElementById('bookingModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('bookingModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html> 