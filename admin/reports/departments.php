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
        <h2 class="fw-bold mb-1">Departments Report</h2>
        <p class="text-muted mb-0">Ticket statistics by department</p>
    </div>

    <div class="alert alert-info">
        📊 This report page shows department workload, ticket volume, and department-specific trends.
    </div>

    <p class="text-muted">Coming soon...</p>

</main>

<?php require_once "../../includes/footer.php"; ?>
