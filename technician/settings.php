<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('technician');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $avatarPath = null;
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $removeAvatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';

    // Handle avatar upload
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
                $safeName = 'technician_' . $userId . '_' . time() . '.' . $extension;
                $uploadDir = __DIR__ . '/../uploads/avatars';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                    $error = 'Unable to create the avatar upload folder.';
                } elseif (!is_writable($uploadDir)) {
                    $error = 'The avatar upload folder is not writable.';
                } else {
                    $targetPath = $uploadDir . '/' . $safeName;
                    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                        $avatarPath = 'uploads/avatars/' . $safeName;
                    } else {
                        $error = 'Unable to save the uploaded profile picture.';
                    }
                }
            }
        }
    }

    if (!$error) {
        try {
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

                $stmt = $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?');
                $stmt->execute([$userId]);
            } elseif ($avatarPath) {
                if ($currentAvatar !== '') {
                    $oldAvatarPath = __DIR__ . '/../' . $currentAvatar;
                    if (is_file($oldAvatarPath)) {
                        unlink($oldAvatarPath);
                    }
                }

                $stmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                $stmt->execute([$avatarPath, $userId]);
            }

            $timezone = trim($_POST['timezone'] ?? 'UTC');
            $_SESSION['timezone'] = $timezone;

            setFlashMessage('success', 'Your technician settings were saved successfully.');
            redirect(BASE_URL . 'technician/settings.php');
        } catch (Exception $e) {
            $error = 'Unable to save settings: ' . $e->getMessage();
        }
    }
}

$userAvatar = '';
$avatarStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
$avatarStmt->execute([$_SESSION['user_id'] ?? 0]);
$userAvatar = $avatarStmt->fetchColumn() ?: '';

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Technician Settings</h2>
        <p class="text-muted mb-0">Manage your profile, availability, and notifications.</p>
    </div>

    <?php if (isset($error) && $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php displayFlashMessage(); ?>

    <form method="POST" enctype="multipart/form-data">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card dashboard-card h-100">
                <div class="card-header bg-light fw-semibold">My Profile</div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" class="form-control" name="full_name" value="<?= e($_SESSION['user_name'] ?? 'Technician') ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" name="email" value="<?= e($_SESSION['user_email'] ?? '') ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Profile Photo</label>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?php if ($userAvatar): ?>
                                <img src="<?= BASE_URL . e($userAvatar) ?>" alt="Profile" class="rounded-circle" width="90" height="90" style="object-fit: cover; background: #dfe3e8; border: 2px solid #cbb8d5;">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 90px; height: 90px; font-size: 2.2rem; background: #b7b7b7;">
                                    <?= strtoupper(substr((string) ($_SESSION['user_name'] ?? 'U'), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="custom-avatar-upload">
                            <label for="technician-avatar-input" class="custom-file-button">Choose File</label>
                            <span id="technician-avatar-name" class="custom-file-name">No file chosen</span>
                            <input type="file" id="technician-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                        </div>

                        <?php if ($userAvatar): ?>
                            <div class="mt-2">
                                <button type="submit" name="remove_avatar" value="1" class="btn btn-outline-danger btn-sm">Remove Photo</button>
                            </div>
                        <?php endif; ?>
                        <small class="text-muted d-block mt-2">JPG, PNG, WEBP or GIF (Max 5MB)</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card dashboard-card h-100">
                <div class="card-header bg-light fw-semibold">Preferences</div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold"><?= t('Timezone') ?></label>
                        <select class="form-select" name="timezone">
                            <option value="UTC" <?= ($_SESSION['timezone'] ?? 'UTC') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                            <option value="Africa/Addis_Ababa" <?= ($_SESSION['timezone'] ?? '') === 'Africa/Addis_Ababa' ? 'selected' : '' ?>>Africa/Addis_Ababa</option>
                            <option value="Europe/Paris" <?= ($_SESSION['timezone'] ?? '') === 'Europe/Paris' ? 'selected' : '' ?>>Europe/Paris</option>
                            <option value="America/New_York" <?= ($_SESSION['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New_York</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><?= t('Save') ?></button>
        <a href="<?= BASE_URL ?>technician/dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
    </form>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('technician-avatar-input');
            const label = document.getElementById('technician-avatar-name');
            if (input && label) {
                input.addEventListener('change', function () {
                    label.textContent = input.files && input.files.length ? input.files[0].name : 'No file chosen';
                });
            }
        });
    </script>
</main>

<?php require_once "../includes/footer.php"; ?>
