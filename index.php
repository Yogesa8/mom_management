<?php
/*
 * The ONLY entry point. Every screen opens as index.php?page=home, ?page=history and so on.
 */
define('APP', true);
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/partials/modal.php';
start_app_session();

// Pages that can be opened, and who can open them
$pages = [
    'login'           => 'all',
    'overview'        => 'owner',   // first page; a worker gets home instead
    'home'            => 'all',
    'sale'            => 'all',
    'expense'         => 'all',
    'udhaar'          => 'all',
    'udhaar_customer' => 'all',
    'close_day'       => 'all',
    'history'         => 'all',
    'day_detail'      => 'all',
    'reports'         => 'all',
    'profile'         => 'all',
    'settings_users'  => 'owner',
    'settings_rehdi'  => 'owner',
    'settings_items'  => 'owner',
];

$page = $_GET['page'] ?? 'overview';
if (!is_string($page) || !isset($pages[$page])) {
    $page = 'overview';
}

function go_to(string $location): never
{
    header('Location: ' . $location);
    exit;
}


/* ---------- Login and role checks ---------- */

if (!get_logged_in_user()) {
    $page = 'login';
} elseif ($page === 'login') {
    go_to('?page=overview');
}
if ($pages[$page] === 'owner' && !is_owner()) {
    $page = 'home';
}

// Rehdi switcher in the header (owner only)
if (is_owner() && isset($_GET['rehdi'])) {
    $_SESSION['rehdi_id'] = (int) $_GET['rehdi'];
    go_to('?page=' . $page);
}


/* ---------- Page layout ---------- */
?>
<!DOCTYPE html>
<html lang="hi-Latn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#F0F7FC">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <?php if (get_logged_in_user()): ?><meta name="rehdi" content="<?= get_current_rehdi()['id'] ?>"><?php endif ?>

    <title><?= APP_NAME ?></title>
    <link rel="icon" href="assets/icons/logo.svg" type="image/svg+xml">
    <link rel="manifest" href="assets/manifest.json">
    <link rel="apple-touch-icon" href="assets/icons/app-192.png">
    <link rel="stylesheet" href="assets/css/app.css?v=<?= filemtime(__DIR__ . '/assets/css/app.css') ?>">
</head>
<body>
<div class="app page-<?= e($page) ?>">
    <?php require __DIR__ . "/pages/$page.php"; ?>
</div>
<?php confirm_modal(); install_modal(); ?>
<?php require __DIR__ . '/includes/partials/toast.php'; ?>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
