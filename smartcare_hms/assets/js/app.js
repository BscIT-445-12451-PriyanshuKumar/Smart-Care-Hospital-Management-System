// ============================================
// MediCare HMS — Main JavaScript
// ============================================

// ===== TOAST =====
function showToast(msg, type = 'info') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `show t-${type}`;
    setTimeout(() => { t.className = ''; }, 3500);
}

// ===== MODAL =====
function openModal(modalId) {
    document.getElementById('modal-overlay').classList.add('open');
    const m = document.getElementById(modalId);
    if (m) m.classList.add('open');
}

function closeModal(modalId) {
    document.getElementById('modal-overlay').classList.remove('open');
    if (modalId) {
        const m = document.getElementById(modalId);
        if (m) m.classList.remove('open');
    } else {
        document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
    }
}

// ===== AJAX HELPER =====
async function apiCall(url, data = {}) {
    try {
        const fd = new FormData();
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        const res = await fetch(url, { method: 'POST', body: fd });
        const json = await res.json();
        return json;
    } catch (e) {
        return { success: false, message: 'Network error: ' + e.message };
    }
}

// ===== CONFIRM DELETE =====
function confirmDelete(msg, callback) {
    if (confirm(msg || 'Are you sure you want to delete this record?')) {
        callback();
    }
}

// ===== SLOT SELECTION =====
function selectSlot(el) {
    if (el.classList.contains('booked')) return;
    document.querySelectorAll('.slot.selected').forEach(s => s.classList.remove('selected'));
    el.classList.add('selected');
    const input = document.getElementById('selected_time');
    if (input) input.value = el.dataset.time;
}

// ===== TABLE SEARCH FILTER =====
function filterTable(inputId, tableId) {
    const q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// ===== STATUS BADGE =====
function statusBadge(status) {
    const map = {
        'Admitted':    'badge-success', 'OPD':        'badge-info',
        'Discharged':  'badge-warning', 'Critical':   'badge-danger',
        'Emergency':   'badge-danger',  'IPD':        'badge-purple',
        'Active':      'badge-success', 'active':     'badge-success',
        'inactive':    'badge-gray',    'on_leave':   'badge-warning',
        'On Leave':    'badge-warning',
        'Confirmed':   'badge-success', 'Pending':    'badge-warning',
        'Waiting':     'badge-warning', 'Completed':  'badge-info',
        'Cancelled':   'badge-danger',  'In Progress':'badge-purple',
        'Paid':        'badge-success', 'Partial':    'badge-warning',
        'Done':        'badge-success',
    };
    return map[status] || 'badge-gray';
}

// ===== PRINT =====
function printSection(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const w = window.open('', '_blank');
    w.document.write('<html><head><title>Print</title><style>body{font-family:Arial,sans-serif;} table{width:100%;border-collapse:collapse;} th,td{border:1px solid #ccc;padding:8px;} @media print{button{display:none}}</style></head><body>');
    w.document.write(el.innerHTML);
    w.document.write('</body></html>');
    w.document.close();
    w.print();
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', function () {
    // Global search highlight
    const gs = document.getElementById('globalSearch');
    if (gs) {
        gs.addEventListener('input', function () {
            const q = this.value.toLowerCase();
            document.querySelectorAll('td').forEach(td => {
                td.style.background = (q && td.textContent.toLowerCase().includes(q)) ? '#fef9c3' : '';
            });
        });
    }
});
