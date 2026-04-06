<?php
// includes/auth.php
require_once __DIR__ . '/db.php';

ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
session_start();


// ── Helpers ───────────────────────────────────────────────────────────────────

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db = Database::connect();
    $stmt = $db->prepare("SELECT id, username, email, avatar_color, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// ── Register ──────────────────────────────────────────────────────────────────

function registerUser(string $username, string $email, string $password): array {
    $username = trim($username);
    $email    = trim(strtolower($email));

    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['success' => false, 'message' => 'Username must be 3–50 characters.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email address.'];
    }
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
    }

    $db = Database::connect();

    // Check duplicates
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username or email already in use.'];
    }

    $colors = ['#4f46e5','#0891b2','#059669','#d97706','#dc2626','#7c3aed','#db2777'];
    $color  = $colors[array_rand($colors)];
    $hash   = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $db->prepare("INSERT INTO users (username, email, password, avatar_color) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hash, $color]);

    return ['success' => true, 'message' => 'Account created! Please log in.'];
}

// ── Login ─────────────────────────────────────────────────────────────────────

function loginUser(string $email, string $password): array {
    $email = trim(strtolower($email));

    $db   = Database::connect();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];

    return ['success' => true, 'message' => 'Welcome back, ' . $user['username'] . '!'];
}

// ── Logout ────────────────────────────────────────────────────────────────────

function logoutUser(): void {
    session_unset();
    session_destroy();
}
