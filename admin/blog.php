<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle blog post deletion
if (isset($_POST['delete_post'])) {
    $post_id = $_POST['post_id'];
    $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
    $stmt->execute([$post_id]);
    header('Location: blog.php');
    exit();
}

// Handle blog post update
if (isset($_POST['update_post'])) {
    $post_id = $_POST['post_id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $author_id = $_POST['author_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE blog_posts SET title = ?, content = ?, author_id = ?, status = ? WHERE id = ?");
    $stmt->execute([$title, $content, $author_id, $status, $post_id]);
    header('Location: blog.php');
    exit();
}

// Handle new blog post creation
if (isset($_POST['create_post'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $author_id = $_POST['author_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("INSERT INTO blog_posts (title, content, author_id, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$title, $content, $author_id, $status]);
    header('Location: blog.php');
    exit();
}

// Fetch all blog posts
$posts = $pdo->query("
    SELECT bp.*, u.full_name as author_name 
    FROM blog_posts bp 
    LEFT JOIN users u ON bp.author_id = u.id 
    ORDER BY bp.created_at DESC
")->fetchAll();

// Fetch all staff members who can be authors
$authors = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('admin', 'staff')")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blog Posts - FitZone Fitness Center</title>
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

        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .status-published {
            background-color: var(--success-color);
            color: white;
        }

        .status-draft {
            background-color: var(--warning-color);
            color: var(--dark-color);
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
        <button class="btn create-btn" onclick="openModal('createModal')">Create New Post</button>

        <div class="card">
            <h2 class="card-title">Manage Blog Posts</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($post['title']); ?></td>
                            <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower(isset($post['status']) ? $post['status'] : 'draft'); ?>">
                                    <?php echo htmlspecialchars(isset($post['status']) ? $post['status'] : 'Draft'); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                            <td>
                                <button class="btn" onclick="openModal('editModal<?php echo $post['id']; ?>')">Edit</button>
                                <button class="btn btn-danger" onclick="confirmDelete(<?php echo $post['id']; ?>)">Delete</button>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div id="editModal<?php echo $post['id']; ?>" class="modal">
                            <div class="modal-content">
                                <span class="close" onclick="closeModal('editModal<?php echo $post['id']; ?>')">&times;</span>
                                <h2 class="card-title">Edit Blog Post</h2>
                                <form method="POST" action="">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <div class="form-group">
                                        <label for="edit_title<?php echo $post['id']; ?>">Title</label>
                                        <input type="text" id="edit_title<?php echo $post['id']; ?>" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_content<?php echo $post['id']; ?>">Content</label>
                                        <textarea id="edit_content<?php echo $post['id']; ?>" name="content" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_author<?php echo $post['id']; ?>">Author</label>
                                        <select id="edit_author<?php echo $post['id']; ?>" name="author_id" required>
                                            <?php foreach ($authors as $author): ?>
                                                <option value="<?php echo $author['id']; ?>" <?php echo $author['id'] == $post['author_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($author['full_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit_status<?php echo $post['id']; ?>">Status</label>
                                        <select id="edit_status<?php echo $post['id']; ?>" name="status" required>
                                            <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                                            <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                        </select>
                                    </div>
                                    <div class="modal-buttons">
                                        <button type="button" class="btn" onclick="closeModal('editModal<?php echo $post['id']; ?>')">Cancel</button>
                                        <button type="submit" name="update_post" class="btn">Update Post</button>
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
            <h2 class="card-title">Create New Blog Post</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="create_title">Title</label>
                    <input type="text" id="create_title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="create_content">Content</label>
                    <textarea id="create_content" name="content" required></textarea>
                </div>
                <div class="form-group">
                    <label for="create_author">Author</label>
                    <select id="create_author" name="author_id" required>
                        <?php foreach ($authors as $author): ?>
                            <option value="<?php echo $author['id']; ?>"><?php echo htmlspecialchars($author['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="create_status">Status</label>
                    <select id="create_status" name="status" required>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" name="create_post" class="btn">Create Post</button>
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

        function confirmDelete(postId) {
            if (confirm('Are you sure you want to delete this blog post?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="post_id" value="${postId}">
                    <input type="hidden" name="delete_post" value="1">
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