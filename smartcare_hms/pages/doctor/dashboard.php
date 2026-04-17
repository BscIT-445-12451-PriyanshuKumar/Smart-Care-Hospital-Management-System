<?php
require_once '../../includes/config.php';
// dark mode applied via body class
requireRole('doctor');
$db    = getDB();
$docId = $_SESSION['doctor_db_id'] ?? 0; // Define first — used in POST handler below

// Handle doctor reply submission
if(isset($_POST['reply_feedback']) && isset($_POST['feedback_id']) && isset($_POST['reply_text'])) {
  $fid   = intval($_POST['feedback_id']);
  $reply = $db->real_escape_string(trim($_POST['reply_text']));
  if($reply && $fid && $docId) {
    $db->query("UPDATE feedback SET response='$reply', status='replied' WHERE id=$fid AND doctor_id=$docId");
  }
  header('Location: '.$_SERVER['PHP_SELF'].'#doc-feedback');
  exit;
}

$pageTitle    = 'My Dashboard';
$pageSubtitle = 'Good ' . (date('H')<12?'Morning':(date('H')<17?'Afternoon':'Evening')) . ', ' . $_SESSION['full_name'];
$activeMenu   = 'dashboard';
$docSpec      = $_SESSION['doctor_spec']  ?? 'Doctor';
$docDept      = $_SESSION['doctor_dept']  ?? 'General';

$todayAppts     = $db->query("SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$docId AND appointment_date=CURDATE()")->fetch_assoc()['c'];
$completedToday = $db->query("SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$docId AND appointment_date=CURDATE() AND status='Completed'")->fetch_assoc()['c'];
$waitingNow     = $db->query("SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$docId AND appointment_date=CURDATE() AND status IN ('Waiting','Confirmed')")->fetch_assoc()['c'];
$myPatients     = $db->query("SELECT COUNT(*) as c FROM patients WHERE assigned_doctor=$docId")->fetch_assoc()['c'];
$criticalPts    = $db->query("SELECT COUNT(*) as c FROM patients WHERE assigned_doctor=$docId AND status='Critical'")->fetch_assoc()['c'];
$totalRx        = $db->query("SELECT COUNT(*) as c FROM prescriptions WHERE doctor_id=$docId")->fetch_assoc()['c'];
$pendingReports = $db->query("SELECT COUNT(*) as c FROM lab_reports WHERE doctor_id=$docId AND status='Pending'")->fetch_assoc()['c'];
$weekAppts      = $db->query("SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$docId AND appointment_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 7 DAY) AND CURDATE()")->fetch_assoc()['c'];

$schedule = $db->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid, p.phone, p.blood_group FROM appointments a JOIN patients p ON a.patient_id=p.id WHERE a.doctor_id=$docId AND a.appointment_date=CURDATE() ORDER BY a.appointment_time ASC LIMIT 10");
$recentPatients = $db->query("SELECT p.id, p.patient_id, CONCAT(p.first_name,' ',p.last_name) as name, p.department, p.status, p.blood_group, p.dob FROM patients p WHERE p.assigned_doctor=$docId ORDER BY p.id DESC LIMIT 6");
$pendingLabsList= $db->query("SELECT r.report_id, r.test_name, r.report_date, CONCAT(p.first_name,' ',p.last_name) as pname FROM lab_reports r JOIN patients p ON r.patient_id=p.id WHERE r.doctor_id=$docId AND r.status='Pending' ORDER BY r.id DESC LIMIT 4");
$myFeedbacks    = $db->query("SELECT f.*, CONCAT(p.first_name,' ',p.last_name) as pname FROM feedback f JOIN patients p ON f.patient_id=p.id WHERE f.doctor_id=$docId ORDER BY f.id DESC LIMIT 6");
$totalFeedback  = $db->query("SELECT COUNT(*) as c FROM feedback WHERE doctor_id=$docId")->fetch_assoc()['c'];
$avgRating      = $db->query("SELECT ROUND(AVG(rating),1) as r FROM feedback WHERE doctor_id=$docId")->fetch_assoc()['r'] ?? 0;
$newFeedback    = $db->query("SELECT COUNT(*) as c FROM feedback WHERE doctor_id=$docId AND status='unread'")->fetch_assoc()['c'];

include '../../includes/header.php';
?>
<script>(function(){if(localStorage.getItem('ghms-mode')==='dark')document.body.classList.add('dark');})()</script>
<?php
?>

<style>
.doc-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.doc-stat{background:white;border-radius:14px;padding:18px 20px;box-shadow:0 2px 10px rgba(76,29,149,.07);transition:transform .2s;overflow:hidden;position:relative}
.doc-stat:hover{transform:translateY(-3px)}
.doc-stat::after{content:attr(data-icon);position:absolute;right:12px;top:12px;font-size:30px;opacity:.1}
.doc-stat .dv{font-size:28px;font-weight:800;color:#0f172a;line-height:1}
.doc-stat .dl{font-size:12px;color:#64748b;margin-top:5px;font-weight:500}
.doc-stat .dt{font-size:11px;margin-top:7px;font-weight:600}
.doc-stat.s1{border-top:3px solid #4c1d95}.doc-stat.s2{border-top:3px solid #6d28d9}
.doc-stat.s3{border-top:3px solid #7c3aed}.doc-stat.s4{border-top:3px solid #f59e0b}
.doc-stat.s5{border-top:3px solid #dc2626}.doc-stat.s6{border-top:3px solid #059669}
.doc-stat.s7{border-top:3px solid #7c3aed}.doc-stat.s8{border-top:3px solid #be185d}

.dash-row{display:grid;grid-template-columns:1.3fr 1fr;gap:20px;margin-bottom:20px}
.dash-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:20px}
.dc{background:white;border-radius:14px;padding:20px;box-shadow:0 2px 10px rgba(76,29,149,.07)}
.dc-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.dc-title{font-size:15px;font-weight:700;color:#0f172a}
.dc-sub{font-size:11px;color:#94a3b8;margin-top:2px}

/* Schedule */
.sched-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;transition:all .15s}
.sched-item:last-child{border-bottom:none}
.sched-item:hover{background:#fafafa;margin:0 -20px;padding:10px 20px;border-radius:8px}
.sched-time{width:58px;font-size:11px;font-weight:700;color:#64748b;flex-shrink:0}
.sched-avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#4c1d95,#6d28d9);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;flex-shrink:0}
.sched-info{flex:1}
.sched-name{font-size:13px;font-weight:600;color:#0f172a}
.sched-sub{font-size:11px;color:#94a3b8;margin-top:1px}
.sched-action{display:flex;gap:6px}

/* Patient cards small */
.pt-mini-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.pt-mini{background:#f8fafc;border-radius:12px;padding:14px;border:1.5px solid transparent;cursor:pointer;transition:all .2s}
.pt-mini:hover{border-color:#6d28d9;background:#f0fdfa}
.pt-mini .pm-name{font-size:13px;font-weight:700;color:#0f172a;margin-bottom:4px}
.pt-mini .pm-info{font-size:11px;color:#94a3b8}
.pt-mini .pm-badge{margin-top:8px}

/* Progress ring */
.ring-wrap{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:10px 0}
.ring-val{font-size:28px;font-weight:800;color:#0f172a;margin-top:8px;text-align:center}
.ring-label{font-size:12px;color:#94a3b8;text-align:center}

/* Lab pending */
.lab-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9}
.lab-item:last-child{border-bottom:none}
.lab-icon{width:34px;height:34px;background:#fef9c3;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.lab-name{font-size:13px;font-weight:600;color:#0f172a}
.lab-sub{font-size:11px;color:#94a3b8;margin-top:1px}

.badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.b-success{background:#d1fae5;color:#065f46}.b-warning{background:#fef3c7;color:#92400e}
.b-danger{background:#fee2e2;color:#991b1b}.b-info{background:#dbeafe;color:#1e40af}
.b-purple{background:#ede9fe;color:#5b21b6}.b-gray{background:#f3f4f6;color:#374151}
</style>

<!-- Doctor Profile Banner -->
<div style="background:linear-gradient(135deg,#4c1d95,#6d28d9);border-radius:16px;padding:24px 28px;margin-bottom:22px;display:flex;align-items:center;gap:20px;color:white">
  <div style="width:64px;height:64px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;border:3px solid rgba(255,255,255,.3)">
    <?=strtoupper(substr($_SESSION['full_name'],0,1))?>
  </div>
  <div style="flex:1">
    <div style="font-size:20px;font-weight:700"><?=htmlspecialchars($_SESSION['full_name'])?></div>
    <div style="font-size:13px;opacity:.8;margin-top:3px"><?=htmlspecialchars($docSpec)?> &nbsp;·&nbsp; <?=htmlspecialchars($docDept)?> Department</div>
  </div>
  <div style="display:flex;gap:16px">
    <div style="text-align:center;background:rgba(255,255,255,.1);border-radius:12px;padding:12px 20px">
      <div style="font-size:22px;font-weight:800"><?=$todayAppts?></div>
      <div style="font-size:11px;opacity:.7;margin-top:2px">Today</div>
    </div>
    <div style="text-align:center;background:rgba(255,255,255,.1);border-radius:12px;padding:12px 20px">
      <div style="font-size:22px;font-weight:800"><?=$myPatients?></div>
      <div style="font-size:11px;opacity:.7;margin-top:2px">Patients</div>
    </div>
    <div style="text-align:center;background:rgba(255,255,255,.1);border-radius:12px;padding:12px 20px">
      <div style="font-size:22px;font-weight:800"><?=$weekAppts?></div>
      <div style="font-size:11px;opacity:.7;margin-top:2px">This Week</div>
    </div>
  </div>
</div>

<!-- Stats Row -->
<div class="doc-stats">
  <div class="doc-stat s1" data-icon="📅"><div class="dv" data-target="<?=$todayAppts?>">0</div><div class="dl">Today's Appointments</div><div class="dt" style="color:#4c1d95"><?=$completedToday?> completed</div></div>
  <div class="doc-stat s2" data-icon="⏳"><div class="dv" data-target="<?=$waitingNow?>">0</div><div class="dl">Waiting Now</div><div class="dt" style="color:#6d28d9">In queue</div></div>
  <div class="doc-stat s3" data-icon="👥"><div class="dv" data-target="<?=$myPatients?>">0</div><div class="dl">My Patients</div><div class="dt" style="color:#7c3aed">Assigned to me</div></div>
  <div class="doc-stat s5" data-icon="🚨"><div class="dv" data-target="<?=$criticalPts?>">0</div><div class="dl">Critical Cases</div><div class="dt" style="color:<?=$criticalPts>0?'#dc2626':'#059669'?>"><?=$criticalPts>0?'Needs attention':'All stable'?></div></div>
  <div class="doc-stat s6" data-icon="💊"><div class="dv" data-target="<?=$totalRx?>">0</div><div class="dl">Prescriptions</div><div class="dt" style="color:#059669">Total written</div></div>
  <div class="doc-stat s7" data-icon="🧪"><div class="dv" data-target="<?=$pendingReports?>">0</div><div class="dl">Pending Reports</div><div class="dt" style="color:#7c3aed">Awaiting review</div></div>
  <div class="doc-stat s4" data-icon="📊"><div class="dv" data-target="<?=$weekAppts?>">0</div><div class="dl">This Week</div><div class="dt" style="color:#f59e0b">Appointments</div></div>
  <div class="doc-stat s8" data-icon="✅"><div class="dv" data-target="<?=$completedToday?>">0</div><div class="dl">Done Today</div><div class="dt" style="color:#be185d">Consultations</div></div>
</div>

<!-- Schedule + Patients -->
<div class="dash-row">
  <div class="dc">
    <div class="dc-head">
      <div><div class="dc-title">📅 Today's Schedule</div><div class="dc-sub"><?=date('l, d M Y')?></div></div>
      <a href="<?=BASE_URL?>pages/doctor/appointments.php?filter=today" class="btn btn-secondary btn-sm">Full Schedule →</a>
    </div>
    <?php if($schedule->num_rows===0): ?>
    <div style="text-align:center;padding:36px;color:#94a3b8">
      <div style="font-size:36px;margin-bottom:8px">📅</div>No appointments today
    </div>
    <?php else: while($a=$schedule->fetch_assoc()):
      $stMap=['Pending'=>'b-warning','Confirmed'=>'b-success','Waiting'=>'b-warning','In Progress'=>'b-purple','Completed'=>'b-info','Cancelled'=>'b-gray'];
      $h=intval(explode(':',$a['appointment_time'])[0]??9);
      $t=($h%12?:12).':'.explode(':',$a['appointment_time'])[1].' '.($h<12?'AM':'PM');
    ?>
    <div class="sched-item">
      <div class="sched-time"><?=$t?></div>
      <div class="sched-avatar"><?=strtoupper(substr($a['pname'],0,1))?></div>
      <div class="sched-info">
        <div class="sched-name"><?=htmlspecialchars($a['pname'])?></div>
        <div class="sched-sub"><?=$a['pid']?> &nbsp;·&nbsp; <?=$a['type']?> <?=$a['blood_group']?'&nbsp;·&nbsp; 🩸'.$a['blood_group']:''?></div>
      </div>
      <div class="sched-action">
        <span class="badge <?=$stMap[$a['status']]??'b-gray'?>"><?=$a['status']?></span>
        <?php if(!in_array($a['status'],['Completed','Cancelled'])): ?>
        <a href="<?=BASE_URL?>pages/doctor/prescriptions.php?pid=<?=$a['patient_id']?>" class="btn btn-sm btn-primary" style="padding:4px 10px;font-size:11px">💊 Rx</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endwhile; endif; ?>
  </div>

  <div style="display:flex;flex-direction:column;gap:20px">
    <!-- Pending Lab Reports -->
    <div class="dc">
      <div class="dc-head">
        <div><div class="dc-title">🧪 Pending Reports</div></div>
        <a href="<?=BASE_URL?>pages/doctor/reports.php" class="btn btn-secondary btn-sm">View All</a>
      </div>
      <?php if($pendingLabsList->num_rows===0): ?>
      <div style="text-align:center;padding:16px;color:#94a3b8;font-size:13px">✅ All reports reviewed</div>
      <?php else: while($l=$pendingLabsList->fetch_assoc()): ?>
      <div class="lab-item">
        <div class="lab-icon">🧪</div>
        <div>
          <div class="lab-name"><?=htmlspecialchars($l['test_name'])?></div>
          <div class="lab-sub"><?=htmlspecialchars($l['pname'])?> &nbsp;·&nbsp; <?=date('d M',strtotime($l['report_date']))?></div>
        </div>
        <span class="badge b-warning" style="margin-left:auto">Pending</span>
      </div>
      <?php endwhile; endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="dc">
      <div class="dc-title" style="margin-bottom:14px">⚡ Quick Actions</div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <a href="<?=BASE_URL?>pages/doctor/prescriptions.php" style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#f8fafc;border-radius:10px;text-decoration:none;color:#0f172a;font-size:13px;font-weight:600;transition:background .2s" onmouseover="this.style.background='#eff8ff'" onmouseout="this.style.background='#f8fafc'"><span>💊</span> Write Prescription</a>
        <a href="<?=BASE_URL?>pages/doctor/patients.php" style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#f8fafc;border-radius:10px;text-decoration:none;color:#0f172a;font-size:13px;font-weight:600;transition:background .2s" onmouseover="this.style.background='#eff8ff'" onmouseout="this.style.background='#f8fafc'"><span>👥</span> View My Patients</a>
        <a href="<?=BASE_URL?>pages/doctor/reports.php" style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#f8fafc;border-radius:10px;text-decoration:none;color:#0f172a;font-size:13px;font-weight:600;transition:background .2s" onmouseover="this.style.background='#eff8ff'" onmouseout="this.style.background='#f8fafc'"><span>🧪</span> Add Lab Report</a>
      </div>
    </div>
  </div>
</div>

<!-- My Patients Mini Grid -->
<div class="dc">
  <div class="dc-head">
    <div><div class="dc-title">👥 My Patients</div><div class="dc-sub">Recently assigned</div></div>
    <a href="<?=BASE_URL?>pages/doctor/patients.php" class="btn btn-secondary btn-sm">View All →</a>
  </div>
  <div class="pt-mini-grid">
    <?php while($p=$recentPatients->fetch_assoc()):
      $age=$p['dob']?date_diff(date_create($p['dob']),date_create('today'))->y:'?';
      $stCol=['OPD'=>'b-info','Admitted'=>'b-success','Discharged'=>'b-warning','Critical'=>'b-danger','Emergency'=>'b-danger'];
    ?>
    <div class="pt-mini" onclick="window.location='<?=BASE_URL?>pages/doctor/prescriptions.php?pid=<?=$p['id']?>'">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
        <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#4c1d95,#6d28d9);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:14px;flex-shrink:0"><?=strtoupper(substr($p['name'],0,1))?></div>
        <div>
          <div class="pm-name"><?=htmlspecialchars($p['name'])?></div>
          <div class="pm-info"><?=$p['patient_id']?> &nbsp;·&nbsp; Age <?=$age?><?=$p['blood_group']?' &nbsp;·&nbsp; 🩸'.$p['blood_group']:''?></div>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center">
        <span style="font-size:12px;color:#64748b"><?=htmlspecialchars($p['department']??'General')?></span>
        <span class="badge <?=$stCol[$p['status']]??'b-gray'?>"><?=$p['status']?></span>
      </div>
    </div>
    <?php endwhile; ?>
    <?php if($recentPatients->num_rows===0): ?>
    <div style="grid-column:span 2;text-align:center;padding:36px;color:#94a3b8">
      <div style="font-size:36px;margin-bottom:8px">👥</div>No patients assigned yet
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ═══ MERI FEEDBACK (Doctor View) ═══ -->

<!-- feedback reply handled at top -->

<style>
/* ── FEEDBACK SECTION ── */
.fb-section {
  margin-top: 20px;
  background: #1e2a3a;
  border-radius: 16px;
  padding: 24px;
  border: 1px solid rgba(255,255,255,.07);
}
.dark .fb-section,
body.dark .fb-section {
  background: #1a2332;
  border-color: rgba(255,255,255,.08);
}
/* Light mode override */
body:not(.dark) .fb-section {
  background: #ffffff;
  border: 1.5px solid #e2e8f0;
  box-shadow: 0 2px 12px rgba(76,29,149,.08);
}

.fb-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}
.fb-title {
  font-size: 16px;
  font-weight: 700;
  color: #ffffff;
}
body:not(.dark) .fb-title { color: #0f172a; }

.fb-sub {
  font-size: 12px;
  color: rgba(255,255,255,.45);
  margin-top: 3px;
}
body:not(.dark) .fb-sub { color: #64748b; }

.fb-avg-badge {
  background: linear-gradient(135deg, #6d28d9, #7c3aed);
  color: white;
  border-radius: 14px;
  padding: 10px 18px;
  text-align: center;
  box-shadow: 0 4px 14px rgba(109,40,217,.35);
}
.fb-avg-badge .val { font-size: 22px; font-weight: 800; line-height: 1; }
.fb-avg-badge .lbl { font-size: 10px; opacity: .8; margin-top: 2px; }

/* Rating bars */
.fb-bars {
  display: flex;
  gap: 8px;
  margin-bottom: 22px;
  flex-wrap: wrap;
}
.fb-bar-item {
  flex: 1;
  min-width: 90px;
  background: rgba(255,255,255,.06);
  border-radius: 10px;
  padding: 10px 12px;
  border: 1px solid rgba(255,255,255,.1);
}
body:not(.dark) .fb-bar-item {
  background: #f8fafc;
  border-color: #e2e8f0;
}
.fb-bar-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 7px;
}
.fb-bar-star { font-size: 12px; font-weight: 700; }
.fb-bar-cnt { font-size: 11px; color: rgba(255,255,255,.4); }
body:not(.dark) .fb-bar-cnt { color: #94a3b8; }
.fb-bar-track {
  background: rgba(255,255,255,.1);
  border-radius: 20px;
  height: 6px;
  overflow: hidden;
}
body:not(.dark) .fb-bar-track { background: #e5e7eb; }
.fb-bar-fill { height: 100%; border-radius: 20px; transition: width .6s ease; }

/* Feedback cards */
.fb-cards { display: flex; flex-direction: column; gap: 14px; }
.fb-card {
  background: rgba(255,255,255,.05);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 14px;
  padding: 16px 18px;
  position: relative;
  transition: all .2s;
}
.fb-card:hover {
  background: rgba(255,255,255,.08);
  transform: translateY(-1px);
}
body:not(.dark) .fb-card {
  background: #f8fafc;
  border-color: #e2e8f0;
}
body:not(.dark) .fb-card:hover {
  background: #f0fdfa;
  border-color: #6d28d9;
}
.fb-card.has-new {
  border-color: #6d28d9;
  background: rgba(109,40,217,.08);
}
body:not(.dark) .fb-card.has-new {
  background: rgba(109,40,217,.05);
}

.fb-card-top {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}
.fb-avatar {
  width: 40px; height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, #4c1d95, #6d28d9);
  display: flex; align-items: center; justify-content: center;
  color: white; font-weight: 700; font-size: 15px;
  flex-shrink: 0;
}
.fb-pname { font-size: 14px; font-weight: 700; color: #fff; }
body:not(.dark) .fb-pname { color: #0f172a; }
.fb-meta { font-size: 11px; color: rgba(255,255,255,.4); margin-top: 2px; }
body:not(.dark) .fb-meta { color: #94a3b8; }
.fb-stars { display: flex; gap: 2px; margin-left: auto; }
.fb-star-on  { color: #f59e0b; font-size: 17px; }
.fb-star-off { color: rgba(255,255,255,.2); font-size: 17px; }
body:not(.dark) .fb-star-off { color: #d1d5db; }

.fb-msg {
  font-size: 13px;
  line-height: 1.65;
  padding: 10px 14px;
  background: rgba(0,0,0,.18);
  border-radius: 10px;
  border-left: 3px solid #ccc;
  color: rgba(255,255,255,.85);
  margin-bottom: 10px;
}
body:not(.dark) .fb-msg {
  background: white;
  color: #334155;
  border-color: #94a3b8;
}

/* Doctor's reply block */
.fb-reply-block {
  margin-top: 10px;
  padding: 12px 14px;
  background: rgba(109,40,217,.12);
  border-radius: 10px;
  border-left: 3px solid #6d28d9;
}
.fb-reply-label {
  font-size: 11px;
  font-weight: 700;
  color: #6d28d9;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  gap: 5px;
}
.fb-reply-text {
  font-size: 13px;
  color: rgba(255,255,255,.8);
  line-height: 1.6;
}
body:not(.dark) .fb-reply-text { color: #0f4c4c; }

/* Reply form */
.fb-reply-form {
  margin-top: 12px;
  display: none;
}
.fb-reply-form.open { display: block; }
.fb-reply-form textarea {
  width: 100%;
  background: rgba(255,255,255,.07);
  border: 1.5px solid rgba(255,255,255,.15);
  border-radius: 10px;
  padding: 10px 14px;
  color: #fff;
  font-size: 13px;
  font-family: 'DM Sans', sans-serif;
  resize: vertical;
  min-height: 80px;
  outline: none;
  transition: border-color .2s;
}
body:not(.dark) .fb-reply-form textarea {
  background: white;
  border-color: #d1d5db;
  color: #0f172a;
}
.fb-reply-form textarea:focus {
  border-color: #6d28d9;
}
.fb-reply-form textarea::placeholder { color: rgba(255,255,255,.3); }
body:not(.dark) .fb-reply-form textarea::placeholder { color: #94a3b8; }
.fb-reply-actions {
  display: flex;
  gap: 8px;
  margin-top: 8px;
  justify-content: flex-end;
}
.btn-reply-submit {
  background: linear-gradient(135deg, #6d28d9, #7c3aed);
  color: white;
  border: none;
  border-radius: 8px;
  padding: 8px 18px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
  transition: opacity .2s;
}
.btn-reply-submit:hover { opacity: .88; }
.btn-reply-cancel {
  background: rgba(255,255,255,.08);
  color: rgba(255,255,255,.7);
  border: 1px solid rgba(255,255,255,.15);
  border-radius: 8px;
  padding: 8px 14px;
  font-size: 13px;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
}
body:not(.dark) .btn-reply-cancel {
  background: #f1f5f9;
  color: #475569;
  border-color: #e2e8f0;
}
.btn-reply-cancel:hover { background: rgba(255,255,255,.14); }

.btn-open-reply {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(109,40,217,.15);
  color: #6d28d9;
  border: 1px solid rgba(109,40,217,.3);
  border-radius: 8px;
  padding: 6px 14px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
  transition: all .2s;
  margin-top: 8px;
}
.btn-open-reply:hover {
  background: rgba(109,40,217,.25);
}
.fb-new-tag {
  position: absolute;
  top: 12px;
  right: 14px;
  background: #6d28d9;
  color: white;
  font-size: 10px;
  font-weight: 700;
  padding: 2px 9px;
  border-radius: 20px;
  letter-spacing: .5px;
}
</style>

<div class="fb-section" id="doc-feedback">
  <div class="fb-header">
    <div>
      <div class="fb-title">⭐ Meri Patient Feedback</div>
      <div class="fb-sub">Marizaan ne aapke baare mein kya kaha</div>
    </div>
    <div style="display:flex;align-items:center;gap:10px">
      <?php if($newFeedback > 0): ?>
      <span style="background:#ef4444;color:white;font-size:12px;font-weight:700;padding:5px 13px;border-radius:20px">🔔 <?=$newFeedback?> Naya</span>
      <?php endif; ?>
      <div class="fb-avg-badge">
        <div class="val"><?=$avgRating ?: '—'?></div>
        <div class="lbl">Avg Rating</div>
      </div>
    </div>
  </div>

  <?php if($totalFeedback === 0): ?>
  <div style="text-align:center;padding:40px 20px">
    <div style="font-size:42px;margin-bottom:10px">💬</div>
    <div style="font-size:14px;font-weight:600;color:rgba(255,255,255,.6)">Abhi tak koi feedback nahi mili</div>
    <div style="font-size:12px;margin-top:4px;color:rgba(255,255,255,.3)">Jab patient feedback dega, yahan dikhega</div>
  </div>
  <?php else: ?>

  <!-- Rating Summary Bars -->
  <div class="fb-bars">
    <?php
    for($star=5; $star>=1; $star--) {
      $cnt = $db->query("SELECT COUNT(*) as c FROM feedback WHERE doctor_id=$docId AND rating=$star")->fetch_assoc()['c'];
      $pct = $totalFeedback > 0 ? round(($cnt/$totalFeedback)*100) : 0;
      $col = $star>=4 ? '#6d28d9' : ($star>=3 ? '#f59e0b' : '#ef4444');
    ?>
    <div class="fb-bar-item">
      <div class="fb-bar-top">
        <span class="fb-bar-star" style="color:<?=$col?>"><?=$star?>★</span>
        <span class="fb-bar-cnt"><?=$cnt?></span>
      </div>
      <div class="fb-bar-track">
        <div class="fb-bar-fill" style="width:<?=$pct?>%;background:<?=$col?>"></div>
      </div>
    </div>
    <?php } ?>
  </div>

  <!-- Feedback Cards with Reply -->
  <div class="fb-cards">
    <?php $myFeedbacks->data_seek(0); while($f=$myFeedbacks->fetch_assoc()):
      $rCol = $f['rating']>=4 ? '#6d28d9' : ($f['rating']>=3 ? '#f59e0b' : '#ef4444');
      $isNew = ($f['status'] === 'new' || $f['status'] === 'unread');
      $hasReply = !empty($f['response']);
    ?>
    <div class="fb-card <?=$isNew ? 'has-new' : ''?>">
      <?php if($isNew): ?>
      <div class="fb-new-tag">NAYA</div>
      <?php endif; ?>

      <div class="fb-card-top">
        <div class="fb-avatar"><?=strtoupper(substr($f['pname'],0,1))?></div>
        <div style="flex:1">
          <div class="fb-pname"><?=htmlspecialchars($f['pname'])?></div>
          <div class="fb-meta"><?=htmlspecialchars($f['category'])?> &nbsp;·&nbsp; <?=date('d M Y',strtotime($f['created_at']))?></div>
        </div>
        <div class="fb-stars">
          <?php for($i=1;$i<=5;$i++): ?>
          <span class="<?=$i<=$f['rating']?'fb-star-on':'fb-star-off'?>">★</span>
          <?php endfor; ?>
        </div>
      </div>

      <?php if($f['message']): ?>
      <div class="fb-msg" style="border-left-color:<?=$rCol?>"><?=htmlspecialchars($f['message'])?></div>
      <?php endif; ?>

      <?php if($hasReply): ?>
      <!-- Existing reply -->
      <div class="fb-reply-block">
        <div class="fb-reply-label">💬 Aapka Jawab</div>
        <div class="fb-reply-text"><?=htmlspecialchars($f['response'])?></div>
      </div>
      <button class="btn-open-reply" onclick="toggleReplyEdit(<?=$f['id']?>)">✏️ Edit Reply</button>
      <?php else: ?>
      <button class="btn-open-reply" onclick="toggleReply(<?=$f['id']?>)">↩️ Reply Karen</button>
      <?php endif; ?>

      <!-- Reply Form -->
      <div class="fb-reply-form" id="reply-form-<?=$f['id']?>">
        <form method="POST" action="#doc-feedback">
          <input type="hidden" name="feedback_id" value="<?=$f['id']?>">
          <input type="hidden" name="reply_feedback" value="1">
          <textarea name="reply_text" placeholder="Patient ko jawab dein..." rows="3"><?=htmlspecialchars($f['response'] ?? '')?></textarea>
          <div class="fb-reply-actions">
            <button type="button" class="btn-reply-cancel" onclick="closeReply(<?=$f['id']?>)">Raho</button>
            <button type="submit" class="btn-reply-submit">✅ Bhejo</button>
          </div>
        </form>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <?php if($totalFeedback > 6): ?>
  <div style="text-align:center;margin-top:16px">
    <span style="font-size:12px;color:rgba(255,255,255,.3)">Sirf 6 dikhaye ja rahe hain · Total: <?=$totalFeedback?></span>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<script>
function toggleReply(id) {
  var form = document.getElementById('reply-form-' + id);
  form.classList.toggle('open');
  if(form.classList.contains('open')) form.querySelector('textarea').focus();
}
function toggleReplyEdit(id) {
  var form = document.getElementById('reply-form-' + id);
  form.classList.toggle('open');
  if(form.classList.contains('open')) form.querySelector('textarea').focus();
}
function closeReply(id) {
  document.getElementById('reply-form-' + id).classList.remove('open');
}
</script>

<script>
window.addEventListener('load', function() {
    document.querySelectorAll('[data-target]').forEach(function(el) {
        var target = parseInt(el.getAttribute('data-target')) || 0;
        if (target === 0) return;
        var start = 0, duration = 1000, step = 16;
        var increment = target / (duration / step);
        var timer = setInterval(function() {
            start += increment;
            if (start >= target) { start = target; clearInterval(timer); }
            el.textContent = Math.floor(start);
        }, step);
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
