<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Handle membership change
if (isset($_POST['change_membership'])) {
    $new_membership_id = $_POST['membership_id'];
    $user_id = $_SESSION['user_id'];
    
    // Calculate new dates
    $start_date = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT duration_days FROM memberships WHERE id = ?");
    $stmt->execute([$new_membership_id]);
    $membership = $stmt->fetch();
    $end_date = date('Y-m-d', strtotime("+{$membership['duration_days']} days"));
    
    // Update existing membership to expired
    $stmt = $pdo->prepare("UPDATE user_memberships SET status = 'expired' WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$user_id]);
    
    // Insert new membership
    $stmt = $pdo->prepare("INSERT INTO user_memberships (user_id, membership_id, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')");
    $stmt->execute([$user_id, $new_membership_id, $start_date, $end_date]);
    
    header('Location: member/dashboard.php');
    exit();
}

// Fetch all memberships
$stmt = $pdo->query("SELECT * FROM memberships ORDER BY price ASC");
$memberships = $stmt->fetchAll();

// Fetch user's current membership if logged in
$current_membership = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT m.* FROM user_memberships um 
                          JOIN memberships m ON um.membership_id = m.id 
                          WHERE um.user_id = ? AND um.status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    $current_membership = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Plans - FitZone Fitness Center</title>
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

        .membership-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
        }

        .membership-card {
            background-color: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }

        .membership-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .membership-header {
            background-color: var(--dark-color);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }

        .membership-name {
            font-size: 1.8rem;
            margin-bottom: 0.8rem;
            font-weight: 600;
        }

        .membership-price {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .membership-duration {
            color: var(--light-color);
            font-size: 1rem;
            opacity: 0.8;
        }

        .membership-content {
            padding: 2rem;
        }

        .membership-description {
            margin-bottom: 1.5rem;
            color: #666;
            line-height: 1.6;
        }

        .benefits-list {
            list-style: none;
            margin-bottom: 2rem;
        }

        .benefits-list li {
            margin-bottom: 1rem;
            color: #666;
            display: flex;
            align-items: center;
            font-size: 1rem;
        }

        .benefits-list li:before {
            content: "✓";
            color: var(--primary-color);
            margin-right: 1rem;
            font-weight: bold;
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

        .popular-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background-color: var(--accent-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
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

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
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

        .modal-title {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            text-align: center;
        }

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

            .membership-grid {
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
        <h1 class="page-title">Membership Plans</h1>

        <?php if ($current_membership): ?>
            <div class="current-membership">
                <h2>Your Current Membership</h2>
                <p>You are currently subscribed to the <strong><?php echo htmlspecialchars($current_membership['name']); ?></strong> plan.</p>
            </div>
        <?php endif; ?>

        <div class="membership-grid">
            <?php foreach ($memberships as $membership): ?>
                <div class="membership-card <?php echo $membership['name'] === 'Premium' ? 'popular' : ''; ?>">
                    <?php if ($membership['name'] === 'Premium'): ?>
                        <div class="popular-badge">Most Popular</div>
                    <?php endif; ?>
                    
                    <div class="membership-header">
                        <h2 class="membership-name"><?php echo htmlspecialchars($membership['name']); ?></h2>
                        <div class="membership-price">Rs.<?php echo number_format($membership['price'], 2); ?></div>
                        <div class="membership-duration">per month</div>
                    </div>

                    <div class="membership-content">
                        <p class="membership-description"><?php echo htmlspecialchars($membership['description']); ?></p>
                        
                        <ul class="benefits-list">
                            <?php
                            $benefits = explode(',', $membership['benefits']);
                            foreach ($benefits as $benefit):
                            ?>
                                <li><?php echo htmlspecialchars(trim($benefit)); ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($current_membership && $current_membership['id'] == $membership['id']): ?>
                                <button class="btn" disabled>Current Plan</button>
                            <?php else: ?>
                                <button class="btn" onclick="showConfirmation(<?php echo $membership['id']; ?>, '<?php echo htmlspecialchars($membership['name']); ?>')">Change to this Plan</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php" class="btn">Login to Purchase</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 class="modal-title">Change Membership Plan</h2>
            <p>Are you sure you want to change your membership to the <span id="planName"></span> plan?</p>
            <p>Your current membership will be cancelled and the new plan will start immediately.</p>
            <form method="POST" id="changeForm">
                <input type="hidden" name="membership_id" id="membershipId">
                <div class="modal-buttons">
                    <button type="button" class="modal-btn cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" name="change_membership" class="modal-btn confirm">Confirm Change</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showConfirmation(membershipId, planName) {
            document.getElementById('planName').textContent = planName;
            document.getElementById('membershipId').value = membershipId;
            document.getElementById('confirmationModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('confirmationModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('confirmationModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html> 