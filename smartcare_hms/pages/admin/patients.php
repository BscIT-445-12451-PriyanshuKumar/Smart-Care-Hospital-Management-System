<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

// ── AJAX handlers ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    // VIEW patient full detail
    if ($action === 'view') {
        $id = intval($_POST['id']);
        $p  = $db->query("
            SELECT p.*, CONCAT(p.first_name,' ',p.last_name) as full_name,
                   d.full_name as doctor_name, d.specialization as doc_spec, d.phone as doc_phone
            FROM patients p LEFT JOIN doctors d ON p.assigned_doctor = d.id
            WHERE p.id = $id LIMIT 1
        ")->fetch_assoc();

        if (!$p) { echo json_encode(['success'=>false,'message'=>'Patient not found']); exit; }

        // Appointments
        $appts = $db->query("
            SELECT a.appointment_date, a.appointment_time, a.type, a.status, a.complaint,
                   d.full_name as dname
            FROM appointments a JOIN doctors d ON a.doctor_id = d.id
            WHERE a.patient_id = $id ORDER BY a.appointment_date DESC LIMIT 10
        ")->fetch_all(MYSQLI_ASSOC);

        // Prescriptions
        $rxs = $db->query("
            SELECT r.prescription_id, r.diagnosis, r.medicines, r.instructions, r.next_visit, r.created_at,
                   d.full_name as dname
            FROM prescriptions r JOIN doctors d ON r.doctor_id = d.id
            WHERE r.patient_id = $id ORDER BY r.created_at DESC LIMIT 5
        ")->fetch_all(MYSQLI_ASSOC);

        // Billing
        $bills = $db->query("
            SELECT invoice_no, services, amount, net_amount, payment_mode, status, bill_date
            FROM billing WHERE patient_id = $id ORDER BY id DESC LIMIT 5
        ")->fetch_all(MYSQLI_ASSOC);

        // Lab Reports
        $labs = $db->query("
            SELECT report_id, test_name, report_date, result, status
            FROM lab_reports WHERE patient_id = $id ORDER BY id DESC LIMIT 5
        ")->fetch_all(MYSQLI_ASSOC);

        echo json_encode([
            'success'  => true,
            'patient'  => $p,
            'appts'    => $appts,
            'rxs'      => $rxs,
            'bills'    => $bills,
            'labs'     => $labs,
        ]);
        exit;
    }

    // ADD patient
    if ($action === 'add') {
        $maxRow = $db->query("SELECT MAX(CAST(SUBSTRING(patient_id,2) AS UNSIGNED)) as m FROM patients WHERE patient_id REGEXP '^P[0-9]+'");
        $maxNum = $maxRow ? ($maxRow->fetch_assoc()['m'] ?? 0) : 0;
        $pid = 'P' . str_pad($maxNum + 1, 3, '0', STR_PAD_LEFT);
        while ($db->query("SELECT id FROM patients WHERE patient_id='$pid'")->num_rows > 0) {
            $maxNum++;
            $pid = 'P' . str_pad($maxNum + 1, 3, '0', STR_PAD_LEFT);
        }
        $fn   = $db->real_escape_string($_POST['first_name']);
        $ln   = $db->real_escape_string($_POST['last_name']);
        $dob  = $db->real_escape_string($_POST['dob']??'');
        $gen  = $db->real_escape_string($_POST['gender']??'male');
        $bg   = $db->real_escape_string($_POST['blood_group']??'');
        $ph   = $db->real_escape_string($_POST['phone']);
        $em   = $db->real_escape_string($_POST['email']??'');
        $ec   = $db->real_escape_string($_POST['emergency_contact']??'');

        // Phone validation: exactly 10 digits
        if (!preg_match('/^\d{10}$/', trim($_POST['phone']??''))) {
            echo json_encode(['success'=>false,'message'=>'Phone number sirf 10 digits ka hona chahiye.']);
            exit;
        }
        if (!empty(trim($_POST['emergency_contact']??'')) && !preg_match('/^\d{10}$/', trim($_POST['emergency_contact']))) {
            echo json_encode(['success'=>false,'message'=>'Emergency contact bhi sirf 10 digits ka hona chahiye.']);
            exit;
        }
        $ins  = $db->real_escape_string($_POST['insurance_no']??'');
        $addr = $db->real_escape_string($_POST['address']??'');
        $dept = $db->real_escape_string($_POST['department']??'General');
        $doc  = intval($_POST['assigned_doctor']??0) ?: 'NULL';
        $st   = $db->real_escape_string($_POST['status']??'OPD');
        $by   = $_SESSION['user_id'];
        $sql  = "INSERT INTO patients (patient_id,first_name,last_name,dob,gender,blood_group,phone,email,emergency_contact,insurance_no,address,department,assigned_doctor,status,registered_by)
                 VALUES ('$pid','$fn','$ln','$dob','$gen','$bg','$ph','$em','$ec','$ins','$addr','$dept',$doc,'$st',$by)";
        if ($db->query($sql)) {
            $newPatientId = $db->insert_id;
            $rawFn = strtolower(trim($_POST['first_name'] ?? ''));
            $rawLn = strtolower(trim($_POST['last_name']  ?? ''));
            $rawFn = preg_replace('/[^a-z0-9]/', '', $rawFn);
            $rawLn = preg_replace('/[^a-z0-9]/', '', $rawLn);
            $baseUsername = $rawFn . ($rawLn ? '.' . $rawLn : '');
            if (!$baseUsername) $baseUsername = 'patient' . $newPatientId;
            $uname = $baseUsername; $counter = 1;
            while ($db->query("SELECT id FROM patient_accounts WHERE username='$uname'")->num_rows > 0) {
                $uname = $baseUsername . $counter; $counter++;
            }
            $rawPhone    = trim($_POST['phone'] ?? '');
            $defaultPass = $rawPhone;
            $safeUname   = $db->real_escape_string($uname);
            $safePass    = $db->real_escape_string($defaultPass);
            $db->query("INSERT INTO patient_accounts (patient_id, username, password, status) VALUES ($newPatientId, '$safeUname', '$safePass', 'active')");
            echo json_encode(['success'=>true,'message'=>"Patient $pid added! Login: $uname / $defaultPass"]);
        }
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->query("DELETE FROM patients WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Patient deleted.']);
        exit;
    }

    if ($action === 'update_status') {
        $id = intval($_POST['id']);
        $st = $db->real_escape_string($_POST['status']);
        $db->query("UPDATE patients SET status='$st' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Status updated.']);
        exit;
    }

    // Create/reset login account for any patient
    if ($action === 'create_account') {
        $id = intval($_POST['id']);
        $p  = $db->query("SELECT * FROM patients WHERE id=$id")->fetch_assoc();
        if (!$p) { echo json_encode(['success'=>false,'message'=>'Patient not found']); exit; }
        $rawFn = preg_replace('/[^a-z0-9]/', '', strtolower($p['first_name']));
        $rawLn = preg_replace('/[^a-z0-9]/', '', strtolower($p['last_name'] ?? ''));
        $baseUsername = $rawFn . ($rawLn ? '.' . $rawLn : '');
        if (!$baseUsername) $baseUsername = 'patient' . $id;
        $uname = $baseUsername; $counter = 1;
        // Check uniqueness but skip if it's already this patient's account
        while (true) {
            $chk = $db->query("SELECT id, patient_id FROM patient_accounts WHERE username='$uname'")->fetch_assoc();
            if (!$chk || $chk['patient_id'] == $id) break;
            $uname = $baseUsername . $counter; $counter++;
        }
        $defaultPass = $p['phone'];
        $safeUname   = $db->real_escape_string($uname);
        $safePass    = $db->real_escape_string($defaultPass);
        // Upsert
        $exists = $db->query("SELECT id FROM patient_accounts WHERE patient_id=$id")->num_rows > 0;
        if ($exists) {
            $db->query("UPDATE patient_accounts SET username='$safeUname', password='$safePass', status='active' WHERE patient_id=$id");
        } else {
            $db->query("INSERT INTO patient_accounts (patient_id, username, password, status) VALUES ($id, '$safeUname', '$safePass', 'active')");
        }
        echo json_encode(['success'=>true,'message'=>"Account ready! Username: $uname | Password: $defaultPass"]);
        exit;
    }
}

$pageTitle    = 'Patients';
$pageSubtitle = 'Manage all patient records';
$activeMenu   = 'patients';
$topActionBtn = "window.open('../../register.php','_blank')";

$patients    = $db->query("SELECT p.*, CONCAT(p.first_name,' ',p.last_name) as full_name, d.full_name as doctor_name FROM patients p LEFT JOIN doctors d ON p.assigned_doctor = d.id ORDER BY p.id DESC");
$doctorsList = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");

include '../../includes/header.php';
?>

<style>
.view-modal{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:white;border-radius:20px;width:860px;max-width:97vw;max-height:92vh;overflow-y:auto;box-shadow:0 32px 80px rgba(0,0,0,.3);z-index:1000;display:none}
.view-modal.open{display:block;animation:mup .3s ease}
@keyframes mup{from{opacity:0;transform:translate(-50%,-58%)}to{opacity:1;transform:translate(-50%,-50%)}}
.pt-hero{background:linear-gradient(135deg,#4c1d95,#6d28d9);color:white;padding:28px 32px;border-radius:20px 20px 0 0;display:flex;align-items:center;gap:20px}
.pt-avatar-big{width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;flex-shrink:0;border:3px solid rgba(255,255,255,.4)}
.pt-hero h2{font-size:22px;font-weight:700;margin-bottom:4px}
.pt-hero p{font-size:13px;opacity:.85}
.pt-tabs{display:flex;border-bottom:2px solid #e2e8f0;padding:0 28px;background:#fafafa}
.pt-tab{padding:14px 20px;font-size:13px;font-weight:600;color:#6b7280;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;transition:all .2s}
.pt-tab.active{color:#4c1d95;border-bottom-color:#4c1d95}
.pt-tab:hover{color:#4c1d95}
.pt-panel{display:none;padding:28px 32px}
.pt-panel.active{display:block}
.info-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:20px}
.info-box{background:#f8fafc;border-radius:10px;padding:14px 16px}
.info-box .ib-label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px}
.info-box .ib-val{font-size:14px;font-weight:600;color:#1a1a2e}
.timeline-item{display:flex;gap:14px;padding:12px 0;border-bottom:1px solid #f0f4f8}
.timeline-item:last-child{border-bottom:none}
.tl-dot{width:10px;height:10px;border-radius:50%;background:var(--primary);margin-top:5px;flex-shrink:0}
.tl-date{font-size:11px;color:#6b7280;font-weight:600;white-space:nowrap}
.tl-title{font-size:14px;font-weight:600;color:#1a1a2e}
.tl-sub{font-size:12px;color:#6b7280;margin-top:2px}
.empty-state{text-align:center;padding:36px;color:#9ca3af;font-size:14px}
.empty-state span{font-size:36px;display:block;margin-bottom:8px}
.close-view{position:absolute;top:18px;right:22px;background:rgba(255,255,255,.2);border:none;color:white;width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center}
.print-btn{position:absolute;top:18px;right:62px;background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.5);color:white;padding:6px 14px;border-radius:20px;cursor:pointer;font-size:13px;font-weight:600;display:flex;align-items:center;gap:5px;transition:background .2s}
.print-btn:hover{background:rgba(255,255,255,.35)}
@media print{
  body *{visibility:hidden}
  #print-area,#print-area *{visibility:visible}
  #print-area{position:fixed;top:0;left:0;width:100%;padding:20px;font-family:Arial,sans-serif;font-size:12px;color:#000}
  .no-print{display:none!important}
}

</style>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">All Patients (<?= $patients->num_rows ?>)</div></div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <input type="text" id="ptSearch" placeholder="🔍 Search patients..." onkeyup="filterTablePaged()" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
      <div style="display:flex;align-items:center;gap:8px;background:rgba(109,40,217,.1);border:1px solid rgba(109,40,217,.3);border-radius:8px;padding:8px 14px;font-size:13px;color:var(--teal)">
        🔗 Patient Self-Reg: <a href="../../register.php" target="_blank" style="color:var(--teal);font-weight:700;text-decoration:underline">register.php</a>
      </div>
      <select id="rowsPerPage" onchange="renderPage(1)" style="padding:8px 12px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none;background:var(--surface,#fff);color:var(--text,#222)">
        <option value="15">15 rows</option>
        <option value="20" selected>20 rows</option>
        <option value="30">30 rows</option>
        <option value="50">50 rows</option>
      </select>
    </div>
  </div>
  <div class="table-wrap">
    <table id="ptTable">
      <thead><tr><th>ID</th><th>Name</th><th>Age/Gender</th><th>Blood</th><th>Department</th><th>Doctor</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php while($p = $patients->fetch_assoc()):
          $age = $p['dob'] ? date_diff(date_create($p['dob']), date_create('today'))->y : 'N/A';
          $stMap = ['Admitted'=>'badge-success','OPD'=>'badge-info','Discharged'=>'badge-warning','Critical'=>'badge-danger','Emergency'=>'badge-danger','IPD'=>'badge-purple'];
        ?>
        <tr>
          <td class="text-primary"><?= $p['patient_id'] ?></td>
          <td><b><?= htmlspecialchars($p['full_name']) ?></b><br><span class="text-muted" style="font-size:11px"><?= $p['phone'] ?></span></td>
          <td><?= $age ?> yrs / <?= ucfirst($p['gender']??'') ?></td>
          <td><span class="badge badge-info"><?= $p['blood_group']??'?' ?></span></td>
          <td><?= htmlspecialchars($p['department']??'General') ?></td>
          <td><?= htmlspecialchars($p['doctor_name']??'Not Assigned') ?></td>
          <td>
            <select onchange="updateStatus(<?= $p['id'] ?>,this.value)" style="padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:white">
              <?php foreach(['OPD','IPD','Admitted','Discharged','Critical','Emergency'] as $st): ?>
              <option value="<?= $st ?>" <?= $p['status']===$st?'selected':'' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-sm btn-primary" onclick="viewPatient(<?= $p['id'] ?>)">👁 View</button>
            <button class="btn btn-sm btn-danger" onclick="deletePatient(<?= $p['id'] ?>,'<?= addslashes(htmlspecialchars($p['full_name'])) ?>')">🗑</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <div id="pt-pagination" style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-top:1px solid var(--border)">
    <div id="pt-page-info"></div>
    <div id="pt-pages"></div>
  </div>
</div>

<!-- ════════ VIEW PATIENT MODAL ════════ -->
<div class="view-modal" id="view-patient-modal" onclick="event.stopPropagation()">
  <button class="close-view" onclick="closeViewModal()">✕</button>
  <button class="print-btn no-print" onclick="printPatient()">🖨️ Print</button>

  <!-- Hero -->
  <div class="pt-hero">
    <div class="pt-avatar-big" id="vp-avatar">P</div>
    <div style="flex:1">
      <h2 id="vp-name">Patient Name</h2>
      <p id="vp-subinfo">ID · Department · Doctor</p>
    </div>
    <div style="text-align:right">
      <div id="vp-status-badge" style="display:inline-block;padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;background:rgba(255,255,255,.2)">OPD</div>
      <div id="vp-blood" style="font-size:22px;margin-top:6px;font-weight:700"></div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="pt-tabs">
    <div class="pt-tab active" onclick="switchTab('info',this)">📋 Patient Info</div>
    <div class="pt-tab" onclick="switchTab('appts',this)">📅 Appointments</div>
    <div class="pt-tab" onclick="switchTab('rx',this)">💊 Prescriptions</div>
    <div class="pt-tab" onclick="switchTab('labs',this)">🧪 Lab Reports</div>
    <div class="pt-tab" onclick="switchTab('bills',this)">💰 Billing</div>
  </div>

  <!-- INFO Panel -->
  <div class="pt-panel active" id="pt-info">
    <div class="info-grid" id="vp-info-grid"></div>
    <div id="vp-address-box" style="background:#f8fafc;border-radius:10px;padding:14px 16px;margin-bottom:16px">
      <div style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">📍 Address</div>
      <div id="vp-address" style="font-size:14px;color:#1a1a2e">—</div>
    </div>
    <div id="vp-doctor-box" style="background:#eff8ff;border:2px solid #a78bfa;border-radius:10px;padding:14px 16px">
      <div style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">👨‍⚕️ Assigned Doctor</div>
      <div id="vp-doctor-info" style="font-size:14px;color:#4c1d95;font-weight:600">Not Assigned</div>
    </div>
  </div>

  <!-- APPOINTMENTS Panel -->
  <div class="pt-panel" id="pt-appts">
    <div id="vp-appts-list"></div>
  </div>

  <!-- PRESCRIPTIONS Panel -->
  <div class="pt-panel" id="pt-rx">
    <div id="vp-rx-list"></div>
  </div>

  <!-- LAB REPORTS Panel -->
  <div class="pt-panel" id="pt-labs">
    <div id="vp-labs-list"></div>
  </div>

  <!-- BILLING Panel -->
  <div class="pt-panel" id="pt-bills">
    <div id="vp-bills-list"></div>
  </div>
</div>

<!-- PRINT AREA -->
<div id="print-area" style="display:none"></div>

<script>
// ── VIEW PATIENT ──────────────────────────────────────────
async function viewPatient(id) {
    showToast('Loading patient details...', 'info');
    const res = await apiCall('patients.php', { action: 'view', id });
    if (!res.success) { showToast(res.message || 'Error loading patient', 'error'); return; }

    const p = res.patient;
    const age = p.dob ? calcAge(p.dob) : 'N/A';

    // Hero
    document.getElementById('vp-avatar').textContent = p.full_name ? p.full_name[0].toUpperCase() : 'P';
    document.getElementById('vp-name').textContent   = p.full_name || '—';
    document.getElementById('vp-subinfo').textContent = (p.patient_id||'') + '  ·  ' + (p.department||'General') + '  ·  ' + (p.doctor_name||'No Doctor');
    document.getElementById('vp-status-badge').textContent = p.status || 'OPD';
    document.getElementById('vp-blood').textContent = p.blood_group ? '🩸 ' + p.blood_group : '';

    // Info grid
    const infoItems = [
        { label: 'Patient ID',        val: p.patient_id || '—' },
        { label: 'Age',               val: age + ' years' },
        { label: 'Gender',            val: cap(p.gender) || '—' },
        { label: 'Date of Birth',     val: p.dob ? fmtDate(p.dob) : '—' },
        { label: 'Blood Group',       val: p.blood_group || '—' },
        { label: 'Phone',             val: p.phone || '—' },
        { label: 'Email',             val: p.email || '—' },
        { label: 'Emergency Contact', val: p.emergency_contact || '—' },
        { label: 'Insurance No.',     val: p.insurance_no || '—' },
        { label: 'Department',        val: p.department || 'General' },
        { label: 'Status',            val: p.status || '—' },
        { label: 'Registered',        val: p.created_at ? fmtDate(p.created_at) : '—' },
    ];
    document.getElementById('vp-info-grid').innerHTML = infoItems.map(i =>
        `<div class="info-box"><div class="ib-label">${i.label}</div><div class="ib-val">${esc(i.val)}</div></div>`
    ).join('');

    document.getElementById('vp-address').textContent = p.address || 'Not provided';
    document.getElementById('vp-doctor-info').innerHTML = p.doctor_name
        ? `<b>${esc(p.doctor_name)}</b> — ${esc(p.doc_spec||'')}` +
          (p.doc_phone ? `<br><span style="font-size:12px;color:#6b7280">📞 ${esc(p.doc_phone)}</span>` : '')
        : '<span style="color:#9ca3af">Not assigned yet</span>';

    // Appointments
    const apptEl = document.getElementById('vp-appts-list');
    if (res.appts.length === 0) {
        apptEl.innerHTML = emptyState('📅', 'No appointments found');
    } else {
        apptEl.innerHTML = res.appts.map(a => `
            <div class="timeline-item">
              <div class="tl-dot"></div>
              <div style="flex:1">
                <div style="display:flex;justify-content:space-between;align-items:center">
                  <div class="tl-title">${esc(a.dname)}</div>
                  <span class="badge ${stBadge(a.status)}">${esc(a.status)}</span>
                </div>
                <div class="tl-sub">${fmtDate(a.appointment_date)} &nbsp;·&nbsp; ${fmtTime(a.appointment_time)} &nbsp;·&nbsp; <b>${esc(a.type)}</b></div>
                ${a.complaint ? `<div class="tl-sub" style="margin-top:4px;font-style:italic">"${esc(a.complaint)}"</div>` : ''}
              </div>
            </div>`).join('');
    }

    // Prescriptions
    const rxEl = document.getElementById('vp-rx-list');
    if (res.rxs.length === 0) {
        rxEl.innerHTML = emptyState('💊', 'No prescriptions found');
    } else {
        rxEl.innerHTML = res.rxs.map(r => `
            <div style="background:#f8fafc;border-radius:12px;padding:18px;margin-bottom:14px;border-left:4px solid #4c1d95">
              <div style="display:flex;justify-content:space-between;margin-bottom:10px">
                <div><b style="color:#4c1d95">${esc(r.prescription_id)}</b> &nbsp;·&nbsp; <span style="font-size:13px;color:#6b7280">${fmtDate(r.created_at)}</span></div>
                <span style="font-size:12px;color:#6b7280">Dr. ${esc(r.dname)}</span>
              </div>
              <div style="margin-bottom:8px"><span style="font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase">Diagnosis</span><br><b>${esc(r.diagnosis||'—')}</b></div>
              <div style="margin-bottom:8px"><span style="font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase">Medicines</span><pre style="font-family:inherit;font-size:13px;background:#fff;padding:10px;border-radius:8px;margin-top:4px;white-space:pre-wrap;border:1px solid #e2e8f0">${esc(r.medicines||'—')}</pre></div>
              ${r.instructions ? `<div><span style="font-size:12px;font-weight:700;color:#6b7280;text-transform:uppercase">Instructions</span><div style="font-size:13px;margin-top:4px">${esc(r.instructions)}</div></div>` : ''}
              ${r.next_visit ? `<div style="margin-top:8px;font-size:12px;color:#6d28d9;font-weight:600">📅 Next Visit: ${fmtDate(r.next_visit)}</div>` : ''}
            </div>`).join('');
    }

    // Lab Reports
    const labEl = document.getElementById('vp-labs-list');
    if (res.labs.length === 0) {
        labEl.innerHTML = emptyState('🧪', 'No lab reports found');
    } else {
        labEl.innerHTML = res.labs.map(l => `
            <div class="timeline-item">
              <div class="tl-dot" style="background:${l.status==='Done'?'#5b21b6':'#f4a261'}"></div>
              <div style="flex:1">
                <div style="display:flex;justify-content:space-between">
                  <div class="tl-title">${esc(l.test_name)}</div>
                  <span class="badge ${l.status==='Done'?'badge-success':'badge-warning'}">${esc(l.status)}</span>
                </div>
                <div class="tl-sub">${fmtDate(l.report_date)} &nbsp;·&nbsp; ${esc(l.report_id)}</div>
                ${l.result ? `<div style="font-size:13px;margin-top:6px;background:#f8fafc;padding:8px 12px;border-radius:8px">${esc(l.result)}</div>` : ''}
              </div>
            </div>`).join('');
    }

    // Billing
    const billEl = document.getElementById('vp-bills-list');
    if (res.bills.length === 0) {
        billEl.innerHTML = emptyState('💰', 'No billing records found');
    } else {
        let totalPaid = 0, totalPending = 0;
        res.bills.forEach(b => { if(b.status==='Paid') totalPaid+=parseFloat(b.net_amount||0); else totalPending+=parseFloat(b.net_amount||0); });
        billEl.innerHTML =
            `<div style="display:flex;gap:14px;margin-bottom:18px">
              <div style="flex:1;background:#d1fae5;border-radius:10px;padding:14px;text-align:center"><div style="font-size:11px;font-weight:700;color:#065f46;text-transform:uppercase">Total Paid</div><div style="font-size:22px;font-weight:700;color:#065f46">₹${totalPaid.toFixed(2)}</div></div>
              <div style="flex:1;background:#fef3c7;border-radius:10px;padding:14px;text-align:center"><div style="font-size:11px;font-weight:700;color:#92400e;text-transform:uppercase">Pending</div><div style="font-size:22px;font-weight:700;color:#92400e">₹${totalPending.toFixed(2)}</div></div>
            </div>` +
            res.bills.map(b => `
            <div class="timeline-item">
              <div class="tl-dot" style="background:${b.status==='Paid'?'#5b21b6':'#f4a261'}"></div>
              <div style="flex:1">
                <div style="display:flex;justify-content:space-between;align-items:center">
                  <div><b class="tl-title">${esc(b.invoice_no)}</b> &nbsp;<span style="font-size:12px;color:#6b7280">${fmtDate(b.bill_date)}</span></div>
                  <div style="display:flex;align-items:center;gap:10px">
                    <b style="font-size:15px;color:#4c1d95">₹${parseFloat(b.net_amount||0).toFixed(2)}</b>
                    <span class="badge ${b.status==='Paid'?'badge-success':'badge-warning'}">${esc(b.status)}</span>
                  </div>
                </div>
                <div class="tl-sub">${esc(b.services)} &nbsp;·&nbsp; ${esc(b.payment_mode)}</div>
              </div>
            </div>`).join('');
    }

    // Show modal — reset to first tab
    switchTab('info', document.querySelector('.pt-tab'));
    document.getElementById('modal-overlay').classList.add('open');
    document.getElementById('view-patient-modal').classList.add('open');
}


// ── PRINT PATIENT ─────────────────────────────────────────
function printPatient() {
    const name = document.getElementById('vp-name').textContent;
    const subinfo = document.getElementById('vp-subinfo').textContent;
    const status = document.getElementById('vp-status-badge').textContent;
    const blood = document.getElementById('vp-blood').textContent;
    const address = document.getElementById('vp-address').textContent;
    const doctorInfo = document.getElementById('vp-doctor-info').innerText;
    const infoGrid = document.getElementById('vp-info-grid').innerHTML;
    const appts = document.getElementById('vp-appts-list').innerHTML;
    const rxs = document.getElementById('vp-rx-list').innerHTML;
    const labs = document.getElementById('vp-labs-list').innerHTML;
    const bills = document.getElementById('vp-bills-list').innerHTML;
    const now = new Date().toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});

    const html = `
    <div style="max-width:800px;margin:0 auto">
      <div style="text-align:center;border-bottom:3px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">
        <h1 style="color:#4c1d95;margin:0;font-size:24px">🏥 SmartCare Hospital</h1>
        <h2 style="color:#6d28d9;margin:6px 0 0;font-size:18px">Patient Detail Report</h2>
        <p style="color:#6b7280;font-size:11px;margin:4px 0 0">Printed: ${now}</p>
      </div>

      <div style="background:#4c1d95;color:white;padding:18px 24px;border-radius:10px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
        <div>
          <div style="font-size:22px;font-weight:700">${name}</div>
          <div style="font-size:13px;opacity:.85;margin-top:4px">${subinfo}</div>
        </div>
        <div style="text-align:right">
          <div style="background:rgba(255,255,255,.2);padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700">${status}</div>
          <div style="font-size:18px;margin-top:6px">${blood}</div>
        </div>
      </div>

      <h3 style="color:#4c1d95;border-bottom:2px solid #e2e8f0;padding-bottom:8px;margin-bottom:14px">📋 Patient Information</h3>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px">
        ${infoGrid}
      </div>

      <div style="background:#f8fafc;border-radius:8px;padding:12px 14px;margin-bottom:20px">
        <div style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">📍 Address</div>
        <div style="font-size:13px">${address}</div>
      </div>

      <div style="background:#eff8ff;border:2px solid #a78bfa;border-radius:8px;padding:12px 14px;margin-bottom:20px">
        <div style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">👨‍⚕️ Assigned Doctor</div>
        <div style="font-size:13px;color:#4c1d95;font-weight:600">${doctorInfo}</div>
      </div>

      <h3 style="color:#4c1d95;border-bottom:2px solid #e2e8f0;padding-bottom:8px;margin-bottom:14px">📅 Recent Appointments</h3>
      <div style="margin-bottom:20px">${appts}</div>

      <h3 style="color:#4c1d95;border-bottom:2px solid #e2e8f0;padding-bottom:8px;margin-bottom:14px">💊 Recent Prescriptions</h3>
      <div style="margin-bottom:20px">${rxs}</div>

      <h3 style="color:#4c1d95;border-bottom:2px solid #e2e8f0;padding-bottom:8px;margin-bottom:14px">🧪 Lab Reports</h3>
      <div style="margin-bottom:20px">${labs}</div>

      <h3 style="color:#4c1d95;border-bottom:2px solid #e2e8f0;padding-bottom:8px;margin-bottom:14px">💰 Billing History</h3>
      <div style="margin-bottom:20px">${bills}</div>

      <div style="text-align:center;color:#9ca3af;font-size:11px;border-top:2px solid #e2e8f0;padding-top:12px;margin-top:20px">
        SmartCare Hospital Management System &nbsp;|&nbsp; Confidential Patient Record &nbsp;|&nbsp; ${now}
      </div>
    </div>`;

    const printWin = window.open('', '_blank', 'width=900,height=700');
    printWin.document.write(`<!DOCTYPE html><html><head><title>Patient: ${name}</title>
    <style>
      body{font-family:Arial,sans-serif;font-size:12px;color:#000;margin:20px}
      .info-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px}
      .ib-label{font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}
      .ib-val{font-size:13px;font-weight:600;color:#1a1a2e}
      .timeline-item{display:flex;gap:12px;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #e2e8f0}
      .tl-dot{width:10px;height:10px;border-radius:50%;background:#4c1d95;margin-top:4px;flex-shrink:0}
      .tl-title{font-weight:700;font-size:13px;color:#1a1a2e}
      .tl-sub{font-size:12px;color:#6b7280;margin-top:2px}
      .badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700}
      .badge-success{background:#d1fae5;color:#065f46}
      .badge-warning{background:#fef3c7;color:#92400e}
      .badge-danger{background:#fee2e2;color:#991b1b}
      .badge-info{background:#dbeafe;color:#1e40af}
      .badge-purple{background:#ede9fe;color:#5b21b6}
      .badge-gray{background:#f3f4f6;color:#374151}
      .empty-state{text-align:center;padding:20px;color:#9ca3af}
      @page{margin:1.5cm}
    </style>
    </head><body>${html}</body></html>`);
    printWin.document.close();
    printWin.focus();
    setTimeout(() => printWin.print(), 600);
}

function closeViewModal() {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) overlay.classList.remove('open');
    document.getElementById('view-patient-modal').classList.remove('open');
}

function switchTab(tab, el) {
    document.querySelectorAll('.pt-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.pt-panel').forEach(p => p.classList.remove('active'));
    if (el) el.classList.add('active');
    const panel = document.getElementById('pt-' + tab);
    if (panel) panel.classList.add('active');
}

// ── HELPERS ──────────────────────────────────────────────
function calcAge(dob) {
    const d = new Date(dob), now = new Date();
    let age = now.getFullYear() - d.getFullYear();
    if (now.getMonth() < d.getMonth() || (now.getMonth()===d.getMonth() && now.getDate()<d.getDate())) age--;
    return age;
}
function fmtDate(s) { if(!s) return '—'; const d=new Date(s); return isNaN(d)?s:d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}); }
function fmtTime(s) { if(!s) return '—'; const [h,m]=s.split(':'); const hh=parseInt(h); return (hh%12||12)+':'+m+' '+(hh<12?'AM':'PM'); }
function cap(s) { return s ? s.charAt(0).toUpperCase()+s.slice(1) : ''; }
function esc(s) { if(!s) return '—'; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function emptyState(icon, msg) { return `<div class="empty-state"><span>${icon}</span>${msg}</div>`; }
function stBadge(s) {
    const m={Confirmed:'badge-success',Waiting:'badge-warning',Pending:'badge-warning','In Progress':'badge-purple',Completed:'badge-info',Cancelled:'badge-danger'};
    return m[s]||'badge-gray';
}

// ── ADD / DELETE / STATUS ─────────────────────────────────
function openModal(id) { document.getElementById('modal-overlay').classList.add('open'); document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById('modal-overlay').classList.remove('open'); document.getElementById(id)?.classList.remove('open'); }

// ── PAGINATION ──────────────────────────────────────────────────
var allRows = [];
var filteredRows = [];
var currentPage = 1;

function initPagination() {
    allRows = Array.from(document.querySelectorAll('#ptTable tbody tr'));
    filteredRows = allRows.slice();
    renderPage(1);
}

function filterTablePaged() {
    var q = document.getElementById('ptSearch').value.toLowerCase();
    filteredRows = allRows.filter(function(r){ return r.textContent.toLowerCase().includes(q); });
    renderPage(1);
}

function renderPage(page) {
    currentPage = page;
    var perPage = parseInt(document.getElementById('rowsPerPage').value) || 20;
    var total = filteredRows.length;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (page > totalPages) page = totalPages;
    var start = (page-1)*perPage;
    var end = start + perPage;

    // Hide all, show only current page filtered rows
    allRows.forEach(function(r){ r.style.display = 'none'; });
    filteredRows.forEach(function(r, i) {
        r.style.display = (i >= start && i < end) ? '' : 'none';
    });

    // Info
    document.getElementById('pt-page-info').textContent = 'Showing ' + (Math.min(start+1,total)) + '-' + Math.min(end,total) + ' of ' + total + ' patients';

    // Page buttons
    var pagesEl = document.getElementById('pt-pages');
    pagesEl.innerHTML = '';
    function makeBtn(label, pg, active, disabled) {
        var btn = document.createElement('button');
        btn.textContent = label;
        btn.style.cssText = 'padding:6px 12px;border-radius:6px;border:1.5px solid var(--border);font-size:12px;font-weight:600;cursor:'+(disabled?'default':'pointer')+';font-family:inherit;';
        if (active) btn.style.background = 'var(--teal,#6d28d9)', btn.style.color = '#fff', btn.style.borderColor = 'var(--teal,#6d28d9)';
        else btn.style.background = 'var(--surface,#fff)', btn.style.color = 'var(--text,#222)';
        if (!disabled && !active) btn.onclick = function(){ renderPage(pg); };
        pagesEl.appendChild(btn);
    }
    makeBtn('← Prev', page-1, false, page<=1);
    var startP = Math.max(1, page-2), endP = Math.min(totalPages, page+2);
    if (startP > 1) makeBtn('1', 1, false, false);
    if (startP > 2) { var sp = document.createElement('span'); sp.textContent='…'; sp.style.padding='6px 4px'; pagesEl.appendChild(sp); }
    for (var pg=startP; pg<=endP; pg++) makeBtn(pg, pg, pg===page, false);
    if (endP < totalPages-1) { var sp2 = document.createElement('span'); sp2.textContent='…'; sp2.style.padding='6px 4px'; pagesEl.appendChild(sp2); }
    if (endP < totalPages) makeBtn(totalPages, totalPages, false, false);
    makeBtn('Next →', page+1, false, page>=totalPages);
}

document.addEventListener('DOMContentLoaded', initPagination);
async function createAccount(id){
  const res = await apiCall('patients.php',{action:'create_account',id});
  if(res.success){ showToast('✅ ' + res.message, 'success'); }
  else showToast(res.message,'error');
}
async function deletePatient(id,name){if(!confirm('Delete patient "'+name+'"?'))return;const res=await apiCall('patients.php',{action:'delete',id});if(res.success){showToast(res.message,'success');setTimeout(()=>location.reload(),1000);}else showToast(res.message,'error');}
async function updateStatus(id,status){const res=await apiCall('patients.php',{action:'update_status',id,status});showToast(res.success?'Status updated!':res.message,res.success?'success':'error');}
</script>

<?php include '../../includes/footer.php'; ?>
