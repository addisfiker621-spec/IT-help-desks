<?php

/**
 * =========================================================
 * REPORT HELPER FUNCTIONS
 * =========================================================
 * 
 * Common queries and calculations for admin reports
 */

/**
 * Get KPI Summary
 */
function getKPISummary(PDO $pdo)
{
    $stats = [
        'open' => 0,
        'assigned' => 0,
        'in_progress' => 0,
        'resolved' => 0,
        'closed' => 0,
        'overdue' => 0,
        'avg_resolution_hours' => 0,
        'avg_resolution_minutes' => 0
    ];

    try {
        // Open tickets
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'");
        $stats['open'] = (int) $stmt->fetchColumn();

        // Assigned tickets
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'assigned'");
        $stats['assigned'] = (int) $stmt->fetchColumn();

        // In Progress
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'");
        $stats['in_progress'] = (int) $stmt->fetchColumn();

        // Resolved
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'resolved'");
        $stats['resolved'] = (int) $stmt->fetchColumn();

        // Closed
        $stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'closed'");
        $stats['closed'] = (int) $stmt->fetchColumn();

        // Overdue (created > 24 hours ago and not resolved)
        $stmt = $pdo->query("
            SELECT COUNT(*)
            FROM tickets
            WHERE status IN ('open', 'assigned', 'in_progress', 'waiting_user')
            AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stats['overdue'] = (int) $stmt->fetchColumn();

        // Average Resolution Time (for resolved tickets)
        $stmt = $pdo->query("
            SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) as avg_minutes
            FROM tickets
            WHERE status IN ('resolved', 'closed')
            AND resolved_at IS NOT NULL
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalMinutes = (int) ($result['avg_minutes'] ?? 0);
        $stats['avg_resolution_hours'] = (int) ($totalMinutes / 60);
        $stats['avg_resolution_minutes'] = $totalMinutes % 60;

    } catch (Exception $e) {
        error_log("KPI Query Error: " . $e->getMessage());
    }

    return $stats;
}

/**
 * Get Tickets by Month (Last 12 months)
 */
function getTicketsByMonth(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as count
            FROM tickets
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY month ASC
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[$row['month']] = (int) $row['count'];
        }
    } catch (Exception $e) {
        error_log("Tickets by Month Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Tickets by Priority
 */
function getTicketsByPriority(PDO $pdo)
{
    $data = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];

    try {
        $stmt = $pdo->query("
            SELECT priority, COUNT(*) as count
            FROM tickets
            GROUP BY priority
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[$row['priority']] = (int) $row['count'];
        }
    } catch (Exception $e) {
        error_log("Tickets by Priority Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Tickets by Status
 */
function getTicketsByStatus(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT status, COUNT(*) as count
            FROM tickets
            GROUP BY status
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[$row['status']] = (int) $row['count'];
        }
    } catch (Exception $e) {
        error_log("Tickets by Status Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Tickets by Category
 */
function getTicketsByCategory(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT
                c.name,
                COUNT(t.id) as count
            FROM categories c
            LEFT JOIN tickets t ON c.id = t.category_id
            GROUP BY c.id, c.name
            ORDER BY count DESC
            LIMIT 10
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[$row['name']] = (int) $row['count'];
        }
    } catch (Exception $e) {
        error_log("Tickets by Category Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Technician Performance
 */
function getTechnicianPerformance(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT
                u.id,
                u.name,
                COUNT(CASE WHEN t.status IN ('assigned', 'in_progress', 'waiting_user', 'reopened') THEN 1 END) as assigned,
                COUNT(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 END) as resolved,
                AVG(CASE
                    WHEN t.status IN ('resolved', 'closed') AND t.resolved_at IS NOT NULL
                    THEN TIMESTAMPDIFF(HOUR, t.created_at, t.resolved_at)
                    ELSE NULL
                END) as avg_resolution_hours
            FROM users u
            LEFT JOIN tickets t ON u.id = t.technician_id
            WHERE u.role = 'technician'
            AND u.status = 'active'
            GROUP BY u.id, u.name
            ORDER BY resolved DESC
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hours = (int) ($row['avg_resolution_hours'] ?? 0);
            $minutes = (int) (($row['avg_resolution_hours'] - $hours) * 60);

            $data[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'assigned' => (int) $row['assigned'],
                'resolved' => (int) $row['resolved'],
                'avg_hours' => $hours,
                'avg_minutes' => $minutes
            ];
        }
    } catch (Exception $e) {
        error_log("Technician Performance Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Overdue Tickets
 */
function getOverdueTickets(PDO $pdo, $limit = 10)
{
    $data = [];

    try {
        $stmt = $pdo->prepare("
            SELECT
                t.id,
                t.ticket_number,
                u.name as employee_name,
                tech.name as technician_name,
                t.created_at,
                TIMESTAMPDIFF(HOUR, t.created_at, NOW()) as hours_overdue
            FROM tickets t
            JOIN users u ON t.employee_id = u.id
            LEFT JOIN users tech ON t.technician_id = tech.id
            WHERE t.status IN ('open', 'assigned', 'in_progress', 'waiting_user')
            AND t.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY t.created_at ASC
            LIMIT ?
        ");

        $stmt->execute([$limit]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[] = [
                'id' => (int) $row['id'],
                'ticket_number' => $row['ticket_number'],
                'employee' => $row['employee_name'],
                'technician' => $row['technician_name'] ?? 'Unassigned',
                'created' => $row['created_at'],
                'hours_overdue' => (int) $row['hours_overdue']
            ];
        }
    } catch (Exception $e) {
        error_log("Overdue Tickets Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Technician Workload
 */
function getTechnicianWorkload(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT
                u.id,
                u.name,
                COUNT(CASE WHEN t.status IN ('assigned', 'in_progress', 'waiting_user', 'reopened') THEN 1 END) as active_tickets
            FROM users u
            LEFT JOIN tickets t ON u.id = t.technician_id
            WHERE u.role = 'technician'
            AND u.status = 'active'
            GROUP BY u.id, u.name
            ORDER BY active_tickets DESC
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'active' => (int) $row['active_tickets']
            ];
        }
    } catch (Exception $e) {
        error_log("Technician Workload Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Daily Ticket Trend (Last 30 days)
 */
function getTicketTrend(PDO $pdo)
{
    $data = [];

    try {
        $stmt = $pdo->query("
            SELECT
                DATE_FORMAT(created_at, '%Y-%m-%d') as date,
                DATE_FORMAT(created_at, '%a') as day_name,
                COUNT(*) as count
            FROM tickets
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
            ORDER BY date ASC
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data[$row['day_name']] = ($data[$row['day_name']] ?? 0) + (int) $row['count'];
        }
    } catch (Exception $e) {
        error_log("Ticket Trend Error: " . $e->getMessage());
    }

    return $data;
}

/**
 * Get Ticket Satisfaction (CSAT)
 * Note: Requires satisfaction_rating column in tickets table
 */
function getCustomerSatisfaction(PDO $pdo)
{
    $data = [
        'average' => 0,
        'total_rated' => 0,
        'by_technician' => []
    ];

    try {
        // Overall average
        $stmt = $pdo->query("
            SELECT
                AVG(satisfaction_rating) as avg_rating,
                COUNT(CASE WHEN satisfaction_rating > 0 THEN 1 END) as total_rated
            FROM tickets
            WHERE satisfaction_rating > 0
        ");

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $data['average'] = round($result['avg_rating'] ?? 0, 1);
        $data['total_rated'] = (int) ($result['total_rated'] ?? 0);

        // By technician
        $stmt = $pdo->query("
            SELECT
                u.name,
                AVG(t.satisfaction_rating) as avg_rating,
                COUNT(CASE WHEN t.satisfaction_rating > 0 THEN 1 END) as rated_count
            FROM users u
            LEFT JOIN tickets t ON u.id = t.technician_id
            WHERE u.role = 'technician'
            AND t.satisfaction_rating > 0
            GROUP BY u.id, u.name
            ORDER BY avg_rating DESC
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $data['by_technician'][] = [
                'name' => $row['name'],
                'average' => round($row['avg_rating'] ?? 0, 1),
                'rated' => (int) ($row['rated_count'] ?? 0)
            ];
        }
    } catch (Exception $e) {
        error_log("Customer Satisfaction Error: " . $e->getMessage());
    }

    return $data;
}
