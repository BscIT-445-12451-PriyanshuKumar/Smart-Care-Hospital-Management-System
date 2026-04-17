    </div><!-- end .content -->
  </div><!-- end .main -->
</div><!-- end .layout -->

<div id="toast"></div>
<div id="modal-overlay" class="modal-overlay" onclick="if(event.target===this){closeModal();var vp=document.getElementById('view-patient-modal');if(vp)vp.classList.remove('open');}"></div>

<script>
function showToast(msg, type) {
    type = type || 'info';
    var t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'show t-' + type;
    setTimeout(function(){ t.className = ''; }, 3500);
}
function openModal(id) {
    document.getElementById('modal-overlay').classList.add('open');
    var m = document.getElementById(id);
    if (m) m.classList.add('open');
}
function closeModal(id) {
    document.getElementById('modal-overlay').classList.remove('open');
    if (id) { var m = document.getElementById(id); if (m) m.classList.remove('open'); }
    else { document.querySelectorAll('.modal.open').forEach(function(m){ m.classList.remove('open'); }); }
}
async function apiCall(url, data) {
    data = data || {};
    try {
        var fd = new FormData();
        Object.entries(data).forEach(function([k, v]){ fd.append(k, v); });
        var res = await fetch(url, { method: 'POST', body: fd });
        return await res.json();
    } catch(e) { return { success: false, message: 'Network error: ' + e.message }; }
}
function filterTable(inputId, tableId) {
    var q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function(row){
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
function selectSlot(el) {
    if (el.classList.contains('booked')) return;
    document.querySelectorAll('.slot.selected').forEach(function(s){ s.classList.remove('selected'); });
    el.classList.add('selected');
    var input = document.getElementById('selected_time');
    if (input) input.value = el.dataset.time;
}
document.addEventListener('DOMContentLoaded', function() {
    var gs = document.getElementById('globalSearch');
    if (gs) {
        gs.addEventListener('input', function() {
            var q = this.value.toLowerCase();
            document.querySelectorAll('td').forEach(function(td){
                td.style.background = (q && td.textContent.toLowerCase().includes(q)) ? '#fef9c3' : '';
            });
        });
    }
});
</script>
</body>
</html>

<style>
/* ── DARK MODE for Staff panels ── */
[data-theme="dark"]{
  --primary:#6d28d9;--primary-light:#14b8a6;--accent:#22d3ee;
  --bg:#0f172a;--bg2:#1e293b;--card:#1e293b;--border:#334155;
  --text:#f1f5f9;--text-muted:#94a3b8;--shadow:0 2px 16px rgba(0,0,0,.4);
}
[data-theme="dark"] body{background:var(--bg);color:var(--text)}
[data-theme="dark"] .sidebar{background:#0c1424}
[data-theme="dark"] .main{background:var(--bg)}
[data-theme="dark"] .topbar{background:#1e293b;border-color:#334155}
[data-theme="dark"] .card,.d-card,.dc{background:#1e293b;border:1px solid #334155}
[data-theme="dark"] table th{background:#263347;color:#94a3b8}
[data-theme="dark"] table td{border-color:#334155;color:#cbd5e1}
[data-theme="dark"] table tr:hover td{background:#263347}
[data-theme="dark"] .stat-card,.ds-card,.doc-stat,.ps-card{background:#1e293b;border-color:#334155}
[data-theme="dark"] .stat-val,.ds-val,.dv,.ps-val{color:#f1f5f9}
[data-theme="dark"] input,[data-theme="dark"] select,[data-theme="dark"] textarea{background:#263347;border-color:#334155;color:#f1f5f9}
[data-theme="dark"] .fg input:focus,[data-theme="dark"] .fg select:focus{border-color:#6d28d9}
[data-theme="dark"] .modal{background:#1e293b;border:1px solid #334155}
[data-theme="dark"] .modal-header{border-color:#334155}
[data-theme="dark"] .modal-footer{border-color:#334155}
[data-theme="dark"] .btn-secondary{background:#263347;color:#94a3b8;border-color:#334155}
[data-theme="dark"] .topbar-title h2{color:#f1f5f9}
[data-theme="dark"] .topbar-title p{color:#94a3b8}
[data-theme="dark"] .card-title,.d-card-title,.dc-title{color:#f1f5f9}
[data-theme="dark"] .ds-card:hover,.doc-stat:hover,[data-theme="dark"] .ps-card:hover{background:#263347}
[data-theme="dark"] #btn-dark{background:#6d28d9;box-shadow:0 2px 8px rgba(109,40,217,.4)}
[data-theme="dark"] #btn-light{background:none}
[data-theme="light"] #btn-light{background:#4c1d95;box-shadow:0 2px 8px rgba(76,29,149,.3)}
[data-theme="light"] #btn-dark{background:none}
[data-theme="dark"] .appt-timeline .at-name,.sched-name,[data-theme="dark"] .pt-row-name{color:#f1f5f9}
[data-theme="dark"] .prog-track{background:#263347}
[data-theme="dark"] .info-box{background:#263347}
[data-theme="dark"] .info-box .ib-val{color:#f1f5f9}
[data-theme="dark"] .patient-card,.pt-mini{background:#263347;border-color:#334155}
[data-theme="dark"] .pt-mini:hover{border-color:#6d28d9}
[data-theme="dark"] .rx-card{background:#263347;border-left-color:#6d28d9}
[data-theme="dark"] .rx-meds{background:#1e293b;border-color:#334155;color:#cbd5e1}
[data-theme="dark"] .fg{color:#f1f5f9}
[data-theme="dark"] .alert-success{background:#064e3b;color:#6ee7b7}
[data-theme="dark"] .dept-bar{background:#263347}
[data-theme="dark"] .search-bar input{background:#263347;border-color:#334155;color:#f1f5f9}
[data-theme="dark"] .search-bar input::placeholder{color:#64748b}
[data-theme="dark"] .nav-section{opacity:.35}
</style>
<script>
// ── GLOBAL THEME MANAGER ──
(function(){
    var t=localStorage.getItem('ghTheme')||'light';
    document.documentElement.setAttribute('data-theme',t);
})();

function toggleTheme(){
    var cur=document.documentElement.getAttribute('data-theme')||'light';
    var next=cur==='light'?'dark':'light';
    document.documentElement.setAttribute('data-theme',next);
    localStorage.setItem('ghTheme',next);
}

// Set correct button state on load
document.addEventListener('DOMContentLoaded',function(){
    var t=localStorage.getItem('ghTheme')||'light';
    var bl=document.getElementById('btn-light');
    var bd=document.getElementById('btn-dark');
    if(bl&&bd){
        if(t==='dark'){bd.style.background='#6d28d9';bl.style.background='none';}
        else{bl.style.background='#4c1d95';bl.style.color='white';bd.style.background='none';}
    }
});
</script>
<script>
// Sync theme button icon on page load
(function(){
  var t = localStorage.getItem('gh_theme') || 'light';
  var btn = document.getElementById('themeToggleBtn');
  if (btn) btn.textContent = t === 'dark' ? '☀️' : '🌙';
})();
</script>
