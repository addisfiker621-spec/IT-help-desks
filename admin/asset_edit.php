<?php

// Redirect to create/edit page
$assetId = (int) ($_GET['id'] ?? 0);

if ($assetId <= 0) {
    header('Location: /IT-HelpDesk/admin/asset_create.php');
    exit;
}

// Redirect to create page with ID parameter for editing
header('Location: /IT-HelpDesk/admin/asset_create.php?id=' . $assetId);
exit;
