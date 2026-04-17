<?php
// includes/header.php
// Usage: include this at top of every page
// $pageTitle, $activeMenu must be set before including

$role      = $_SESSION['role'] ?? '';
$fullName  = $_SESSION['full_name'] ?? '';
$avatar    = strtoupper(substr($fullName, 0, 1));
$badge = ['admin'=>'Administrator','receptionist'=>'Receptionist'][$role] ?? '';
if ($role === 'doctor') {
    $badge = $_SESSION['doctor_spec'] ?? $_SESSION['doctor_dept'] ?? 'Doctor';
}

$menus = [
    'admin' => [
        ['section' => 'Main'],
        ['id'=>'dashboard','url'=>BASE_URL.'pages/admin/dashboard.php','icon'=>'📊','label'=>'Dashboard'],
        ['section' => 'Management'],
        ['id'=>'patients','url'=>BASE_URL.'pages/admin/patients.php','icon'=>'👥','label'=>'Patients'],
        ['id'=>'doctors','url'=>BASE_URL.'pages/admin/doctors.php','icon'=>'👨‍⚕️','label'=>'Doctors'],
        ['id'=>'appointments','url'=>BASE_URL.'pages/admin/appointments.php','icon'=>'📅','label'=>'Appointments'],
        ['id'=>'billing','url'=>BASE_URL.'pages/admin/billing.php','icon'=>'💰','label'=>'Billing'],
        ['id'=>'staff','url'=>BASE_URL.'pages/admin/staff.php','icon'=>'🧑‍🤝‍🧑','label'=>'Staff'],
        ['id'=>'feedback','url'=>BASE_URL.'pages/admin/feedback.php','icon'=>'⭐','label'=>'Feedback'],
    ],
    'doctor' => [
        ['section' => 'Main'],
        ['id'=>'dashboard','url'=>BASE_URL.'pages/doctor/dashboard.php','icon'=>'📊','label'=>'Dashboard'],
        ['section' => 'My Work'],
        ['id'=>'appointments','url'=>BASE_URL.'pages/doctor/appointments.php','icon'=>'📅','label'=>'Appointments'],
        ['id'=>'patients','url'=>BASE_URL.'pages/doctor/patients.php','icon'=>'👥','label'=>'My Patients'],
        ['id'=>'prescriptions','url'=>BASE_URL.'pages/doctor/prescriptions.php','icon'=>'💊','label'=>'Prescriptions'],
        ['id'=>'reports','url'=>BASE_URL.'pages/doctor/reports.php','icon'=>'🧪','label'=>'Lab Reports'],
        ['section' => 'Feedback'],
        ['id'=>'my_feedback','url'=>BASE_URL.'pages/doctor/dashboard.php#doc-feedback','icon'=>'⭐','label'=>'Meri Feedback'],
    ],
    'receptionist' => [
        ['section' => 'Main'],
        ['id'=>'dashboard','url'=>BASE_URL.'pages/receptionist/dashboard.php','icon'=>'📊','label'=>'Dashboard'],
        ['section' => 'Front Desk'],
        ['id'=>'register','url'=>BASE_URL.'pages/receptionist/register_patient.php','icon'=>'📝','label'=>'Register Patient'],
        ['id'=>'appointments','url'=>BASE_URL.'pages/receptionist/appointments.php','icon'=>'📅','label'=>'Appointments'],
        ['id'=>'billing','url'=>BASE_URL.'pages/receptionist/billing.php','icon'=>'💰','label'=>'Billing'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — SmartCare Hospital HMS</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<!-- Inline CSS as fallback + main stylesheet -->
<style>
[data-theme="dark"] body{background:#0f172a;color:#f1f5f9}
[data-theme="dark"] .sidebar{background:#020617}
[data-theme="dark"] .main{background:#0f172a}
[data-theme="dark"] .topbar{background:#1e293b;border-color:rgba(255,255,255,.08)}
[data-theme="dark"] .card,[data-theme="dark"] .d-card,[data-theme="dark"] .dc,[data-theme="dark"] .stat-card,[data-theme="dark"] .ds-card,[data-theme="dark"] .doc-stat{background:#1e293b;border-color:rgba(255,255,255,.06)}
[data-theme="dark"] th{background:#0f172a;color:#94a3b8}
[data-theme="dark"] td{border-color:rgba(255,255,255,.06);color:#e2e8f0}
[data-theme="dark"] tr:hover td{background:#334155}
[data-theme="dark"] .topbar-title h2,[data-theme="dark"] .d-card-title,[data-theme="dark"] .dc-title,[data-theme="dark"] .ds-val,[data-theme="dark"] .stat-val{color:#f1f5f9}
[data-theme="dark"] .topbar-title p,[data-theme="dark"] .d-card-sub,[data-theme="dark"] .dc-sub,[data-theme="dark"] .ds-label,[data-theme="dark"] .stat-label,[data-theme="dark"] .text-muted{color:#94a3b8}
[data-theme="dark"] .info-box,[data-theme="dark"] .pt-mini,[data-theme="dark"] .at-item:hover,[data-theme="dark"] .sched-item:hover{background:#334155}
[data-theme="dark"] .info-box .ib-label{color:#94a3b8}
[data-theme="dark"] .info-box .ib-val{color:#f1f5f9}
[data-theme="dark"] select,[data-theme="dark"] input,[data-theme="dark"] textarea{background:#334155;border-color:rgba(255,255,255,.1);color:#f1f5f9}
[data-theme="dark"] .fg input,[data-theme="dark"] .fg select,[data-theme="dark"] .fg textarea{background:#334155;border-color:rgba(255,255,255,.1);color:#f1f5f9}
[data-theme="dark"] .prog-track{background:#334155}
[data-theme="dark"] .modal{background:#1e293b}
[data-theme="dark"] .modal-header{border-color:rgba(255,255,255,.08)}
[data-theme="dark"] .modal-footer{border-color:rgba(255,255,255,.08)}
[data-theme="dark"] .modal-title{color:#f1f5f9}
[data-theme="dark"] .btn-secondary{background:#334155;color:#e2e8f0;border-color:rgba(255,255,255,.1)}
[data-theme="dark"] .alert{background:#334155}
[data-theme="dark"] .table-wrap{background:#1e293b;border-radius:10px}
:root{--primary:#4c1d95;--primary-light:#6d28d9;--accent:#a78bfa;--accent2:#c4b5fd;--danger:#e63946;--warning:#f4a261;--success:#059669;--bg:#f0f4f8;--card:#ffffff;--sidebar:#4c1d95;--text:#1a1a2e;--text-muted:#6b7280;--border:#e2e8f0;--shadow:0 4px 24px rgba(76,29,149,.10);--radius:14px}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
.layout{display:flex;min-height:100vh}
/* SIDEBAR */
.sidebar{width:260px;min-height:100vh;background:var(--sidebar);color:white;display:flex;flex-direction:column;position:fixed;left:0;top:0;bottom:0;z-index:100;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
.sidebar-logo h2{font-family:'Playfair Display',serif;font-size:22px}
.sidebar-logo span{font-size:12px;opacity:.6;display:block;margin-top:2px}
.sidebar-user{padding:16px 20px;display:flex;align-items:center;gap:12px;border-bottom:1px solid rgba(255,255,255,.1)}
.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;color:var(--primary);flex-shrink:0}
.user-info .name{font-weight:600;font-size:14px}
.role-badge{font-size:11px;background:rgba(255,255,255,.15);padding:2px 8px;border-radius:20px;margin-top:3px;display:inline-block}
.sidebar-nav{flex:1;padding:16px 12px}
.nav-section{font-size:10px;font-weight:700;letter-spacing:1.5px;opacity:.45;text-transform:uppercase;padding:12px 8px 6px}
.nav-item{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:10px;cursor:pointer;transition:all .2s;font-size:14px;font-weight:500;margin-bottom:2px;color:rgba(255,255,255,.85);text-decoration:none}
.nav-item:hover{background:rgba(255,255,255,.1);color:white}
.nav-item.active{background:linear-gradient(135deg,var(--accent),#8b5cf6);color:var(--primary);font-weight:700}
.nav-item .icon{font-size:18px;width:22px;text-align:center}
.sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.1)}
.btn-logout{display:block;width:100%;padding:10px;background:rgba(255,255,255,.1);border:none;border-radius:8px;color:white;font-family:'DM Sans',sans-serif;font-size:13px;cursor:pointer;transition:background .2s;text-align:center;text-decoration:none}
.btn-logout:hover{background:rgba(230,57,70,.4);color:white}
/* MAIN */
.main{margin-left:260px;flex:1;min-height:100vh}
.topbar{background:white;padding:16px 32px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50;box-shadow:0 2px 8px rgba(0,0,0,.05)}
.topbar-title h2{font-size:20px;font-weight:700;color:var(--primary)}
.topbar-title p{font-size:12px;color:var(--text-muted)}
.topbar-actions{display:flex;align-items:center;gap:12px}
.content{padding:28px 32px}
/* BUTTONS */
.btn{padding:9px 18px;border-radius:8px;border:none;font-family:'DM Sans',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;display:inline-block;text-decoration:none;text-align:center}
.btn-primary{background:var(--primary);color:white}
.btn-primary:hover{background:var(--primary-light);transform:translateY(-1px)}
.btn-secondary{background:var(--bg);color:var(--primary);border:1.5px solid var(--border)}
.btn-secondary:hover{background:var(--border)}
.btn-danger{background:var(--danger);color:white}
.btn-success{background:var(--success);color:white}
.btn-warning{background:var(--warning);color:white}
.btn-sm{padding:6px 12px;font-size:12px;border-radius:6px}
/* STATS */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:28px}
.stats-grid-3{grid-template-columns:repeat(3,1fr)}
.stat-card{background:var(--card);border-radius:var(--radius);padding:22px;box-shadow:var(--shadow);border-left:4px solid transparent;transition:transform .2s}
.stat-card:hover{transform:translateY(-3px)}
.stat-card.blue{border-left-color:var(--primary)}.stat-card.teal{border-left-color:var(--accent)}.stat-card.green{border-left-color:var(--success)}.stat-card.orange{border-left-color:var(--warning)}.stat-card.red{border-left-color:var(--danger)}
.stat-icon{font-size:28px;margin-bottom:10px}
.stat-val{font-size:32px;font-weight:700;color:var(--primary)}
.stat-label{font-size:13px;color:var(--text-muted);margin-top:2px}
.stat-change{font-size:12px;margin-top:8px;color:var(--success);font-weight:600}
/* CARD */
.card{background:var(--card);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow);margin-bottom:24px}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px}
.card-title{font-size:16px;font-weight:700;color:var(--primary)}
.card-subtitle{font-size:12px;color:var(--text-muted);margin-top:2px}
.grid-2{display:grid;grid-template-columns:1.5fr 1fr;gap:24px}
.grid-equal{display:grid;grid-template-columns:1fr 1fr;gap:24px}
/* TABLE */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th{background:var(--bg);padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px}
td{padding:13px 16px;font-size:14px;border-bottom:1px solid var(--border)}
tr:last-child td{border-bottom:none}
tr:hover td{background:#f8fafc}
/* BADGE */
.badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:600}
.badge-success{background:#d1fae5;color:#065f46}.badge-warning{background:#fef3c7;color:#92400e}.badge-danger{background:#fee2e2;color:#991b1b}.badge-info{background:#dbeafe;color:#1e40af}.badge-purple{background:#ede9fe;color:#5b21b6}.badge-gray{background:#f3f4f6;color:#374151}
/* FORM */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px}
.form-full{grid-column:1/-1}
.fg{display:flex;flex-direction:column;gap:6px}
.fg label{font-size:13px;font-weight:600;color:var(--text)}
.fg input,.fg select,.fg textarea{padding:10px 14px;border:2px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:14px;outline:none;transition:border .2s;background:white}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--accent)}
.fg textarea{resize:vertical;min-height:80px}
.form-actions{display:flex;gap:12px;margin-top:24px}
.required{color:var(--danger)}
/* SEARCH */
.search-bar{position:relative}
.search-bar input{padding:10px 16px 10px 40px;border:2px solid var(--border);border-radius:8px;font-family:'DM Sans',sans-serif;font-size:14px;outline:none;width:240px}
.search-bar input:focus{border-color:var(--accent)}
.search-bar::before{content:'🔍';position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px}
/* MODAL */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;display:none;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:white;border-radius:20px;width:620px;max-width:96vw;max-height:90vh;overflow-y:auto;box-shadow:0 32px 80px rgba(0,0,0,.3);z-index:1000;display:none;animation:mup .3s ease}
.modal.open{display:block}
@keyframes mup{from{opacity:0;transform:translate(-50%,-60%)}to{opacity:1;transform:translate(-50%,-50%)}}
.modal-header{padding:24px 28px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.modal-title{font-size:18px;font-weight:700;color:var(--primary)}
.modal-close{background:var(--bg);border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center}
.modal-body{padding:28px}
.modal-footer{padding:20px 28px;border-top:1px solid var(--border);display:flex;gap:12px;justify-content:flex-end}
/* TOAST */
#toast{position:fixed;bottom:24px;right:24px;padding:14px 22px;border-radius:10px;font-size:14px;z-index:9999;transform:translateY(80px);opacity:0;transition:all .3s;box-shadow:0 8px 32px rgba(0,0,0,.25);display:none}
#toast.show{transform:translateY(0);opacity:1;display:block}
#toast.t-success{background:var(--success);color:white}#toast.t-error{background:var(--danger);color:white}#toast.t-info{background:var(--primary);color:white}
/* MISC */
.text-primary{color:var(--primary);font-weight:600}.text-muted{color:var(--text-muted)}
.mini-bar-wrap{display:flex;align-items:flex-end;gap:6px;height:80px}
.mini-bar{flex:1;border-radius:4px 4px 0 0;background:linear-gradient(to top,var(--primary),var(--accent));opacity:.8;transition:opacity .2s;cursor:pointer}
.mini-bar:hover{opacity:1}
.chart-labels{display:flex;gap:6px;margin-top:6px}
.chart-labels span{flex:1;text-align:center;font-size:10px;color:var(--text-muted)}
.dept-bar{background:var(--bg);border-radius:20px;height:8px;overflow:hidden}
.dept-bar-fill{height:100%;background:linear-gradient(to right,var(--primary),var(--accent));border-radius:20px}
.slot{padding:12px;border-radius:8px;text-align:center;font-size:13px;font-weight:500;border:2px solid;cursor:pointer;transition:all .2s}
.slot.available{border-color:var(--success);color:var(--success);background:#f0fdf4}
.slot.booked{border-color:var(--warning);color:var(--warning);background:#fffbeb;cursor:not-allowed}
.slot.selected{background:var(--primary);border-color:var(--primary);color:white}
.appt-slots{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.patient-card{background:white;border-radius:12px;padding:18px;box-shadow:var(--shadow);border:2px solid transparent;cursor:pointer;transition:all .2s}
.patient-card:hover{border-color:var(--accent);transform:translateY(-2px)}
.patient-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.pc-avatar{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:18px;flex-shrink:0}
.queue-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)}
.queue-token{width:48px;height:48px;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:11px;flex-shrink:0}
.sched-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)}
.alert{padding:12px 16px;border-radius:8px;font-size:14px;margin-bottom:16px;border-left:4px solid}
.alert-success{background:#d1fae5;color:#065f46;border-color:var(--success)}
.alert-error{background:#fee2e2;color:#991b1b;border-color:var(--danger)}
.alert-info{background:#dbeafe;color:#1e40af;border-color:var(--accent)}
@media(max-width:1024px){.stats-grid{grid-template-columns:repeat(2,1fr)}.grid-2,.grid-equal{grid-template-columns:1fr}}
@media(max-width:768px){.main{margin-left:0}.content{padding:16px}.form-grid,.form-grid-3{grid-template-columns:1fr}.patient-cards{grid-template-columns:1fr 1fr}.appt-slots{grid-template-columns:repeat(2,1fr)}.topbar{padding:12px 16px}}
/* ── DARK MODE OVERRIDES ── */
[data-theme="dark"] body{background:#0f172a;color:#f1f5f9}
[data-theme="dark"] .sidebar{background:#020617}
[data-theme="dark"] .main,.layout>[data-theme="dark"]{background:#0f172a}
[data-theme="dark"] .topbar{background:#1e293b !important;border-color:rgba(255,255,255,.08)}
[data-theme="dark"] .card,[data-theme="dark"] .d-card,[data-theme="dark"] .dc,[data-theme="dark"] .stat-card,[data-theme="dark"] .ds-card,[data-theme="dark"] .doc-stat{background:#1e293b !important;border-color:rgba(255,255,255,.06)}
[data-theme="dark"] .view-modal,[data-theme="dark"] .modal{background:#1e293b}
[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer{border-color:rgba(255,255,255,.08)}
[data-theme="dark"] .modal-title,[data-theme="dark"] .modal-close{color:#f1f5f9;background:#334155}
[data-theme="dark"] th{background:#0f172a;color:#94a3b8}
[data-theme="dark"] td{border-color:rgba(255,255,255,.05);color:#e2e8f0}
[data-theme="dark"] tr:hover td{background:#334155}
[data-theme="dark"] .topbar-title h2,[data-theme="dark"] .d-card-title,[data-theme="dark"] .dc-title,[data-theme="dark"] .ds-val,[data-theme="dark"] .stat-val,.card-title,[data-theme="dark"] h2,[data-theme="dark"] b{color:#f1f5f9}
[data-theme="dark"] .topbar-title p,[data-theme="dark"] .d-card-sub,[data-theme="dark"] .dc-sub,[data-theme="dark"] .ds-label,[data-theme="dark"] .stat-label,[data-theme="dark"] .text-muted{color:#94a3b8}
[data-theme="dark"] .info-box{background:#334155}
[data-theme="dark"] .info-box .ib-label{color:#94a3b8}
[data-theme="dark"] .info-box .ib-val{color:#f1f5f9}
[data-theme="dark"] .fg input,[data-theme="dark"] .fg select,[data-theme="dark"] .fg textarea,[data-theme="dark"] select,[data-theme="dark"] input[type=text],[data-theme="dark"] input[type=email],[data-theme="dark"] input[type=date],[data-theme="dark"] input[type=tel],[data-theme="dark"] input[type=number],[data-theme="dark"] input[type=time],[data-theme="dark"] input[type=password]{background:#334155;border-color:rgba(255,255,255,.1);color:#f1f5f9}
[data-theme="dark"] .btn-secondary{background:#334155;color:#e2e8f0;border-color:rgba(255,255,255,.12)}
[data-theme="dark"] .prog-track{background:#334155}
[data-theme="dark"] .pt-profile-card{background:linear-gradient(135deg,#020617,#6d28d9)}
[data-theme="dark"] .pt-mini{background:#334155}
[data-theme="dark"] .pt-mini:hover{border-color:#6d28d9;background:#3f4f63}
[data-theme="dark"] .pt-row,.sched-item,[data-theme="dark"] .at-item,.queue-item{border-color:rgba(255,255,255,.06)}
[data-theme="dark"] .at-item:hover,[data-theme="dark"] .sched-item:hover{background:#334155}
[data-theme="dark"] .alert-success{background:rgba(16,185,129,.12);color:#6ee7b7}
[data-theme="dark"] .alert-error{background:rgba(239,68,68,.12);color:#fca5a5}
[data-theme="dark"] .search-bar input{background:#334155;color:#f1f5f9;border-color:rgba(255,255,255,.1)}
[data-theme="dark"] .badge-success{background:rgba(16,185,129,.15);color:#6ee7b7}
[data-theme="dark"] .badge-warning{background:rgba(245,158,11,.15);color:#fcd34d}
[data-theme="dark"] .badge-danger{background:rgba(239,68,68,.15);color:#fca5a5}
[data-theme="dark"] .badge-info{background:rgba(59,130,246,.15);color:#93c5fd}
[data-theme="dark"] .badge-purple{background:rgba(124,58,237,.15);color:#c4b5fd}
[data-theme="dark"] .badge-gray{background:rgba(255,255,255,.08);color:#94a3b8}
</style>
</head>
<body>
<script>
(function(){
  var t = localStorage.getItem('gh_theme') || 'light';
  document.documentElement.setAttribute('data-theme', t);
})();
function toggleTheme() {
  var t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', t);
  localStorage.setItem('gh_theme', t);
  var btn = document.getElementById('themeToggleBtn');
  if (btn) btn.innerHTML = t === 'dark' ? '&#9728;&#65039; Light' : '&#127769; Dark';
}
</script>
<div class="layout">
  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <h2>🏥 SmartCare Hospital</h2>
      <span>Hospital Management</span>
    </div>
    <div class="sidebar-user">
      <div class="user-avatar"><?= $avatar ?></div>
      <div class="user-info">
        <div class="name"><?= htmlspecialchars($fullName) ?></div>
        <div class="role-badge"><?= $badge ?></div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <?php foreach($menus[$role] as $item): ?>
        <?php if(isset($item['section'])): ?>
          <div class="nav-section"><?= $item['section'] ?></div>
        <?php else: ?>
          <a href="<?= $item['url'] ?>" class="nav-item <?= ($activeMenu??'')===$item['id']?'active':'' ?>">
            <span class="icon"><?= $item['icon'] ?></span><?= $item['label'] ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <a href="<?= BASE_URL ?>logout.php" class="btn-logout">🚪 Logout</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <div class="topbar">
      <div class="topbar-title">
        <h2><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h2>
        <p><?= htmlspecialchars($pageSubtitle ?? '') ?></p>
      </div>
      <div class="topbar-actions">
        <div class="search-bar"><input type="text" placeholder="Search..." id="globalSearch"></div>
        <button onclick="toggleTheme()" id="themeToggleBtn" title="Toggle Dark/Light Mode" style="width:38px;height:38px;border-radius:50%;border:1.5px solid var(--border,#e2e8f0);background:var(--bg,#f1f5f9);font-size:17px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s">🌙</button>
        <?php if(isset($topActionBtn)): ?>
          <button class="btn btn-primary" onclick="<?= $topActionBtn ?>">+ Add New</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="content">
