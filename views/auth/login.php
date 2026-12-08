<?php
$pageTitle = 'Login — Smart Travel & Trip Planner';
require __DIR__ . '/../layouts/header.php';
?>
<section class="auth-card card">
    <h1>Sign In</h1>
    <p class="muted">Demo account: <code>traveler@smarttravel.test</code> / <code>password</code></p>
    <div id="authAlert" class="alert hidden"></div>
    <form id="loginForm">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="traveler@smarttravel.test">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>
    <p class="auth-switch">Don't have an account? <a href="/register">Create one</a></p>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
