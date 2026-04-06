<?php
// api/auth.php — handles login, register, logout
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        $result = registerUser($body['username'] ?? '', $body['email'] ?? '', $body['password'] ?? '');
        echo json_encode($result);
        break;

    case 'login':
        $result = loginUser($body['email'] ?? '', $body['password'] ?? '');
        echo json_encode($result);
        break;

    case 'logout':
        logoutUser();
        echo json_encode(['success' => true]);
        break;

    case 'check':
        if (isLoggedIn()) {
            $user = currentUser();
            echo json_encode(['loggedIn' => true, 'user' => $user]);
        } else {
            echo json_encode(['loggedIn' => false]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}
