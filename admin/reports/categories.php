<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";

requireRole('admin');

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Categories Report</h2>
        <p class="text-muted mb-0">Ticket distribution by category</p>
    </div>

    <div class="alert alert-info">
        📊 This report page shows category statistics, trend analysis, and category-specific metrics.
    </div>

    <p class="text-muted">Coming soon...</p>

</main>

<?php require_once "../../includes/footer.php"; ?>
