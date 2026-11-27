<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle membership deletion
if (isset($_POST['delete_membership'])) {
    $membership_id = $_POST['membership_id'];
    $stmt = $pdo->prepare("DELETE FROM memberships WHERE id = ?");
    $stmt->execute([$membership_id]);
    header('Location: memberships.php');
    exit();
}

// Handle membership update
if (isset($_POST['update_membership'])) {
    $membership_id = $_POST['membership_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $duration_days = $_POST['duration_days'];
    $benefits = $_POST['benefits'];
    
    $stmt = $pdo->prepare("UPDATE memberships SET name = ?, description = ?, price = ?, duration_days = ?, benefits = ? WHERE id = ?");
    $stmt->execute([$name, $description, $price, $duration_days, $benefits, $membership_id]);
    header('Location: memberships.php');
    exit();
}

// Handle new membership creation
if (isset($_POST['create_membership'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $duration_days = $_POST['duration_days'];
    $benefits = $_POST['benefits'];
    
    $stmt = $pdo->prepare("INSERT INTO memberships (name, description, price, duration_days, benefits) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $description, $price, $duration_days, $benefits]);
    header('Location: memberships.php');
    exit();
}

// Fetch all memberships
$memberships = $pdo->query("SELECT * FROM memberships ORDER BY price ASC")->fetchAll();

// Fetch active memberships count
$active_memberships = $pdo->query("
    SELECT m.id, m.name, COUNT(um.id) as active_count 
    FROM memberships m 
    LEFT JOIN user_memberships um ON m.id = um.membership_id AND um.status = 'active' 
    GROUP BY m.id
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Memberships - FitZone Fitness Center</title>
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

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }

        .table th, .table td {
            padding: 1.2rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background-color: var(--light-color);
            font-weight: 600;
            color: var(--dark-color);
        }

        .table tr:hover {
            background-color: var(--light-color);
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

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2.5rem;
            border-radius: 20px;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: var(--light-color);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
            background-color: white;
        }

        .close {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            font-size: 1.5rem;
            color: var(--dark-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close:hover {
            color: var(--danger-color);
            transform: rotate(90deg);
        }

        .modal-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
        }

        .modal-buttons .btn {
            min-width: 120px;
        }

        .create-btn {
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background-color: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }

        .stat-title {
            font-size: 1rem;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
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

            .table {
                display: block;
                overflow-x: auto;
            }

            .modal-content {
                margin: 10% 1rem;
                padding: 2rem;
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
            <?php foreach ($active_memberships as $membership): ?>
                <div class="stat-card">
                    <div class="stat-title"><?php echo htmlspecialchars($membership['name']); ?></div>
                    <div class="stat-value"><?php echo $membership['active_count']; ?></div>
                    <div class="stat-subtitle">Active Members</div>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="btn create-btn" onclick="openModal('createModal')">Create New Membership</button>

        <div class="card">
            <h2 class="card-title">Manage Memberships</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Benefits</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($memberships as $membership): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($membership['name']); ?></td>
                            <td><?php echo htmlspecialchars($membership['description']); ?></td>
                            <td>$<?php echo number_format($membership['price'], 2); ?></td>
                            <td><?php echo $membership['duration_days']; ?> days</td>
                            <td><?php echo htmlspecialchars($membership['benefits']); ?></td>
                            <td>
                                <button class="btn" onclick="openModal('editModal<?php echo $membership['id']; ?>')">Edit</button>
                                <button class="btn btn-danger" onclick="confirmDelete(<?php echo $membership['id']; ?>)">Delete</button>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div id="editModal<?php echo $membership['id']; ?>" class="modal">
                            <div class="modal-content">
                                <span class="close" onclick="closeModal('editModal<?php echo $membership['id']; ?>')">&times;</span>
                                <h2 class="card-title">Edit Membership</h2>
                                <form method="POST" action="">
                                    <input type="hidden" name="membership_id" value="<?php echo $membership['id']; ?>">
                                    <div class="form-group">
                                        <label for="edit_name<?php echo $membership['id']; ?>">Name</label>
                                        <input type="text" id="edit_name<?php echo $membership['id']; ?>" name="name" value="<?php echo htmlspecialchars($membership['name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_description<?php echo $membership['id']; ?>">Description</label>
                                        <textarea id="edit_description<?php echo $membership['id']; ?>" name="description" required><?php echo htmlspecialchars($membership['description']); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_price<?php echo $membership['id']; ?>">Price</label>
                                        <input type="number" step="0.01" id="edit_price<?php echo $membership['id']; ?>" name="price" value="<?php echo $membership['price']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_duration<?php echo $membership['id']; ?>">Duration (days)</label>
                                        <input type="number" id="edit_duration<?php echo $membership['id']; ?>" name="duration_days" value="<?php echo $membership['duration_days']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_benefits<?php echo $membership['id']; ?>">Benefits</label>
                                        <textarea id="edit_benefits<?php echo $membership['id']; ?>" name="benefits" required><?php echo htmlspecialchars($membership['benefits']); ?></textarea>
                                    </div>
                                    <div class="modal-buttons">
                                        <button type="button" class="btn" onclick="closeModal('editModal<?php echo $membership['id']; ?>')">Cancel</button>
                                        <button type="submit" name="update_membership" class="btn">Update Membership</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createModal')">&times;</span>
            <h2 class="card-title">Create New Membership</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="create_name">Name</label>
                    <input type="text" id="create_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="create_description">Description</label>
                    <textarea id="create_description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="create_price">Price</label>
                    <input type="number" step="0.01" id="create_price" name="price" required>
                </div>
                <div class="form-group">
                    <label for="create_duration">Duration (days)</label>
                    <input type="number" id="create_duration" name="duration_days" required>
                </div>
                <div class="form-group">
                    <label for="create_benefits">Benefits</label>
                    <textarea id="create_benefits" name="benefits" required></textarea>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" name="create_membership" class="btn">Create Membership</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function confirmDelete(membershipId) {
            if (confirm('Are you sure you want to delete this membership?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="membership_id" value="${membershipId}">
                    <input type="hidden" name="delete_membership" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html> 