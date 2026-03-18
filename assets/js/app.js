// ============================================================
// HMS — Main JavaScript
// ============================================================

// ---- MODALS ----
function openModal(id) {
  document.getElementById(id).classList.add('active');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('active');
}

// Close modal on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('active');
  }
});

// ---- ALERTS ----
function showAlert(msg, type = 'info', duration = 4000) {
  const icons = { success: '✓', error: '✕', info: 'ℹ', warning: '⚠' };
  const el = document.createElement('div');
  el.className = `alert alert-${type}`;
  el.innerHTML = `<span>${icons[type] || icons.info}</span><span>${msg}</span>`;
  el.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:420px;animation:slideUp .3s ease;';
  document.body.appendChild(el);
  setTimeout(() => el.remove(), duration);
}

// ---- AJAX FETCH HELPER ----
async function apiRequest(url, data = {}) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data)
    });
    return await res.json();
  } catch (e) {
    console.error(e);
    showAlert('Request failed: ' + e.message, 'error');
    return null;
  }
}

// ---- FORM SERIALIZER ----
function serializeForm(form) {
  const data = {};
  new FormData(form).forEach((v, k) => data[k] = v);
  return data;
}

// ---- CONFIRM DELETE ----
function confirmDelete(msg = 'Are you sure?') {
  return confirm(msg);
}

// ---- DATE HELPERS ----
function formatDate(str) {
  if (!str) return '—';
  const d = new Date(str);
  return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatDateTime(str) {
  if (!str) return '—';
  const d = new Date(str);
  return d.toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

// ---- TABLE SEARCH ----
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ---- CHART HELPERS (Chart.js) ----
function drawBarChart(canvasId, labels, data, label = 'Revenue') {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;
  if (ctx._chart) ctx._chart.destroy();
  ctx._chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label,
        data,
        backgroundColor: 'rgba(8,145,178,.2)',
        borderColor: '#0891b2',
        borderWidth: 2,
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { grid: { color: 'rgba(0,0,0,.04)' }, ticks: { font: { size: 11 } } },
        x: { grid: { display: false }, ticks: { font: { size: 11 } } }
      }
    }
  });
}

function drawDoughnutChart(canvasId, labels, data) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;
  if (ctx._chart) ctx._chart.destroy();
  ctx._chart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data,
        backgroundColor: ['#0891b2', '#22d3ee', '#10b981', '#f59e0b', '#ef4444'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 14 } } },
      cutout: '65%'
    }
  });
}

// ---- INIT ----
document.addEventListener('DOMContentLoaded', () => {
  // Auto-dismiss alerts in URL
  const params = new URLSearchParams(window.location.search);
  if (params.get('success')) showAlert(decodeURIComponent(params.get('success')), 'success');
  if (params.get('error'))   showAlert(decodeURIComponent(params.get('error')), 'error');
});
