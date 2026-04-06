<?php
// api/tasks.php  — JSON REST-like endpoint for tasks CRUD
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$db     = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];

// Parse body for PUT/DELETE
$body = [];
if (in_array($method, ['PUT', 'DELETE', 'PATCH'])) {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true) ?? [];
}

// ── GET — list / single task ──────────────────────────────────────────────────
if ($method === 'GET') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    if ($id) {
        $stmt = $db->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $task = $stmt->fetch();
        echo json_encode($task ?: ['error' => 'Not found']);
        exit;
    }

    // Filters
    $where  = ["user_id = ?"];
    $params = [$userId];

    if (!empty($_GET['status'])) {
        $where[]  = "status = ?";
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['priority'])) {
        $where[]  = "priority = ?";
        $params[] = $_GET['priority'];
    }
    if (!empty($_GET['search'])) {
        $where[]  = "(title LIKE ? OR description LIKE ?)";
        $s = '%' . $_GET['search'] . '%';
        $params[] = $s;
        $params[] = $s;
    }

    $order = 'created_at DESC';
    if (!empty($_GET['sort'])) {
        $sortMap = ['due_date' => 'due_date ASC', 'priority' => 'FIELD(priority,"high","medium","low")', 'title' => 'title ASC'];
        $order   = $sortMap[$_GET['sort']] ?? $order;
    }

    $sql  = "SELECT * FROM tasks WHERE " . implode(' AND ', $where) . " ORDER BY $order";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    // Stats
    $statsStmt = $db->prepare("SELECT status, COUNT(*) as count FROM tasks WHERE user_id = ? GROUP BY status");
    $statsStmt->execute([$userId]);
    $rawStats = $statsStmt->fetchAll();
    $stats = ['todo' => 0, 'in_progress' => 0, 'done' => 0, 'total' => 0];
    foreach ($rawStats as $row) {
        $stats[$row['status']] = (int)$row['count'];
        $stats['total'] += (int)$row['count'];
    }

    echo json_encode(['tasks' => $tasks, 'stats' => $stats]);
    exit;
}

// ── POST — create task ────────────────────────────────────────────────────────
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $title    = trim($data['title'] ?? '');
    $desc     = trim($data['description'] ?? '');
    $status   = in_array($data['status'] ?? '', ['todo','in_progress','done']) ? $data['status'] : 'todo';
    $priority = in_array($data['priority'] ?? '', ['low','medium','high']) ? $data['priority'] : 'medium';
    $dueDate  = !empty($data['due_date']) ? $data['due_date'] : null;

    if (empty($title)) {
        http_response_code(400);
        echo json_encode(['error' => 'Title is required.']);
        exit;
    }

    $stmt = $db->prepare("INSERT INTO tasks (user_id, title, description, status, priority, due_date) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$userId, $title, $desc, $status, $priority, $dueDate]);
    $newId = $db->lastInsertId();

    $stmt2 = $db->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt2->execute([$newId]);
    echo json_encode(['success' => true, 'task' => $stmt2->fetch()]);
    exit;
}

// ── PUT — update task ─────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $id = (int)($body['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing task ID']); exit; }

    $title    = trim($body['title'] ?? '');
    $desc     = trim($body['description'] ?? '');
    $status   = in_array($body['status'] ?? '', ['todo','in_progress','done']) ? $body['status'] : 'todo';
    $priority = in_array($body['priority'] ?? '', ['low','medium','high']) ? $body['priority'] : 'medium';
    $dueDate  = !empty($body['due_date']) ? $body['due_date'] : null;

    if (empty($title)) { http_response_code(400); echo json_encode(['error' => 'Title required']); exit; }

    $stmt = $db->prepare("UPDATE tasks SET title=?, description=?, status=?, priority=?, due_date=? WHERE id=? AND user_id=?");
    $stmt->execute([$title, $desc, $status, $priority, $dueDate, $id, $userId]);

    $stmt2 = $db->prepare("SELECT * FROM tasks WHERE id = ?");
    $stmt2->execute([$id]);
    echo json_encode(['success' => true, 'task' => $stmt2->fetch()]);
    exit;
}

// ── PATCH — quick status update ───────────────────────────────────────────────
if ($method === 'PATCH') {
    $id     = (int)($body['id'] ?? 0);
    $status = $body['status'] ?? '';
    if (!$id || !in_array($status, ['todo','in_progress','done'])) {
        http_response_code(400); echo json_encode(['error' => 'Invalid data']); exit;
    }
    $stmt = $db->prepare("UPDATE tasks SET status=? WHERE id=? AND user_id=?");
    $stmt->execute([$status, $id, $userId]);
    echo json_encode(['success' => true]);
    exit;
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($body['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing ID']); exit; }
    $stmt = $db->prepare("DELETE FROM tasks WHERE id=? AND user_id=?");
    $stmt->execute([$id, $userId]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
