<?php

/**
 * =========================================================
 * ASSET MANAGEMENT HELPERS
 * =========================================================
 * 
 * Functions for asset inventory and tracking
 */

/**
 * Get all asset categories with emoji icons
 */
function getAssetCategories(PDO $pdo)
{
    $stmt = $pdo->query("
        SELECT id, name, icon
        FROM asset_categories
        ORDER BY name ASC
    ");

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get all active assets
 */
function getAssets(PDO $pdo, $categoryId = null, $employeeId = null)
{
    $sql = "
        SELECT
            a.id,
            a.asset_tag,
            a.model,
            a.serial_number,
            a.brand,
            a.purchase_date,
            a.warranty_expiry,
            a.location_id,
            a.status,
            a.notes,
            ac.name as category_name,
            ac.icon as category_icon,
            u.name as employee_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN users u ON a.assigned_to = u.id
        WHERE a.status = 'active'
    ";

    $params = [];

    if ($categoryId) {
        $sql .= " AND a.category_id = ?";
        $params[] = $categoryId;
    }

    if ($employeeId) {
        $sql .= " AND a.assigned_to = ?";
        $params[] = $employeeId;
    }

    $sql .= " ORDER BY a.asset_tag ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get asset by ID with full details
 */
function getAssetById(PDO $pdo, $assetId)
{
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.asset_tag,
            a.category_id,
            a.model,
            a.serial_number,
            a.brand,
            a.purchase_date,
            a.warranty_expiry,
            a.assigned_to,
            a.location_id,
            a.status,
            a.notes,
            a.created_at,
            ac.name as category_name,
            ac.icon as category_icon,
            u.id as employee_id,
            u.name as employee_name,
            u.email as employee_email
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN users u ON a.assigned_to = u.id
        WHERE a.id = ?
        LIMIT 1
    ");

    $stmt->execute([$assetId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get all tickets for an asset (history)
 */
function getAssetTicketHistory(PDO $pdo, $assetId)
{
    $stmt = $pdo->prepare("
        SELECT
            t.id,
            t.ticket_number,
            t.subject,
            t.status,
            t.priority,
            t.created_at,
            t.resolved_at,
            u.name as technician_name
        FROM tickets t
        LEFT JOIN users u ON t.technician_id = u.id
        WHERE t.asset_id = ?
        ORDER BY t.created_at DESC
        LIMIT 20
    ");

    $stmt->execute([$assetId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get assignment history for an asset
 */
function getAssetAssignmentHistory(PDO $pdo, $assetId)
{
    $stmt = $pdo->prepare("
        SELECT
            aa.id,
            aa.employee_id,
            aa.assigned_date,
            aa.unassigned_date,
            aa.notes,
            u.name as employee_name,
            u.email as employee_email
        FROM asset_assignments aa
        LEFT JOIN users u ON aa.employee_id = u.id
        WHERE aa.asset_id = ?
        ORDER BY aa.assigned_date DESC
    ");

    $stmt->execute([$assetId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get assets assigned to employee
 */
function getEmployeeAssets(PDO $pdo, $employeeId)
{
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.asset_tag,
            a.model,
            a.brand,
            a.warranty_expiry,
            ac.name as category_name,
            ac.icon as category_icon
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        WHERE a.assigned_to = ?
        AND a.status = 'active'
        ORDER BY ac.name, a.asset_tag ASC
    ");

    $stmt->execute([$employeeId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Check if warranty is expiring soon
 */
function isWarrantyExpiringSoon(PDO $pdo, $threshold = 30)
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM assets
        WHERE warranty_expiry IS NOT NULL
        AND warranty_expiry BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL ? DAY)
        AND status = 'active'
    ");

    $stmt->execute([$threshold]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get warranty expiring soon
 */
function getExpiringWarranties(PDO $pdo, $threshold = 30)
{
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.asset_tag,
            a.model,
            a.warranty_expiry,
            ac.name as category_name,
            u.name as employee_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN users u ON a.assigned_to = u.id
        WHERE a.warranty_expiry IS NOT NULL
        AND a.warranty_expiry BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL ? DAY)
        AND a.status = 'active'
        ORDER BY a.warranty_expiry ASC
    ");

    $stmt->execute([$threshold]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get asset statistics
 */
function getAssetStatistics(PDO $pdo)
{
    $stats = [
        'total' => 0,
        'active' => 0,
        'retired' => 0,
        'by_category' => [],
        'unassigned' => 0,
        'expiring_warranty' => 0
    ];

    try {
        // Total assets
        $stmt = $pdo->query("SELECT COUNT(*) FROM assets");
        $stats['total'] = (int) $stmt->fetchColumn();

        // Active
        $stmt = $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'active'");
        $stats['active'] = (int) $stmt->fetchColumn();

        // Retired
        $stmt = $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'retired'");
        $stats['retired'] = (int) $stmt->fetchColumn();

        // By category
        $stmt = $pdo->query("
            SELECT ac.name, COUNT(a.id) as count
            FROM assets a
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            WHERE a.status = 'active'
            GROUP BY ac.name
            ORDER BY count DESC
        ");
        $stats['by_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Unassigned
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM assets
            WHERE assigned_to IS NULL
            AND status = 'active'
        ");
        $stats['unassigned'] = (int) $stmt->fetchColumn();

        // Expiring warranty (30 days)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM assets
            WHERE warranty_expiry BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)
            AND status = 'active'
        ");
        $stmt->execute();
        $stats['expiring_warranty'] = (int) $stmt->fetchColumn();

    } catch (Exception $e) {
        error_log("Asset Statistics Error: " . $e->getMessage());
    }

    return $stats;
}

/**
 * Calculate asset age in years
 */
function getAssetAge($purchaseDate)
{
    if (!$purchaseDate) {
        return 0;
    }

    $purchase = new DateTime($purchaseDate);
    $today = new DateTime();
    $interval = $purchase->diff($today);

    return $interval->y;
}

/**
 * Check if asset warranty is valid
 */
function isWarrantyValid($warrantyExpiry)
{
    if (!$warrantyExpiry) {
        return false;
    }

    return strtotime($warrantyExpiry) > time();
}

/**
 * Format warranty status
 */
function getWarrantyStatus($warrantyExpiry)
{
    if (!$warrantyExpiry) {
        return '<span class="badge bg-secondary">No Warranty</span>';
    }

    $expiry = strtotime($warrantyExpiry);
    $today = time();
    $daysDiff = floor(($expiry - $today) / (60 * 60 * 24));

    if ($daysDiff < 0) {
        return '<span class="badge bg-danger">Expired</span>';
    } elseif ($daysDiff < 30) {
        return '<span class="badge bg-warning">Expiring Soon (' . $daysDiff . 'd)</span>';
    } else {
        return '<span class="badge bg-success">Valid</span>';
    }
}

/**
 * Create seed data for asset categories
 */
function seedAssetCategories(PDO $pdo)
{
    $categories = [
        ['name' => 'Laptop', 'icon' => '💻'],
        ['name' => 'Desktop', 'icon' => '🖥️'],
        ['name' => 'Monitor', 'icon' => '📺'],
        ['name' => 'Printer', 'icon' => '🖨️'],
        ['name' => 'Router', 'icon' => '🌐'],
        ['name' => 'Switch', 'icon' => '🔌'],
        ['name' => 'Server', 'icon' => '🖥️'],
        ['name' => 'Mobile Phone', 'icon' => '📱'],
        ['name' => 'Tablet', 'icon' => '📟'],
        ['name' => 'Accessories', 'icon' => '🎧'],
        ['name' => 'Software License', 'icon' => '🔑'],
        ['name' => 'CCTV', 'icon' => '📷'],
        ['name' => 'UPS', 'icon' => '🔋'],
    ];

    $stmt = $pdo->prepare("
        INSERT IGNORE INTO asset_categories (name, icon)
        VALUES (?, ?)
    ");

    foreach ($categories as $category) {
        try {
            $stmt->execute([$category['name'], $category['icon']]);
        } catch (Exception $e) {
            error_log("Asset Category Seed Error: " . $e->getMessage());
        }
    }
}

/**
 * Display asset information card for ticket view
 * Shows asset details with link to full asset record
 */
function displayAssetCard(PDO $pdo, $assetId)
{
    if (!$assetId) {
        return '';
    }

    $asset = getAssetById($pdo, $assetId);
    if (!$asset) {
        return '';
    }

    $html = '<div class="card dashboard-card mb-4" style="border-left: 4px solid #0d6efd;">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0">🖥️ Related Asset</h5>
            <a href="' . htmlspecialchars(BASE_URL . 'admin/asset_view.php?id=' . $asset['id']) . '" class="btn btn-sm btn-info">
                View Details
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Asset Tag:</dt>
                        <dd class="col-sm-8"><strong>' . htmlspecialchars($asset['category_icon'] . ' ' . $asset['asset_tag']) . '</strong></dd>

                        <dt class="col-sm-4">Category:</dt>
                        <dd class="col-sm-8">' . htmlspecialchars($asset['category_name']) . '</dd>

                        <dt class="col-sm-4">Model:</dt>
                        <dd class="col-sm-8">' . htmlspecialchars($asset['model'] ?? 'N/A') . '</dd>

                        <dt class="col-sm-4">Manufacturer:</dt>
                        <dd class="col-sm-8">' . htmlspecialchars($asset['brand'] ?? 'N/A') . '</dd>

                        <dt class="col-sm-4">Serial:</dt>
                        <dd class="col-sm-8"><code>' . htmlspecialchars($asset['serial_number'] ?? 'N/A') . '</code></dd>
                    </dl>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="text-muted small mb-2">Warranty Status</div>
                        ' . getWarrantyStatus($asset['warranty_expiry']) . '
                        <hr>
                        <div class="text-muted small mb-2">Assigned To</div>
                        <div>' . htmlspecialchars($asset['employee_name'] ?? '(Unassigned)') . '</div>
                    </div>
                </div>
            </div>
        </div>
    </div>';

    return $html;
}

