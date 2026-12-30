<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/asset_helpers.php";

requireRole('admin');

$isEdit = false;
$asset = null;
$error = '';

// Get asset if editing
$assetId = (int) ($_GET['id'] ?? 0);
if ($assetId > 0) {
    $isEdit = true;
    $asset = getAssetById($pdo, $assetId);
    if (!$asset) {
        setFlashMessage('danger', 'Asset not found.');
        redirect(BASE_URL . "admin/assets.php");
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assetTag = trim($_POST['asset_tag'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $model = trim($_POST['model'] ?? '');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $purchaseDate = $_POST['purchase_date'] ?? null;
    $warrantyExpiry = $_POST['warranty_expiry'] ?? null;
    $employeeId = (int) ($_POST['employee_id'] ?? 0);
    $locationId = (int) ($_POST['location_id'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $notes = trim($_POST['notes'] ?? '');

    // Validate
    if ($assetTag === '') {
        $error = "Asset tag is required.";
    } elseif ($categoryId <= 0) {
        $error = "Please select a category.";
    } else {
        try {
            if ($isEdit) {
                // Update existing asset
                $stmt = $pdo->prepare("
                    UPDATE assets SET
                        asset_tag = ?,
                        category_id = ?,
                        model = ?,
                        serial_number = ?,
                        brand = ?,
                        purchase_date = ?,
                        warranty_expiry = ?,
                        assigned_to = ?,
                        location_id = ?,
                        status = ?,
                        notes = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");

                $stmt->execute([
                    $assetTag,
                    $categoryId,
                    $model,
                    $serialNumber,
                    $brand,
                    $purchaseDate ?: null,
                    $warrantyExpiry ?: null,
                    $employeeId > 0 ? $employeeId : null,
                    $locationId > 0 ? $locationId : null,
                    $status,
                    $notes,
                    $asset['id']
                ]);

                setFlashMessage('success', 'Asset updated successfully.');
            } else {
                // Create new asset
                // Check if asset tag already exists
                $stmt = $pdo->prepare("SELECT id FROM assets WHERE asset_tag = ?");
                $stmt->execute([$assetTag]);
                if ($stmt->fetch()) {
                    $error = "Asset tag already exists.";
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO assets (
                            asset_tag, category_id, model, serial_number,
                            brand, purchase_date, warranty_expiry,
                            assigned_to, location_id, status, notes
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $assetTag,
                        $categoryId,
                        $model,
                        $serialNumber,
                        $brand,
                        $purchaseDate ?: null,
                        $warrantyExpiry ?: null,
                        $employeeId > 0 ? $employeeId : null,
                        $locationId > 0 ? $locationId : null,
                        $status,
                        $notes
                    ]);

                    $newAssetId = $pdo->lastInsertId();

                    setFlashMessage('success', 'Asset created successfully.');
                    redirect(BASE_URL . "admin/asset_view.php?id=" . $newAssetId);
                }
            }

            if (!$error && $isEdit) {
                // Refresh asset data
                $asset = getAssetById($pdo, $asset['id']);
            }

        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }

    if ($error && !$isEdit) {
        // Stay on form to show error
    }
}

$categories = getAssetCategories($pdo);

// Get employees for assignment
$stmt = $pdo->query("
    SELECT id, name, email
    FROM users
    WHERE role = 'employee'
    AND status = 'active'
    ORDER BY name ASC
");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">
            <?= $isEdit ? 'Edit Asset' : 'Add New Asset' ?>
        </h2>
        <p class="text-muted mb-0">
            <?= $isEdit ? e($asset['asset_tag']) : 'Register a new company asset' ?>
        </p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-body p-4">
                    <form method="POST">

                        <!-- ASSET TAG -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                Asset Tag <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="asset_tag"
                                class="form-control"
                                placeholder="e.g., LAP-000125"
                                value="<?= e($asset['asset_tag'] ?? $_POST['asset_tag'] ?? '') ?>"
                                <?= $isEdit ? 'readonly' : '' ?>
                                required
                            >
                            <small class="text-muted">Unique identifier for this asset</small>
                        </div>

                        <div class="row g-3 mb-4">

                            <!-- CATEGORY -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Category <span class="text-danger">*</span>
                                </label>
                                <select name="category_id" class="form-select" required onchange="if (this.value === '__add_category__') { window.location.href = '<?= BASE_URL ?>admin/asset_category_create.php?return=<?= urlencode($_SERVER['REQUEST_URI']) ?>'; }">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option
                                            value="<?= $category['id'] ?>"
                                            <?= ($asset['category_id'] ?? 0) == $category['id'] ? 'selected' : '' ?>
                                        >
                                            <?= $category['icon'] ?? '' ?> <?= e($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="__add_category__">+ Add Category</option>
                                </select>
                            </div>

                            <!-- STATUS -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?= ($asset['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                                        Active
                                    </option>
                                    <option value="retired" <?= ($asset['status'] ?? '') === 'retired' ? 'selected' : '' ?>>
                                        Retired
                                    </option>
                                </select>
                            </div>

                        </div>

                        <!-- MODEL & MANUFACTURER -->
                        <div class="row g-3 mb-4">

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Model</label>
                                <input
                                    type="text"
                                    name="model"
                                    class="form-control"
                                    placeholder="e.g., Dell Latitude 7440"
                                    value="<?= e($asset['model'] ?? $_POST['model'] ?? '') ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Brand</label>
                                <input
                                    type="text"
                                    name="brand"
                                    class="form-control"
                                    placeholder="e.g., Dell"
                                    value="<?= e($asset['brand'] ?? $_POST['brand'] ?? '') ?>"
                                >
                            </div>

                        </div>

                        <!-- SERIAL NUMBER & LOCATION -->
                        <div class="row g-3 mb-4">

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Serial Number</label>
                                <input
                                    type="text"
                                    name="serial_number"
                                    class="form-control"
                                    placeholder="Serial number"
                                    value="<?= e($asset['serial_number'] ?? $_POST['serial_number'] ?? '') ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Location ID</label>
                                <input
                                    type="number"
                                    name="location_id"
                                    class="form-control"
                                    placeholder="e.g., 101"
                                    value="<?= e($asset['location_id'] ?? $_POST['location_id'] ?? '') ?>"
                                    min="0"
                                >
                            </div>

                        </div>

                        <!-- PURCHASE & WARRANTY DATES -->
                        <div class="row g-3 mb-4">

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Purchase Date</label>
                                <input
                                    type="date"
                                    name="purchase_date"
                                    class="form-control"
                                    value="<?= e($asset['purchase_date'] ?? $_POST['purchase_date'] ?? '') ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Warranty Expires</label>
                                <input
                                    type="date"
                                    name="warranty_expiry"
                                    class="form-control"
                                    value="<?= e($asset['warranty_expiry'] ?? $_POST['warranty_expiry'] ?? '') ?>"
                                >
                            </div>

                        </div>

                        <!-- ASSIGNED EMPLOYEE -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Assign To Employee</label>
                            <select name="employee_id" class="form-select">
                                <option value="">Unassigned</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option
                                        value="<?= $employee['id'] ?>"
                                        <?= ($asset['assigned_to'] ?? 0) == $employee['id'] ? 'selected' : '' ?>
                                    >
                                        <?= e($employee['name']) ?> (<?= e($employee['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Which employee this asset is assigned to</small>
                        </div>

                        <!-- NOTES -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea
                                name="notes"
                                class="form-control"
                                rows="4"
                                placeholder="Additional notes about this asset..."
                            ><?= e($asset['notes'] ?? $_POST['notes'] ?? '') ?></textarea>
                        </div>

                        <!-- BUTTONS -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?= $isEdit ? '💾 Update Asset' : '➕ Create Asset' ?>
                            </button>
                            <a href="<?= BASE_URL ?>admin/assets.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        <!-- HELP SIDEBAR -->
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">ℹ️ Asset Information</h5>
                </div>
                <div class="card-body">
                    <p class="small">
                        <strong>Asset Tag:</strong> Unique identifier for tracking. Use format like LAP-000125 for laptops.
                    </p>
                    <p class="small">
                        <strong>Warranty:</strong> Track warranty expiration dates for timely maintenance planning.
                    </p>
                    <p class="small">
                        <strong>Assignment:</strong> Link the asset to an employee to track who uses it.
                    </p>
                    <p class="small mb-0">
                        <strong>Status:</strong> Mark as "Retired" when the asset is no longer in use.
                    </p>
                </div>
            </div>
        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
