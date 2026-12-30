<?php

require_once "config/config.php";
require_once "config/database.php";
require_once "includes/functions.php";
require_once "mail/Mailer.php";

$message = "";
$messageType = "";

// Step 1: Request email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'email') {
    
    $email = trim($_POST['email'] ?? '');
    
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messageType = 'danger';
        $message = "Please enter a valid email address.";
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $messageType = 'danger';
            $message = "No account found with that email address.";
        } else {
            // Generate reset token
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $updateStmt = $pdo->prepare("
                UPDATE users 
                SET reset_token = ?, reset_token_expiry = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$resetToken, $resetTokenExpiry, $user['id']]);
            
            // Send password reset email
            $mailer = new Mailer();
            $resetLink = BASE_URL . "reset_password.php?token=" . $resetToken . "&email=" . urlencode($email);
            
            $emailSent = $mailer->sendPasswordReset(
                $user['email'],
                $user['name'],
                $resetLink
            );
            
            $_SESSION['password_reset_email'] = $email;
            $_SESSION['password_reset_token'] = $resetToken;
            $_SESSION['password_reset_step'] = 'verify';
            
            if ($emailSent) {
                $messageType = 'success';
                $message = "Password reset email has been sent to your email address. Check your inbox and spam folder.";
            } else {
                $messageType = 'warning';
                $message = "Email service is currently unavailable, but your reset request has been recorded. <br><strong>Reset Link:</strong> <code style='background: #f0f0f0; padding: 5px 10px; border-radius: 3px;'>" . htmlspecialchars($resetLink) . "</code>";
            }
        }
    }
}

// Step 2: Verify code and reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'reset') {
    
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($newPassword === '' || $confirmPassword === '') {
        $messageType = 'danger';
        $message = "Please enter a new password.";
    } elseif ($newPassword !== $confirmPassword) {
        $messageType = 'danger';
        $message = "Passwords do not match.";
    } elseif (strlen($newPassword) < 6) {
        $messageType = 'danger';
        $message = "Password must be at least 6 characters long.";
    } else {
        $email = $_SESSION['password_reset_email'] ?? '';
        
        if (!$email) {
            $messageType = 'danger';
            $message = "Session expired. Please start over.";
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $updateStmt = $pdo->prepare("
                UPDATE users 
                SET password = ?, reset_token = NULL, reset_token_expiry = NULL
                WHERE email = ?
            ");
            $updateStmt->execute([$hashedPassword, $email]);
            
            // Clear session
            unset($_SESSION['password_reset_email']);
            unset($_SESSION['password_reset_token']);
            unset($_SESSION['password_reset_step']);
            
            $messageType = 'success';
            $message = "Password reset successfully! Redirecting to login...";
            
            header("refresh:2;url=" . BASE_URL . "login.php");
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - IT Help Desk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }

        .navbar-top {
            background: rgba(255, 255, 255, 0.95);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logo {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
        }

        .logo i {
            margin-right: 8px;
        }

        .back-link {
            color: #2c3e50;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #1a252f;
        }

        .login-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-box {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 50px 40px;
            width: 100%;
            max-width: 400px;
        }

        .login-box h1 {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            text-align: center;
            margin-bottom: 10px;
        }

        .login-box .subtitle {
            text-align: center;
            color: #999;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #333;
            display: block;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
        }

        .reset-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: box-shadow 0.2s;
        }

        .reset-btn:hover {
            box-shadow: 0 4px 12px rgba(44, 62, 80, 0.3);
        }

        .back-to-login {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
        }

        .back-to-login a {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 600;
        }

        .back-to-login a:hover {
            color: #764ba2;
        }

        .alert {
            border-radius: 5px;
            padding: 12px 15px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid;
        }

        .alert-success {
            background-color: #f0f9ff;
            color: #059669;
            border-color: #059669;
        }

        .alert-danger {
            background-color: #fee;
            color: #c33;
            border-color: #c33;
        }

        .footer {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e0e0e0;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>

<div class="navbar-top">
    <div class="logo">
        <i class="fas fa-link"></i>help
    </div>
    <a href="<?= BASE_URL ?>login.php" class="back-link">back to login</a>
</div>

<div class="login-container">
    <div class="login-box">
        <h1>Reset Password</h1>
        <p class="subtitle">Enter your email to receive reset instructions</p>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    placeholder="Enter your email"
                    required
                >
            </div>

            <input type="hidden" name="step" value="email">
            <button type="submit" class="reset-btn">Send Reset Code</button>
        </form>

        <div class="back-to-login">
            <a href="<?= BASE_URL ?>login.php">← Back to Login</a>
        </div>
    </div>
</div>

<div class="footer">
    Copyright © 2025 IT Help Desk. All rights reserved.
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
