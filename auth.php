<?php
require_once 'config.php';

// Handle registration
if (isset($_POST['register'])) {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = password_hash(sanitize($_POST['password']), PASSWORD_BCRYPT);
    $role = sanitize($_POST['role']);
    $timezone = sanitize($_POST['timezone']);
    $full_name = sanitize($_POST['full_name']);

    try {
        $pdo->beginTransaction();
        
        // Insert user
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, timezone) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $email, $role, $timezone]);
        $user_id = $pdo->lastInsertId();
        
        // Insert profile
        $stmt = $pdo->prepare("INSERT INTO profiles (user_id, full_name) VALUES (?, ?)");
        $stmt->execute([$user_id, $full_name]);
        
        $pdo->commit();
        
        $_SESSION['message'] = "Registration successful! Please login.";
        header("Location: login.php");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Registration failed: " . $e->getMessage();
    }
}

// Handle login
if (isset($_POST['login'])) {
    $username = sanitize($_POST['username']);
    $password = sanitize($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        // Redirect based on role
        switch ($user['role']) {
            case 'admin':
                header("Location: admin_dashboard.php");
                break;
            case 'tutor':
                header("Location: tutor_dashboard.php");
                break;
            default:
                header("Location: dashboard.php");
        }
        exit();
    } else {
        $error = "Invalid username or password";
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>