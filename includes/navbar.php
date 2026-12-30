<?php
$unread = 0;

// Only query if logged in and database available
if (isset($pdo) && function_exists('getUserId') && getUserId()) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM notifications
            WHERE user_id = ?
            AND is_read = 0
        ");
        $stmt->execute([
            getUserId()
        ]);
        $unread = (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        $unread = 0;
    }
}
?>

<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">

    <div class="container-fluid">

        <!-- Mobile Sidebar Button -->

        <button
            class="navbar-toggler"
            type="button"
            data-sidebar-toggle
            aria-label="Toggle navigation"
            title="Toggle menu"
        >
            <span style="font-size: 24px; line-height: 1;">☰</span>
        </button>

        <!-- Brand -->

        <a
            class="navbar-brand fw-bold"
            href="<?= BASE_URL ?>"
        >

            <?= e(APP_NAME) ?>

        </a>

        <!-- Right Side -->

        <div class="ms-auto d-flex align-items-center">

            <!-- Time -->

            <div class="me-3 fw-semibold text-muted" id="liveClock" style="font-size: 0.95rem; min-width: 110px; text-align: center;">
                --:--:--
            </div>

            <!-- Notifications -->

            <a
                href="<?= BASE_URL ?>notifications.php"
                class="btn position-relative me-3"
                style="background: rgba(255, 255, 255, 0.2); color: white; border: none; padding: 8px 12px; border-radius: 6px; transition: background 0.3s;"
                onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'"
                onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'"
            >

                🔔

                <?php if ($unread > 0): ?>
                <span
                    class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                >
                    <?= $unread ?>
                </span>
                <?php endif; ?>

            </a>

            <!-- User -->

            <div class="dropdown">

                <button
                            class="btn dropdown-toggle d-flex align-items-center gap-2"
                            type="button"
                            data-bs-toggle="dropdown"
                            style="background: rgba(255, 255, 255, 0.2); color: white; border: none; padding: 8px 12px; border-radius: 6px; transition: background 0.3s;"
                            onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'"
                            onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'"
                        >

                            <?php
                                $userAvatar = '';
                                if (isset($pdo) && !empty($_SESSION['user_id'])) {
                                    $avatarStmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ? LIMIT 1');
                                    $avatarStmt->execute([$_SESSION['user_id']]);
                                    $userAvatar = $avatarStmt->fetchColumn() ?: '';
                                }
                            ?>

                            <?php if ($userAvatar): ?>
                                <img src="<?= BASE_URL . e($userAvatar) ?>" alt="Profile" class="rounded-circle" width="28" height="28" style="object-fit: cover;">
                            <?php else: ?>
                                <span class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width:28px;height:28px;font-size:0.75rem;">
                                    <?= strtoupper(substr((string) ($_SESSION['user_name'] ?? 'U'), 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                    <?= e($_SESSION['user_name'] ?? 'User') ?>

                </button>

                <ul class="dropdown-menu dropdown-menu-end">

                    <li>

                        <?php
                            $profilePage = BASE_URL . 'employee/settings.php';
                            if (isset($_SESSION['user_role'])) {
                                if ($_SESSION['user_role'] === 'admin') {
                                    $profilePage = BASE_URL . 'admin/settings.php';
                                } elseif ($_SESSION['user_role'] === 'technician') {
                                    $profilePage = BASE_URL . 'technician/settings.php';
                                }
                            }
                        ?>

                        <a
                            class="dropdown-item"
                            href="<?= e($profilePage) ?>"
                        >
                            <?= t('Profile') ?>
                        </a>

                    </li>

                    <li>

                        <hr class="dropdown-divider">

                    </li>

                    <li>

                        <a
                            class="dropdown-item text-primary"
                            href="<?= BASE_URL ?>logout.php"
                        >
                            <?= t('Logout') ?>
                        </a>

                    </li>

                </ul>

            </div>

        </div>

    </div>

</nav>

<script>
(function() {
    'use strict';

    const liveClock = document.getElementById('liveClock');
    function updateClock() {
        if (!liveClock) return;
        const now = new Date();
        const timeString = now.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
        liveClock.textContent = timeString;
    }
    updateClock();
    setInterval(updateClock, 1000);

    const unreadCount = <?= $unread ?>;
    const userId = <?= json_encode((int)getUserId()) ?>;
    const hasSeenNotification = sessionStorage.getItem('notification_seen_' + userId);

    if (unreadCount > 0 && !hasSeenNotification) {
        setTimeout(() => {
            playNotificationSound();
            sessionStorage.setItem('notification_seen_' + userId, 'true');
        }, 500);
    }

    function playNotificationSound() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const now = audioContext.currentTime;

            const osc = audioContext.createOscillator();
            const gain = audioContext.createGain();

            osc.connect(gain);
            gain.connect(audioContext.destination);

            osc.frequency.value = 880;
            osc.type = 'sine';

            gain.gain.setValueAtTime(0.3, now);
            gain.gain.exponentialRampToValueAtTime(0.01, now + 0.5);

            osc.start(now);
            osc.stop(now + 0.5);

            setTimeout(() => {
                const osc2 = audioContext.createOscillator();
                const gain2 = audioContext.createGain();

                osc2.connect(gain2);
                gain2.connect(audioContext.destination);

                osc2.frequency.value = 1100;
                osc2.type = 'sine';

                const now2 = audioContext.currentTime;
                gain2.gain.setValueAtTime(0.3, now2);
                gain2.gain.exponentialRampToValueAtTime(0.01, now2 + 0.3);

                osc2.start(now2);
                osc2.stop(now2 + 0.3);
            }, 200);
        } catch (e) {
            console.log('Notification sound not available:', e.message);
        }
    }

    setInterval(function() {
        const badge = document.querySelector('.position-absolute.badge');
        const currentCount = badge ? parseInt(badge.textContent) : 0;
        const navbar = document.querySelector('.navbar');
        const prevCount = parseInt(navbar.getAttribute('data-prev-notif-count') || '0');

        if (currentCount > prevCount && currentCount > 0) {
            playNotificationSound();
            navbar.setAttribute('data-prev-notif-count', currentCount);
        } else if (currentCount < prevCount) {
            navbar.setAttribute('data-prev-notif-count', currentCount);
        }
    }, 5000);
})();
</script>

