<?php

require_once "config/database.php";

try {
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);

    if (!in_array('reset_token', $columns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) NULL AFTER last_login");
        $pdo->exec("ALTER TABLE users ADD INDEX idx_reset_token (reset_token)");
    }

    if (!in_array('reset_token_expiry', $columns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_token_expiry DATETIME NULL AFTER reset_token");
    }

    echo "Password reset columns migration completed successfully.";
} catch (PDOException $e) {
    http_response_code(500);
    echo "Password reset migration failed: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

?>
