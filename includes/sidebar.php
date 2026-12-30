<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$currentRole = $_SESSION['user_role'] ?? '';

?>

<div class="sidebar show">

    <div class="sidebar-header">

        <h5 class="mb-0">

            <?php if ($currentRole === 'admin'): ?>

                <?= t('Administration') ?>

            <?php elseif ($currentRole === 'employee'): ?>

                <?= t('Help Desk') ?>

            <?php else: ?>

                <?= t('Navigation') ?>

            <?php endif; ?>

        </h5>

    </div>

    <div class="sidebar-menu">

        <!-- ADMIN NAVIGATION -->

        <?php if ($currentRole === 'admin'): ?>

            <!-- Dashboard -->

            <a
                href="<?= BASE_URL ?>admin/dashboard.php"
                class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📊
                </span>

                <?= t('Dashboard') ?>

            </a>

            <!-- Users -->

            <a
                href="<?= BASE_URL ?>admin/users.php"
                class="sidebar-link <?= $currentPage === 'users.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    👥
                </span>

                <?= t('Users') ?>

            </a>

            <!-- Tickets -->

            <a
                href="<?= BASE_URL ?>admin/tickets.php"
                class="sidebar-link <?= $currentPage === 'tickets.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    🎫
                </span>

                <?= t('Tickets') ?>

            </a>

            <div class="sidebar-divider"></div>

            <!-- Reports Submenu -->

            <div class="sidebar-label"><?= t('Reports') ?></div>

            <!-- Main Dashboard -->

            <a
                href="<?= BASE_URL ?>admin/reports/dashboard.php"
                class="sidebar-link sidebar-submenu <?= $currentPage === 'dashboard.php' && strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📊
                </span>

                <?= t('Overview') ?>

            </a>

            <!-- Ticket Analysis -->

            <a
                href="<?= BASE_URL ?>admin/reports/tickets.php"
                class="sidebar-link sidebar-submenu <?= $currentPage === 'tickets.php' && strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📋
                </span>

                <?= t('Tickets') ?>

            </a>

            <!-- Technician Reports -->

            <a
                href="<?= BASE_URL ?>admin/reports/technicians.php"
                class="sidebar-link sidebar-submenu <?= $currentPage === 'technicians.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    👥
                </span>

                <?= t('Technicians') ?>

            </a>

            <!-- SLA Report -->

            <a
                href="<?= BASE_URL ?>admin/reports/sla.php"
                class="sidebar-link sidebar-submenu <?= $currentPage === 'sla.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    ⏱️
                </span>

                <?= t('SLA') ?>

            </a>

            <!-- Export -->

            <a
                href="<?= BASE_URL ?>admin/reports/exports.php"
                class="sidebar-link sidebar-submenu <?= $currentPage === 'exports.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📤
                </span>

                <?= t('Export') ?>

            </a>

            <div class="sidebar-divider"></div>

            <!-- Assets -->

            <a
                href="<?= BASE_URL ?>admin/assets.php"
                class="sidebar-link <?= $currentPage === 'assets.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    🖥️
                </span>

                <?= t('Assets') ?>

            </a>

            <a
                href="<?= BASE_URL ?>admin/knowledge.php"
                class="sidebar-link <?= in_array($currentPage, ['knowledge.php', 'knowledge_edit.php'], true) && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? 'active' : '' ?>"
            >
                <span class="sidebar-icon">📚</span>
                Knowledge Base
            </a>

            <div class="sidebar-divider"></div>

            <!-- Settings -->

            <a
                href="<?= BASE_URL ?>admin/settings.php"
                class="sidebar-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    ⚙️
                </span>

                <?= t('Settings') ?>

            </a>

        <!-- EMPLOYEE NAVIGATION -->

        <?php elseif ($currentRole === 'employee'): ?>

            <!-- Dashboard -->

            <a
                href="<?= BASE_URL ?>employee/dashboard.php"
                class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📊
                </span>

                <?= t('Dashboard') ?>

            </a>

            <!-- My Tickets -->

            <a
                href="<?= BASE_URL ?>employee/tickets.php"
                class="sidebar-link <?= $currentPage === 'tickets.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    🎫
                </span>

                <?= t('My Tickets') ?>

            </a>

            <!-- Create Ticket -->

            <a
                href="<?= BASE_URL ?>employee/create_ticket.php"
                class="sidebar-link <?= $currentPage === 'create_ticket.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    ➕
                </span>

                <?= t('Create Ticket') ?>

            </a>

            <!-- Knowledge Base -->

            <a
                href="<?= BASE_URL ?>employee/knowledge.php"
                class="sidebar-link <?= in_array($currentPage, ['knowledge.php', 'knowledge_view.php'], true) ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📚
                </span>

                Knowledge Base

            </a>

            <div class="sidebar-divider"></div>

            <!-- Settings -->

            <a
                href="<?= BASE_URL ?>employee/settings.php"
                class="sidebar-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    ⚙️
                </span>

                <?= t('Settings') ?>

            </a>

        <!-- TECHNICIAN NAVIGATION -->

        <?php elseif ($currentRole === 'technician'): ?>

            <!-- Dashboard -->

            <a
                href="<?= BASE_URL ?>technician/dashboard.php"
                class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📊
                </span>

                <?= t('Dashboard') ?>

            </a>

            <!-- My Tickets -->

            <a
                href="<?= BASE_URL ?>technician/tickets.php"
                class="sidebar-link <?= $currentPage === 'tickets.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    🎫
                </span>

                <?= t('My Tickets') ?>

            </a>

            <!-- Progress & Performance -->

            <a
                href="<?= BASE_URL ?>technician/progress.php"
                class="sidebar-link <?= $currentPage === 'progress.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    📊
                </span>

                <?= t('Progress & Performance') ?>

            </a>

            <a
                href="<?= BASE_URL ?>technician/knowledge.php"
                class="sidebar-link <?= in_array($currentPage, ['knowledge.php', 'knowledge_edit.php'], true) && strpos($_SERVER['PHP_SELF'], '/technician/') !== false ? 'active' : '' ?>"
            >
                <span class="sidebar-icon">📚</span>
                Knowledge Base
            </a>

            <div class="sidebar-divider"></div>

            <!-- Settings -->

            <a
                href="<?= BASE_URL ?>technician/settings.php"
                class="sidebar-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"
            >

                <span class="sidebar-icon">
                    ⚙️
                </span>

                <?= t('Settings') ?>

            </a>

        <?php endif; ?>

    </div>

    <!-- Bottom Logout -->

    <div class="sidebar-footer">

        <a
            href="<?= BASE_URL ?>logout.php"
            class="sidebar-link text-primary"
        >

            <span class="sidebar-icon">
                🚪
            </span>

            <?= t('Logout') ?>

        </a>

    </div>

</div>

