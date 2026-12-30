<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";
require_once "../../includes/report_helpers.php";

requireRole('admin');

$ticketsByMonth = getTicketsByMonth($pdo);
$ticketsByPriority = getTicketsByPriority($pdo);
$ticketsByStatus = getTicketsByStatus($pdo);
$ticketsByCategory = getTicketsByCategory($pdo);
$ticketTrend = getTicketTrend($pdo);

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Ticket Analysis Report</h2>
        <p class="text-muted mb-0">Comprehensive ticket metrics and trends</p>
    </div>

    <div class="row g-4">

        <!-- TICKETS BY MONTH -->
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Tickets Created (Last 12 Months)</h5>
                </div>
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="monthChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- PRIORITY DISTRIBUTION -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Distribution by Priority</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($ticketsByPriority as $priority => $count): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-capitalize fw-semibold"><?= $priority ?></span>
                                <span class="badge bg-primary"><?= $count ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- STATUS DISTRIBUTION -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Distribution by Status</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($ticketsByStatus as $status => $count): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-capitalize fw-semibold"><?= str_replace('_', ' ', $status) ?></span>
                                <span class="badge bg-info"><?= $count ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- CATEGORY BREAKDOWN -->
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Top Categories</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($ticketsByCategory as $category => $count): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><?= e($category) ?></span>
                                    <span class="badge bg-primary"><?= $count ?></span>
                                </div>
                                <div class="progress mt-2" style="height: 8px;">
                                    <div class="progress-bar" role="progressbar"
                                         style="width: <?= ($count / max(array_values($ticketsByCategory))) * 100 ?>%"
                                         aria-valuenow="<?= $count ?>" aria-valuemin="0"
                                         aria-valuemax="<?= max(array_values($ticketsByCategory)) ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
<script>
// Tickets by Month Chart
const monthCtx = document.getElementById('monthChart').getContext('2d');
const monthData = <?= json_encode($ticketsByMonth) ?>;
const monthLabels = Object.keys(monthData);
const monthValues = Object.values(monthData);

new Chart(monthCtx, {
    type: 'line',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Tickets Created',
            data: monthValues,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<?php require_once "../../includes/footer.php"; ?>
