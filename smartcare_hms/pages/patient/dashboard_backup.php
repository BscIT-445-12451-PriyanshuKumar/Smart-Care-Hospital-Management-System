<?php
require_once '../../includes/config.php';
if (!isset($_SESSION['patient_user_id'])) { header('Location: ../../index.php'); exit; }
$db       = getDB();
$pid      = $_SESSION['patient_db_id'];
$pname    = $_SESSION['patient_name'];
$theme    = $_COOKIE['gh_theme'] ?? 'light';

// Book appointment
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='book_appt') {
    header('Content-Type: application/json');
    $docId = intval($_POST['doctor_id'] ?? 0);
    $date  = $db->real_escape_string($_POST['appointment_date'] ?? date('Y-m-d'));
    $time  = $db->real_escape_string($_POST['appointment_time'] ?? '09:00');
    $type  = $db->real_escape_string($_POST['type'] ?? 'OPD');
    $comp  = $db->real_escape_string($_POST['complaint'] ?? '');
    if (!$docId) { echo json_encode(['success'=>false,'message'=>'Please select a doctor.']); exit; }
    $dr = $db->query("SELECT department FROM doctors WHERE id=$docId LIMIT 1")->fetch_assoc();
    $dept = $db->real_escape_string($dr['department'] ?? 'General');
    $maxRow = $db->query("SELECT COALESCE(MAX(id),0)+1 as c FROM appointments")->fetch_assoc();
    $aid = 'A' . str_pad($maxRow['c'], 3, '0', STR_PAD_LEFT);
    $tok = $db->query("SELECT COALESCE(MAX(token_no),0)+1 as t FROM appointments WHERE appointment_date='$date'")->fetch_assoc()['t'];
    $sql = "INSERT INTO appointments (appointment_id,patient_id,doctor_id,appointment_date,appointment_time,type,department,complaint,status,token_no) VALUES ('$aid',$pid,$docId,'$date','$time','$type','$dept','$comp','Pending',$tok)";
    if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>'Appointment booked! Token: T-'.str_pad($tok,3,'0',STR_PAD_LEFT)]);
    else echo json_encode(['success'=>false,'message'=>$db->error]);
    exit;
}

// Feedback submit
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='feedback') {
    header('Content-Type: application/json');
    $rating   = intval($_POST['rating'] ?? 5);
    $cat      = $db->real_escape_string($_POST['category'] ?? 'General');
    $msg      = $db->real_escape_string($_POST['message'] ?? '');
    $docId    = intval($_POST['doctor_id'] ?? 0) ?: 'NULL';
    $nameE    = $db->real_escape_string($pname);
    $sql      = "INSERT INTO feedback (patient_id,patient_name,doctor_id,rating,category,message) VALUES ($pid,'$nameE',$docId,$rating,'$cat','$msg')";
    if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>'Thank you for your feedback!']);
    else echo json_encode(['success'=>false,'message'=>$db->error]);
    exit;
}

// Patient data
$patient = $db->query("SELECT p.*, CONCAT(p.first_name,' ',p.last_name) as full_name, d.full_name as doctor_name, d.specialization as doc_spec, d.phone as doc_phone FROM patients p LEFT JOIN doctors d ON p.assigned_doctor=d.id WHERE p.id=$pid LIMIT 1")->fetch_assoc();

$myAppts    = $db->query("SELECT a.*, d.full_name as dname, d.department FROM appointments a JOIN doctors d ON a.doctor_id=d.id WHERE a.patient_id=$pid ORDER BY a.appointment_date DESC LIMIT 8");
$myRxs      = $db->query("SELECT r.*, d.full_name as dname FROM prescriptions r JOIN doctors d ON r.doctor_id=d.id WHERE r.patient_id=$pid ORDER BY r.created_at DESC LIMIT 5");
$myBills    = $db->query("SELECT * FROM billing WHERE patient_id=$pid ORDER BY id DESC LIMIT 5");
$myLabs     = $db->query("SELECT * FROM lab_reports WHERE patient_id=$pid ORDER BY id DESC LIMIT 5");
$myFeedback = $db->query("SELECT * FROM feedback WHERE patient_id=$pid ORDER BY id DESC LIMIT 3");
$myDoctors  = $db->query("SELECT DISTINCT d.id, d.full_name, d.specialization FROM appointments a JOIN doctors d ON a.doctor_id=d.id WHERE a.patient_id=$pid");
$allDoctors = $db->query("SELECT id, full_name, specialization, department FROM doctors ORDER BY full_name");

$totalBilled = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE patient_id=$pid")->fetch_assoc()['t'];
$totalPaid   = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE patient_id=$pid AND status='Paid'")->fetch_assoc()['t'];
$age = $patient['dob'] ? date_diff(date_create($patient['dob']), date_create('today'))->y : 'N/A';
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

<!-- SIDEBAR -->
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sb-logo">
      <div class="sb-logo-icon">🏥</div>
      <div>
        <div class="sb-logo-name">SmartCare Hospital</div>
        <div class="sb-logo-tag">Patient Portal</div>
      </div>
    </div>
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($pname,0,1)) ?></div>
      <div>
        <div class="sb-uname"><?= htmlspecialchars($pname) ?></div>
        <div class="sb-pid"><?= $patient['patient_id'] ?? '' ?></div>
      </div>
    </div>
    <nav class="sb-nav">
      <div class="sb-section">Navigation</div>
      <a href="#" class="sb-item active" onclick="showSection('overview',this)"><span>🏠</span>Overview</a>
      <a href="#" class="sb-item" onclick="showSection('appointments',this)"><span>📅</span>Appointments</a>
      <a href="#" class="sb-item" onclick="showSection('prescriptions',this)"><span>💊</span>Prescriptions</a>
      <a href="#" class="sb-item" onclick="showSection('reports',this)"><span>🧪</span>Lab Reports</a>
      <a href="#" class="sb-item" onclick="showSection('billing',this)"><span>💰</span>Billing</a>
      <div class="sb-section">My Account</div>
      <a href="#" class="sb-item" onclick="showSection('feedback',this)"><span>⭐</span>Give Feedback</a>
    </nav>
    <div class="sb-footer">
      <a href="logout.php" class="sb-logout">🚪 Logout</a>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <!-- TOPBAR -->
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

      <!-- Patient Info Card -->
      <div class="pt-profile-card">
        <div class="ppc-left">
          <div class="ppc-avatar"><?= strtoupper(substr($pname,0,1)) ?></div>
          <div>
            <div class="ppc-name"><?= htmlspecialchars($pname) ?></div>
            <div class="ppc-sub"><?= $patient['patient_id'] ?? '' ?> &nbsp;·&nbsp; Age <?=$age?> &nbsp;·&nbsp; <?= ucfirst($patient['gender']??'') ?></div>
            <div class="ppc-tags">
              <?php if($patient['blood_group']): ?><span class="tag-pill tag-red">🩸 <?=$patient['blood_group']?></span><?php endif; ?>
              <span class="tag-pill tag-teal"><?=htmlspecialchars($patient['department']??'General')?></span>
              <span class="tag-pill <?= $patient['status']==='Critical'?'tag-red':($patient['status']==='Admitted'?'tag-green':'tag-blue') ?>"><?=$patient['status']?></span>
            </div>
          </div>
        </div>
        <?php if($patient['doctor_name']): ?>
        <div class="ppc-doctor">
          <div class="ppc-doc-label">👨‍⚕️ My Doctor</div>
          <div class="ppc-doc-name"><?=htmlspecialchars($patient['doctor_name'])?></div>
          <div class="ppc-doc-spec"><?=htmlspecialchars($patient['doc_spec']??'')?></div>
          <?php if($patient['doc_phone']): ?><div class="ppc-doc-ph">📞 <?=$patient['doc_phone']?></div><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Stats -->
      <div class="pt-stats">
        <div class="pts-card c1">
          <div class="pts-icon">📅</div>
          <div class="pts-val" data-target="<?=$myAppts->num_rows?>">0</div>
          <div class="pts-label">Appointments</div>
        </div>
        <div class="pts-card c2">
          <div class="pts-icon">💊</div>
          <div class="pts-val" data-target="<?=$myRxs->num_rows?>">0</div>
          <div class="pts-label">Prescriptions</div>
        </div>
        <div class="pts-card c3">
          <div class="pts-icon">🧪</div>
          <div class="pts-val" data-target="<?=$myLabs->num_rows?>">0</div>
          <div class="pts-label">Lab Reports</div>
        </div>
        <div class="pts-card c4">
          <div class="pts-icon">💰</div>
          <div class="pts-val">₹<?=number_format($totalPaid,0)?></div>
          <div class="pts-label">Total Paid</div>
        </div>
      </div>

      <!-- Recent activity -->
      <div class="dash-grid-2">
        <!-- Recent Appointments -->
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">📅 Recent Appointments</div><button class="ptc-link" onclick="showSection('appointments',null)">View All →</button></div>
          <?php $myAppts->data_seek(0); $shown=0; while($a=$myAppts->fetch_assoc() and $shown<3): $shown++;
            $stC=['Completed'=>'b-info','Waiting'=>'b-warn','Confirmed'=>'b-success','Pending'=>'b-warn','Cancelled'=>'b-gray'];
          ?>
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

        <!-- Recent Prescriptions -->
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

      <!-- Billing summary -->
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
      <!-- Book Appointment Modal -->
      <div id="book-modal-overlay" onclick="closeBookModal()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;backdrop-filter:blur(4px)"></div>
      <div id="book-modal" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:1000;width:min(500px,92vw);background:var(--surface);border-radius:18px;padding:28px;box-shadow:0 24px 60px rgba(0,0,0,.25);border:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
          <div style="font-size:18px;font-weight:700;color:var(--text)">📅 Book Appointment</div>
          <button onclick="closeBookModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text2);line-height:1">✕</button>
        </div>
        <div style="display:grid;gap:14px">
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px">Doctor <span style="color:#ef4444">*</span></label>
            <select id="bk-doc" style="width:100%;padding:11px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option value="">-- Select Doctor --</option>
              <?php while($d=$allDoctors->fetch_assoc()): ?>
              <option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> — <?=htmlspecialchars($d['specialization']??$d['department'])?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
              <label style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px">Date <span style="color:#ef4444">*</span></label>
              <input type="date" id="bk-date" min="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>" style="width:100%;padding:11px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
            </div>
            <div>
              <label style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px">Time <span style="color:#ef4444">*</span></label>
              <input type="time" id="bk-time" value="09:00" style="width:100%;padding:11px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
            </div>
          </div>
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px">Type</label>
            <select id="bk-type" style="width:100%;padding:11px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option>OPD</option><option>Follow-up</option><option>Consultation</option>
            </select>
          </div>
          <div>
            <label style="font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px">Chief Complaint</label>
            <textarea id="bk-comp" rows="3" placeholder="Describe your symptoms or reason for visit..." style="width:100%;padding:11px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none;resize:none"></textarea>
          </div>
          <div id="bk-msg" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600"></div>
          <div style="display:flex;gap:10px">
            <button onclick="closeBookModal()" style="flex:1;padding:12px;background:var(--surface2);border:1.5px solid var(--border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;font-weight:600;cursor:pointer">Cancel</button>
            <button id="bk-btn" onclick="bookAppt()" style="flex:2;padding:12px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:10px;font-family:'Inter',sans-serif;font-size:14px;font-weight:700;cursor:pointer;transition:all .2s">✅ Confirm Booking</button>
          </div>
        </div>
      </div>

      <div class="pt-card">
        <div class="ptc-head">
          <div class="ptc-title">📅 My Appointments</div>
          <button onclick="openBookModal()" style="padding:9px 18px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:10px;font-family:'Inter',sans-serif;font-size:13px;font-weight:700;cursor:pointer;transition:all .2s">+ Book Appointment</button>
        </div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Department</th><th>Type</th><th>Status</th></tr></thead>
            <tbody>
              <?php $myAppts->data_seek(0); while($a=$myAppts->fetch_assoc()):
                $stC=['Completed'=>'b-info','Waiting'=>'b-warn','Confirmed'=>'b-success','Pending'=>'b-warn','Cancelled'=>'b-gray','In Progress'=>'b-purple'];
              ?>
              <tr>
                <td><b><?=date('d M Y',strtotime($a['appointment_date']))?></b></td>
                <td><?php $h=intval(substr($a['appointment_time'],0,2)); echo ($h%12?:12).':'.substr($a['appointment_time'],3,2).' '.($h<12?'AM':'PM'); ?></td>
                <td>Dr. <?=htmlspecialchars($a['dname'])?></td>
                <td><?=htmlspecialchars($a['department']??'General')?></td>
                <td><span class="badge b-purple"><?=$a['type']?></span></td>
                <td><span class="badge <?=$stC[$a['status']]??'b-gray'?>"><?=$a['status']?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ═══ PRESCRIPTIONS ═══ -->
    <div class="section" id="sec-prescriptions">
      <?php $myRxs->data_seek(0); while($r=$myRxs->fetch_assoc()):
        $rxData = htmlspecialchars(json_encode([
          'id'       => $r['prescription_id'],
          'diag'     => $r['diagnosis'] ?? '',
          'meds'     => $r['medicines'] ?? '',
          'inst'     => $r['instructions'] ?? '',
          'nv'       => $r['next_visit'] ? date('d M Y', strtotime($r['next_visit'])) : '',
          'doctor'   => $r['dname'],
          'date'     => date('d M Y', strtotime($r['created_at'])),
          'patient'  => $pname,
        ]), ENT_QUOTES);
      ?>
      <div class="pt-card" style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:14px;flex-wrap:wrap;gap:10px">
          <div>
            <div style="font-weight:700;font-size:15px;color:var(--text)"><?=htmlspecialchars($r['diagnosis']??'Prescription')?></div>
            <div style="font-size:12px;color:var(--text2);margin-top:3px"><?=$r['prescription_id']?> &nbsp;·&nbsp; Dr. <?=htmlspecialchars($r['dname'])?> &nbsp;·&nbsp; <?=date('d M Y',strtotime($r['created_at']))?></div>
          </div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <?php if($r['next_visit']): ?><div style="font-size:12px;color:#6d28d9;font-weight:600">📅 Next: <?=date('d M Y',strtotime($r['next_visit']))?></div><?php endif; ?>
            <button onclick='printRx(<?=$rxData?>)' style="padding:7px 16px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:8px;font-family:'Inter',sans-serif;font-size:12px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:5px">🖨️ Print</button>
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
      <?php endwhile; ?>

      <!-- Hidden Prescription Print Template -->
      <div id="rx-print-area" style="display:none"></div>
    </div>

    <!-- ═══ LAB REPORTS ═══ -->
    <div class="section" id="sec-reports">
      <div class="pt-card">
        <div class="ptc-head"><div class="ptc-title">🧪 Lab Reports</div></div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Report ID</th><th>Test</th><th>Date</th><th>Result</th><th>Status</th></tr></thead>
            <tbody>
              <?php $myLabs->data_seek(0); while($l=$myLabs->fetch_assoc()): ?>
              <tr>
                <td style="color:#6d28d9;font-weight:600"><?=$l['report_id']?></td>
                <td><b><?=htmlspecialchars($l['test_name'])?></b></td>
                <td><?=date('d M Y',strtotime($l['report_date']))?></td>
                <td style="font-size:12px;max-width:200px"><?=htmlspecialchars($l['result']??'Awaiting...')?></td>
                <td><span class="badge <?=$l['status']==='Done'?'b-success':'b-warn'?>"><?=$l['status']?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ═══ BILLING ═══ -->
    <div class="section" id="sec-billing">
      <div class="pt-card">
        <div class="ptc-head"><div class="ptc-title">💰 My Bills</div></div>
        <div class="pt-table-wrap">
          <table class="pt-table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Services</th><th>Amount</th><th>Mode</th><th>Status</th><th>Print</th></tr></thead>
            <tbody>
              <?php $myBills->data_seek(0); while($b=$myBills->fetch_assoc()):
                $billData = htmlspecialchars(json_encode([
                  'invoice'  => $b['invoice_no'],
                  'date'     => date('d M Y', strtotime($b['bill_date'])),
                  'services' => $b['services'],
                  'gross'    => number_format($b['gross_amount'] ?? $b['net_amount'], 2),
                  'discount' => number_format($b['discount'] ?? 0, 2),
                  'net'      => number_format($b['net_amount'], 2),
                  'mode'     => $b['payment_mode'],
                  'status'   => $b['status'],
                  'patient'  => $pname,
                ]), ENT_QUOTES);
              ?>
              <tr>
                <td style="color:#6d28d9;font-weight:600"><?=$b['invoice_no']?></td>
                <td><?=date('d M Y',strtotime($b['bill_date']))?></td>
                <td style="font-size:12px"><?=htmlspecialchars($b['services'])?></td>
                <td><b>₹<?=number_format($b['net_amount'],2)?></b></td>
                <td><?=$b['payment_mode']?></td>
                <td><span class="badge <?=$b['status']==='Paid'?'b-success':'b-warn'?>"><?=$b['status']?></span></td>
                <td><button onclick='printBill(<?=$billData?>)' style="padding:5px 12px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer">🖨️ Print</button></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
      <!-- Hidden Bill Print Template -->
      <div id="bill-print-area" style="display:none"></div>
    </div>

    <!-- ═══ FEEDBACK ═══ -->
    <div class="section" id="sec-feedback">
      <div class="dash-grid-2">
        <!-- Feedback Form -->
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">⭐ Share Your Feedback</div></div>
          <div id="fb-success" style="display:none;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:10px;padding:14px;margin-bottom:16px;color:#059669;font-size:13px;font-weight:600">
            ✅ Thank you! Your feedback has been submitted.
          </div>

          <!-- Star Rating -->
          <div style="margin-bottom:20px">
            <div style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px">Your Rating</div>
            <div class="star-row" id="star-row">
              <?php for($i=1;$i<=5;$i++): ?>
              <span class="star <?=$i<=5?'lit':''?>" data-val="<?=$i?>" onclick="setRating(<?=$i?>)">★</span>
              <?php endfor; ?>
            </div>
            <input type="hidden" id="fb-rating" value="5">
          </div>

          <div class="fg" style="margin-bottom:16px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Category</label>
            <select id="fb-cat" style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option>General</option><option>Doctor</option><option>Staff</option>
              <option>Cleanliness</option><option>Waiting Time</option><option>Treatment</option><option>Food</option>
            </select>
          </div>

          <div class="fg" style="margin-bottom:16px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Doctor (Optional)</label>
            <select id="fb-doc" style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none">
              <option value="">No specific doctor</option>
              <?php $myDoctors->data_seek(0); while($d=$myDoctors->fetch_assoc()): ?>
              <option value="<?=$d['id']?>">Dr. <?=htmlspecialchars($d['full_name'])?> (<?=htmlspecialchars($d['specialization'])?>)</option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="fg" style="margin-bottom:20px">
            <label style="font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:8px">Your Message</label>
            <textarea id="fb-msg" rows="5" placeholder="Share your experience with us..." style="width:100%;padding:12px 14px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none;resize:vertical;min-height:120px"></textarea>
          </div>

          <button onclick="submitFeedback()" style="width:100%;padding:13px;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:white;border:none;border-radius:12px;font-family:'Inter',sans-serif;font-size:14px;font-weight:700;cursor:pointer;transition:all .2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
            ⭐ Submit Feedback
          </button>
        </div>

        <!-- Previous Feedback -->
        <div class="pt-card">
          <div class="ptc-head"><div class="ptc-title">📝 My Previous Feedback</div></div>
          <?php $myFeedback->data_seek(0); $hasFb=false; while($f=$myFeedback->fetch_assoc()): $hasFb=true; ?>
          <div style="background:var(--surface2);border-radius:12px;padding:16px;margin-bottom:12px;border-left:3px solid <?=$f['rating']>=4?'#6d28d9':($f['rating']>=3?'#f59e0b':'#ef4444')?>">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
              <span style="font-weight:600;font-size:13px;color:var(--text)"><?=$f['category']?></span>
              <div>
                <?php for($i=1;$i<=5;$i++): ?>
                <span style="color:<?=$i<=$f['rating']?'#f59e0b':'#d1d5db'?>;font-size:14px">★</span>
                <?php endfor; ?>
              </div>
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

<script>
// Theme
var theme = localStorage.getItem('gh_theme') || 'light';
document.documentElement.setAttribute('data-theme', theme);
document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️' : '🌙';

function toggleTheme() {
    theme = theme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('gh_theme', theme);
    document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️' : '🌙';
}

// Section nav
var sectionTitles = { overview:'My Health Dashboard', appointments:'My Appointments', prescriptions:'My Prescriptions', reports:'Lab Reports', billing:'Billing & Invoices', feedback:'Feedback' };
function showSection(id, el) {
    document.querySelectorAll('.section').forEach(function(s){ s.classList.remove('active'); });
    document.querySelectorAll('.sb-item').forEach(function(s){ s.classList.remove('active'); });
    document.getElementById('sec-' + id).classList.add('active');
    if (el) el.classList.add('active');
    else { document.querySelectorAll('.sb-item').forEach(function(a){ if(a.getAttribute('onclick') && a.getAttribute('onclick').includes("'"+id+"'")) a.classList.add('active'); }); }
    document.getElementById('section-title').textContent = sectionTitles[id] || 'Dashboard';
    return false;
}

// Counter
window.addEventListener('load', function() {
    document.querySelectorAll('[data-target]').forEach(function(el) {
        var t = parseInt(el.getAttribute('data-target')) || 0;
        if (!t) return;
        var s = 0, inc = t / 60;
        var timer = setInterval(function(){ s += inc; if(s >= t){ s = t; clearInterval(timer); } el.textContent = Math.floor(s); }, 16);
    });
});

// Star rating
function setRating(val) {
    document.getElementById('fb-rating').value = val;
    document.querySelectorAll('.star').forEach(function(s, i) {
        s.classList.toggle('lit', i < val);
    });
}

// Feedback submit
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
    } else { alert(data.message); }
}

// ── Print Prescription ──
function printRx(r) {
    var html = '<div style="padding:36px;font-family:Arial,sans-serif;max-width:700px;margin:0 auto">'
        + '<div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">'
        + '<h2 style="color:#4c1d95;margin:0;font-size:22px">🏥 SmartCare Hospital</h2>'
        + '<p style="margin:4px 0;font-size:12px;color:#666">123 Medical Lane, Healthcare City &nbsp;|&nbsp; Ph: 9999999999</p>'
        + '<h3 style="margin:10px 0 0;letter-spacing:2px;font-size:15px">PRESCRIPTION</h3>'
        + '</div>'
        + '<div style="display:flex;justify-content:space-between;margin-bottom:18px;font-size:13px;flex-wrap:wrap;gap:8px">'
        + '<div><b>Patient:</b> ' + r.patient + '</div>'
        + '<div><b>Date:</b> ' + r.date + '</div>'
        + '<div><b>Doctor:</b> Dr. ' + r.doctor + '</div>'
        + '<div><b>Rx ID:</b> ' + r.id + '</div>'
        + '</div>'
        + '<div style="margin-bottom:14px;font-size:14px"><b>Diagnosis:</b> ' + r.diag + '</div>'
        + '<div style="margin-bottom:14px">'
        + '<b style="font-size:14px">Rx — Medicines:</b>'
        + '<pre style="font-family:Arial;font-size:13px;background:#f8fafc;padding:14px;border-radius:8px;border-left:4px solid #4c1d95;margin-top:8px;white-space:pre-wrap;line-height:1.7">' + r.meds + '</pre>'
        + '</div>'
        + (r.inst ? '<div style="margin-bottom:14px;font-size:13px;padding:12px;background:#f0fdf4;border-radius:8px;border-left:3px solid #6d28d9"><b>Instructions:</b><br>' + r.inst + '</div>' : '')
        + (r.nv  ? '<div style="font-size:13px;margin-bottom:14px"><b>Next Visit:</b> ' + r.nv + '</div>' : '')
        + '<div style="margin-top:50px;display:flex;justify-content:space-between;font-size:12px;border-top:1px dashed #ccc;padding-top:16px">'
        + '<span style="color:#888">This is a computer-generated prescription.</span>'
        + '<div style="text-align:right"><div style="border-top:1px solid #333;padding-top:6px;min-width:180px">Doctor\'s Signature</div></div>'
        + '</div></div>';
    var el = document.getElementById('rx-print-area');
    el.innerHTML = html; el.style.display = 'block';
    window.print();
    el.style.display = 'none'; el.innerHTML = '';
}

// ── Print Bill ──
function printBill(b) {
    var statusColor = b.status === 'Paid' ? '#059669' : '#d97706';
    var html = '<div style="padding:36px;font-family:Arial,sans-serif;max-width:700px;margin:0 auto">'
        + '<div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">'
        + '<h2 style="color:#4c1d95;margin:0;font-size:22px">🏥 SmartCare Hospital</h2>'
        + '<p style="margin:4px 0;font-size:12px;color:#666">123 Medical Lane, Healthcare City &nbsp;|&nbsp; Ph: 9999999999</p>'
        + '<h3 style="margin:10px 0 0;letter-spacing:2px;font-size:15px">PAYMENT RECEIPT</h3>'
        + '</div>'
        + '<div style="display:flex;justify-content:space-between;margin-bottom:20px;font-size:13px;flex-wrap:wrap;gap:8px">'
        + '<div><b>Patient:</b> ' + b.patient + '</div>'
        + '<div><b>Invoice:</b> ' + b.invoice + '</div>'
        + '<div><b>Date:</b> ' + b.date + '</div>'
        + '<div><b>Payment Mode:</b> ' + b.mode + '</div>'
        + '</div>'
        + '<table style="width:100%;border-collapse:collapse;font-size:14px;margin-bottom:20px">'
        + '<thead><tr style="background:#4c1d95;color:white"><th style="padding:10px 14px;text-align:left">Description</th><th style="padding:10px 14px;text-align:right">Amount</th></tr></thead>'
        + '<tbody>'
        + '<tr style="border-bottom:1px solid #e5e7eb"><td style="padding:10px 14px">' + b.services + '</td><td style="padding:10px 14px;text-align:right">₹' + b.gross + '</td></tr>'
        + (parseFloat(b.discount) > 0 ? '<tr style="border-bottom:1px solid #e5e7eb"><td style="padding:10px 14px;color:#059669">Discount</td><td style="padding:10px 14px;text-align:right;color:#059669">- ₹' + b.discount + '</td></tr>' : '')
        + '<tr style="background:#f8fafc;font-weight:700"><td style="padding:12px 14px;font-size:15px">Net Payable</td><td style="padding:12px 14px;text-align:right;font-size:16px;color:#4c1d95">₹' + b.net + '</td></tr>'
        + '</tbody></table>'
        + '<div style="text-align:center;padding:14px;border-radius:10px;background:' + (b.status==='Paid'?'#f0fdf4':'#fffbeb') + ';border:1px solid ' + statusColor + ';font-size:16px;font-weight:700;color:' + statusColor + ';margin-bottom:20px">'
        + (b.status==='Paid' ? '✅ PAID' : '⏳ PAYMENT PENDING') + '</div>'
        + '<div style="font-size:11px;color:#9ca3af;text-align:center;border-top:1px dashed #e5e7eb;padding-top:14px">This is a computer-generated receipt. No signature required.</div>'
        + '</div>';
    var el = document.getElementById('bill-print-area');
    el.innerHTML = html; el.style.display = 'block';
    window.print();
    el.style.display = 'none'; el.innerHTML = '';
}
</script>

<style>
@media print {
  body * { visibility: hidden; }
  #rx-print-area, #rx-print-area *,
  #bill-print-area, #bill-print-area * { visibility: visible; }
  #rx-print-area { position: fixed; top: 0; left: 0; width: 100%; }
  #bill-print-area { position: fixed; top: 0; left: 0; width: 100%; }
}
</style>
function openBookModal() {
    document.getElementById('book-modal-overlay').style.display = 'block';
    document.getElementById('book-modal').style.display = 'block';
    document.getElementById('bk-msg').style.display = 'none';
}
function closeBookModal() {
    document.getElementById('book-modal-overlay').style.display = 'none';
    document.getElementById('book-modal').style.display = 'none';
}
async function bookAppt() {
    var docId = document.getElementById('bk-doc').value;
    var date  = document.getElementById('bk-date').value;
    var time  = document.getElementById('bk-time').value;
    var msgEl = document.getElementById('bk-msg');
    if (!docId || !date || !time) {
        msgEl.style.display = 'block';
        msgEl.style.background = 'rgba(239,68,68,.1)';
        msgEl.style.color = '#ef4444';
        msgEl.style.border = '1px solid rgba(239,68,68,.25)';
        msgEl.textContent = '⚠️ Please select a doctor, date, and time.';
        return;
    }
    var btn = document.getElementById('bk-btn');
    btn.disabled = true; btn.textContent = '⏳ Booking...';
    var fd = new FormData();
    fd.append('action', 'book_appt');
    fd.append('doctor_id', docId);
    fd.append('appointment_date', date);
    fd.append('appointment_time', time);
    fd.append('type', document.getElementById('bk-type').value);
    fd.append('complaint', document.getElementById('bk-comp').value);
    var res = await fetch('dashboard.php', { method: 'POST', body: fd });
    var data = await res.json();
    btn.disabled = false; btn.textContent = '✅ Confirm Booking';
    msgEl.style.display = 'block';
    if (data.success) {
        msgEl.style.background = 'rgba(16,185,129,.1)';
        msgEl.style.color = '#059669';
        msgEl.style.border = '1px solid rgba(16,185,129,.25)';
        msgEl.textContent = '✅ ' + data.message;
        setTimeout(function(){ closeBookModal(); location.reload(); }, 1800);
    } else {
        msgEl.style.background = 'rgba(239,68,68,.1)';
        msgEl.style.color = '#ef4444';
        msgEl.style.border = '1px solid rgba(239,68,68,.25)';
        msgEl.textContent = '⚠️ ' + data.message;
    }
}
</script>
</body>
</html>
