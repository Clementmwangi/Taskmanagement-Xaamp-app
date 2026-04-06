// js/app.js — Task Manager frontend logic

const API = {
  tasks: '/taskmanager/api/tasks.php',
  auth:  '/taskmanager/api/auth.php',
};

// ── State ──────────────────────────────────────────────────────────────────
let state = {
  tasks:    [],
  stats:    { total: 0, todo: 0, in_progress: 0, done: 0 },
  filter:   'all',
  sort:     'created_at',
  search:   '',
  editTask: null,
};

// ── DOM refs ───────────────────────────────────────────────────────────────
const $ = id => document.getElementById(id);

// ── Init ───────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('task-list')) {
    initApp();
  }
  if (document.getElementById('auth-form-login')) {
    initAuth();
  }
});

// ════════════════════════════════════════════════════════════════════════════
//  AUTH
// ════════════════════════════════════════════════════════════════════════════

function initAuth() {
  const tabs       = document.querySelectorAll('.auth-tab');
  const loginForm  = $('auth-form-login');
  const regForm    = $('auth-form-register');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      const target = tab.dataset.tab;
      loginForm.style.display  = target === 'login'    ? 'block' : 'none';
      regForm.style.display    = target === 'register' ? 'block' : 'none';
    });
  });

  // Login submit
  loginForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn   = loginForm.querySelector('button[type=submit]');
    const email = loginForm.querySelector('[name=email]').value;
    const pass  = loginForm.querySelector('[name=password]').value;

    setLoading(btn, true);
    const res = await api('POST', API.auth, { action: 'login', email, password: pass });
    setLoading(btn, false);

    if (res.success) {
      showFlash('auth-flash', res.message, 'success');
      setTimeout(() => window.location.href = 'dashboard.php', 800);
    } else {
      showFlash('auth-flash', res.message || res.error, 'error');
    }
  });

  // Register submit
  regForm?.addEventListener('submit', async e => {
    e.preventDefault();
    const btn      = regForm.querySelector('button[type=submit]');
    const username = regForm.querySelector('[name=username]').value;
    const email    = regForm.querySelector('[name=email]').value;
    const pass     = regForm.querySelector('[name=password]').value;

    setLoading(btn, true);
    const res = await api('POST', API.auth, { action: 'register', username, email, password: pass });
    setLoading(btn, false);

    if (res.success) {
      showFlash('auth-flash', res.message, 'success');
      // Switch to login tab
      setTimeout(() => {
        document.querySelector('[data-tab=login]').click();
        regForm.reset();
      }, 1200);
    } else {
      showFlash('auth-flash', res.message || res.error, 'error');
    }
  });
}

// ════════════════════════════════════════════════════════════════════════════
//  DASHBOARD APP
// ════════════════════════════════════════════════════════════════════════════

async function initApp() {
  await loadTasks();

  // Filter chips
  document.querySelectorAll('.filter-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      state.filter = chip.dataset.filter;
      renderTasks();
    });
  });

  // Sort select
  $('sort-select')?.addEventListener('change', e => {
    state.sort = e.target.value;
    loadTasks();
  });

  // Search
  let searchTimeout;
  $('search-input')?.addEventListener('input', e => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      state.search = e.target.value.trim();
      loadTasks();
    }, 350);
  });

  // New task button
  $('btn-new-task')?.addEventListener('click', () => openModal());

  // Modal close
  $('modal-close')?.addEventListener('click', closeModal);
  $('modal-overlay')?.addEventListener('click', e => {
    if (e.target === $('modal-overlay')) closeModal();
  });

  // Task form submit
  $('task-form')?.addEventListener('submit', handleTaskSubmit);

  // Logout
  $('btn-logout')?.addEventListener('click', async () => {
    await api('POST', API.auth, { action: 'logout' });
    window.location.href = 'index.php';
  });

  // Sidebar mobile
  $('hamburger')?.addEventListener('click', () => {
    $('sidebar')?.classList.add('open');
    $('sidebar-overlay')?.classList.add('open');
  });

  $('sidebar-overlay')?.addEventListener('click', () => {
    $('sidebar')?.classList.remove('open');
    $('sidebar-overlay')?.classList.remove('open');
  });
}

// ── Load tasks from API ────────────────────────────────────────────────────
async function loadTasks() {
  const params = new URLSearchParams();
  if (state.search) params.set('search', state.search);
  if (state.sort)   params.set('sort',   state.sort);

  const res = await api('GET', API.tasks + '?' + params.toString());
  if (res.tasks) {
    state.tasks = res.tasks;
    state.stats = res.stats;
    updateStats();
    renderTasks();
  }
}

// ── Render stats ───────────────────────────────────────────────────────────
function updateStats() {
  animateCount($('stat-total'),    state.stats.total);
  animateCount($('stat-todo'),     state.stats.todo);
  animateCount($('stat-progress'), state.stats.in_progress);
  animateCount($('stat-done'),     state.stats.done);
}

function animateCount(el, target) {
  if (!el) return;
  const start    = parseInt(el.textContent) || 0;
  const duration = 500;
  const startTime = performance.now();
  const step = now => {
    const t = Math.min((now - startTime) / duration, 1);
    el.textContent = Math.round(start + (target - start) * easeOut(t));
    if (t < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

function easeOut(t) { return 1 - (1 - t) * (1 - t); }

// ── Render tasks list ──────────────────────────────────────────────────────
function renderTasks() {
  const list = $('task-list');
  if (!list) return;

  let tasks = state.tasks;

  // Client-side status filter
  if (state.filter !== 'all') {
    const statusMap = { todo: 'todo', progress: 'in_progress', done: 'done' };
    tasks = tasks.filter(t => t.status === (statusMap[state.filter] || state.filter));
  }

  if (tasks.length === 0) {
    list.innerHTML = `
      <div class="empty-state">
        <div class="empty-icon">📋</div>
        <div class="empty-title">No tasks here</div>
        <div class="empty-sub">Click <strong>+ New Task</strong> to get started</div>
      </div>`;
    return;
  }

  list.innerHTML = tasks.map((t, i) => buildTaskCard(t, i)).join('');

  // Bind task card actions
  tasks.forEach(t => {
    $(`status-${t.id}`)?.addEventListener('change', e => quickStatus(t.id, e.target.value));
    $(`edit-${t.id}`)?.addEventListener('click', () => openModal(t));
    $(`del-${t.id}`)?.addEventListener('click',  () => confirmDelete(t));
  });
}

function buildTaskCard(t, i) {
  const due   = t.due_date ? formatDate(t.due_date) : '';
  const over  = t.due_date && new Date(t.due_date) < new Date() && t.status !== 'done';
  const delay = Math.min(i * 40, 400);

  const statusLabel = { todo: 'To Do', in_progress: 'In Progress', done: 'Done' };
  const statusBadge = { todo: 'badge-todo', in_progress: 'badge-progress', done: 'badge-done' };
  const priorityBadge = { high: 'badge-high', medium: 'badge-medium', low: 'badge-low' };

  return `
    <div class="task-card status-${t.status}" style="animation-delay:${delay}ms">
      <div class="priority-dot ${t.priority}"></div>
      <div class="task-body">
        <div class="task-title">${escHtml(t.title)}</div>
        ${t.description ? `<div class="task-desc">${escHtml(t.description)}</div>` : ''}
        <div class="task-meta">
          <span class="badge ${statusBadge[t.status]}">${statusLabel[t.status]}</span>
          <span class="badge ${priorityBadge[t.priority]}">${t.priority}</span>
          ${due ? `<span class="due-date ${over ? 'overdue' : ''}">📅 ${due}${over ? ' · Overdue' : ''}</span>` : ''}
        </div>
      </div>
      <div class="task-actions">
        <select id="status-${t.id}" class="status-select" title="Change status">
          <option value="todo"        ${t.status==='todo'?'selected':''}>To Do</option>
          <option value="in_progress" ${t.status==='in_progress'?'selected':''}>In Progress</option>
          <option value="done"        ${t.status==='done'?'selected':''}>Done</option>
        </select>
        <button id="edit-${t.id}" class="btn btn-ghost btn-sm btn-icon" title="Edit">✏️</button>
        <button id="del-${t.id}"  class="btn btn-danger btn-sm btn-icon" title="Delete">🗑️</button>
      </div>
    </div>`;
}

// ── Quick status change ────────────────────────────────────────────────────
async function quickStatus(id, status) {
  await api('PATCH', API.tasks, { id, status });
  await loadTasks();
}

// ── Modal open/close ───────────────────────────────────────────────────────
function openModal(task = null) {
  state.editTask = task;
  const modal    = $('modal-overlay');
  const title    = $('modal-title');
  const form     = $('task-form');

  title.textContent = task ? 'Edit Task' : 'New Task';
  form.reset();

  if (task) {
    form.querySelector('[name=title]').value       = task.title;
    form.querySelector('[name=description]').value = task.description || '';
    form.querySelector('[name=status]').value      = task.status;
    form.querySelector('[name=priority]').value    = task.priority;
    form.querySelector('[name=due_date]').value    = task.due_date || '';
  }

  modal.classList.add('open');
  form.querySelector('[name=title]').focus();
}

function closeModal() {
  $('modal-overlay')?.classList.remove('open');
  state.editTask = null;
}

// ── Task form submit ───────────────────────────────────────────────────────
async function handleTaskSubmit(e) {
  e.preventDefault();
  const form = e.target;
  const btn  = form.querySelector('button[type=submit]');

  const data = {
    title:       form.querySelector('[name=title]').value.trim(),
    description: form.querySelector('[name=description]').value.trim(),
    status:      form.querySelector('[name=status]').value,
    priority:    form.querySelector('[name=priority]').value,
    due_date:    form.querySelector('[name=due_date]').value || null,
  };

  if (!data.title) {
    showToast('Title is required', 'error');
    return;
  }

  setLoading(btn, true);

  let res;
  if (state.editTask) {
    res = await api('PUT', API.tasks, { ...data, id: state.editTask.id });
  } else {
    res = await api('POST', API.tasks, data);
  }

  setLoading(btn, false);

  if (res.success || res.task) {
    showToast(state.editTask ? 'Task updated!' : 'Task created!', 'success');
    closeModal();
    await loadTasks();
  } else {
    showToast(res.error || 'Something went wrong', 'error');
  }
}

// ── Confirm delete ─────────────────────────────────────────────────────────
function confirmDelete(task) {
  const overlay = $('modal-overlay');
  const modal   = $('modal-overlay').querySelector('.modal');

  // Temporarily replace modal content
  const original = modal.innerHTML;

  modal.innerHTML = `
    <div class="confirm-card" style="margin:auto">
      <div class="confirm-icon">🗑️</div>
      <div class="confirm-title">Delete Task?</div>
      <div class="confirm-sub">"${escHtml(task.title)}" will be permanently removed.</div>
      <div class="confirm-actions">
        <button class="btn btn-ghost" id="confirm-cancel">Cancel</button>
        <button class="btn btn-danger" id="confirm-ok">Delete</button>
      </div>
    </div>`;

  overlay.classList.add('open');

  $('confirm-cancel').onclick = () => {
    modal.innerHTML = original;
    rebindModal();
    overlay.classList.remove('open');
  };

  $('confirm-ok').onclick = async () => {
    const res = await api('DELETE', API.tasks, { id: task.id });
    if (res.success) {
      showToast('Task deleted', 'success');
      modal.innerHTML = original;
      rebindModal();
      overlay.classList.remove('open');
      await loadTasks();
    }
  };
}

function rebindModal() {
  $('modal-close')?.addEventListener('click', closeModal);
  $('task-form')?.addEventListener('submit', handleTaskSubmit);
}

// ── Helpers ────────────────────────────────────────────────────────────────

async function api(method, url, body = null) {
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  if (body && method !== 'GET') opts.body = JSON.stringify(body);
  try {
    const res  = await fetch(url, opts);
    return await res.json();
  } catch (err) {
    console.error('API error:', err);
    return { error: 'Network error' };
  }
}

function setLoading(btn, loading) {
  if (!btn) return;
  if (loading) {
    btn.dataset.original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner"></span>';
    btn.disabled  = true;
  } else {
    btn.innerHTML = btn.dataset.original || btn.innerHTML;
    btn.disabled  = false;
  }
}

function showFlash(id, message, type = 'error') {
  const el = $(id);
  if (!el) return;
  el.innerHTML = `<div class="flash flash-${type}">${escHtml(message)}</div>`;
  setTimeout(() => { el.innerHTML = ''; }, 5000);
}

// Toast notification
let toastTimeout;
function showToast(message, type = 'success') {
  let toast = $('toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast';
    toast.style.cssText = `
      position:fixed; bottom:28px; right:28px; z-index:9999;
      padding:13px 20px; border-radius:10px; font-size:13.5px; font-weight:500;
      box-shadow:0 8px 32px rgba(0,0,0,0.5); transition:all 0.3s ease;
      transform:translateY(16px); opacity:0; pointer-events:none;
    `;
    document.body.appendChild(toast);
  }

  const colors = { success: '#22d3a5', error: '#f43f5e', info: '#38bdf8' };
  toast.style.background = type === 'success' ? 'rgba(34,211,165,0.12)' : 'rgba(244,63,94,0.12)';
  toast.style.border      = `1px solid ${colors[type] || colors.info}`;
  toast.style.color       = colors[type] || colors.info;
  toast.textContent       = message;

  requestAnimationFrame(() => {
    toast.style.transform = 'translateY(0)';
    toast.style.opacity   = '1';
  });

  clearTimeout(toastTimeout);
  toastTimeout = setTimeout(() => {
    toast.style.transform = 'translateY(16px)';
    toast.style.opacity   = '0';
  }, 3000);
}

function escHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

function formatDate(dateStr) {
  const d = new Date(dateStr + 'T00:00:00');
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
