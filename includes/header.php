<?php

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'BalanceBoard';
$activePage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$navigation = [
    'index.php' => 'Dashboard',
    'results.php' => 'Project Tasks',
    'tasks.php' => 'Manage Tasks',
    'workload.php' => 'Workload',
    'projects.php' => 'Projects',
    'members.php' => 'Members',
    'assignments.php' => 'Assignments',
    'users.php' => 'Users',
    'preferences.php' => 'Preferences',
];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | BalanceBoard</title>
    <link rel="stylesheet" href="styles.css">
    <script src="forms.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">BalanceBoard</a>
    <nav aria-label="Main navigation">
        <?php foreach ($navigation as $file => $label): ?>
            <a href="<?= e($file) ?>"<?= $activePage === $file ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
    <?php if ($flash !== null): ?>
        <div class="message <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>

