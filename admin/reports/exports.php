<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";

requireRole('admin');

// Load technician list for technician-specific reports
$stmt = $pdo->query("
    SELECT id, name, email
    FROM users
    WHERE role = 'technician'
    ORDER BY name ASC
");
$techniciansList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle exports
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exportType = $_POST['export_type'] ?? '';
    $format = $_POST['format'] ?? '';
    $technicianId = isset($_POST['technician_id']) ? (int) $_POST['technician_id'] : 0;

    if ($exportType && $format) {
        try {
            if ($exportType === 'tickets') {
                exportTickets($pdo, $format);
            } elseif ($exportType === 'technicians') {
                exportTechnicians($pdo, $format);
            } elseif ($exportType === 'technician_detail') {
                exportTechnicianDetail($pdo, $format, $technicianId);
            } elseif ($exportType === 'satisfaction') {
                exportSatisfaction($pdo, $format);
            }
        } catch (Exception $e) {
            error_log("Export Error: " . $e->getMessage());
        }
    }
}

function buildBarChartHtml(string $title, string $subtitle, array $chartData, string $labelKey, string $valueKey, string $unit = ''): string
{
    $maxValue = 0;

    foreach ($chartData as $row) {
        $value = (float) ($row[$valueKey] ?? 0);
        if ($value > $maxValue) {
            $maxValue = $value;
        }
    }

    $maxValue = $maxValue > 0 ? $maxValue : 1;

    $totalValue = 0;
    foreach ($chartData as $row) {
        $totalValue += (float) ($row[$valueKey] ?? 0);
    }

    $barColors = ['#2563eb', '#0f766e', '#f59e0b', '#db2777', '#7c3aed', '#0891b2'];
    $bars = '';

    foreach ($chartData as $index => $row) {
        $label = $row[$labelKey] ?? 'N/A';
        $value = (float) ($row[$valueKey] ?? 0);
        $percentage = ($value / $maxValue) * 100;
        $displayValue = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
        $color = $barColors[$index % count($barColors)];
        $bars .= "
            <div class='chart-bar-item'>
                <div class='chart-value'>" . htmlspecialchars($displayValue . $unit) . "</div>
                <div class='chart-bar-wrap'>
                    <div class='chart-bar' style='height: " . number_format($percentage, 2, '.', '') . "%; background: " . $color . ";'></div>
                </div>
                <div class='chart-label'>" . htmlspecialchars($label) . "</div>
            </div>
        ";
    }

    return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>" . htmlspecialchars($title) . "</title>
            <style>
                * { box-sizing: border-box; }
                body { font-family: Inter, Arial, sans-serif; background: #eef2f7; color: #172033; margin: 0; padding: 32px; }
                .chart-page {
                    max-width: 1180px;
                    margin: 0 auto;
                    background: #fff;
                    border: 1px solid #dbe3ee;
                    border-radius: 18px;
                    box-shadow: 0 18px 45px rgba(31, 41, 55, .12);
                    padding: 34px;
                }
                .eyebrow { color: #2563eb; font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; margin-bottom: 8px; }
                h1 { margin: 0 0 8px; font-size: clamp(26px, 4vw, 38px); letter-spacing: -.02em; }
                .subtitle { margin: 0; color: #64748b; font-size: 16px; }
                .chart-summary { display: flex; gap: 12px; flex-wrap: wrap; margin: 26px 0 12px; }
                .summary-item { min-width: 150px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; }
                .summary-label { display: block; color: #64748b; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
                .summary-value { display: block; margin-top: 4px; font-size: 22px; font-weight: 800; }
                .chart-frame { overflow-x: auto; padding: 20px 8px 0; background: linear-gradient(#fff, #f8fafc); border-top: 1px solid #e2e8f0; }
                .chart-grid {
                    display: flex;
                    align-items: end;
                    justify-content: center;
                    gap: 22px;
                    min-width: max-content;
                    min-height: 390px;
                    padding: 34px 20px 0;
                    flex-wrap: wrap;
                    background-image: repeating-linear-gradient(to top, transparent 0, transparent 77px, #e8eef6 78px);
                }
                .chart-bar-item {
                    width: 132px;
                    text-align: center;
                }
                .chart-value {
                    display: inline-block;
                    min-width: 42px;
                    padding: 5px 8px;
                    border-radius: 999px;
                    background: #172033;
                    color: #fff;
                    font-size: 12px;
                    font-weight: 800;
                    margin-bottom: 9px;
                }
                .chart-bar-wrap {
                    border-radius: 10px 10px 0 0;
                    background: rgba(226, 232, 240, .58);
                    height: 250px;
                    display: flex;
                    align-items: end;
                    justify-content: center;
                    padding: 0 18px;
                    border-bottom: 3px solid #94a3b8;
                }
                .chart-bar {
                    width: 100%;
                    border-radius: 8px 8px 0 0;
                    min-height: 4px;
                    box-shadow: 0 5px 12px rgba(15, 23, 42, .15);
                    transition: filter .2s ease;
                }
                .chart-bar-item:hover .chart-bar { filter: brightness(1.1); }
                .chart-label { margin-top: 12px; font-size: 13px; color: #334155; font-weight: 700; word-break: break-word; line-height: 1.3; }
                .chart-footer { display: flex; justify-content: space-between; gap: 12px; margin-top: 22px; color: #64748b; font-size: 12px; }
                @media (max-width: 700px) { body { padding: 12px; } .chart-page { padding: 22px 16px; } .chart-grid { justify-content: flex-start; } .chart-footer { flex-direction: column; } }
                @media print { body { padding: 0; background: #fff; } .chart-page { border: 0; box-shadow: none; max-width: none; } .chart-bar-item:hover .chart-bar { filter: none; } }
            </style>
        </head>
        <body>
            <div class='chart-page'>
                <div class='eyebrow'>IT Help Desk Report</div>
                <h1>" . htmlspecialchars($title) . "</h1>
                <p class='subtitle'>" . htmlspecialchars($subtitle) . "</p>
                <div class='chart-summary'>
                    <div class='summary-item'><span class='summary-label'>Categories</span><span class='summary-value'>" . count($chartData) . "</span></div>
                    <div class='summary-item'><span class='summary-label'>Total Tickets</span><span class='summary-value'>" . htmlspecialchars(rtrim(rtrim(number_format($totalValue, 1, '.', ''), '0'), '.')) . "</span></div>
                    <div class='summary-item'><span class='summary-label'>Generated</span><span class='summary-value' style='font-size:16px'>" . date('M d, Y') . "</span></div>
                </div>
                <div class='chart-frame'><div class='chart-grid'>
                    " . ($bars !== '' ? $bars : "<p style='color:#64748b'>No data available for this report.</p>") . "
                </div></div>
                <div class='chart-footer'><span>Values are shown above each bar.</span><span>Generated by IT Help Desk</span></div>
                </div>
            </div>
        </body>
        </html>
    ";
}

function exportTickets(PDO $pdo, $format)
{
    $stmt = $pdo->query("
        SELECT
            t.id,
            t.ticket_number,
            u.name as employee_name,
            tech.name as technician_name,
            c.name as category,
            t.subject,
            t.priority,
            t.status,
            t.created_at,
            t.resolved_at
        FROM tickets t
        JOIN users u ON t.employee_id = u.id
        LEFT JOIN users tech ON t.technician_id = tech.id
        LEFT JOIN categories c ON t.category_id = c.id
        ORDER BY t.created_at DESC
    ");

    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tickets_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Ticket #', 'Employee', 'Technician', 'Category', 'Subject', 'Priority', 'Status', 'Created', 'Resolved']);

        foreach ($tickets as $ticket) {
            fputcsv($output, [
                $ticket['id'],
                $ticket['ticket_number'],
                $ticket['employee_name'],
                $ticket['technician_name'] ?? 'N/A',
                $ticket['category'] ?? 'N/A',
                $ticket['subject'],
                $ticket['priority'],
                $ticket['status'],
                $ticket['created_at'],
                $ticket['resolved_at'] ?? 'N/A'
            ]);
        }

        fclose($output);
        exit;
    } elseif ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="tickets_' . date('Ymd_His') . '.json"');
        echo json_encode($tickets, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($format === 'bar') {
        $statusCounts = $pdo->query("
            SELECT status, COUNT(*) AS total
            FROM tickets
            GROUP BY status
            ORDER BY total DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $chartData = [];
        foreach ($statusCounts as $row) {
            $chartData[] = ['label' => ucfirst(str_replace('_', ' ', $row['status'])), 'value' => (int) $row['total']];
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="tickets_status_chart_' . date('Ymd_His') . '.html"');
        echo buildBarChartHtml('Ticket Status Bar Chart', 'Overall ticket distribution by status', $chartData, 'label', 'value');
        exit;
    }
}

function exportTechnicians(PDO $pdo, $format)
{
    $stmt = $pdo->query("
        SELECT
            u.id,
            u.name,
            u.email,
            COUNT(CASE WHEN t.status IN ('assigned', 'in_progress', 'waiting_user', 'reopened') THEN 1 END) as active,
            COUNT(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 END) as resolved,
            COUNT(t.id) AS total
        FROM users u
        LEFT JOIN tickets t ON u.id = t.technician_id
        WHERE u.role = 'technician'
        GROUP BY u.id, u.name, u.email
        ORDER BY u.name ASC
    ");

    $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="technicians_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Name', 'Email', 'Active Tickets', 'Resolved Tickets', 'Total Tickets']);

        foreach ($technicians as $tech) {
            fputcsv($output, [
                $tech['id'],
                $tech['name'],
                $tech['email'],
                $tech['active'],
                $tech['resolved'],
                $tech['total']
            ]);
        }

        fclose($output);
        exit;
    } elseif ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="technicians_' . date('Ymd_His') . '.json"');
        echo json_encode($technicians, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($format === 'bar') {
        $chartData = [];
        foreach ($technicians as $tech) {
            $chartData[] = ['label' => $tech['name'], 'value' => (int) $tech['resolved']];
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="technician_performance_chart_' . date('Ymd_His') . '.html"');
        echo buildBarChartHtml('Technician Performance Bar Chart', 'Resolved tickets by technician', $chartData, 'label', 'value');
        exit;
    }
}

function exportTechnicianDetail(PDO $pdo, $format, int $technicianId)
{
    if ($technicianId <= 0) {
        throw new InvalidArgumentException('Technician is required.');
    }

    $techStmt = $pdo->prepare("
        SELECT id, name, email
        FROM users
        WHERE id = ? AND role = 'technician'
        LIMIT 1
    ");
    $techStmt->execute([$technicianId]);
    $technician = $techStmt->fetch(PDO::FETCH_ASSOC);

    if (!$technician) {
        throw new InvalidArgumentException('Selected technician was not found.');
    }

    $stmt = $pdo->prepare("
        SELECT
            t.id,
            t.ticket_number,
            t.subject,
            t.priority,
            t.status,
            t.created_at,
            t.resolved_at,
            employee.name AS employee_name,
            c.name AS category_name,
            sr.rating,
            sr.feedback
        FROM tickets t
        LEFT JOIN users employee ON t.employee_id = employee.id
        LEFT JOIN categories c ON t.category_id = c.id
        LEFT JOIN satisfaction_ratings sr ON sr.ticket_id = t.id
        WHERE t.technician_id = ?
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$technicianId]);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $statusSummary = $pdo->prepare("
        SELECT status, COUNT(*) AS total
        FROM tickets
        WHERE technician_id = ?
        GROUP BY status
        ORDER BY total DESC
    ");
    $statusSummary->execute([$technicianId]);
    $statusRows = $statusSummary->fetchAll(PDO::FETCH_ASSOC);

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="technician_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $technician['name']) . '_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Technician ID', 'Technician Name', 'Email', 'Ticket ID', 'Ticket #', 'Employee', 'Subject', 'Category', 'Priority', 'Status', 'Created', 'Resolved', 'Rating', 'Feedback']);

        foreach ($tickets as $ticket) {
            fputcsv($output, [
                $technician['id'],
                $technician['name'],
                $technician['email'],
                $ticket['id'],
                $ticket['ticket_number'],
                $ticket['employee_name'] ?? 'N/A',
                $ticket['subject'],
                $ticket['category_name'] ?? 'N/A',
                $ticket['priority'],
                $ticket['status'],
                $ticket['created_at'],
                $ticket['resolved_at'] ?? 'N/A',
                $ticket['rating'] ?? 'N/A',
                $ticket['feedback'] ?? 'N/A'
            ]);
        }

        fclose($output);
        exit;
    } elseif ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="technician_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $technician['name']) . '_' . date('Ymd_His') . '.json"');
        echo json_encode([
            'technician' => $technician,
            'tickets' => $tickets,
            'status_summary' => $statusRows
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($format === 'bar') {
        $chartData = [];
        foreach ($statusRows as $row) {
            $chartData[] = ['label' => ucfirst(str_replace('_', ' ', $row['status'])), 'value' => (int) $row['total']];
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="technician_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $technician['name']) . '_chart_' . date('Ymd_His') . '.html"');
        echo buildBarChartHtml('Technician Ticket Status Bar Chart', 'Ticket workload for ' . $technician['name'], $chartData, 'label', 'value');
        exit;
    }
}

function exportSatisfaction(PDO $pdo, $format)
{
    $stmt = $pdo->query("
        SELECT
            t.ticket_number,
            u.name as employee_name,
            tech.name as technician_name,
            sr.rating,
            sr.feedback,
            sr.created_at as rated_at
        FROM satisfaction_ratings sr
        JOIN tickets t ON sr.ticket_id = t.id
        JOIN users u ON t.employee_id = u.id
        LEFT JOIN users tech ON t.technician_id = tech.id
        ORDER BY sr.created_at DESC
    ");

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="satisfaction_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Ticket', 'Employee', 'Technician', 'Rating', 'Feedback', 'Submitted At']);

        foreach ($data as $row) {
            fputcsv($output, [
                $row['ticket_number'],
                $row['employee_name'],
                $row['technician_name'] ?? 'N/A',
                $row['rating'],
                $row['feedback'],
                $row['rated_at']
            ]);
        }

        fclose($output);
        exit;
    } elseif ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="satisfaction_' . date('Ymd_His') . '.json"');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ($format === 'bar') {
        $stmt = $pdo->query("
            SELECT rating, COUNT(*) AS total
            FROM satisfaction_ratings
            GROUP BY rating
            ORDER BY rating DESC
        ");

        $chartData = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $chartData[] = ['label' => 'Rating ' . $row['rating'], 'value' => (int) $row['total']];
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="satisfaction_rating_chart_' . date('Ymd_His') . '.html"');
        echo buildBarChartHtml('Satisfaction Rating Bar Chart', 'Customer feedback rating distribution', $chartData, 'label', 'value');
        exit;
    }
}

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Export Reports</h2>
        <p class="text-muted mb-0">Download data in CSV or JSON format</p>
    </div>

    <div class="row g-4">

        <!-- EXPORT TICKETS -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">📋 Export Tickets</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Export all ticket data including status, priority, and resolution times.</p>
                    <form method="POST">
                        <input type="hidden" name="export_type" value="tickets">
                        <div class="d-grid gap-2">
                            <button type="submit" name="format" value="csv" class="btn btn-primary">
                                📥 Download as CSV
                            </button>
                            <button type="submit" name="format" value="json" class="btn btn-outline-primary">
                                📥 Download as JSON
                            </button>
                            <button type="submit" name="format" value="bar" class="btn btn-outline-warning">
                                📊 Generate Bar Chart
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- EXPORT TECHNICIANS -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">👥 Export Technician Report</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Export technician workload and performance metrics.</p>
                    <form method="POST">
                        <input type="hidden" name="export_type" value="technicians">
                        <div class="d-grid gap-2">
                            <button type="submit" name="format" value="csv" class="btn btn-primary">
                                📥 Download as CSV
                            </button>
                            <button type="submit" name="format" value="json" class="btn btn-outline-primary">
                                📥 Download as JSON
                            </button>
                            <button type="submit" name="format" value="bar" class="btn btn-outline-warning">
                                📊 Generate Bar Chart
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- EXPORT ONE TECHNICIAN -->
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">🧑‍🔧 Export Individual Technician Report</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Choose one technician and export that person’s ticket workload, resolution summary, and performance report.</p>
                    <form method="POST">
                        <input type="hidden" name="export_type" value="technician_detail">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-8">
                                <label for="technician_id" class="form-label">Select Technician</label>
                                <select id="technician_id" name="technician_id" class="form-select" required>
                                    <option value="">-- Select technician --</option>
                                    <?php foreach ($techniciansList as $tech): ?>
                                        <option value="<?= (int) $tech['id'] ?>"><?= htmlspecialchars($tech['name']) ?> (<?= htmlspecialchars($tech['email']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <div class="d-grid gap-2">
                                    <button type="submit" name="format" value="csv" class="btn btn-primary">
                                        📥 CSV
                                    </button>
                                    <button type="submit" name="format" value="json" class="btn btn-outline-primary">
                                        📥 JSON
                                    </button>
                                    <button type="submit" name="format" value="bar" class="btn btn-outline-warning">
                                        📊 Bar Chart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- EXPORT SATISFACTION -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">⭐ Export Satisfaction Report</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Export customer satisfaction ratings and feedback.</p>
                    <form method="POST">
                        <input type="hidden" name="export_type" value="satisfaction">
                        <div class="d-grid gap-2">
                            <button type="submit" name="format" value="csv" class="btn btn-primary">
                                📥 Download as CSV
                            </button>
                            <button type="submit" name="format" value="json" class="btn btn-outline-primary">
                                📥 Download as JSON
                            </button>
                            <button type="submit" name="format" value="bar" class="btn btn-outline-warning">
                                📊 Generate Bar Chart
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <!-- INFO -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="alert alert-info">
                <h5>ℹ️ Format Information</h5>
                <ul class="mb-0">
                    <li><strong>CSV:</strong> Best for spreadsheets (Excel, Google Sheets). Easy to use and widely compatible.</li>
                    <li><strong>JSON:</strong> Best for integrations and data APIs. Structured format for programmatic access.</li>
                    <li><strong>Bar Chart:</strong> Generates an HTML chart for quick visual review of totals and distribution.</li>
                </ul>
            </div>
        </div>
    </div>

</main>

<?php require_once "../../includes/footer.php"; ?>
