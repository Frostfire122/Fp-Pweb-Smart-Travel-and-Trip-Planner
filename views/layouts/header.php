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
    <style>
:root {
    --bg: #f4f7fb;
    --surface: #ffffff;
    --border: #dce3ee;
    --text: #1c2434;
    --muted: #5d6b82;
    --primary: #1d4ed8;
    --primary-hover: #1e40af;
    --danger: #dc2626;
    --success-bg: #dcfce7;
    --success-text: #166534;
    --error-bg: #fee2e2;
    --error-text: #991b1b;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background: var(--bg);
    color: var(--text);
    line-height: 1.5;
}

.container {
    max-width: 1180px;
    margin: 0 auto;
    padding: 0 1rem;
}

.topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0.85rem 0;
}

.topbar-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.brand {
    font-weight: 700;
    font-size: 1.15rem;
    color: var(--primary);
    text-decoration: none;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.nav-links a {
    color: var(--muted);
    text-decoration: none;
    font-weight: 500;
}

.nav-links a.active { color: var(--primary); }

.user-badge {
    font-size: 0.9rem;
    background: #eef2ff;
    color: #3730a3;
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
}

.main-content { padding: 1.5rem 1rem 3rem; }

.page-header { margin-bottom: 1.25rem; }
.page-header h1 { margin: 0 0 0.35rem; font-size: 1.6rem; }

.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1.25rem;
    margin-bottom: 1.25rem;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.card h2 { margin-top: 0; font-size: 1.2rem; }

.auth-card {
    max-width: 440px;
    margin: 2.5rem auto;
}

.two-col {
    display: grid;
    grid-template-columns: 1fr 1.25fr;
    gap: 1.25rem;
}

@media (max-width: 860px) {
    .two-col { grid-template-columns: 1fr; }
}

.search-bar {
    display: flex;
    gap: 0.65rem;
    margin-bottom: 1rem;
}

.search-bar input { flex: 1; }

.form-group { margin-bottom: 0.85rem; }
.form-group label {
    display: block;
    font-size: 0.88rem;
    font-weight: 600;
    margin-bottom: 0.3rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}

input[type="text"],
input[type="email"],
input[type="password"],
input[type="date"],
input[type="time"],
input[type="url"],
select,
textarea {
    width: 100%;
    padding: 0.55rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 0.95rem;
    font-family: inherit;
}

.btn {
    cursor: pointer;
    border: 1px solid transparent;
    border-radius: 6px;
    padding: 0.55rem 1rem;
    font-size: 0.92rem;
    font-weight: 600;
}

.btn-sm { padding: 0.35rem 0.7rem; font-size: 0.83rem; }
.btn-block { width: 100%; }
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: var(--primary-hover); }
.btn-outline { background: transparent; border-color: var(--border); color: var(--text); }
.btn-danger { background: var(--danger); color: #fff; }
.btn-row { display: flex; gap: 0.5rem; align-items: center; }

.grid-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 0.9rem;
}

.discover-item, .place-item, .review-item {
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.9rem;
    background: #fafcff;
}

.place-item {
    cursor: pointer;
    transition: border-color 0.15s ease;
}

.place-item:hover, .place-item.selected {
    border-color: var(--primary);
    background: #eff6ff;
}

.stack-list { display: flex; flex-direction: column; gap: 0.75rem; }

.badge {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    background: #e0e7ff;
    color: #1e3a8a;
    padding: 0.15rem 0.5rem;
    border-radius: 4px;
}

.section-title-row, .detail-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.75rem;
}

.meta-box {
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.85rem;
    margin: 0.85rem 0;
    font-size: 0.92rem;
}

.notes-text { margin: 0.25rem 0 0; white-space: pre-wrap; }
.subform {
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.divider { border: 0; border-top: 1px solid var(--border); margin: 1.1rem 0; }
.muted { color: var(--muted); font-size: 0.9rem; margin: 0.2rem 0; }
.hidden { display: none !important; }

.alert {
    padding: 0.75rem 1rem;
    border-radius: 6px;
    margin-bottom: 1rem;
    font-size: 0.92rem;
}
.alert-success { background: var(--success-bg); color: var(--success-text); }
.alert-error { background: var(--error-bg); color: var(--error-text); }

.footer {
    text-align: center;
    padding: 1.25rem 0;
    color: var(--muted);
    border-top: 1px solid var(--border);
    background: var(--surface);
}

/* =========================================================================
   Member 1: My Trips & Itinerary Planner Styles
   ========================================================================= */
.trips-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}

.pill-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}

.pill-tab {
    border: 1px solid var(--border);
    background: #eef2f7;
    color: var(--text);
    border-radius: 999px;
    padding: 0.42rem 1rem;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.pill-tab:hover {
    background: #e2e8f0;
}

.pill-tab.active {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
}

.trips-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.15rem;
}

@media (max-width: 960px) {
    .trips-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 620px) {
    .trips-grid { grid-template-columns: 1fr; }
}

.trip-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.trip-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.09);
    border-color: var(--primary);
}

.trip-card-cover {
    height: 135px;
    background-size: cover;
    background-position: center;
    position: relative;
}

.trip-card-actions {
    position: absolute;
    top: 0.55rem;
    right: 0.55rem;
    display: flex;
    gap: 0.35rem;
}

.trip-card-action-btn {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 0.2rem 0.5rem;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    color: var(--text);
}

.trip-card-action-btn:hover { background: #fff; }
.trip-card-action-btn.danger { color: var(--danger); }

.trip-card-body {
    padding: 0.95rem 1rem 1.05rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.65rem;
}

.trip-card-title {
    margin: 0 0 0.2rem;
    font-size: 1.05rem;
    font-weight: 700;
}

.trip-card-location {
    margin: 0;
    font-size: 0.85rem;
    color: var(--muted);
}

.trip-card-meta {
    text-align: right;
    flex-shrink: 0;
}

.date-pill {
    display: inline-block;
    background: #eef2f7;
    color: var(--text);
    font-size: 0.76rem;
    font-weight: 600;
    padding: 0.22rem 0.55rem;
    border-radius: 6px;
    white-space: nowrap;
}

.trip-card-count {
    display: block;
    margin-top: 0.35rem;
    font-size: 0.78rem;
    color: var(--muted);
}

.empty-state-box {
    text-align: center;
    padding: 4rem 1rem;
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: 14px;
}

.empty-state-box h3 {
    margin: 0 0 0.5rem;
    font-size: 1.25rem;
}

.pagination-bar {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.85rem;
    margin-top: 1.35rem;
}

/* Trip Overview Banner */
.trip-banner {
    border-radius: 16px;
    padding: 1.6rem 1.5rem 1.35rem;
    margin-bottom: 1.2rem;
    border: 1px solid var(--border);
    background-size: cover;
    background-position: center;
    position: relative;
}

.trip-banner.has-image {
    color: #fff;
}

.trip-banner.has-image::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.25), rgba(15, 23, 42, 0.72));
    border-radius: 15px;
}

.trip-banner-content {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 1rem;
}

.trip-banner h1 {
    margin: 0 0 0.25rem;
    font-size: 1.75rem;
}

.trip-banner-desc {
    margin: 0.45rem 0 0;
    font-size: 0.92rem;
    max-width: 680px;
}

.trip-banner-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.55rem;
}

/* Weather Strip */
.weather-strip {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 0.85rem 1rem;
    margin-bottom: 1.15rem;
}

.weather-strip-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.6rem;
}

.weather-days-row {
    display: flex;
    gap: 0.6rem;
    overflow-x: auto;
    padding-bottom: 0.2rem;
}

.weather-day-pill {
    flex: 0 0 auto;
    min-width: 112px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.45rem 0.65rem;
    font-size: 0.8rem;
}

/* Itinerary Rows */
.itinerary-section-title {
    font-size: 0.92rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--muted);
    margin: 1.15rem 0 0.6rem;
}

.itinerary-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    margin-bottom: 0.65rem;
}

.itinerary-row-left {
    display: flex;
    align-items: flex-start;
    gap: 1.15rem;
    min-width: 0;
}

.itinerary-time {
    font-size: 1.05rem;
    font-weight: 700;
    min-width: 58px;
    color: var(--text);
}

.itinerary-time.unset {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--muted);
}

.itinerary-title {
    margin: 0 0 0.15rem;
    font-size: 1.02rem;
    font-weight: 700;
}

.itinerary-location {
    margin: 0;
    font-size: 0.86rem;
    color: var(--muted);
}

.itinerary-note {
    margin: 0.3rem 0 0;
    font-size: 0.82rem;
    color: var(--muted);
    white-space: pre-wrap;
}

/* Modals */
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    z-index: 1000;
}

.modal-card {
    background: var(--surface);
    border-radius: 16px;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    padding: 1.5rem;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.2);
}

.modal-card.modal-lg {
    max-width: 780px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.35rem;
}

.modal-close {
    background: transparent;
    border: 0;
    font-size: 1.4rem;
    cursor: pointer;
    color: var(--muted);
    line-height: 1;
}

.dest-select-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.75rem;
    margin: 0.75rem 0 1rem;
}

@media (max-width: 720px) {
    .dest-select-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 480px) {
    .dest-select-grid { grid-template-columns: 1fr; }
}

.dest-select-card {
    border: 2px solid var(--border);
    border-radius: 10px;
    overflow: hidden;
    cursor: pointer;
    background: var(--surface);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.dest-select-card:hover {
    border-color: #93c5fd;
}

.dest-select-card.selected {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
}

.dest-select-cover {
    height: 78px;
    background: #ffe0e0;
}

.dest-select-body {
    padding: 0.55rem 0.7rem;
}

.dest-select-body h4 {
    margin: 0 0 0.15rem;
    font-size: 0.9rem;
}

.dest-select-body p {
    margin: 0;
    font-size: 0.78rem;
    color: var(--muted);
}

.dest-detail-split {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 1.25rem;
    align-items: start;
}

@media (max-width: 640px) {
    .dest-detail-split { grid-template-columns: 1fr; }
}

.dest-preview-card {
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
    background: var(--surface);
}

.dest-preview-cover {
    height: 150px;
    background: #ffe0e0;
}

.dest-preview-body {
    padding: 0.75rem;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.color-swatches {
    display: flex;
    gap: 0.45rem;
    flex-wrap: wrap;
    margin-top: 0.25rem;
}

.color-swatch {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    border: 2px solid transparent;
    cursor: pointer;
}

.color-swatch.selected {
    border-color: var(--text);
}

</style>
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="/itinerary" class="brand">Smart Travel &amp; Trip Planner</a>
        <nav class="nav-links">
            <?php if (!empty($currentUser)): ?>
                <?php $currentNavPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'; ?>
                <a href="/itinerary" class="<?= str_starts_with($currentNavPath, '/itinerary') ? 'active' : '' ?>">My Trips</a>
                <a href="/places" class="<?= str_starts_with($currentNavPath, '/places') ? 'active' : '' ?>">Place Discovery &amp; Reviews</a>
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
