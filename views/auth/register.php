<?php
$pageTitle = 'Register — Smart Travel & Trip Planner';
require __DIR__ . '/../layouts/header.php';
?>
<section class="auth-card card">
    <h1>Create Traveler Account</h1>
    <div id="authAlert" class="alert hidden"></div>
    <form id="registerForm">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required minlength="2" maxlength="100" placeholder="Alex Traveler">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="alex@example.com">
        </div>
        <div class="form-group">
            <label for="password">Password (min 8 characters)</label>
            <input type="password" id="password" name="password" required minlength="8" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>
    <p class="auth-switch">Already registered? <a href="/login">Login</a></p>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
