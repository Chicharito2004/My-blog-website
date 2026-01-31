<?php
// File: post_handler.php

require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Create/Update Post
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_post'])) {
    $title = sanitize($_POST['title']);
    $content = sanitize($_POST['content']);
    $category_id = (int)$_POST['category_id'];
    $status = sanitize($_POST['status']);
    $user_id = $_SESSION['user_id'];
    $slug = createSlug($title);
    
    // Handle image upload
    $featured_image = '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['featured_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_path)) {
                $featured_image = $new_filename;
            }
        }
    }
    
    if (isset($_POST['post_id']) && !empty($_POST['post_id'])) {
        // Update existing post
        $post_id = (int)$_POST['post_id'];
        
        if (!empty($featured_image)) {
            $sql = "UPDATE posts SET title='$title', content='$content', category_id=$category_id, 
                    status='$status', featured_image='$featured_image', slug='$slug' WHERE id=$post_id AND user_id=$user_id";
        } else {
            $sql = "UPDATE posts SET title='$title', content='$content', category_id=$category_id, 
                    status='$status', slug='$slug' WHERE id=$post_id AND user_id=$user_id";
        }
        
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Post updated successfully!";
        }
    } else {
        // Create new post
        $sql = "INSERT INTO posts (user_id, category_id, title, slug, content, featured_image, status) 
                VALUES ($user_id, $category_id, '$title', '$slug', '$content', '$featured_image', '$status')";
        
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Post created successfully!";
        }
    }
    
    redirect('dashboard.php');
}

// Delete Post
if (isset($_GET['delete_post'])) {
    $post_id = (int)$_GET['delete_post'];
    $user_id = $_SESSION['user_id'];
    
    $sql = "DELETE FROM posts WHERE id=$post_id AND user_id=$user_id";
    $conn->query($sql);
    
    redirect('dashboard.php');
}

// Like Post
if (isset($_POST['like_post'])) {
    $post_id = (int)$_POST['post_id'];
    $user_id = $_SESSION['user_id'];
    
    $check = $conn->query("SELECT id FROM likes WHERE post_id=$post_id AND user_id=$user_id");
    
    if ($check->num_rows > 0) {
        $conn->query("DELETE FROM likes WHERE post_id=$post_id AND user_id=$user_id");
        echo json_encode(['liked' => false]);
    } else {
        $conn->query("INSERT INTO likes (post_id, user_id) VALUES ($post_id, $user_id)");
        echo json_encode(['liked' => true]);
    }
    exit;
}

// Add Comment
if (isset($_POST['add_comment'])) {
    $post_id = (int)$_POST['post_id'];
    $user_id = $_SESSION['user_id'];
    $content = sanitize($_POST['comment_content']);
    
    $sql = "INSERT INTO comments (post_id, user_id, content) VALUES ($post_id, $user_id, '$content')";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true]);
    }
    exit;
}
?>