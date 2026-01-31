<?php 
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) redirect('index.php');

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_posts = $conn->query("SELECT COUNT(*) as count FROM posts")->fetch_assoc()['count'];
$total_comments = $conn->query("SELECT COUNT(*) as count FROM comments")->fetch_assoc()['count'];
$total_likes = $conn->query("SELECT COUNT(*) as count FROM likes")->fetch_assoc()['count'];

// Get all users
$users = $conn->query("SELECT u.*, 
                       (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as posts_count
                       FROM users u 
                       ORDER BY u.created_at DESC");

// Get all posts
$all_posts = $conn->query("SELECT p.*, u.username, c.name as category_name,
                           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count
                           FROM posts p 
                           JOIN users u ON p.user_id = u.id
                           LEFT JOIN categories c ON p.category_id = c.id
                           ORDER BY p.created_at DESC");

// Get all categories
$all_categories = $conn->query("SELECT c.*,
                                (SELECT COUNT(*) FROM posts WHERE category_id = c.id) as posts_count
                                FROM categories c
                                ORDER BY c.name");

// Handle category actions
if (isset($_POST['add_category'])) {
    $name = sanitize($_POST['cat_name']);
    $slug = createSlug($name);
    $desc = sanitize($_POST['cat_desc']);
    $conn->query("INSERT INTO categories (name, slug, description) VALUES ('$name', '$slug', '$desc')");
    redirect('admin.php');
}

if (isset($_GET['delete_category'])) {
    $id = (int)$_GET['delete_category'];
    $conn->query("DELETE FROM categories WHERE id = $id");
    redirect('admin.php');
}

// Handle user actions
if (isset($_GET['toggle_admin'])) {
    $id = (int)$_GET['toggle_admin'];
    $conn->query("UPDATE users SET is_admin = NOT is_admin WHERE id = $id");
    redirect('admin.php');
}

if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    $conn->query("DELETE FROM users WHERE id = $id");
    redirect('admin.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - BlogHub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .navbar {
            background: linear-gradient(135deg, #040611, #764ba2);
            padding: 20px 40px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .navbar h1 { font-size: 1.8em; }
        .navbar button {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            margin-left: 10px;
        }
        .navbar button:hover { background: white; color: #040611; }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            animation: slideUp 1.5s;
        }

        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .stat-card h3 { color: #a7a4a4; font-size: 0.9em; margin-bottom: 10px; }
        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
            background: linear-gradient(135deg, #040611, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .tabs { display: flex; gap: 15px; margin-bottom: 30px; }
        .tab-btn {
            padding: 15px 30px;
            background: white;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .tab-btn.active { background: linear-gradient(135deg, #040611, #764ba2); color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        table { width: 100%; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); }
        th { background: linear-gradient(135deg, #040611, #764ba2); color: white; padding: 15px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f9f9f9; }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            margin-right: 5px;
        }
        .btn-primary { background: #764ba2; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-success { background: #4CAF50; color: white; }
        .btn:hover { opacity: 0.8; transform: translateY(-2px); }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin-bottom: 30px;
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1em;
        }
        input:focus, textarea:focus { outline: none; border-color: #040611; }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        .badge-admin { background: #040611; color: white; }
        .badge-user { background: #e0e0e0; color: #666; }
        .badge-published { background: #4CAF50; color: white; }
        .badge-draft { background: #ff9800; color: white; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🛡️ Admin Panel</h1>
        <div>
            <button onclick="location.href='dashboard.php'">Dashboard</button>
            <button onclick="location.href='auth.php?logout=1'">Logout</button>
        </div>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card"><h3>Total Users</h3><div class="number"><?php echo $total_users; ?></div></div>
            <div class="stat-card"><h3>Total Posts</h3><div class="number"><?php echo $total_posts; ?></div></div>
            <div class="stat-card"><h3>Total Comments</h3><div class="number"><?php echo $total_comments; ?></div></div>
            <div class="stat-card"><h3>Total Likes</h3><div class="number"><?php echo $total_likes; ?></div></div>
        </div>
        
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('users')">👥 Users</button>
            <button class="tab-btn" onclick="switchTab('posts')">📝 Posts</button>
            <button class="tab-btn" onclick="switchTab('categories')">📁 Categories</button>
        </div>
        
        <div id="users-tab" class="tab-content active">
            <h2 style="margin-bottom: 20px;">User Management</h2>
            <table>
                <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th><th>Posts</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo $user['username']; ?></td>
                            <td><?php echo $user['email']; ?></td>
                            <td><?php echo $user['full_name']; ?></td>
                            <td><?php echo $user['is_admin'] ? '<span class="badge badge-admin">Admin</span>' : '<span class="badge badge-user">User</span>'; ?></td>
                            <td><?php echo $user['posts_count']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-primary" onclick="location.href='admin.php?toggle_admin=<?php echo $user['id']; ?>'"><?php echo $user['is_admin'] ? 'Remove Admin' : 'Make Admin'; ?></button>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <button class="btn btn-danger" onclick="if(confirm('Delete user?')) location.href='admin.php?delete_user=<?php echo $user['id']; ?>'">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div id="posts-tab" class="tab-content">
            <h2 style="margin-bottom: 20px;">All Blog Posts</h2>
            <table>
                <thead><tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Likes</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($post = $all_posts->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $post['id']; ?></td>
                            <td><?php echo htmlspecialchars(substr($post['title'], 0, 50)); ?></td>
                            <td><?php echo $post['username']; ?></td>
                            <td><?php echo $post['category_name'] ?: 'Uncategorized'; ?></td>
                            <td><span class="badge badge-<?php echo $post['status']; ?>"><?php echo ucfirst($post['status']); ?></span></td>
                            <td><?php echo $post['likes_count']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($post['created_at'])); ?></td>
                            <td><button class="btn btn-danger" onclick="if(confirm('Delete post?')) location.href='post_handler.php?delete_post=<?php echo $post['id']; ?>'">Delete</button></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div id="categories-tab" class="tab-content">
            <h2 style="margin-bottom: 20px;">Category Management</h2>
            <div class="form-container">
                <h3 style="margin-bottom: 20px;">Add New Category</h3>
                <form method="POST">
                    <div class="form-group"><label>Category Name</label><input type="text" name="cat_name" required></div>
                    <div class="form-group"><label>Description</label><textarea name="cat_desc" rows="3"></textarea></div>
                    <button type="submit" name="add_category" class="btn btn-success">Add Category</button>
                </form>
            </div>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Description</th><th>Posts</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($cat = $all_categories->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><?php echo $cat['name']; ?></td>
                            <td><?php echo $cat['slug']; ?></td>
                            <td><?php echo $cat['description']; ?></td>
                            <td><?php echo $cat['posts_count']; ?></td>
                            <td><button class="btn btn-danger" onclick="if(confirm('Delete category?')) location.href='admin.php?delete_category=<?php echo $cat['id']; ?>'">Delete</button></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById(tab + '-tab').classList.add('active');
        }
    </script>
</body>
</html>