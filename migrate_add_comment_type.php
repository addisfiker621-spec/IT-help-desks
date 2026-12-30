<?php
/**
 * Migration script to add comment visibility field
 * Run this ONCE to add internal/public comment support
 */

require_once "config/database.php";

try {
    // Check if type column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM ticket_comments LIKE 'type'");
    $columnExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($columnExists) {
        echo "<h2>✅ Comment type column already exists!</h2>";
        echo "<p>Your system now supports internal and public comments.</p>";
    } else {
        // Add type column
        $pdo->exec("
            ALTER TABLE ticket_comments
            ADD COLUMN type ENUM('public', 'internal') DEFAULT 'public' AFTER comment
        ");
        
        echo "<h2>✅ Comment type column added successfully!</h2>";
        echo "<p><strong>Features:</strong></p>";
        echo "<ul>";
        echo "<li><strong>Public comments:</strong> Visible to employees, admin, and technicians</li>";
        echo "<li><strong>Internal comments:</strong> Only visible to admin and technicians (hidden from employees)</li>";
        echo "</ul>";
        
        echo "<p style='margin-top: 30px;'><a href='admin/dashboard.php' style='padding: 10px 20px; background: #2c3e50; color: white; text-decoration: none; border-radius: 5px; display: inline-block;'>Go to Dashboard</a></p>";
    }
    
} catch (PDOException $e) {
    echo "<h2 style='color: #d32f2f;'>❌ Error</h2>";
    echo "<pre style='background: #f0f0f0; padding: 15px; border-radius: 5px;'>";
    echo "Error: " . htmlspecialchars($e->getMessage());
    echo "</pre>";
}
?>
