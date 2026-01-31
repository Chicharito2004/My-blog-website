<?php 
require_once 'config.php';
if (!isLoggedIn()) redirect('index.php');

// Fetch user's posts
$user_id = $_SESSION['user_id'];
$posts = $conn->query("SELECT p.*, c.name as category_name, 
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
                       FROM posts p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.user_id = $user_id 
                       ORDER BY p.created_at DESC");

// Fetch all published posts for feed
$feed_posts = $conn->query("SELECT p.*, u.username, u.full_name, c.name as category_name,
                            (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count,
                            (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = $user_id) as user_liked
                            FROM posts p 
                            JOIN users u ON p.user_id = u.id
                            LEFT JOIN categories c ON p.category_id = c.id 
                            WHERE p.status = 'published'
                            ORDER BY p.created_at DESC 
                            LIMIT 20");

$categories = $conn->query("SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BlogHub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .navbar {
            background: linear-gradient(135deg, #040611, #764ba2);
            padding: 20px 40px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            animation: slideDown 1.5s;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-100%); }
            to { transform: translateY(0); }
        }
        
        .navbar h1 {
            font-size: 1.8em;
        }
        
        .navbar-right {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .navbar button {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .navbar button:hover {
            background: white;
            color: #040611;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            animation: fadeIn 1.7s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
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
        
        .tab-btn.active {
            background: linear-gradient(135deg, #040611, #764ba2);
            color: white;
            transform: translateY(-3px);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: slideUp 1.5s;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .new-post-btn {
            background: linear-gradient(135deg, #040611, #764ba2);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 15px;
            font-size: 1.1em;
            cursor: pointer;
            margin-bottom: 20px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .new-post-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        input[type="text"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1em;
            transition: all 0.3s;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #040611;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            min-height: 200px;
            resize: vertical;
            font-family: inherit;
        }
        
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .post-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            animation: fadeInUp 1.5s;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .post-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .post-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, #040611, #764ba2);
        }
        
        .post-content {
            padding: 20px;
        }
        
        .post-category {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            margin-bottom: 10px;
        }
        
        .post-title {
            font-size: 1.4em;
            margin-bottom: 10px;
            color: #333;
        }
        
        .post-excerpt {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .post-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
            font-size: 0.9em;
            color: #888;
        }
        
        .post-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn-edit {
            background: #4CAF50;
            color: white;
        }
        
        .btn-delete {
            background: #f44336;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .like-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2em;
            transition: all 0.3s;
        }
        
        .like-btn:hover {
            transform: scale(1.2);
        }
        
        .like-btn.liked {
            color: #e74c3c;
            animation: heartBeat 0.5s;
        }
        
        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(1.1); }
        }
        
        .comments-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
        }
        
        .comment {
            background: #f5f5f5;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        
        .comment-author {
            font-weight: 600;
            color: #040611;
            margin-bottom: 5px;
        }
        
        .comment-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .comment-form input {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>✍️ BlogHub</h1>
        <div class="navbar-right">
            <span>Welcome, <?php echo $_SESSION['full_name']; ?>!</span>
            <?php if (isAdmin()): ?>
                <button onclick="location.href='admin.php'">Admin Panel</button>
            <?php endif; ?>
            <button onclick="location.href='auth.php?logout=1'">Logout</button>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success" style="background: #d4edda; padding: 15px; border-radius: 10px; margin-bottom: 20px; color: #155724;">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab-btn active" onclick="switchDashTab('feed')">📰 Feed</button>
            <button class="tab-btn" onclick="switchDashTab('my-posts')">📝 My Posts</button>
            <button class="tab-btn" onclick="switchDashTab('create')">➕ Create Post</button>
        </div>
        
        <div id="feed-tab" class="tab-content active">
            <h2 style="margin-bottom: 20px;">Latest Posts</h2>
            <div class="posts-grid">
                <?php while ($post = $feed_posts->fetch_assoc()): ?>
                    <div class="post-card">
                        <?php if ($post['featured_image']): ?>
                            <img src="uploads/<?php echo $post['featured_image']; ?>" class="post-image" alt="">
                        <?php else: ?>
                            <div class="post-image"></div>
                        <?php endif; ?>
                        
                        <div class="post-content">
                            <?php if ($post['category_name']): ?>
                                <span class="post-category"><?php echo $post['category_name']; ?></span>
                            <?php endif; ?>
                            
                            <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <p class="post-excerpt"><?php echo substr(strip_tags($post['content']), 0, 150); ?>...</p>
                            
                            <div class="post-meta">
                                <div>
                                    By <strong><?php echo $post['full_name']; ?></strong>
                                </div>
                                <div>
                                    <button class="like-btn <?php echo $post['user_liked'] ? 'liked' : ''; ?>" 
                                            onclick="toggleLike(<?php echo $post['id']; ?>, this)">
                                        ❤️ <span><?php echo $post['likes_count']; ?></span>
                                    </button>
                                    💬 <?php echo $post['comments_count']; ?>
                                </div>
                            </div>
                            
                            <div class="comments-section" id="comments-<?php echo $post['id']; ?>">
                                <h4>Comments</h4>
                                <?php 
                                $post_id = $post['id'];
                                $comments = $conn->query("SELECT c.*, u.full_name FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = $post_id ORDER BY c.created_at DESC LIMIT 3");
                                while ($comment = $comments->fetch_assoc()):
                                ?>
                                    <div class="comment">
                                        <div class="comment-author"><?php echo $comment['full_name']; ?></div>
                                        <div><?php echo htmlspecialchars($comment['content']); ?></div>
                                    </div>
                                <?php endwhile; ?>
                                
                                <div class="comment-form">
                                    <input type="text" placeholder="Add a comment..." id="comment-input-<?php echo $post['id']; ?>">
                                    <button class="btn btn-edit" onclick="addComment(<?php echo $post['id']; ?>)">Post</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <div id="my-posts-tab" class="tab-content">
            <h2 style="margin-bottom: 20px;">My Blog Posts</h2>
            <button class="new-post-btn" onclick="switchDashTab('create')">➕ Create New Post</button>
            
            <div class="posts-grid">
                <?php while ($post = $posts->fetch_assoc()): ?>
                    <div class="post-card">
                        <?php if ($post['featured_image']): ?>
                            <img src="uploads/<?php echo $post['featured_image']; ?>" class="post-image" alt="">
                        <?php else: ?>
                            <div class="post-image"></div>
                        <?php endif; ?>
                        
                        <div class="post-content">
                            <?php if ($post['category_name']): ?>
                                <span class="post-category"><?php echo $post['category_name']; ?></span>
                            <?php endif; ?>
                            
                            <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                            <p class="post-excerpt"><?php echo substr(strip_tags($post['content']), 0, 150); ?>...</p>
                            
                            <div class="post-meta">
                                <div>
                                    Status: <strong><?php echo ucfirst($post['status']); ?></strong>
                                </div>
                                <div>
                                    ❤️ <?php echo $post['likes_count']; ?> 💬 <?php echo $post['comments_count']; ?>
                                </div>
                            </div>
                            
                            <div class="post-actions">
                                <button class="btn btn-edit" onclick="location.href='edit_post.php?id=<?php echo $post['id']; ?>'">Edit</button>
                                <button class="btn btn-delete" onclick="if(confirm('Delete this post?')) location.href='post_handler.php?delete_post=<?php echo $post['id']; ?>'">Delete</button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <div id="create-tab" class="tab-content">
            <div style="background: white; padding: 30px; border-radius: 20px; max-width: 800px; margin: 0 auto;">
                <h2 style="margin-bottom: 20px;">Create New Post</h2>
                <form action="post_handler.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id">
                            <option value="">Select Category</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Featured Image</label>
                        <input type="file" name="featured_image" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="save_post" class="new-post-btn" style="margin: 0;">Publish Post</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function switchDashTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            event.target.classList.add('active');
            document.getElementById(tab + '-tab').classList.add('active');
        }
        
        function toggleLike(postId, btn) {
            fetch('post_handler.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'like_post=1&post_id=' + postId
            })
            .then(r => r.json())
            .then(data => {
                if (data.liked) {
                    btn.classList.add('liked');
                } else {
                    btn.classList.remove('liked');
                }
                location.reload();
            });
        }
        
        function addComment(postId) {
            const input = document.getElementById('comment-input-' + postId);
            const content = input.value.trim();
            
            if (!content) return;
            
            fetch('post_handler.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'add_comment=1&post_id=' + postId + '&comment_content=' + encodeURIComponent(content)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>