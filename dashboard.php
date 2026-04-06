<?php
// dashboard.php — Main task manager dashboard
require_once 'includes/auth.php';
requireLogin();
$user = currentUser();
$initial = strtoupper(substr($user['username'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>TaskFlow — Dashboard</title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body>

<div class="app">

  <!-- ── SIDEBAR ──────────────────────────────────────────────────────── -->
  <aside class="sidebar" id="sidebar">

    <div class="sidebar-logo">
      <div class="sidebar-logo-icon">✦</div>
      <span class="sidebar-logo-text">TaskFlow</span>
    </div>

    <p class="sidebar-section-title">Navigation</p>
    <ul class="sidebar-nav">
      <li>
        <a class="sidebar-link active" href="dashboard.php">
          <span class="icon">📋</span> All Tasks
        </a>
      </li>
      <li>
        <button class="sidebar-link" onclick="filterSidebar('todo')">
          <span class="icon">📌</span> To Do
        </button>
      </li>
      <li>
        <button class="sidebar-link" onclick="filterSidebar('in_progress')">
          <span class="icon">🔄</span> In Progress
        </button>
      </li>
      <li>
        <button class="sidebar-link" onclick="filterSidebar('done')">
          <span class="icon">✅</span> Completed
        </button>
      </li>
    </ul>

    <p class="sidebar-section-title">Priority</p>
    <ul class="sidebar-nav">
      <li>
        <button class="sidebar-link" onclick="filterPriority('high')">
          <span class="icon">🔴</span> High Priority
        </button>
      </li>
      <li>
        <button class="sidebar-link" onclick="filterPriority('medium')">
          <span class="icon">🟡</span> Medium Priority
        </button>
      </li>
      <li>
        <button class="sidebar-link" onclick="filterPriority('low')">
          <span class="icon">🟢</span> Low Priority
        </button>
      </li>
    </ul>

    <div class="sidebar-bottom">
      <div class="user-chip">
        <div class="user-avatar" style="background:<?= htmlspecialchars($user['avatar_color']) ?>">
          <?= $initial ?>
        </div>
        <div class="user-info">
          <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
          <div class="user-role"><?= htmlspecialchars($user['email']) ?></div>
        </div>
      </div>
      <button id="btn-logout" class="btn btn-ghost" style="width:100%;margin-top:10px;font-size:13px;">
        🚪 Sign Out
      </button>
    </div>

  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <!-- ── MAIN ─────────────────────────────────────────────────────────── -->
  <div class="main">

    <!-- Topbar -->
    <header class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" id="hamburger" aria-label="Menu">
          <span></span><span></span><span></span>
        </button>
        <h1 class="topbar-title">My Tasks</h1>
      </div>

      <div class="topbar-right">
        <div class="search-wrap">
          <span class="search-icon">🔍</span>
          <input
            type="search"
            id="search-input"
            class="search-input"
            placeholder="Search tasks…"
          />
        </div>
        <button id="btn-new-task" class="btn btn-primary btn-sm">
          + New Task
        </button>
      </div>
    </header>

    <!-- Content -->
    <main class="content">

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card total" style="animation-delay:0ms">
          <div class="stat-label">Total Tasks</div>
          <div class="stat-value" id="stat-total">0</div>
        </div>
        <div class="stat-card todo" style="animation-delay:60ms">
          <div class="stat-label">To Do</div>
          <div class="stat-value" id="stat-todo">0</div>
        </div>
        <div class="stat-card progress" style="animation-delay:120ms">
          <div class="stat-label">In Progress</div>
          <div class="stat-value" id="stat-progress">0</div>
        </div>
        <div class="stat-card done" style="animation-delay:180ms">
          <div class="stat-label">Done</div>
          <div class="stat-value" id="stat-done">0</div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="filters">
          <button class="filter-chip active" data-filter="all">All</button>
          <button class="filter-chip" data-filter="todo">To Do</button>
          <button class="filter-chip" data-filter="progress">In Progress</button>
          <button class="filter-chip" data-filter="done">Done</button>
        </div>

        <div style="display:flex;gap:8px;align-items:center;">
          <label style="font-size:12px;color:var(--text-muted)">Sort by</label>
          <select id="sort-select" class="form-input" style="width:auto;padding:7px 12px;font-size:13px;">
            <option value="created_at">Newest</option>
            <option value="due_date">Due Date</option>
            <option value="priority">Priority</option>
            <option value="title">Title A–Z</option>
          </select>
        </div>
      </div>

      <!-- Task List -->
      <div id="task-list" class="tasks-wrap">
        <div class="empty-state">
          <div class="empty-icon">⏳</div>
          <div class="empty-title">Loading tasks…</div>
        </div>
      </div>

    </main>
  </div><!-- /main -->
</div><!-- /app -->

<!-- ── TASK MODAL ────────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="modal-overlay">
  <div class="modal">
    <div class="modal-header">
      <h2 class="modal-title" id="modal-title">New Task</h2>
      <button class="modal-close" id="modal-close">×</button>
    </div>

    <form id="task-form" novalidate>

      <div class="form-group">
        <label class="form-label">Title <span style="color:var(--red)">*</span></label>
        <input
          type="text"
          name="title"
          class="form-input"
          placeholder="What needs to be done?"
          required
          maxlength="255"
        />
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea
          name="description"
          class="form-input"
          placeholder="Optional details…"
          rows="3"
          style="resize:vertical"
        ></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-input">
            <option value="todo">To Do</option>
            <option value="in_progress">In Progress</option>
            <option value="done">Done</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Priority</label>
          <select name="priority" class="form-input">
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
            <option value="low">Low</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Due Date</label>
        <input type="date" name="due_date" class="form-input" />
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn btn-primary" style="width:auto;margin-top:0">
          Save Task
        </button>
      </div>

    </form>
  </div><!-- /modal -->
</div><!-- /modal-overlay -->

<script src="js/app.js"></script>
<script>
// Sidebar shortcut filter helpers
function filterSidebar(status) {
  // Set filter chip
  document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
  const map = { todo: 'todo', in_progress: 'progress', done: 'done' };
  const chip = document.querySelector(`[data-filter="${map[status] || 'all'}"]`);
  if (chip) chip.classList.add('active');
  state.filter = map[status] || status;
  renderTasks();
  // Close mobile sidebar
  document.getElementById('sidebar')?.classList.remove('open');
  document.getElementById('sidebar-overlay')?.classList.remove('open');
}

function filterPriority(priority) {
  // Reload with priority filter
  state.tasks = state.tasks.filter(t => t.priority === priority);
  renderTasks();
  document.getElementById('sidebar')?.classList.remove('open');
  document.getElementById('sidebar-overlay')?.classList.remove('open');
}
</script>
</body>
</html>
