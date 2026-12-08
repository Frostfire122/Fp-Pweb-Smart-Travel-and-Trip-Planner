<?php
/** @var array|null $currentUser */
/** @var string $csrfToken */
$pageTitle = $pageTitle ?? 'Smart Travel & Trip Planner';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Validator::escapeHtml($csrfToken ?? '') ?>">
    <title><?= Validator::escapeHtml($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="/places" class="brand">Smart Travel &amp; Trip Planner</a>
        <nav class="nav-links">
            <?php if (!empty($currentUser)): ?>
                <a href="/places" class="active">Place Discovery &amp; Reviews</a>
                <span class="user-badge">
                    <?= Validator::escapeHtml($currentUser['name']) ?>
                    <small>(<?= Validator::escapeHtml($currentUser['role']) ?>)</small>
                </span>
                <button type="button" id="logoutBtn" class="btn btn-outline btn-sm">Logout</button>
            <?php else: ?>
                <a href="/login">Login</a>
                <a href="/register">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
