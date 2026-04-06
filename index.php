<?php
// index.php — Login / Register page
require_once 'includes/auth.php';

// Already logged in? Go to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TaskFlow — Sign In</title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body>

<div class="auth-page">
  <div class="auth-card">

    <!-- Logo -->
    <div class="auth-logo">
      <div class="auth-logo-icon">✦</div>
      <span class="auth-logo-text">TaskFlow</span>
    </div>
    <p class="auth-subtitle">Organize your work, one task at a time.</p>

    <!-- Flash messages -->
    <div id="auth-flash"></div>

    <!-- Tabs -->
    <div class="auth-tabs">
      <button class="auth-tab active" data-tab="login">Sign In</button>
      <button class="auth-tab" data-tab="register">Create Account</button>
    </div>

    <!-- ── LOGIN FORM ─────────────────────────────────────────── -->
    <form id="auth-form-login" novalidate>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input
          type="email"
          name="email"
          class="form-input"
          placeholder="you@example.com"
          required
          autocomplete="email"
        />
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <input
          type="password"
          name="password"
          class="form-input"
          placeholder="••••••••"
          required
          autocomplete="current-password"
        />
      </div>

      <button type="submit" class="btn btn-primary">
        Sign In
      </button>
    </form>

    <!-- ── REGISTER FORM ──────────────────────────────────────── -->
    <form id="auth-form-register" style="display:none;" novalidate>
      <div class="form-group">
        <label class="form-label">Username</label>
        <input
          type="text"
          name="username"
          class="form-input"
          placeholder="johndoe"
          required
          minlength="3"
          maxlength="50"
          autocomplete="username"
        />
      </div>

      <div class="form-group">
        <label class="form-label">Email</label>
        <input
          type="email"
          name="email"
          class="form-input"
          placeholder="you@example.com"
          required
          autocomplete="email"
        />
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <input
          type="password"
          name="password"
          class="form-input"
          placeholder="Min. 6 characters"
          required
          minlength="6"
          autocomplete="new-password"
        />
      </div>

      <button type="submit" class="btn btn-primary">
        Create Account
      </button>
    </form>

  </div><!-- /auth-card -->
</div><!-- /auth-page -->

<script src="js/app.js"></script>
</body>
</html>
