<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle class deletion
if (isset($_POST['delete_class'])) {
    $class_id = $_POST['class_id'];
    $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    header('Location: classes.php');
    exit();
}

// Handle class update
if (isset($_POST['update_class'])) {
    $class_id = $_POST['class_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $instructor_id = $_POST['instructor_id'];
    $schedule = $_POST['schedule'];
    $duration = $_POST['duration'];
    $capacity = $_POST['capacity'];
    $price = $_POST['price'];
    
    $stmt = $pdo->prepare("UPDATE classes SET name = ?, description = ?, instructor_id = ?, schedule = ?, duration = ?, capacity = ?, price = ? WHERE id = ?");
    $stmt->execute([$name, $description, $instructor_id, $schedule, $duration, $capacity, $price, $class_id]);
    header('Location: classes.php');
    exit();
}

// Handle new class creation
if (isset($_POST['create_class'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $instructor_id = $_POST['instructor_id'];
    $schedule = $_POST['schedule'];
    $duration = $_POST['duration'];
    $capacity = $_POST['capacity'];
    $price = $_POST['price'];
    
    $stmt = $pdo->prepare("INSERT INTO classes (name, description, instructor_id, schedule, duration, capacity, price) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $description, $instructor_id, $schedule, $duration, $capacity, $price]);
    header('Location: classes.php');
    exit();
}

// Fetch all classes with instructor names
$classes = $pdo->query("
    SELECT c.*, u.full_name as instructor_name 
    FROM classes c 
    LEFT JOIN users u ON c.instructor_id = u.id 
    ORDER BY c.schedule DESC
")->fetchAll();

// Fetch all trainers for dropdown
$trainers = $pdo->query("SELECT u.id, u.full_name FROM users u WHERE u.role = 'staff'")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes - FitZone Fitness Center</title>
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
        <button class="btn create-btn" onclick="openModal('createModal')">Create New Class</button>

        <div class="card">
            <h2 class="card-title">Manage Classes</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>Instructor</th>
                        <th>Schedule</th>
                        <th>Duration</th>
                        <th>Capacity</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($class['name']); ?></td>
                            <td><?php echo htmlspecialchars($class['instructor_name']); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($class['schedule'])); ?></td>
                            <td><?php echo htmlspecialchars($class['duration']); ?> mins</td>
                            <td><?php echo htmlspecialchars($class['capacity']); ?></td>
                            <td>$<?php echo number_format($class['price'], 2); ?></td>
                            <td>
                                <button class="btn" onclick="openModal('editModal<?php echo $class['id']; ?>')">Edit</button>
                                <button class="btn btn-danger" onclick="confirmDelete(<?php echo $class['id']; ?>)">Delete</button>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div id="editModal<?php echo $class['id']; ?>" class="modal">
                            <div class="modal-content">
                                <span class="close" onclick="closeModal('editModal<?php echo $class['id']; ?>')">&times;</span>
                                <h2 class="card-title">Edit Class</h2>
                                <form method="POST" action="">
                                    <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                                    <div class="form-group">
                                        <label for="edit_name<?php echo $class['id']; ?>">Class Name</label>
                                        <input type="text" id="edit_name<?php echo $class['id']; ?>" name="name" value="<?php echo htmlspecialchars($class['name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_description<?php echo $class['id']; ?>">Description</label>
                                        <textarea id="edit_description<?php echo $class['id']; ?>" name="description" required><?php echo htmlspecialchars($class['description']); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_instructor<?php echo $class['id']; ?>">Instructor</label>
                                        <select id="edit_instructor<?php echo $class['id']; ?>" name="instructor_id" required>
                                            <?php foreach ($trainers as $trainer): ?>
                                                <option value="<?php echo $trainer['id']; ?>" <?php echo $trainer['id'] == $class['instructor_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($trainer['full_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_schedule<?php echo $class['id']; ?>">Schedule</label>
                                        <input type="datetime-local" id="edit_schedule<?php echo $class['id']; ?>" name="schedule" value="<?php echo date('Y-m-d\TH:i', strtotime($class['schedule'])); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_duration<?php echo $class['id']; ?>">Duration (minutes)</label>
                                        <input type="number" id="edit_duration<?php echo $class['id']; ?>" name="duration" value="<?php echo $class['duration']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_capacity<?php echo $class['id']; ?>">Capacity</label>
                                        <input type="number" id="edit_capacity<?php echo $class['id']; ?>" name="capacity" value="<?php echo $class['capacity']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_price<?php echo $class['id']; ?>">Price</label>
                                        <input type="number" step="0.01" id="edit_price<?php echo $class['id']; ?>" name="price" value="<?php echo $class['price']; ?>" required>
                                    </div>
                                    <div class="modal-buttons">
                                        <button type="button" class="btn" onclick="closeModal('editModal<?php echo $class['id']; ?>')">Cancel</button>
                                        <button type="submit" name="update_class" class="btn">Update Class</button>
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
            <h2 class="card-title">Create New Class</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="create_name">Class Name</label>
                    <input type="text" id="create_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="create_description">Description</label>
                    <textarea id="create_description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="create_instructor">Instructor</label>
                    <select id="create_instructor" name="instructor_id" required>
                        <?php foreach ($trainers as $trainer): ?>
                            <option value="<?php echo $trainer['id']; ?>"><?php echo htmlspecialchars($trainer['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="create_schedule">Schedule</label>
                    <input type="datetime-local" id="create_schedule" name="schedule" required>
                </div>
                <div class="form-group">
                    <label for="create_duration">Duration (minutes)</label>
                    <input type="number" id="create_duration" name="duration" required>
                </div>
                <div class="form-group">
                    <label for="create_capacity">Capacity</label>
                    <input type="number" id="create_capacity" name="capacity" required>
                </div>
                <div class="form-group">
                    <label for="create_price">Price</label>
                    <input type="number" step="0.01" id="create_price" name="price" required>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" name="create_class" class="btn">Create Class</button>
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

        function confirmDelete(classId) {
            if (confirm('Are you sure you want to delete this class?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="class_id" value="${classId}">
                    <input type="hidden" name="delete_class" value="1">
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