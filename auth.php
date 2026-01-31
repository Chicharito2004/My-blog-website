<?php
// File: auth.php

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Registration
    if (isset($_POST['register'])) {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $full_name = sanitize($_POST['full_name']);
        
        // Validation
        $errors = [];
        
        if (strlen($username) < 5) {
            $errors[] = "Username must be at least 5 characters";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        }
        
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        }
        
        // Check if username or email exists
        $check = $conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
        if ($check->num_rows > 0) {
            $errors[] = "Username or email already exists";
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (username, email, password, full_name) 
                    VALUES ('$username', '$email', '$hashed_password', '$full_name')";
            
            if ($conn->query($sql)) {
                $_SESSION['success'] = "Registration successful! Please login.";
                redirect('index.php');
            } else {
                $_SESSION['error'] = "Registration failed. Please try again.";
            }
        } else {
            $_SESSION['error'] = implode(', ', $errors);
        }
        redirect('index.php');
    }
    
    // Login
    if (isset($_POST['login'])) {
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        
        $sql = "SELECT * FROM users WHERE username='$username' OR email='$username'";
        $result = $conn->query($sql);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['is_admin'] = $user['is_admin'];
                
                redirect('dashboard.php');
            } else {
                $_SESSION['error'] = "Invalid credentials";
            }
        } else {
            $_SESSION['error'] = "Invalid credentials";
        }
        redirect('index.php');
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    redirect('index.php');
}
?>