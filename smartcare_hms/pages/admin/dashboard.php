<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();
$pageTitle='Dashboard'; $pageSubtitle='Welcome back, '.$_SESSION['full_name']; $activeMenu='dashboard';

$totalPatients  = $db->query("SELECT COUNT(*) as c FROM patients")->fetch_assoc()['c'];
$totalDoctors   = $db->query("SELECT COUNT(*) as c FROM doctors WHERE status='active'")->fetch_assoc()['c'];
$todayAppts     = $db->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE()")->fetch_assoc()['c'];
$admittedPts    = $db->query("SELECT COUNT(*) as c FROM patients WHERE status='Admitted'")->fetch_assoc()['c'];
$criticalPts    = $db->query("SELECT COUNT(*) as c FROM patients WHERE status='Critical'")->fetch_assoc()['c'];
$monthRevenue   = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE MONTH(bill_date)=MONTH(CURDATE()) AND status='Paid'")->fetch_assoc()['t'];
$pendingBills   = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE status='Pending'")->fetch_assoc()['t'];
$completedToday = $db->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE() AND status='Completed'")->fetch_assoc()['c'];
$totalStaff     = $db->query("SELECT COUNT(*) as c FROM staff WHERE status='active'")->fetch_assoc()['c'];

$recentPts      = $db->query("SELECT p.patient_id,CONCAT(p.first_name,' ',p.last_name) as name,p.department,p.status,d.full_name as dname,p.created_at FROM patients p LEFT JOIN doctors d ON p.assigned_doctor=d.id ORDER BY p.created_at DESC LIMIT 8");
$todayList      = $db->query("SELECT a.appointment_time,a.type,a.status,a.token_no,CONCAT(p.first_name,' ',p.last_name) as pname,d.full_name as dname FROM appointments a JOIN patients p ON a.patient_id=p.id JOIN doctors d ON a.doctor_id=d.id WHERE a.appointment_date=CURDATE() ORDER BY a.appointment_time ASC LIMIT 8");

$deptQ = $db->query("SELECT department,COUNT(*) as cnt FROM patients GROUP BY department ORDER BY cnt DESC LIMIT 7");
$deptData=[]; $maxCnt=1;
while($r=$deptQ->fetch_assoc()){$deptData[]=$r; if($r['cnt']>$maxCnt)$maxCnt=$r['cnt'];}

$statusQ = $db->query("SELECT status,COUNT(*) as cnt FROM patients GROUP BY status ORDER BY cnt DESC");
$statusData=[];
while($r=$statusQ->fetch_assoc()) $statusData[]=$r;

include '../../includes/header.php';
?>

<style>
/* ── THEME VARIABLES ── */
:root{
  --bg:#f0f4f8;--surface:#ffffff;--surface2:#f8fafc;--border:#e2e8f0;
  --text:#0f172a;--text2:#475569;--text3:#94a3b8;
  --p:#4c1d95;--p2:#6d28d9;--accent:#06b6d4;
  --shadow:0 2px 12px rgba(76,29,149,.08);
  --shadow2:0 8px 32px rgba(76,29,149,.14);
  --card-r:18px;
}
body.dark{
  --bg:#0f172a;--surface:#1e293b;--surface2:#0f172a;--border:#334155;
  --text:#f1f5f9;--text2:#94a3b8;--text3:#475569;
  --shadow:0 2px 12px rgba(0,0,0,.3);--shadow2:0 8px 32px rgba(0,0,0,.4);
}
body{background:var(--bg)!important;transition:background .3s,color .3s}
.main,.topbar,.sidebar,.content{transition:background .3s,color .3s,border-color .3s}
body.dark .main{background:var(--bg)}
body.dark .topbar{background:var(--surface);border-color:var(--border)}
body.dark .sidebar{background:#1e293b}
body.dark .topbar-title h2{color:var(--text)}
body.dark .topbar-title p{color:var(--text2)}

/* MODE TOGGLE */
.mode-toggle{width:44px;height:24px;border-radius:12px;background:var(--border);border:none;cursor:pointer;position:relative;transition:background .3s;flex-shrink:0}
.mode-toggle .mt-ball{position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:var(--p);transition:transform .3s,background .3s}
body.dark .mode-toggle{background:#334155}
body.dark .mode-toggle .mt-ball{transform:translateX(20px);background:var(--accent)}
.mode-icon{font-size:15px;margin-right:6px;transition:all .3s}

/* CARD */
.dc{background:var(--surface);border-radius:var(--card-r);padding:22px;box-shadow:var(--shadow);transition:all .3s;border:1px solid transparent}
.dc:hover{box-shadow:var(--shadow2);transform:translateY(-2px);border-color:rgba(109,40,217,.15)}
.dc-head{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:18px}
.dc-title{font-size:15px;font-weight:700;color:var(--text)}
.dc-sub{font-size:11px;color:var(--text3);margin-top:2px}

/* STAT GRID */
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.stat-card{background:var(--surface);border-radius:var(--card-r);padding:20px 22px;box-shadow:var(--shadow);position:relative;overflow:hidden;transition:all .3s;cursor:default;border:1px solid transparent}
.stat-card:hover{transform:translateY(-4px);box-shadow:var(--shadow2);border-color:rgba(109,40,217,.2)}
.stat-card::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,transparent 60%,rgba(109,40,217,.06));pointer-events:none}
.sc-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px}
.sc-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.sc-trend{font-size:11px;font-weight:700;padding:3px 8px;border-radius:20px}
.sc-val{font-size:34px;font-weight:900;color:var(--text);line-height:1;letter-spacing:-1px}
.sc-label{font-size:12px;color:var(--text2);margin-top:5px;font-weight:500}
.sc-bar{height:3px;border-radius:2px;margin-top:14px;background:var(--border);overflow:hidden}
.sc-bar-fill{height:100%;border-radius:2px;transition:width 1.5s cubic-bezier(.34,1.56,.64,1)}

/* LAYOUTS */
.grid-2-1{display:grid;grid-template-columns:1.4fr 1fr;gap:18px;margin-bottom:18px}
.grid-1-1{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:18px}

/* BAR CHART */
.bar-chart{display:flex;align-items:flex-end;gap:8px;height:110px;margin-bottom:8px}
.bc-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:5px;cursor:pointer}
.bc-bar{width:100%;border-radius:8px 8px 0 0;transition:height 1.2s cubic-bezier(.34,1.56,.64,1);position:relative}
.bc-bar:hover{filter:brightness(1.15);transform:scaleX(1.05)}
.bc-val{font-size:11px;font-weight:700;color:var(--text)}
.bc-lbl{font-size:10px;color:var(--text3);text-align:center}

/* DONUT CHART */
.donut-wrap{display:flex;align-items:center;gap:20px}
.donut-legend-item{display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--border);font-size:13px}
.donut-legend-item:last-child{border:none}
.dl-dot{width:10px;height:10px;border-radius:3px;flex-shrink:0}
.dl-label{color:var(--text);font-weight:600;flex:1}
.dl-val{color:var(--text2)}

/* SCHEDULE */
.sched-item{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border);transition:all .15s;border-radius:8px}
.sched-item:last-child{border-bottom:none}
.sched-item:hover{background:var(--surface2);margin:0 -12px;padding:11px 12px}
.si-time{width:55px;font-size:11px;font-weight:700;color:var(--text3);flex-shrink:0}
.si-token{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,var(--p),var(--p2));display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:10px;flex-shrink:0}
.si-name{font-size:13px;font-weight:600;color:var(--text)}
.si-sub{font-size:11px;color:var(--text3);margin-top:1px}

/* PATIENT TABLE */
.pt-table-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);transition:all .15s}
.pt-table-row:last-child{border-bottom:none}
.pt-table-row:hover{background:var(--surface2);margin:0 -12px;padding:10px 12px;border-radius:8px}
.pt-av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--p),var(--p2));display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;flex-shrink:0}
.pt-name{font-size:13px;font-weight:600;color:var(--text)}
.pt-sub{font-size:11px;color:var(--text3)}

/* PROGRESS */
.prog-item{margin-bottom:13px}
.prog-head{display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;color:var(--text2)}
.prog-head b{color:var(--text)}
.prog-track{height:7px;background:var(--border);border-radius:20px;overflow:hidden}
.prog-fill{height:100%;border-radius:20px;transition:width 1.4s cubic-bezier(.34,1.56,.64,1)}

/* BADGE */
.badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600}
.b-success{background:#d1fae5;color:#065f46}.b-warning{background:#fef3c7;color:#92400e}
.b-danger{background:#fee2e2;color:#991b1b}.b-info{background:#dbeafe;color:#1e40af}
.b-purple{background:#ede9fe;color:#5b21b6}.b-gray{background:#f3f4f6;color:#374151}
body.dark .b-success{background:rgba(5,150,105,.2);color:#6ee7b7}
body.dark .b-warning{background:rgba(245,158,11,.2);color:#fcd34d}
body.dark .b-danger{background:rgba(239,68,68,.2);color:#fca5a5}
body.dark .b-info{background:rgba(59,130,246,.2);color:#93c5fd}
body.dark .b-purple{background:rgba(139,92,246,.2);color:#c4b5fd}
body.dark .b-gray{background:rgba(100,116,139,.2);color:#cbd5e1}

/* REVENUE BANNER */
.rev-banner{background:linear-gradient(135deg,var(--p),var(--p2),#7c3aed);border-radius:var(--card-r);padding:24px;color:white;position:relative;overflow:hidden;margin-bottom:18px}
.rev-banner::before{content:'';position:absolute;width:250px;height:250px;border-radius:50%;background:rgba(255,255,255,.06);top:-100px;right:-60px}
.rev-banner::after{content:'';position:absolute;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04);bottom:-70px;right:80px}
.rev-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:0;position:relative;z-index:1}
.rev-item{padding:0 20px;border-right:1px solid rgba(255,255,255,.15)}
.rev-item:first-child{padding-left:0}
.rev-item:last-child{border:none}
.ri-val{font-size:26px;font-weight:900;letter-spacing:-1px;margin-bottom:4px}
.ri-lbl{font-size:11px;opacity:.65;text-transform:uppercase;letter-spacing:.7px}
.ri-trend{font-size:12px;margin-top:6px;opacity:.85;font-weight:600}

/* QUICK ACTIONS */
.qa-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.qa-btn{display:flex;align-items:center;gap:10px;padding:13px 14px;background:var(--surface2);border-radius:12px;text-decoration:none;color:var(--text);font-size:13px;font-weight:600;transition:all .2s;border:1px solid var(--border)}
.qa-btn:hover{background:linear-gradient(135deg,rgba(76,29,149,.08),rgba(109,40,217,.08));border-color:var(--p2);color:var(--p);transform:translateY(-1px)}
.qa-icon{font-size:20px;width:36px;height:36px;border-radius:10px;background:var(--surface);display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid var(--border)}

/* ACTIVITY */
.act-item{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)}
.act-item:last-child{border:none}
.act-dot{width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.act-title{font-size:13px;font-weight:600;color:var(--text);line-height:1.4}
.act-time{font-size:11px;color:var(--text3);margin-top:3px}

@media(max-width:1200px){.stat-grid{grid-template-columns:repeat(2,1fr)}.grid-2-1,.grid-3{grid-template-columns:1fr}}
</style>

<!-- TOPBAR DARK MODE TOGGLE (inject into topbar) -->
<script>
// Inject toggle into topbar immediately
document.addEventListener('DOMContentLoaded', function() {
    var actions = document.querySelector('.topbar-actions');
    if (actions) {
        var wrap = document.createElement('div');
        wrap.style.cssText = 'display:flex;align-items:center;gap:8px';
        wrap.innerHTML = '<span class="mode-icon" id="mode-icon">☀️</span>' +
            '<button class="mode-toggle" onclick="toggleMode()" title="Toggle dark/light mode"><div class="mt-ball"></div></button>';
        actions.insertBefore(wrap, actions.firstChild);
    }
    // Apply saved mode
    if (localStorage.getItem('ghms-mode') === 'dark') {
        document.body.classList.add('dark');
        var ic = document.getElementById('mode-icon');
        if (ic) ic.textContent = '🌙';
    }
});
function toggleMode() {
    var dark = document.body.classList.toggle('dark');
    var ic = document.getElementById('mode-icon');
    if (ic) ic.textContent = dark ? '🌙' : '☀️';
    localStorage.setItem('ghms-mode', dark ? 'dark' : 'light');
}
</script>

<!-- REVENUE BANNER -->
<div class="rev-banner">
  <div class="rev-grid">
    <div class="rev-item">
      <div class="ri-lbl">Monthly Revenue</div>
      <div class="ri-val">₹<?=number_format($monthRevenue,0)?></div>
      <div class="ri-trend">✓ Collected this month</div>
    </div>
    <div class="rev-item">
      <div class="ri-lbl">Pending Bills</div>
      <div class="ri-val">₹<?=number_format($pendingBills,0)?></div>
      <div class="ri-trend"><?=$pendingBills>0?'⚠ Needs collection':'✓ All cleared'?></div>
    </div>
    <div class="rev-item">
      <div class="ri-lbl">Total Patients</div>
      <div class="ri-val"><?=$totalPatients?></div>
      <div class="ri-trend">↑ All registered</div>
    </div>
    <div class="rev-item">
      <div class="ri-lbl">Active Doctors</div>
      <div class="ri-val"><?=$totalDoctors?></div>
      <div class="ri-trend">· All departments</div>
    </div>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stat-grid">
  <?php
  $cards = [
    ['val'=>$todayAppts,'label'=>'Today\'s Appointments','icon'=>'📅','bg'=>'rgba(76,29,149,.1)','color'=>'#4c1d95','trend'=>$completedToday.' completed','up'=>true,'pct'=>$todayAppts>0?round($completedToday/$todayAppts*100):0,'c'=>'#4c1d95'],
    ['val'=>$admittedPts,'label'=>'Admitted Patients','icon'=>'🛏️','bg'=>'rgba(109,40,217,.1)','color'=>'#6d28d9','trend'=>'Currently in wards','up'=>null,'pct'=>$totalPatients>0?round($admittedPts/$totalPatients*100):0,'c'=>'#6d28d9'],
    ['val'=>$criticalPts,'label'=>'Critical Cases','icon'=>'🚨','bg'=>'rgba(220,38,38,.1)','color'=>'#dc2626','trend'=>$criticalPts>0?'⚠ Needs attention':'✓ All stable','up'=>$criticalPts===0,'pct'=>$totalPatients>0?round($criticalPts/$totalPatients*100):0,'c'=>'#dc2626'],
    ['val'=>$totalStaff,'label'=>'Active Staff','icon'=>'👩‍⚕️','bg'=>'rgba(139,92,246,.1)','color'=>'#7c3aed','trend'=>'Non-medical staff','up'=>null,'pct'=>100,'c'=>'#7c3aed'],
    ['val'=>$completedToday,'label'=>'Completed Today','icon'=>'✅','bg'=>'rgba(5,150,105,.1)','color'=>'#059669','trend'=>'Out of '.$todayAppts.' appointments','up'=>true,'pct'=>$todayAppts>0?round($completedToday/$todayAppts*100):0,'c'=>'#059669'],
    ['val'=>$totalDoctors,'label'=>'Active Doctors','icon'=>'🩺','bg'=>'rgba(124,58,237,.1)','color'=>'#7c3aed','trend'=>'All departments','up'=>null,'pct'=>100,'c'=>'#7c3aed'],
    ['val'=>$totalPatients,'label'=>'Total Patients','icon'=>'👥','bg'=>'rgba(76,29,149,.1)','color'=>'#4c1d95','trend'=>'All time registered','up'=>true,'pct'=>100,'c'=>'#4c1d95'],
    ['val'=>$admittedPts+$criticalPts,'label'=>'In Hospital','icon'=>'🏥','bg'=>'rgba(190,24,93,.1)','color'=>'#be185d','trend'=>'Admitted + Critical','up'=>null,'pct'=>$totalPatients>0?round(($admittedPts+$criticalPts)/$totalPatients*100):0,'c'=>'#be185d'],
  ];
  $trendColors=['up'=>['bg'=>'rgba(5,150,105,.12)','txt'=>'#059669'],'down'=>['bg'=>'rgba(220,38,38,.12)','txt'=>'#dc2626'],'null'=>['bg'=>'rgba(100,116,139,.1)','txt'=>'#64748b']];
  foreach($cards as $c):
    $tc=$c['up']===true?$trendColors['up']:($c['up']===false?$trendColors['down']:$trendColors['null']);
  ?>
  <div class="stat-card">
    <div class="sc-top">
      <div class="sc-icon" style="background:<?=$c['bg']?>"><?=$c['icon']?></div>
      <div class="sc-trend" style="background:<?=$tc['bg']?>;color:<?=$tc['txt']?>"><?=$c['up']===true?'↑':($c['up']===false?'↓':'·')?> <?=$c['pct']?>%</div>
    </div>
    <div class="sc-val" data-target="<?=$c['val']?>">0</div>
    <div class="sc-label"><?=$c['label']?></div>
    <div class="sc-bar"><div class="sc-bar-fill" data-width="<?=$c['pct']?>" style="width:0%;background:<?=$c['c']?>"></div></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- MAIN ROW: Dept Chart + Today's Schedule -->
<div class="grid-2-1">
  <div class="dc">
    <div class="dc-head">
      <div><div class="dc-title">📊 Department Overview</div><div class="dc-sub">Patient distribution by department</div></div>
      <a href="<?=BASE_URL?>pages/admin/patients.php" class="btn btn-secondary btn-sm" style="font-size:12px;padding:6px 12px">View All →</a>
    </div>
    <div class="bar-chart">
      <?php
      $cols=['#4c1d95','#6d28d9','#7c3aed','#7c3aed','#dc2626','#d97706','#059669'];
      foreach($deptData as $i=>$d):
        $h=round($d['cnt']/$maxCnt*95);
        $col=$cols[$i%count($cols)];
      ?>
      <div class="bc-col">
        <div class="bc-val"><?=$d['cnt']?></div>
        <div class="bc-bar" data-h="<?=$h?>" style="height:3px;background:<?=$col?>;min-height:3px" title="<?=$d['department']?>: <?=$d['cnt']?>"></div>
        <div class="bc-lbl"><?=htmlspecialchars(substr($d['department']??'Gen',0,6))?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <!-- Progress by status -->
    <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:8px">
      <div class="dc-title" style="margin-bottom:14px;font-size:13px">Patient Status Distribution</div>
      <?php
      $sc=['OPD'=>'#6d28d9','Admitted'=>'#4c1d95','Discharged'=>'#d97706','Critical'=>'#dc2626','Emergency'=>'#be185d','IPD'=>'#7c3aed'];
      foreach($statusData as $s):
        $pct2=$totalPatients>0?round($s['cnt']/$totalPatients*100):0;
        $co=$sc[$s['status']]??'#94a3b8';
      ?>
      <div class="prog-item">
        <div class="prog-head"><b><?=$s['status']?></b><span><?=$s['cnt']?> &nbsp;(<?=$pct2?>%)</span></div>
        <div class="prog-track"><div class="prog-fill" data-width="<?=$pct2?>" style="width:0%;background:<?=$co?>"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Today Schedule -->
  <div class="dc">
    <div class="dc-head">
      <div><div class="dc-title">📅 Today's Schedule</div><div class="dc-sub"><?=date('D, d M Y')?></div></div>
      <a href="<?=BASE_URL?>pages/admin/appointments.php?filter=today" class="btn btn-secondary btn-sm" style="font-size:12px;padding:6px 12px">Full →</a>
    </div>
    <?php if($todayList->num_rows===0): ?>
    <div style="text-align:center;padding:30px;color:var(--text3)"><div style="font-size:34px;margin-bottom:8px">📅</div>No appointments today</div>
    <?php else: while($a=$todayList->fetch_assoc()):
      $stMap=['Pending'=>'b-warning','Confirmed'=>'b-success','Waiting'=>'b-warning','In Progress'=>'b-purple','Completed'=>'b-info','Cancelled'=>'b-gray'];
      $h=intval(substr($a['appointment_time'],0,2));
      $t=($h%12?:12).':'.substr($a['appointment_time'],3,2).' '.($h<12?'AM':'PM');
    ?>
    <div class="sched-item">
      <div class="si-time"><?=$t?></div>
      <div class="si-token">T<?=$a['token_no']?></div>
      <div style="flex:1">
        <div class="si-name"><?=htmlspecialchars($a['pname'])?></div>
        <div class="si-sub"><?=htmlspecialchars($a['dname'])?> · <?=$a['type']?></div>
      </div>
      <span class="badge <?=$stMap[$a['status']]??'b-gray'?>"><?=$a['status']?></span>
    </div>
    <?php endwhile; endif; ?>
  </div>
</div>

<!-- ROW 2: Recent Patients + Quick Actions -->
<div class="grid-1-1">
  <!-- Recent Patients -->
  <div class="dc">
    <div class="dc-head">
      <div><div class="dc-title">👥 Recent Patients</div><div class="dc-sub">Latest registrations</div></div>
      <a href="<?=BASE_URL?>pages/admin/patients.php" class="btn btn-secondary btn-sm" style="font-size:12px;padding:6px 12px">Manage →</a>
    </div>
    <?php while($p=$recentPts->fetch_assoc()):
      $stC=['OPD'=>'b-info','Admitted'=>'b-success','Discharged'=>'b-warning','Critical'=>'b-danger','Emergency'=>'b-danger'];
    ?>
    <div class="pt-table-row">
      <div class="pt-av"><?=strtoupper(substr($p['name'],0,1))?></div>
      <div style="flex:1">
        <div class="pt-name"><?=htmlspecialchars($p['name'])?></div>
        <div class="pt-sub"><?=$p['patient_id']?> · <?=htmlspecialchars($p['department']??'General')?></div>
      </div>
      <span class="badge <?=$stC[$p['status']]??'b-gray'?>"><?=$p['status']?></span>
    </div>
    <?php endwhile; ?>
  </div>

  <!-- Right col: Quick Actions + Activity -->
  <div style="display:flex;flex-direction:column;gap:18px">
    <div class="dc">
      <div class="dc-title" style="margin-bottom:14px">⚡ Quick Actions</div>
      <div class="qa-grid">
        <a href="<?=BASE_URL?>pages/admin/patients.php" class="qa-btn"><div class="qa-icon">👥</div>Add Patient</a>
        <a href="<?=BASE_URL?>pages/admin/appointments.php" class="qa-btn"><div class="qa-icon">📅</div>Book Appt</a>
        <a href="<?=BASE_URL?>pages/admin/billing.php" class="qa-btn"><div class="qa-icon">💰</div>Create Bill</a>
        <a href="<?=BASE_URL?>pages/admin/doctors.php" class="qa-btn"><div class="qa-icon">🩺</div>Add Doctor</a>
        <a href="<?=BASE_URL?>pages/admin/staff.php" class="qa-btn"><div class="qa-icon">👩‍⚕️</div>Add Staff</a>
        <a href="<?=BASE_URL?>pages/admin/patients.php" class="qa-btn"><div class="qa-icon">📊</div>Reports</a>
      </div>
    </div>
    <div class="dc">
      <div class="dc-title" style="margin-bottom:14px">🔔 Recent Activity</div>
      <?php
      $activities=[
        ['icon'=>'👤','bg'=>'rgba(109,40,217,.1)','text'=>'New patient registered','time'=>'Just now'],
        ['icon'=>'📅','bg'=>'rgba(76,29,149,.1)','text'=>'Appointment booked for today','time'=>'2 min ago'],
        ['icon'=>'💊','bg'=>'rgba(139,92,246,.1)','text'=>'Prescription updated','time'=>'15 min ago'],
        ['icon'=>'💰','bg'=>'rgba(5,150,105,.1)','text'=>'Invoice INV-2404 marked Paid','time'=>'1 hr ago'],
        ['icon'=>'🧪','bg'=>'rgba(220,38,38,.1)','text'=>'Lab report ready for review','time'=>'2 hr ago'],
      ];
      foreach($activities as $a):
      ?>
      <div class="act-item">
        <div class="act-dot" style="background:<?=$a['bg']?>"><?=$a['icon']?></div>
        <div>
          <div class="act-title"><?=$a['text']?></div>
          <div class="act-time"><?=$a['time']?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
// Apply saved mode on page load
(function(){
    if(localStorage.getItem('ghms-mode')==='dark'){
        document.body.classList.add('dark');
    }
})();

window.addEventListener('load', function(){
    // Counter animation
    document.querySelectorAll('[data-target]').forEach(function(el){
        var t=parseInt(el.getAttribute('data-target'))||0;
        if(t===0){el.textContent='0';return;}
        var s=0,dur=1100,step=16,inc=t/(dur/step);
        var timer=setInterval(function(){s+=inc;if(s>=t){s=t;clearInterval(timer);}el.textContent=Math.floor(s);},step);
    });
    // Bar chart
    document.querySelectorAll('.bc-bar[data-h]').forEach(function(b){
        setTimeout(function(){b.style.height=b.getAttribute('data-h')+'%';},300);
    });
    // Progress bars
    document.querySelectorAll('.prog-fill[data-width],.sc-bar-fill[data-width]').forEach(function(f){
        setTimeout(function(){f.style.width=f.getAttribute('data-width')+'%';},500);
    });
});
</script>
<?php include '../../includes/footer.php'; ?>
