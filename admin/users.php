<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

// =========================================================
// SEARCH / FILTERS
// =========================================================

$search = trim($_GET['search'] ?? '');

$role = $_GET['role'] ?? '';

$status = $_GET['status'] ?? '';

// =========================================================
// BUILD QUERY
// =========================================================

$sql = "
    SELECT
        u.id,
        u.name,
        u.email,
        u.role,
        u.status,
        u.last_login,
        u.created_at,
        d.name AS department_name

    FROM users u

    LEFT JOIN departments d
        ON u.department_id = d.id

    WHERE 1 = 1
";

$params = [];

// Search

if ($search !== '') {

    $sql .= "
        AND (
            u.name LIKE ?
            OR u.email LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
}

// Role filter

if ($role !== '') {

    $sql .= "
        AND u.role = ?
    ";

    $params[] = $role;
}

// Status filter

if ($status !== '') {

    $sql .= "
        AND u.status = ?
    ";

    $params[] = $status;
}

// Order

$sql .= "
    ORDER BY u.created_at DESC
";

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// DEPARTMENTS
// =========================================================

$stmt = $pdo->query("
    SELECT
        id,
        name

    FROM departments

    WHERE status = 'active'

    ORDER BY name ASC
");

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// PAGE
// =========================================================

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                Users
            </h2>

            <p class="text-muted mb-0">
                Manage employees and technicians
            </p>

        </div>

        <a
            href="<?= BASE_URL ?>admin/user_create.php"
            class="btn btn-primary"
        >

            + Add User

        </a>

    </div>

    <!-- =====================================================
         FLASH MESSAGE
         ===================================================== -->

    <?php displayFlashMessage(); ?>

    <!-- =====================================================
         FILTER CARD
         ===================================================== -->

    <div class="card dashboard-card mb-4">

        <div class="card-body">

            <form
                method="GET"
                class="row g-3"
            >

                <!-- Search -->

                <div class="col-md-5">

                    <label class="form-label">
                        Search
                    </label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Name or email..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <!-- Role -->

                <div class="col-md-3">

                    <label class="form-label">
                        Role
                    </label>

                    <select
                        name="role"
                        class="form-select"
                    >

                        <option value="">
                            All Roles
                        </option>

                        <option
                            value="admin"
                            <?= $role === 'admin' ? 'selected' : '' ?>
                        >
                            Admin
                        </option>

                        <option
                            value="technician"
                            <?= $role === 'technician' ? 'selected' : '' ?>
                        >
                            Technician
                        </option>

                        <option
                            value="employee"
                            <?= $role === 'employee' ? 'selected' : '' ?>
                        >
                            Employee
                        </option>

                    </select>

                </div>

                <!-- Status -->

                <div class="col-md-2">

                    <label class="form-label">
                        Status
                    </label>

                    <select
                        name="status"
                        class="form-select"
                    >

                        <option value="">
                            All
                        </option>

                        <option
                            value="active"
                            <?= $status === 'active' ? 'selected' : '' ?>
                        >
                            Active
                        </option>

                        <option
                            value="inactive"
                            <?= $status === 'inactive' ? 'selected' : '' ?>
                        >
                            Inactive
                        </option>

                    </select>

                </div>

                <!-- Buttons -->

                <div class="col-md-2 d-flex align-items-end">

                    <div class="d-flex gap-2 w-100">

                        <button
                            type="submit"
                            class="btn btn-primary flex-grow-1"
                        >
                            Search
                        </button>

                        <a
                            href="<?= BASE_URL ?>admin/users.php"
                            class="btn btn-outline-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- =====================================================
         USERS TABLE
         ===================================================== -->

    <div class="card dashboard-card">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="fw-bold mb-0">
                    All Users
                </h5>

                <span class="text-muted">
                    <?= count($users) ?> user(s)
                </span>

            </div>

            <?php if (empty($users)): ?>

                <div class="text-center py-5">

                    <div class="fs-1 mb-3">
                        👥
                    </div>

                    <h5>
                        No users found
                    </h5>

                    <p class="text-muted">
                        Try changing your search or filters.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>

                            <tr>

                                <th>
                                    User
                                </th>

                                <th>
                                    Department
                                </th>

                                <th>
                                    Role
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Last Login
                                </th>

                                <th class="text-end">
                                    Actions
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <!-- User -->

                                <td>

                                    <div class="fw-semibold">

                                        <?= e($user['name']) ?>

                                    </div>

                                    <small class="text-muted">

                                        <?= e($user['email']) ?>

                                    </small>

                                </td>

                                <!-- Department -->

                                <td>

                                    <?= e(
                                        $user['department_name']
                                        ?? 'Not Assigned'
                                    ) ?>

                                </td>

                                <!-- Role -->

                                <td>

                                    <?php

                                    $roleClass = match ($user['role']) {

                                        'admin' => 'danger',

                                        'technician' => 'primary',

                                        'employee' => 'secondary',

                                        default => 'dark'

                                    };

                                    ?>

                                    <span
                                        class="badge bg-<?= $roleClass ?>"
                                    >

                                        <?= e(
                                            ucfirst($user['role'])
                                        ) ?>

                                    </span>

                                </td>

                                <!-- Status -->

                                <td>

                                    <?php

                                    $statusClass =
                                        $user['status'] === 'active'
                                            ? 'success'
                                            : 'secondary';

                                    ?>

                                    <span
                                        class="badge bg-<?= $statusClass ?>"
                                    >

                                        <?= e(
                                            ucfirst($user['status'])
                                        ) ?>

                                    </span>

                                </td>

                                <!-- Last Login -->

                                <td>

                                    <?php if ($user['last_login']): ?>

                                        <small>

                                            <?= e(
                                                $user['last_login']
                                            ) ?>

                                        </small>

                                    <?php else: ?>

                                        <span class="text-muted">

                                            Never

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- Actions -->

                                <td class="text-end">

                                    <div class="dropdown">

                                        <button
                                            class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                            type="button"
                                            data-bs-toggle="dropdown"
                                        >
                                            Actions
                                        </button>

                                        <ul class="dropdown-menu dropdown-menu-end">

                                            <li>

                                                <a
                                                    class="dropdown-item"
                                                    href="<?= BASE_URL ?>admin/user_edit.php?id=<?= (int) $user['id'] ?>"
                                                >
                                                    Edit
                                                </a>

                                            </li>

                                            <li>

                                                <a
                                                    class="dropdown-item"
                                                    href="<?= BASE_URL ?>admin/user_reset_password.php?id=<?= (int) $user['id'] ?>"
                                                >
                                                    Reset Password
                                                </a>

                                            </li>

                                            <li>

                                                <hr class="dropdown-divider">

                                            </li>

                                            <?php if ($user['status'] === 'active'): ?>

                                                <li>

                                                    <a
                                                        class="dropdown-item text-danger"
                                                        href="<?= BASE_URL ?>admin/user_toggle_status.php?id=<?= (int) $user['id'] ?>"
                                                        onclick="return confirm('Deactivate this user?');"
                                                    >
                                                        Deactivate
                                                    </a>

                                                </li>

                                            <?php else: ?>

                                                <li>

                                                    <a
                                                        class="dropdown-item text-success"
                                                        href="<?= BASE_URL ?>admin/user_toggle_status.php?id=<?= (int) $user['id'] ?>"
                                                        onclick="return confirm('Activate this user?');"
                                                    >
                                                        Activate
                                                    </a>

                                                </li>

                                            <?php endif; ?>

                                            <li>

                                                <a
                                                    class="dropdown-item text-danger"
                                                    href="<?= BASE_URL ?>admin/user_delete.php?id=<?= (int) $user['id'] ?>"
                                                    onclick="return confirm('Delete this user permanently? This action cannot be undone.');"
                                                >
                                                    Delete User
                                                </a>

                                            </li>

                                        </ul>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

<?php

require_once "../includes/footer.php";

?>
