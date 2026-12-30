<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');



$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value, description FROM settings ORDER BY setting_key");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $settings[$row['setting_key']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $avatarPath = null;
    $removeAvatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';
    $systemName = trim($_POST['system_name'] ?? APP_NAME);
    $autoAssignmentEnabled = isset($_POST['auto_assignment_enabled']) ? '1' : '0';
    $autoAssignmentHours = max(0, (int) ($_POST['auto_assignment_hours'] ?? 4));
    $autoAssignmentMinutes = min(59, max(0, (int) ($_POST['auto_assignment_minutes'] ?? 0)));
    if ($autoAssignmentHours === 0 && $autoAssignmentMinutes === 0) {
        $autoAssignmentHours = 4;
    }
    $timezone = trim($_POST['timezone'] ?? 'UTC');

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['avatar'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            $error = 'The profile photo must be 5MB or smaller.';
        } else {
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, $allowedExtensions, true)) {
                $error = 'Only JPG, PNG, WEBP, and GIF images are allowed.';
            } else {
                $safeName = 'admin_' . $userId . '_' . time() . '.' . $extension;
                $uploadDir = __DIR__ . '/../uploads/avatars';

                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                    $error = 'Unable to create the avatar upload folder.';
                } elseif (!is_writable($uploadDir)) {
                    $error = 'The avatar upload folder is not writable.';
                } elseif (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $safeName)) {
                    $avatarPath = 'uploads/avatars/' . $safeName;
                } else {
                    $error = 'Unable to save the uploaded profile picture.';
                }
            }
        }
    }

    try {
        if (!$error) {
            $currentAvatarStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
            $currentAvatarStmt->execute([$userId]);
            $currentAvatar = $currentAvatarStmt->fetchColumn() ?: '';

            if ($removeAvatar) {
                if ($currentAvatar !== '') {
                    $oldAvatarPath = __DIR__ . '/../' . $currentAvatar;
                    if (is_file($oldAvatarPath)) {
                        unlink($oldAvatarPath);
                    }
                }

                $avatarStmt = $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?');
                $avatarStmt->execute([$userId]);
            } elseif ($avatarPath) {
                if ($currentAvatar !== '') {
                    $oldAvatarPath = __DIR__ . '/../' . $currentAvatar;
                    if (is_file($oldAvatarPath)) {
                        unlink($oldAvatarPath);
                    }
                }

                $avatarStmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                $avatarStmt->execute([$avatarPath, $userId]);
            }
        }

        if ($error) {
            throw new RuntimeException($error);
        }

        $upsert = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value, description)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                description = VALUES(description),
                updated_at = CURRENT_TIMESTAMP
        ");

        $upsert->execute([
            'system_name',
            $systemName,
            'System display name'
        ]);

        $upsert->execute([
            'auto_assignment_enabled',
            $autoAssignmentEnabled,
            'Enable automatic ticket assignment'
        ]);

        $upsert->execute([
            'auto_assignment_hours',
            (string) $autoAssignmentHours,
            'Hours before an unassigned ticket is automatically assigned'
        ]);

        $upsert->execute([
            'auto_assignment_minutes',
            (string) $autoAssignmentMinutes,
            'Minutes before an unassigned ticket is automatically assigned'
        ]);

        $_SESSION['timezone'] = $timezone;

        setFlashMessage('success', 'Settings saved successfully.');
        redirect(BASE_URL . 'admin/settings.php');
    } catch (Exception $e) {
        $error = 'Unable to save settings: ' . $e->getMessage();
    }
}

$systemName = $settings['system_name']['setting_value'] ?? APP_NAME;
$autoAssignmentEnabled = (($settings['auto_assignment_enabled']['setting_value'] ?? '1') === '1' || ($settings['auto_assignment_enabled']['setting_value'] ?? '1') === 1);
$autoAssignmentHours = (int) ($settings['auto_assignment_hours']['setting_value'] ?? 4);
$autoAssignmentMinutes = (int) ($settings['auto_assignment_minutes']['setting_value'] ?? 0);
$avatarStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
$avatarStmt->execute([$_SESSION['user_id'] ?? 0]);
$userAvatar = $avatarStmt->fetchColumn() ?: '';

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">System Settings</h2>
        <p class="text-muted mb-0">Manage core application settings.</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php displayFlashMessage(); ?>

    <div class="card dashboard-card">
        <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data">

                <div class="mb-4">
                    <label class="form-label fw-semibold">Admin Profile Photo</label>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if ($userAvatar): ?>
                            <img src="<?= BASE_URL . e($userAvatar) ?>" alt="Admin profile" class="rounded-circle" width="90" height="90" style="object-fit: cover; background: #dfe3e8; border: 2px solid #cbb8d5;">
                        <?php else: ?>
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 90px; height: 90px; font-size: 2.2rem; background: #b7b7b7;">
                                <?= strtoupper(substr((string) ($_SESSION['user_name'] ?? 'A'), 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="custom-avatar-upload">
                        <label for="admin-avatar-input" class="custom-file-button">Choose File</label>
                        <span id="admin-avatar-name" class="custom-file-name">No file chosen</span>
                        <input type="file" id="admin-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>

                    <?php if ($userAvatar): ?>
                        <div class="mt-2">
                            <button type="submit" name="remove_avatar" value="1" class="btn btn-outline-danger btn-sm">Remove Photo</button>
                        </div>
                    <?php endif; ?>
                    <small class="text-muted d-block mt-2">JPG, PNG, WEBP or GIF, maximum 5MB.</small>
                </div>

                <div class="mb-4">
                    <label for="system_name" class="form-label fw-semibold">System Name</label>
                    <input
                        type="text"
                        id="system_name"
                        name="system_name"
                        class="form-control"
                        value="<?= e($systemName) ?>"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="custom-toggle" for="auto_assignment_enabled">
                        <input
                            type="checkbox"
                            id="auto_assignment_enabled"
                            name="auto_assignment_enabled"
                            <?= $autoAssignmentEnabled ? 'checked' : '' ?>
                        >
                        <span class="toggle-track" aria-hidden="true"></span>
                        <span class="toggle-label">Enable Automatic Ticket Assignment</span>
                    </label>
                </div>

                <div class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="auto_assignment_hours" class="form-label fw-semibold">Hours</label>
                            <input
                                type="number"
                                id="auto_assignment_hours"
                                name="auto_assignment_hours"
                                class="form-control"
                                min="0"
                                max="168"
                                value="<?= (int) $autoAssignmentHours ?>"
                                required
                            >
                        </div>
                        <div class="col-md-6">
                            <label for="auto_assignment_minutes" class="form-label fw-semibold">Minutes</label>
                            <input
                                type="number"
                                id="auto_assignment_minutes"
                                name="auto_assignment_minutes"
                                class="form-control"
                                min="0"
                                max="59"
                                value="<?= (int) $autoAssignmentMinutes ?>"
                                required
                            >
                        </div>
                    </div>
                    <small class="text-muted">Unassigned tickets are auto-assigned after the selected hours and minutes.</small>
                </div>

                <div class="mb-4">
                    <label for="timezone" class="form-label fw-semibold"><?= t('Timezone') ?></label>
                    <select id="timezone" name="timezone" class="form-select">
                        <option value="UTC" <?= ($_SESSION['timezone'] ?? 'UTC') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                        <option value="Africa/Addis_Ababa" <?= ($_SESSION['timezone'] ?? '') === 'Africa/Addis_Ababa' ? 'selected' : '' ?>>Africa/Addis_Ababa</option>
                        <option value="Europe/Paris" <?= ($_SESSION['timezone'] ?? '') === 'Europe/Paris' ? 'selected' : '' ?>>Europe/Paris</option>
                        <option value="America/New_York" <?= ($_SESSION['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New_York</option>
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= t('Save') ?></button>
                    <a href="<?= BASE_URL ?>admin/dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('admin-avatar-input');
            const label = document.getElementById('admin-avatar-name');
            if (input && label) {
                input.addEventListener('change', function () {
                    label.textContent = input.files && input.files.length ? input.files[0].name : 'No file chosen';
                });
            }
        });
    </script>

</main>

<?php require_once "../includes/footer.php"; ?>
