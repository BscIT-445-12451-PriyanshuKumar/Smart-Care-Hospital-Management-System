<?php
require_once '../../includes/config.php';
requireRole('receptionist');
$db = getDB();

$msg = ''; $msgType = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['register'])) {
    $fn  = $db->real_escape_string(trim($_POST['first_name']??''));
    $ln  = $db->real_escape_string(trim($_POST['last_name']??''));
    $ph  = $db->real_escape_string(trim($_POST['phone']??''));
    if (!$fn || !$ph) { $msg='First name and phone number are required!'; $msgType='error'; }
    elseif (!preg_match('/^\d{10}$/', $ph)) { $msg='Phone number sirf 10 digits ka hona chahiye (zyada nahi, kam nahi).'; $msgType='error'; }
    elseif (!empty(trim($_POST['emergency_contact']??'')) && !preg_match('/^\d{10}$/', trim($_POST['emergency_contact']))) { $msg='Emergency contact bhi sirf 10 digits ka hona chahiye.'; $msgType='error'; }
    else {
        $maxRRow = $db->query("SELECT MAX(CAST(SUBSTRING(patient_id,2) AS UNSIGNED)) as m FROM patients WHERE patient_id REGEXP '^P[0-9]+'");
        $maxRNum = $maxRRow ? ($maxRRow->fetch_assoc()['m'] ?? 0) : 0;
        $pid = 'P' . str_pad($maxRNum + 1, 3, '0', STR_PAD_LEFT);
        while ($db->query("SELECT id FROM patients WHERE patient_id='$pid'")->num_rows > 0) {
            $maxRNum++;
            $pid = 'P' . str_pad($maxRNum + 1, 3, '0', STR_PAD_LEFT);
        }
        $dob  = $db->real_escape_string($_POST['dob']??'');
        $gen  = $db->real_escape_string($_POST['gender']??'male');
        $bg   = $db->real_escape_string($_POST['blood_group']??'');
        $em   = $db->real_escape_string($_POST['email']??'');
        $ec   = $db->real_escape_string($_POST['emergency_contact']??'');
        $ins  = $db->real_escape_string($_POST['insurance_no']??'');
        $addr = $db->real_escape_string($_POST['address']??'');
        $dept = $db->real_escape_string($_POST['department']??'General');
        $doc  = intval($_POST['assigned_doctor']??0) ?: 'NULL';
        $ref  = $db->real_escape_string($_POST['referred_by']??'');
        $by   = $_SESSION['user_id'];
        $sql  = "INSERT INTO patients (patient_id,first_name,last_name,dob,gender,blood_group,phone,email,emergency_contact,insurance_no,address,department,assigned_doctor,referred_by,status,registered_by)
                 VALUES ('$pid','$fn','$ln','$dob','$gen','$bg','$ph','$em','$ec','$ins','$addr','$dept',$doc,'$ref','OPD',$by)";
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
            $msg = "✅ Patient registered! ID: <b>$pid</b><br>"
                 . "🔑 <b>Patient Login Credentials:</b><br>"
                 . "&nbsp;&nbsp;Username: <b style='background:#d1fae5;padding:3px 10px;border-radius:5px;color:#065f46;font-size:14px'>$uname</b><br>"
                 . "&nbsp;&nbsp;Password: <b style='background:#d1fae5;padding:3px 10px;border-radius:5px;color:#065f46;font-size:14px'>$defaultPass</b><br>"
                 . "<small style='color:#6b7280'>⚠️ On the login page, select the <u>Patient tab</u> — password = phone number</small>";
            $msgType = 'success';
            // Store for print slip
            $_SESSION['last_registered_patient'] = [
                'patient_id'        => $pid,
                'first_name'        => $_POST['first_name'] ?? '',
                'last_name'         => $_POST['last_name'] ?? '',
                'dob'               => $_POST['dob'] ?? '',
                'gender'            => $_POST['gender'] ?? '',
                'blood_group'       => $_POST['blood_group'] ?? '',
                'phone'             => $_POST['phone'] ?? '',
                'email'             => $_POST['email'] ?? '',
                'emergency_contact' => $_POST['emergency_contact'] ?? '',
                'insurance_no'      => $_POST['insurance_no'] ?? '',
                'address'           => $_POST['address'] ?? '',
                'department'        => $_POST['department'] ?? 'General',
                'referred_by'       => $_POST['referred_by'] ?? '',
                'username'          => $uname,
                'password'          => $defaultPass,
                'registered_at'     => date('d M Y, h:i A'),
            ];
        }
        else { $msg='Error: '.$db->error; $msgType='error'; }
    }
}

$pageTitle='Register Patient'; $pageSubtitle='New patient registration'; $activeMenu='register';
$doctors = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");

include '../../includes/header.php';
?>

<?php if($msg): ?>
<div class="alert alert-<?= $msgType==='error' ? 'error' : 'success' ?>" style="margin-bottom:20px">
  <?= $msg ?>
  <?php if($msgType==='success' && isset($_SESSION['last_registered_patient'])): ?>
    <div style="margin-top:14px;padding-top:12px;border-top:1.5px dashed rgba(6,95,70,.3)">
      <button onclick="printPatientSlip()" style="background:#065f46;color:white;border:none;padding:10px 22px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;margin-right:10px">🖨️ Print Registration Slip</button>
      <span style="color:#6b7280;font-size:12px">Patient ka registration card print karein</span>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if(isset($_SESSION['last_registered_patient']) && ($msgType==='success')): ?>
<?php $lp = $_SESSION['last_registered_patient']; ?>
<script>
const lastPatient = <?= json_encode($lp) ?>;
function printPatientSlip() {
    const p = lastPatient;
    const age = p.dob ? (function(){
        const d = new Date(p.dob), now = new Date();
        let a = now.getFullYear()-d.getFullYear();
        if(now.getMonth()<d.getMonth()||(now.getMonth()===d.getMonth()&&now.getDate()<d.getDate()))a--;
        return a;
    })() : 'N/A';
    const fullName = (p.first_name + ' ' + p.last_name).trim();
    const addrRow = p.address
        ? '<div class="box" style="margin-bottom:16px"><div class="box-label">Address</div><div class="box-val">' + p.address + '</div></div>'
        : '';
    const genderCap = p.gender ? p.gender.charAt(0).toUpperCase()+p.gender.slice(1) : '';
    const html = '<!DOCTYPE html><html><head><title>Registration Slip - ' + fullName + '</title>'
        + '<style>'
        + '*{margin:0;padding:0;box-sizing:border-box}'
        + 'body{font-family:Arial,sans-serif;font-size:12px;color:#000;padding:20px}'
        + '.header{text-align:center;border-bottom:3px solid #4c1d95;padding-bottom:14px;margin-bottom:20px}'
        + '.header h1{color:#4c1d95;font-size:22px}'
        + '.header h2{color:#6d28d9;font-size:15px;margin-top:4px}'
        + '.header p{color:#6b7280;font-size:10px;margin-top:3px}'
        + '.hero{background:#4c1d95;color:white;padding:16px 22px;border-radius:10px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center}'
        + '.hero h3{font-size:20px;margin-bottom:4px}'
        + '.hero p{font-size:12px;opacity:.85}'
        + '.pid{background:rgba(255,255,255,.2);padding:6px 16px;border-radius:20px;font-size:16px;font-weight:700}'
        + '.grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:16px}'
        + '.box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px}'
        + '.box-label{font-size:10px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}'
        + '.box-val{font-size:13px;font-weight:600;color:#1a1a2e}'
        + '.cred-box{background:#d1fae5;border:2px solid #6ee7b7;border-radius:10px;padding:14px 18px;margin-bottom:16px}'
        + '.cred-box h4{color:#065f46;font-size:13px;margin-bottom:8px}'
        + '.cred-row{display:flex;gap:10px;margin-bottom:5px;align-items:center}'
        + '.cred-label{font-size:11px;color:#374151;width:80px;font-weight:700}'
        + '.cred-val{background:white;padding:4px 10px;border-radius:6px;border:1px solid #a7f3d0;font-size:13px;font-weight:700;color:#065f46;font-family:monospace}'
        + '.footer{text-align:center;color:#9ca3af;font-size:10px;border-top:2px solid #e2e8f0;padding-top:10px;margin-top:20px}'
        + '@page{margin:1.5cm}'
        + '</style></head><body>'
        + '<div class="header"><h1>🏥 SmartCare Hospital</h1><h2>Patient Registration Slip</h2><p>Registered: ' + p.registered_at + '</p></div>'
        + '<div class="hero"><div><h3>' + fullName + '</h3><p>' + p.department + ' &nbsp;·&nbsp; ' + genderCap + ' &nbsp;·&nbsp; Age: ' + age + ' yrs</p></div><div class="pid">' + p.patient_id + '</div></div>'
        + '<div class="grid">'
        + '<div class="box"><div class="box-label">Patient ID</div><div class="box-val">' + p.patient_id + '</div></div>'
        + '<div class="box"><div class="box-label">Date of Birth</div><div class="box-val">' + (p.dob || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Blood Group</div><div class="box-val">' + (p.blood_group || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Phone</div><div class="box-val">' + p.phone + '</div></div>'
        + '<div class="box"><div class="box-label">Email</div><div class="box-val">' + (p.email || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Emergency Contact</div><div class="box-val">' + (p.emergency_contact || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Insurance No.</div><div class="box-val">' + (p.insurance_no || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Referred By</div><div class="box-val">' + (p.referred_by || '—') + '</div></div>'
        + '<div class="box"><div class="box-label">Department</div><div class="box-val">' + p.department + '</div></div>'
        + '</div>'
        + addrRow
        + '<div class="cred-box"><h4>🔑 Patient Portal Login Credentials</h4>'
        + '<div class="cred-row"><span class="cred-label">Username:</span><span class="cred-val">' + p.username + '</span></div>'
        + '<div class="cred-row"><span class="cred-label">Password:</span><span class="cred-val">' + p.password + '</span></div>'
        + '<p style="font-size:10px;color:#6b7280;margin-top:8px">Login page par Patient tab select karein &nbsp;·&nbsp; Password = Phone Number</p>'
        + '</div>'
        + '<div class="footer">SmartCare Hospital Management System &nbsp;|&nbsp; Patient Registration Slip &nbsp;|&nbsp; ' + p.registered_at + '</div>'
        + '</body></html>';

    const w = window.open('', '_blank', 'width=850,height=650');
    w.document.write(html);
    w.document.close();
    w.focus();
    setTimeout(function(){ w.print(); }, 600);
}
</script>
<?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">📝 New Patient Registration</div></div>
  <form method="POST" id="regForm">
    <div class="form-grid-3">
      <div class="fg"><label>First Name <span class="required">*</span></label><input type="text" name="first_name" placeholder="First name" required></div>
      <div class="fg"><label>Last Name</label><input type="text" name="last_name" placeholder="Last name"></div>
      <div class="fg"><label>Date of Birth</label><input type="date" name="dob"></div>
      <div class="fg"><label>Gender</label>
        <select name="gender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
      </div>
      <div class="fg"><label>Blood Group</label>
        <select name="blood_group"><option value="">Unknown</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>O+</option><option>O-</option><option>AB+</option><option>AB-</option></select>
      </div>
      <div class="fg"><label>Phone <span class="required">*</span></label><input type="tel" name="phone" placeholder="10-digit mobile number" maxlength="10" minlength="10" pattern="\d{10}" required></div>
      <div class="fg"><label>Email</label><input type="email" name="email" placeholder="Email address"></div>
      <div class="fg"><label>Emergency Contact</label><input type="tel" name="emergency_contact" placeholder="Emergency number (10 digits)" maxlength="10" minlength="10" pattern="\d{10}"></div>
      <div class="fg"><label>Insurance No.</label><input type="text" name="insurance_no" placeholder="Insurance number"></div>
      <div class="fg"><label>Department</label>
        <select name="department"><option>General</option><option>Cardiology</option><option>Orthopedics</option><option>Gynecology</option><option>Pediatrics</option><option>Neurology</option><option>Dermatology</option><option>ENT</option><option>Ophthalmology</option></select>
      </div>
      <div class="fg"><label>Assign Doctor</label>
        <select name="assigned_doctor"><option value="">Not Assigned</option>
          <?php while($d=$doctors->fetch_assoc()): ?>
          <option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> (<?=$d['department']?>)</option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Referred By</label><input type="text" name="referred_by" placeholder="Referring doctor / source"></div>
      <div class="fg form-full"><label>Address</label><textarea name="address" placeholder="Full residential address" rows="3"></textarea></div>
    </div>
    <div class="form-actions">
      <button type="submit" name="register" class="btn btn-primary">✅ Register Patient</button>
      <button type="reset" class="btn btn-secondary">🗑️ Clear Form</button>
    </div>
  </form>
</div>

<!-- Recent Registrations Today -->
<?php
$todayPts = $db->query("SELECT patient_id, CONCAT(first_name,' ',last_name) as name, phone, department, status, created_at FROM patients WHERE DATE(created_at)=CURDATE() ORDER BY id DESC LIMIT 10");
if ($todayPts->num_rows > 0):
?>
<div class="card">
  <div class="card-header"><div class="card-title">Today's Registrations</div><div class="card-subtitle"><?=$todayPts->num_rows?> patients registered today</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Patient ID</th><th>Name</th><th>Phone</th><th>Department</th><th>Time</th></tr></thead>
      <tbody>
        <?php while($p=$todayPts->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?=$p['patient_id']?></td>
          <td><b><?=htmlspecialchars($p['name'])?></b></td>
          <td><?=$p['phone']?></td>
          <td><?=htmlspecialchars($p['department']??'General')?></td>
          <td class="text-muted"><?=date('h:i A',strtotime($p['created_at']))?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include '../../includes/footer.php'; ?>
