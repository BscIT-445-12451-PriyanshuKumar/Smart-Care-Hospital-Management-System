<?php
ob_start(); // Buffer all output — prevents JSON corruption from any stray whitespace/warnings
require_once '../../includes/config.php';
if (!isset($_SESSION['patient_user_id'])) { header('Location: ../../index.php'); exit; }
$db    = getDB();
$pid   = $_SESSION['patient_db_id'];
$pname = $_SESSION['patient_name'];
$theme = $_COOKIE['gh_theme'] ?? 'light';


// ── Feedback ──
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='feedback') {
    ob_clean();
    header('Content-Type: application/json');
    $rating = intval($_POST['rating'] ?? 5);
    $cat    = $db->real_escape_string($_POST['category'] ?? 'General');
    $msg    = $db->real_escape_string($_POST['message'] ?? '');
    $docId  = intval($_POST['doctor_id'] ?? 0) ?: 'NULL';
    $nameE  = $db->real_escape_string($pname);
    $sql    = "INSERT INTO feedback (patient_id,patient_name,doctor_id,rating,category,message,status) VALUES ($pid,'$nameE',$docId,$rating,'$cat','$msg','new')";
    if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>'Thank you for your feedback!']);
    else echo json_encode(['success'=>false,'message'=>$db->error]);
    exit;
}


// ── Book Appointment ──
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='book_appointment') {
    ob_clean(); // Clear any buffered output before sending JSON
    header('Content-Type: application/json');
    $docId = intval($_POST['doctor_id'] ?? 0);
    $date  = $db->real_escape_string($_POST['appointment_date'] ?? date('Y-m-d'));
    $time  = $db->real_escape_string($_POST['appointment_time'] ?? '09:00');
    $type  = $db->real_escape_string($_POST['type'] ?? 'OPD');
    $comp  = $db->real_escape_string($_POST['complaint'] ?? '');
    if (!$docId) { echo json_encode(['success'=>false,'message'=>'Doctor select karo!']); exit; }
    $docResult = $db->query("SELECT full_name, COALESCE(department, specialization, 'General') as department FROM doctors WHERE id=$docId AND status='active'");
    if (!$docResult || $docResult->num_rows === 0) { echo json_encode(['success'=>false,'message'=>'Doctor nahi mila ya inactive hai!']); exit; }
    $doc  = $docResult->fetch_assoc();
    $dept = $db->real_escape_string($doc['department'] ?? 'General');
    // Generate unique appointment ID safely
    $cRes   = $db->query("SELECT COALESCE(MAX(id),0)+1 as c FROM appointments");
    $c      = $cRes ? $cRes->fetch_assoc()['c'] : 1;
    $apptId = 'APT' . str_pad($c, 4, '0', STR_PAD_LEFT);
    // Check if apptId already exists (race condition guard)
    $exists = $db->query("SELECT id FROM appointments WHERE appointment_id='$apptId'");
    if ($exists && $exists->num_rows > 0) {
        $apptId = 'APT' . str_pad($c + 1, 4, '0', STR_PAD_LEFT);
    }
    $tokenRes = $db->query("SELECT COALESCE(MAX(token_no),0)+1 as t FROM appointments WHERE appointment_date='$date'");
    $token    = $tokenRes ? $tokenRes->fetch_assoc()['t'] : 1;
    $sql = "INSERT INTO appointments (appointment_id,patient_id,doctor_id,appointment_date,appointment_time,type,department,complaint,status,token_no)
            VALUES ('$apptId',$pid,$docId,'$date','$time','$type','$dept','$comp','Pending',$token)";
    if ($db->query($sql)) {
        echo json_encode(['success'=>true,'message'=>"Appointment book ho gaya! Token: T-".str_pad($token,3,'0',STR_PAD_LEFT)]);
    } else {
        // Return actual DB error so you can debug
        echo json_encode(['success'=>false,'message'=>'DB Error: ' . $db->error]);
    }
    exit;
}

// ── Queries ──
$patientQuery = $db->query("SELECT p.*, CONCAT(p.first_name,' ',p.last_name) as full_name, d.full_name as doctor_name, d.specialization as doc_spec, d.phone as doc_phone FROM patients p LEFT JOIN doctors d ON p.assigned_doctor=d.id WHERE p.id=$pid LIMIT 1");
$patient     = ($patientQuery && $patientQuery->num_rows > 0) ? $patientQuery->fetch_assoc() : [];
$myAppts     = $db->query("SELECT a.*, d.full_name as dname, d.department FROM appointments a JOIN doctors d ON a.doctor_id=d.id WHERE a.patient_id=$pid ORDER BY a.appointment_date DESC LIMIT 20");
$myRxs       = $db->query("SELECT r.*, d.full_name as dname FROM prescriptions r JOIN doctors d ON r.doctor_id=d.id WHERE r.patient_id=$pid ORDER BY r.created_at DESC LIMIT 10");
$myBills     = $db->query("SELECT * FROM billing WHERE patient_id=$pid ORDER BY id DESC LIMIT 10");
$myLabs      = $db->query("SELECT * FROM lab_reports WHERE patient_id=$pid ORDER BY id DESC LIMIT 10");
$myFeedback  = $db->query("SELECT * FROM feedback WHERE patient_id=$pid ORDER BY id DESC LIMIT 3");
$myDoctors   = $db->query("SELECT DISTINCT d.id, d.full_name, d.specialization FROM appointments a JOIN doctors d ON a.doctor_id=d.id WHERE a.patient_id=$pid");
$allDoctors  = $db->query("SELECT id, full_name, specialization, department FROM doctors WHERE status='active' ORDER BY full_name");
$billedRes   = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE patient_id=$pid");
$totalBilled = ($billedRes && $billedRes->num_rows > 0) ? ($billedRes->fetch_assoc()['t'] ?? 0) : 0;
$paidRes     = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE patient_id=$pid AND status='Paid'");
$totalPaid   = ($paidRes && $paidRes->num_rows > 0) ? ($paidRes->fetch_assoc()['t'] ?? 0) : 0;
$age = !empty($patient['dob']) ? date_diff(date_create($patient['dob']), date_create('today'))->y : 'N/A';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= htmlspecialchars($theme) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Health Portal — SmartCare Hospital</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
<?php include '../../assets/css/patient.css'; ?>
</style>
</head>
<body>

<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sb-logo">
      <div class="sb-logo-icon">🏥</div>
      <div><div class="sb-logo-name">SmartCare Hospital</div><div class="sb-logo-tag">Patient Portal</div></div>
    </div>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($pname,0,1)) ?></div>
      <div><div class="sb-uname"><?= htmlspecialchars($pname) ?></div><div class="sb-pid"><?= $patient['patient_id'] ?? '' ?></div></div>
    </div>
    <nav class="sb-nav">
      <div class="sb-section">Navigation</div>
      <a href="#" class="sb-item active" onclick="return showSection('overview',this)"><span>🏠</span>Overview</a>
      <a href="#" class="sb-item" onclick="return showSection('appointments',this)"><span>📅</span>Appointments</a>
      <a href="#" class="sb-item" onclick="return showSection('prescriptions',this)"><span>💊</span>Prescriptions</a>
      <a href="#" class="sb-item" onclick="return showSection('reports',this)"><span>🧪</span>Lab Reports</a>
      <a href="#" class="sb-item" onclick="return showSection('billing',this)"><span>💰</span>Billing</a>
      <div class="sb-section">My Account</div>
      <a href="#" class="sb-item" onclick="return showSection('feedback',this)"><span>⭐</span>Give Feedback</a>
    </nav>
    <div class="sb-footer"><a href="logout.php" class="sb-logout">🚪 Logout</a></div>
  </aside>

  <div class="main">
    <div class="topbar">
      <div>
        <div class="topbar-title" id="section-title">My Health Dashboard</div>
        <div class="topbar-sub">Welcome back, <?= htmlspecialchars(explode(' ',$pname)[0]) ?>!</div>
      </div>
      <div style="display:flex;align-items:center;gap:12px">
        <button class="theme-btn" onclick="toggleTheme()" id="themeBtn">🌙</button>
        <div class="notif-btn">🔔 <span class="notif-dot"></span></div>
      </div>
    </div>

    <div class="content">

    <!-- ═══ OVERVIEW ═══ -->
    <div class="section active" id="sec-overview">
      <div class="pt-profile-card">
        <div class="ppc-left">
          <div class="ppc-avatar"><?= strtoupper(substr($pname,0,1)) ?></div>
          <div>
            <div class="ppc-name"><?= htmlspecialchars($pname) ?></div>
            <div class="ppc-sub"><?= $patient['patient_id'] ?? '' ?> &nbsp;·&nbsp; Age <?=$age?> &nbsp;·&nbsp; <?= ucfirst($patient['gender']??'') ?></div>
            <div class="ppc-tags">
              <?php if(!empty($patient['blood_group'])): ?><span class="tag-pill tag-red">🩸 <?=$patient['blood_group']?></span><?php endif; ?>
              <span class="tag-pill tag-teal"><?=htmlspecialchars($patient['department']??'General')?></span>
              <span class="tag-pill <?= (($patient['status']??'')==='Critical'?'tag-red':(($patient['status']??'')==='Admitted'?'tag-green':'tag-blue')) ?>"><?= $patient['status'] ?? 'OPD' ?></span>
            </div>
          </div>
        </div>
        <?php if(!empty($patient['doctor_name'])): ?>
        <div class="ppc-doctor">
          <div class="ppc-doc-label">👨‍⚕️ My Doctor</div>
          <div class="ppc-doc-name"><?=htmlspecialchars($patient['doctor_name'])?></div>
          <div class="ppc-doc-spec"><?=htmlspecialchars($patient['doc_spec']??'')?></div>
          <?php if(!empty($patient['doc_phone'])): ?><div class="ppc-doc-ph">📞 <?=$patient['doc_phone']?></div><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="pt-stats">
        <div class="pts-card c1"><div class="pts-icon">📅</div><div class="pts-val" data-target="<?=$myAppts->num_rows?>">0</div><div class="pts-label">Appointments</div></div>
        <div class="pts-card c2"><div class="pts-icon">💊</div><div class="pts-val" data-target="<?=$myRxs->num_rows?>">0</div><div class="pts-label">Prescriptions</div></div>
        <div class="pts-card c3"><div class="pts-icon">🧪</div><div class="pts-val" data-target="<?=$myLabs->num_rows?>">0</div><div class="pts-label">Lab Reports</div></div>
        <div class="pts-card c4"><div class="pts-icon">💰</div><div class="pts-val">₹<?=number_format($totalPaid,0)?></div><div class="pts-label">Total Paid</div></div>
      </div>

      <div class="dash-grid-2">
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">📅 Recent Appointments</div><button class="ptc-link" onclick="showSection('appointments',null)">View All →</button></div>
          <?php $myAppts->data_seek(0); $shown=0; while($a=$myAppts->fetch_assoc() and $shown<3): $shown++;
            $stC=['Completed'=>'b-info','Waiting'=>'b-warn','Confirmed'=>'b-success','Pending'=>'b-warn','Cancelled'=>'b-gray']; ?>
          <div class="act-row">
            <div class="act-icon-wrap" style="background:#eff8ff">📅</div>
            <div class="act-info">
              <div class="act-title">Dr. <?=htmlspecialchars($a['dname'])?></div>
              <div class="act-sub"><?=date('d M Y',strtotime($a['appointment_date']))?> &nbsp;·&nbsp; <?=$a['type']?></div>
            </div>
            <span class="badge <?=$stC[$a['status']]??'b-gray'?>"><?=$a['status']?></span>
          </div>
          <?php endwhile; ?>
        </div>
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">💊 Recent Prescriptions</div><button class="ptc-link" onclick="showSection('prescriptions',null)">View All →</button></div>
          <?php $myRxs->data_seek(0); $shown=0; while($r=$myRxs->fetch_assoc() and $shown<3): $shown++; ?>
          <div class="act-row">
            <div class="act-icon-wrap" style="background:#f0fdf4">💊</div>
            <div class="act-info">
              <div class="act-title"><?=htmlspecialchars($r['diagnosis']??'General')?></div>
              <div class="act-sub">Dr. <?=htmlspecialchars($r['dname'])?> &nbsp;·&nbsp; <?=date('d M Y',strtotime($r['created_at']))?></div>
            </div>
            <span class="badge b-success">Active</span>
          </div>
          <?php endwhile; ?>
        </div>
      </div>

      <div class="pt-card">
        <div class="ptc-head"><div class="ptc-title">💰 Billing Overview</div><button class="ptc-link" onclick="showSection('billing',null)">View Details →</button></div>
        <div class="bill-summary">
          <div class="bill-stat"><div class="bs-val">₹<?=number_format($totalBilled,0)?></div><div class="bs-lab">Total Billed</div></div>
          <div class="bill-stat"><div class="bs-val" style="color:#059669">₹<?=number_format($totalPaid,0)?></div><div class="bs-lab">Paid</div></div>
          <div class="bill-stat"><div class="bs-val" style="color:#d97706">₹<?=number_format($totalBilled-$totalPaid,0)?></div><div class="bs-lab">Pending</div></div>
        </div>
      </div>
    </div>

    <!-- ═══ APPOINTMENTS ═══ -->
    <div class="section" id="sec-appointments">
      <div class="pt-card">
        <div class="ptc-head">
          <div class="ptc-title">📅 My Appointments</div>
          <button onclick="openBookModal()" style="padding:9px 20px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:10px;font-family:'Inter',sans-serif;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 4px 12px rgba(109,40,217,.3)">+ Book Appointment</button>
        </div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Department</th><th>Type</th><th>Status</th></tr></thead>
            <tbody>
              <?php $myAppts->data_seek(0); $apptCount=0; while($a=$myAppts->fetch_assoc()): $apptCount++;
                $stC=['Completed'=>'b-info','Waiting'=>'b-warn','Confirmed'=>'b-success','Pending'=>'b-warn','Cancelled'=>'b-gray','In Progress'=>'b-purple']; ?>
              <tr>
                <td><b><?=date('d M Y',strtotime($a['appointment_date']))?></b></td>
                <td><?php $h=intval(substr($a['appointment_time'],0,2)); echo ($h%12?:12).':'.substr($a['appointment_time'],3,2).' '.($h<12?'AM':'PM'); ?></td>
                <td>Dr. <?=htmlspecialchars($a['dname'])?></td>
                <td><?=htmlspecialchars($a['department']??'General')?></td>
                <td><span class="badge b-purple"><?=$a['type']?></span></td>
                <td><span class="badge <?=$stC[$a['status']]??'b-gray'?>"><?=$a['status']?></span></td>
              </tr>
              <?php endwhile; if($apptCount===0): ?>
              <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text2)">Koi appointment nahi hai. Upar "+ Book Appointment" button se book karein.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ═══ BOOK APPOINTMENT MODAL ═══ -->

    <div class="section" id="sec-prescriptions">
      <?php $myRxs->data_seek(0); $rxCount=0; while($r=$myRxs->fetch_assoc()): $rxCount++;
        $rxJson = htmlspecialchars(json_encode(['id'=>$r['prescription_id'],'diag'=>$r['diagnosis']??'','meds'=>$r['medicines']??'','inst'=>$r['instructions']??'','nv'=>$r['next_visit']?date('d M Y',strtotime($r['next_visit'])):'','doctor'=>$r['dname'],'date'=>date('d M Y',strtotime($r['created_at'])),'patient'=>$pname]),ENT_QUOTES);
      ?>
      <div class="pt-card" style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:14px;flex-wrap:wrap;gap:10px">
          <div>
            <div style="font-weight:700;font-size:15px;color:var(--text)"><?=htmlspecialchars($r['diagnosis']??'Prescription')?></div>
            <div style="font-size:12px;color:var(--text2);margin-top:3px"><?=$r['prescription_id']?> &nbsp;·&nbsp; Dr. <?=htmlspecialchars($r['dname'])?> &nbsp;·&nbsp; <?=date('d M Y',strtotime($r['created_at']))?></div>
          </div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <?php if($r['next_visit']): ?><div style="font-size:12px;color:#6d28d9;font-weight:600">📅 Next: <?=date('d M Y',strtotime($r['next_visit']))?></div><?php endif; ?>
            <button onclick='printRx(<?=$rxJson?>)' style="padding:7px 16px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:12px;font-weight:700;cursor:pointer">🖨️ Print</button>
          </div>
        </div>
        <div style="background:var(--surface2);border-radius:10px;padding:14px;margin-bottom:12px">
          <div style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px">💊 Medicines</div>
          <pre style="font-family:inherit;font-size:13px;color:var(--text);white-space:pre-wrap;line-height:1.6"><?=htmlspecialchars($r['medicines']??'—')?></pre>
        </div>
        <?php if($r['instructions']): ?>
        <div style="font-size:13px;color:var(--text2);padding:10px 14px;background:rgba(109,40,217,.05);border-radius:8px;border-left:3px solid #6d28d9">
          📝 <?=htmlspecialchars($r['instructions'])?>
        </div>
        <?php endif; ?>
      </div>
      <?php endwhile; if($rxCount===0): ?>
      <div class="pt-card" style="text-align:center;padding:40px;color:var(--text2)"><div style="font-size:36px;margin-bottom:10px">💊</div><div>No prescriptions yet.</div></div>
      <?php endif; ?>
      <div id="rx-print-area" style="display:none"></div>
    </div>

    <!-- ═══ LAB REPORTS ═══ -->
    <div class="section" id="sec-reports">
      <div class="pt-card">
        <div class="ptc-head"><div class="ptc-title">🧪 Lab Reports</div></div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Report ID</th><th>Test</th><th>Date</th><th>Result</th><th>Status</th><th>Print</th></tr></thead>
            <tbody>
              <?php $myLabs->data_seek(0); $labCount=0; while($l=$myLabs->fetch_assoc()): $labCount++;
                $labJson = htmlspecialchars(json_encode(['id'=>$l['report_id'],'test'=>$l['test_name'],'date'=>date('d M Y',strtotime($l['report_date'])),'result'=>$l['result']??'Awaiting...','status'=>$l['status'],'patient'=>$pname]),ENT_QUOTES);
              ?>
              <tr>
                <td style="color:#6d28d9;font-weight:600"><?=$l['report_id']?></td>
                <td><b><?=htmlspecialchars($l['test_name'])?></b></td>
                <td><?=date('d M Y',strtotime($l['report_date']))?></td>
                <td style="font-size:12px;max-width:200px"><?=htmlspecialchars($l['result']??'Awaiting...')?></td>
                <td><span class="badge <?=$l['status']==='Done'?'b-success':'b-warn'?>"><?=$l['status']?></span></td>
                <td><button onclick='printLab(<?=$labJson?>)' style="padding:5px 14px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer">🖨️ Print</button></td>
              </tr>
              <?php endwhile; if($labCount===0): ?>
              <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text2)">No lab reports yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div id="lab-print-area" style="display:none"></div>
    </div>

    <!-- ═══ BILLING ═══ -->
    <div class="section" id="sec-billing">
      <div class="pt-card">
        <div class="ptc-head"><div class="ptc-title">💰 My Bills</div></div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Services</th><th>Amount</th><th>Mode</th><th>Status</th><th>Print</th></tr></thead>
            <tbody>
              <?php $myBills->data_seek(0); $billCount=0; while($b=$myBills->fetch_assoc()): $billCount++;
                $billJson = htmlspecialchars(json_encode(['invoice'=>$b['invoice_no'],'date'=>date('d M Y',strtotime($b['bill_date'])),'services'=>$b['services'],'gross'=>number_format($b['gross_amount']??$b['net_amount'],2),'discount'=>number_format($b['discount']??0,2),'net'=>number_format($b['net_amount'],2),'mode'=>$b['payment_mode'],'status'=>$b['status'],'patient'=>$pname]),ENT_QUOTES);
              ?>
              <tr>
                <td style="color:#6d28d9;font-weight:600"><?=$b['invoice_no']?></td>
                <td><?=date('d M Y',strtotime($b['bill_date']))?></td>
                <td style="font-size:12px"><?=htmlspecialchars($b['services'])?></td>
                <td><b>₹<?=number_format($b['net_amount'],2)?></b></td>
                <td><?=$b['payment_mode']?></td>
                <td><span class="badge <?=$b['status']==='Paid'?'b-success':'b-warn'?>"><?=$b['status']?></span></td>
                <td><button onclick='printBill(<?=$billJson?>)' style="padding:5px 14px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer">🖨️ Print</button></td>
              </tr>
              <?php endwhile; if($billCount===0): ?>
              <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text2)">No bills yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div id="bill-print-area" style="display:none"></div>
    </div>

    <!-- ═══ FEEDBACK ═══ -->
    <div class="section" id="sec-feedback">
      <div class="dash-grid-2">
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">⭐ Share Your Feedback</div></div>
          <div id="fb-success" style="display:none;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:10px;padding:14px;margin-bottom:16px;color:#059669;font-size:13px;font-weight:600">✅ Thank you! Your feedback has been submitted.</div>
          <div style="margin-bottom:20px">
            <div style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px">Your Rating</div>
            <div class="star-row" id="star-row">
              <?php for($i=1;$i<=5;$i++): ?><span class="star lit" data-val="<?=$i?>" onclick="setRating(<?=$i?>)">★</span><?php endfor; ?>
            </div>
            <input type="hidden" id="fb-rating" value="5">
          </div>
          <div style="margin-bottom:16px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Category</label>
            <select id="fb-cat" style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option value="General">General</option>
              <option value="Doctor">Doctor</option>
              <option value="Staff">Staff</option>
              <option value="Facility">Facility / Cleanliness</option>
              <option value="Billing">Billing</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div style="margin-bottom:16px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Doctor (Optional)</label>
            <select id="fb-doc" style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option value="">No specific doctor</option>
              <?php $myDoctors->data_seek(0); while($d=$myDoctors->fetch_assoc()): ?>
              <option value="<?=$d['id']?>">Dr. <?=htmlspecialchars($d['full_name'])?> (<?=htmlspecialchars($d['specialization'])?>)</option>
              <?php endwhile; ?>
            </select>
          </div>
          <div style="margin-bottom:20px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Your Message</label>
            <textarea id="fb-msg" rows="5" placeholder="Share your experience with us..." style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none;resize:vertical;min-height:120px"></textarea>
          </div>
          <button onclick="submitFeedback()" style="width:100%;padding:13px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:12px;font-family:'Inter',sans-serif;font-size:14px;font-weight:700;cursor:pointer">⭐ Submit Feedback</button>
        </div>
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">📝 My Previous Feedback</div></div>
          <?php $myFeedback->data_seek(0); $hasFb=false; while($f=$myFeedback->fetch_assoc()): $hasFb=true; ?>
          <div style="background:var(--surface2);border-radius:12px;padding:16px;margin-bottom:12px;border-left:3px solid <?=$f['rating']>=4?'#6d28d9':($f['rating']>=3?'#f59e0b':'#ef4444')?>">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
              <span style="font-weight:600;font-size:13px;color:var(--text)"><?=$f['category']?></span>
              <div><?php for($i=1;$i<=5;$i++): ?><span style="color:<?=$i<=$f['rating']?'#f59e0b':'#d1d5db'?>;font-size:14px">★</span><?php endfor; ?></div>
            </div>
            <div style="font-size:13px;color:var(--text2);line-height:1.5"><?=htmlspecialchars($f['message'])?></div>
            <div style="font-size:11px;color:var(--text3);margin-top:8px"><?=date('d M Y',strtotime($f['created_at']))?> &nbsp;·&nbsp; <span class="badge <?=$f['status']==='read'?'b-info':'b-warn'?>"><?=$f['status']?></span></div>
            <?php if($f['response']): ?>
            <div style="margin-top:10px;padding:10px;background:rgba(109,40,217,.08);border-radius:8px;font-size:12px;color:#6d28d9"><b>Hospital Response:</b> <?=htmlspecialchars($f['response'])?></div>
            <?php endif; ?>
          </div>
          <?php endwhile; if(!$hasFb): ?>
          <div style="text-align:center;padding:30px;color:var(--text2)"><div style="font-size:32px;margin-bottom:8px">💬</div>No feedback submitted yet</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    </div><!-- .content -->
  </div><!-- .main -->
</div><!-- .layout -->


<!-- ═══ BOOK APPOINTMENT MODAL ═══ -->
<style>
.bk-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:998;backdrop-filter:blur(4px)}
.bk-overlay.open{display:flex;align-items:center;justify-content:center}
.bk-modal{background:var(--surface,#fff);border-radius:20px;padding:28px;width:min(520px,94vw);box-shadow:0 24px 60px rgba(0,0,0,.3);border:1px solid var(--border);animation:bkIn .25s ease}
@keyframes bkIn{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}
.bk-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
.bk-title{font-size:18px;font-weight:700;color:var(--text)}
.bk-close{background:none;border:none;font-size:22px;cursor:pointer;color:var(--text2);padding:4px 8px;line-height:1}
.bk-grid{display:grid;gap:14px}
.bk-label{font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px}
.bk-input{width:100%;padding:11px 14px;background:var(--input-bg,#f8fafc);border:1.5px solid var(--input-border,#e2e8f0);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none;box-sizing:border-box}
.bk-input:focus{border-color:#6d28d9}
.bk-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.bk-msg-box{padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;display:none;margin-top:4px}
.bk-msg-box.success{background:rgba(16,185,129,.1);color:#059669;border:1px solid rgba(16,185,129,.3)}
.bk-msg-box.error{background:rgba(239,68,68,.08);color:#dc2626;border:1px solid rgba(239,68,68,.2)}
.bk-btns{display:flex;gap:10px;margin-top:4px}
.bk-btn-cancel{flex:1;padding:12px;background:var(--surface2,#f1f5f9);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;font-weight:600;cursor:pointer}
.bk-btn-submit{flex:2;padding:12px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:10px;font-family:'Inter',sans-serif;font-size:14px;font-weight:700;cursor:pointer}
.bk-btn-submit:disabled{opacity:.6;cursor:default}
</style>

<div class="bk-overlay" id="bkOverlay" onclick="if(event.target===this)closeBookModal()">
  <div class="bk-modal">
    <div class="bk-head">
      <div class="bk-title">📅 Book New Appointment</div>
      <button class="bk-close" onclick="closeBookModal()">✕</button>
    </div>
    <div class="bk-grid">
      <div>
        <label class="bk-label">Doctor <span style="color:#ef4444">*</span></label>
        <select id="bk-doc" class="bk-input">
          <option value="">-- Doctor select karein --</option>
          <?php $allDoctors->data_seek(0); while($d=$allDoctors->fetch_assoc()): ?>
          <option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> — <?=htmlspecialchars($d['specialization']??$d['department'])?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="bk-row2">
        <div>
          <label class="bk-label">Date <span style="color:#ef4444">*</span></label>
          <input type="date" id="bk-date" class="bk-input" min="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>">
        </div>
        <div>
          <label class="bk-label">Time <span style="color:#ef4444">*</span></label>
          <input type="time" id="bk-time" class="bk-input" value="09:00">
        </div>
      </div>
      <div>
        <label class="bk-label">Type</label>
        <select id="bk-type" class="bk-input">
          <option>OPD</option>
          <option>Follow-up</option>
          <option>Consultation</option>
          <option>Emergency</option>
        </select>
      </div>
      <div>
        <label class="bk-label">Chief Complaint</label>
        <textarea id="bk-comp" class="bk-input" rows="3" placeholder="Apni takleef ya visit ka reason likhein..." style="resize:none"></textarea>
      </div>
      <div id="bk-msg" class="bk-msg-box"></div>
      <div class="bk-btns">
        <button class="bk-btn-cancel" onclick="closeBookModal()">Cancel</button>
        <button class="bk-btn-submit" id="bkSubmitBtn" onclick="submitBooking()">✅ Appointment Book Karein</button>
      </div>
    </div>
  </div>
</div>


<script>
// ── Theme ──
var theme = localStorage.getItem('gh_theme') || 'light';
document.documentElement.setAttribute('data-theme', theme);
document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️' : '🌙';
function toggleTheme() {
    theme = theme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('gh_theme', theme);
    document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️' : '🌙';
}

// ── Modal Open/Close ──


// ── Section Navigation ──
var sectionTitles = { overview:'My Health Dashboard', appointments:'My Appointments', prescriptions:'My Prescriptions', reports:'Lab Reports', billing:'Billing & Invoices', feedback:'Feedback' };
function showSection(id, el) {
    document.querySelectorAll('.section').forEach(function(s){ s.classList.remove('active'); });
    document.querySelectorAll('.sb-item').forEach(function(s){ s.classList.remove('active'); });
    document.getElementById('sec-' + id).classList.add('active');
    if (el) el.classList.add('active');
    else {
        document.querySelectorAll('.sb-item').forEach(function(a){
            if (a.getAttribute('onclick') && a.getAttribute('onclick').includes("'"+id+"'")) a.classList.add('active');
        });
    }
    document.getElementById('section-title').textContent = sectionTitles[id] || 'Dashboard';
    return false;
}

// ── Counter Animation ──
window.addEventListener('load', function() {
    document.querySelectorAll('[data-target]').forEach(function(el) {
        var t = parseInt(el.getAttribute('data-target')) || 0;
        if (!t) return;
        var s = 0, inc = t / 60;
        var timer = setInterval(function(){ s += inc; if(s >= t){ s = t; clearInterval(timer); } el.textContent = Math.floor(s); }, 16);
    });
});

// ── Star Rating ──
function setRating(val) {
    document.getElementById('fb-rating').value = val;
    document.querySelectorAll('.star').forEach(function(s, i){ s.classList.toggle('lit', i < val); });
}

// ── Feedback Submit ──
async function submitFeedback() {
    var msg = document.getElementById('fb-msg').value.trim();
    if (!msg) { alert('Please write a message.'); return; }
    var fd = new FormData();
    fd.append('action','feedback');
    fd.append('rating', document.getElementById('fb-rating').value);
    fd.append('category', document.getElementById('fb-cat').value);
    fd.append('doctor_id', document.getElementById('fb-doc').value);
    fd.append('message', msg);
    var res = await fetch('dashboard.php', { method:'POST', body:fd });
    var data = await res.json();
    if (data.success) {
        document.getElementById('fb-success').style.display = 'block';
        document.getElementById('fb-msg').value = '';
        setRating(5);
        setTimeout(() => location.reload(), 1200);
    } else { alert(data.message); }
}



// ── Book Appointment Modal ──
function openBookModal() {
    document.getElementById('bk-doc').value = '';
    document.getElementById('bk-date').value = new Date().toISOString().split('T')[0];
    document.getElementById('bk-time').value = '09:00';
    document.getElementById('bk-type').selectedIndex = 0;
    document.getElementById('bk-comp').value = '';
    var msg = document.getElementById('bk-msg');
    msg.className = 'bk-msg-box'; msg.style.display = 'none'; msg.textContent = '';
    var btn = document.getElementById('bkSubmitBtn');
    btn.disabled = false; btn.textContent = '✅ Appointment Book Karein';
    document.getElementById('bkOverlay').classList.add('open');
}
function closeBookModal() {
    document.getElementById('bkOverlay').classList.remove('open');
}
async function submitBooking() {
    var docId = document.getElementById('bk-doc').value;
    var date  = document.getElementById('bk-date').value;
    var time  = document.getElementById('bk-time').value;
    var type  = document.getElementById('bk-type').value;
    var comp  = document.getElementById('bk-comp').value;
    var msg   = document.getElementById('bk-msg');
    if (!docId) { msg.className='bk-msg-box error'; msg.style.display='block'; msg.textContent='⚠️ Pehle doctor select karein!'; return; }
    if (!date)  { msg.className='bk-msg-box error'; msg.style.display='block'; msg.textContent='⚠️ Date select karein!'; return; }
    var btn = document.getElementById('bkSubmitBtn');
    btn.disabled = true; btn.textContent = '⏳ Book ho raha hai...';
    var fd = new FormData();
    fd.append('action','book_appointment');
    fd.append('doctor_id', docId);
    fd.append('appointment_date', date);
    fd.append('appointment_time', time);
    fd.append('type', type);
    fd.append('complaint', comp);
    try {
        var res = await fetch('dashboard.php', { method:'POST', body:fd });
        var data = await res.json();
        if (data.success) {
            msg.className = 'bk-msg-box success'; msg.style.display = 'block';
            msg.textContent = '✅ ' + data.message;
            btn.textContent = '✅ Booked!';
            setTimeout(() => { closeBookModal(); location.reload(); }, 1500);
        } else {
            msg.className = 'bk-msg-box error'; msg.style.display = 'block';
            msg.textContent = '❌ ' + (data.message || 'Kuch error hua!');
            btn.disabled = false; btn.textContent = '✅ Appointment Book Karein';
        }
    } catch(e) {
        msg.className = 'bk-msg-box error'; msg.style.display = 'block';
        msg.textContent = '❌ Network error! Dobara try karein.';
        btn.disabled = false; btn.textContent = '✅ Appointment Book Karein';
    }
}

// ── Print Prescription ──
function printRx(r) {
    var el = document.getElementById('rx-print-area');
    el.innerHTML = '<div style="padding:36px;font-family:Arial,sans-serif;max-width:700px;margin:0 auto">'
        +'<div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">'
        +'<h2 style="color:#4c1d95;margin:0">🏥 SmartCare Hospital</h2>'
        +'<p style="margin:4px 0;font-size:12px;color:#666">123 Medical Lane, Healthcare City | Ph: 9999999999</p>'
        +'<h3 style="margin:10px 0 0;letter-spacing:2px;font-size:15px">PRESCRIPTION</h3></div>'
        +'<div style="display:flex;justify-content:space-between;margin-bottom:18px;font-size:13px;flex-wrap:wrap;gap:8px">'
        +'<div><b>Patient:</b> '+r.patient+'</div><div><b>Date:</b> '+r.date+'</div>'
        +'<div><b>Doctor:</b> Dr. '+r.doctor+'</div><div><b>Rx ID:</b> '+r.id+'</div></div>'
        +'<div style="margin-bottom:14px;font-size:14px"><b>Diagnosis:</b> '+r.diag+'</div>'
        +'<div style="margin-bottom:14px"><b>Rx — Medicines:</b>'
        +'<pre style="font-family:Arial;font-size:13px;background:#f8fafc;padding:14px;border-radius:8px;border-left:4px solid #4c1d95;margin-top:8px;white-space:pre-wrap;line-height:1.7">'+r.meds+'</pre></div>'
        +(r.inst?'<div style="margin-bottom:14px;font-size:13px;padding:12px;background:#f0fdf4;border-radius:8px;border-left:3px solid #6d28d9"><b>Instructions:</b><br>'+r.inst+'</div>':'')
        +(r.nv?'<div style="font-size:13px;margin-bottom:14px"><b>Next Visit:</b> '+r.nv+'</div>':'')
        +'<div style="margin-top:50px;display:flex;justify-content:space-between;font-size:12px;border-top:1px dashed #ccc;padding-top:16px">'
        +'<span style="color:#888">Computer-generated prescription.</span>'
        +'<div style="border-top:1px solid #333;padding-top:6px;min-width:180px;text-align:center">Doctor\'s Signature</div></div></div>';
    el.style.display = 'block';
    window.print();
    setTimeout(function(){ el.style.display='none'; el.innerHTML=''; }, 500);
}

// ── Print Lab Report ──
function printLab(l) {
    var sc = l.status==='Done'?'#16a34a':'#d97706';
    var el = document.getElementById('lab-print-area');
    el.innerHTML = '<div style="padding:36px;font-family:Arial,sans-serif;max-width:700px;margin:0 auto">'
        +'<div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">'
        +'<h2 style="color:#4c1d95;margin:0">🏥 SmartCare Hospital</h2>'
        +'<p style="margin:4px 0;font-size:12px;color:#666">123 Medical Lane, Healthcare City | Ph: 9999999999</p>'
        +'<h3 style="margin:10px 0 0;letter-spacing:2px;font-size:15px">LAB REPORT</h3></div>'
        +'<div style="display:flex;justify-content:space-between;margin-bottom:18px;font-size:13px;flex-wrap:wrap;gap:8px">'
        +'<div><b>Report ID:</b> '+l.id+'</div><div><b>Patient:</b> '+l.patient+'</div>'
        +'<div><b>Date:</b> '+l.date+'</div>'
        +'<div><span style="background:'+sc+';color:#fff;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700">'+l.status+'</span></div></div>'
        +'<div style="margin-bottom:16px;font-size:14px;padding:12px 16px;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0"><b>Test:</b> '+l.test+'</div>'
        +'<div style="margin-bottom:14px"><b>Result / Findings:</b>'
        +'<div style="margin-top:8px;padding:16px;background:#f0fdf4;border-radius:8px;border-left:4px solid #6d28d9;font-size:14px;line-height:1.8;min-height:80px">'+(l.result||'<em style="color:#9ca3af">Awaiting results...</em>')+'</div></div>'
        +'<div style="margin-top:50px;display:flex;justify-content:space-between;font-size:12px;border-top:1px dashed #ccc;padding-top:16px">'
        +'<span style="color:#888">Printed: '+new Date().toLocaleDateString('en-IN')+'</span>'
        +'<div style="border-top:1px solid #333;padding-top:6px;min-width:180px;text-align:center">Doctor\'s Signature</div></div></div>';
    el.style.display = 'block';
    window.print();
    setTimeout(function(){ el.style.display='none'; el.innerHTML=''; }, 500);
}

// ── Print Bill ──
function printBill(b) {
    var sc = b.status==='Paid'?'#059669':'#d97706';
    var el = document.getElementById('bill-print-area');
    el.innerHTML = '<div style="padding:36px;font-family:Arial,sans-serif;max-width:700px;margin:0 auto">'
        +'<div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">'
        +'<h2 style="color:#4c1d95;margin:0">🏥 SmartCare Hospital</h2>'
        +'<p style="margin:4px 0;font-size:12px;color:#666">123 Medical Lane, Healthcare City | Ph: 9999999999</p>'
        +'<h3 style="margin:10px 0 0;letter-spacing:2px;font-size:15px">PAYMENT RECEIPT</h3></div>'
        +'<div style="display:flex;justify-content:space-between;margin-bottom:20px;font-size:13px;flex-wrap:wrap;gap:8px">'
        +'<div><b>Patient:</b> '+b.patient+'</div><div><b>Invoice:</b> '+b.invoice+'</div>'
        +'<div><b>Date:</b> '+b.date+'</div><div><b>Mode:</b> '+b.mode+'</div></div>'
        +'<table style="width:100%;border-collapse:collapse;font-size:14px;margin-bottom:20px">'
        +'<thead><tr style="background:#4c1d95;color:white"><th style="padding:10px 14px;text-align:left">Description</th><th style="padding:10px 14px;text-align:right">Amount</th></tr></thead>'
        +'<tbody><tr style="border-bottom:1px solid #e5e7eb"><td style="padding:10px 14px">'+b.services+'</td><td style="padding:10px 14px;text-align:right">₹'+b.gross+'</td></tr>'
        +(parseFloat(b.discount)>0?'<tr style="border-bottom:1px solid #e5e7eb"><td style="padding:10px 14px;color:#059669">Discount</td><td style="padding:10px 14px;text-align:right;color:#059669">- ₹'+b.discount+'</td></tr>':'')
        +'<tr style="background:#f8fafc;font-weight:700"><td style="padding:12px 14px;font-size:15px">Net Payable</td><td style="padding:12px 14px;text-align:right;font-size:16px;color:#4c1d95">₹'+b.net+'</td></tr></tbody></table>'
        +'<div style="text-align:center;padding:14px;border-radius:10px;background:'+(b.status==='Paid'?'#f0fdf4':'#fffbeb')+';border:1px solid '+sc+';font-size:16px;font-weight:700;color:'+sc+';margin-bottom:20px">'
        +(b.status==='Paid'?'✅ PAID':'⏳ PAYMENT PENDING')+'</div>'
        +'<div style="font-size:11px;color:#9ca3af;text-align:center;border-top:1px dashed #e5e7eb;padding-top:14px">Computer-generated receipt. No signature required.</div></div>';
    el.style.display = 'block';
    window.print();
    setTimeout(function(){ el.style.display='none'; el.innerHTML=''; }, 500);
}
</script>

<style>
@media print {
    body * { visibility: hidden !important; }
    #rx-print-area, #rx-print-area *,
    #lab-print-area, #lab-print-area *,
    #bill-print-area, #bill-print-area * { visibility: visible !important; }
    #rx-print-area, #lab-print-area, #bill-print-area {
        position: fixed !important; top: 0 !important; left: 0 !important;
        width: 100% !important; background: white !important; z-index: 9999 !important;
    }
}
</style>
</body>
</html>
