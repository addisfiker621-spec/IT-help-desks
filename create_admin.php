<?php
/**
 * One-time script to create admin user with proper credentials
 * After running once, you can delete this file
 */

require_once "config/database.php";

// Create admin user with password "admin123"
$name = "Admin User";
$email = "admin@example.com";
$password = "admin123";
$role = "admin";
$status = "active";

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert into database
$stmt = $pdo->prepare("
    INSERT INTO users (
        username,
        name,
        email,
        password,
        role,
        status,
        created_at
    ) VALUES (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        NOW()
    )
");

$result = $stmt->execute([
    'admin',
    $name,
    $email,
    $hashedPassword,
    $role,
    $status
]);

if ($result) {
    echo "<h2>✅ Admin user created successfully!</h2>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
    echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
    echo "<p><strong>Hash:</strong> " . htmlspecialchars($hashedPassword) . "</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
} else {
    echo "<h2>❌ Error creating user</h2>";
    echo "<pre>";
    print_r($stmt->errorInfo());
    echo "</pre>";
}
?>
