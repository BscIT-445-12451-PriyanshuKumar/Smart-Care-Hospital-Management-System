<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    if ($action === 'add') {
        $maxDRow = $db->query("SELECT MAX(CAST(SUBSTRING(doctor_id,2) AS UNSIGNED)) as m FROM doctors WHERE doctor_id REGEXP '^D[0-9]+'");
        $maxDNum = $maxDRow ? (intval($maxDRow->fetch_assoc()['m'] ?? 0)) : 0;
        $maxDNum++;
        $did = 'D' . str_pad($maxDNum, 3, '0', STR_PAD_LEFT);
        // Agar duplicate ho to aage badhao (safe loop)
        $safetyLimit = 0;
        while ($db->query("SELECT id FROM doctors WHERE doctor_id='$did'")->num_rows > 0 && $safetyLimit < 1000) {
            $maxDNum++;
            $safetyLimit++;
            $did = 'D' . str_pad($maxDNum, 3, '0', STR_PAD_LEFT);
        }
        $name  = $db->real_escape_string($_POST['full_name']);
        $spec  = $db->real_escape_string($_POST['specialization']??'');
        $qual  = $db->real_escape_string($_POST['qualification']??'');
        $dept  = $db->real_escape_string($_POST['department']??'General');
        $sched = $db->real_escape_string($_POST['schedule']??'');
        $ph    = $db->real_escape_string($_POST['phone']??'');
        $em    = $db->real_escape_string($_POST['email']??'');

        // Phone validation: sirf 10 digits allowed
        if ($ph && !preg_match('/^\d{10}$/', trim($_POST['phone']??''))) {
            echo json_encode(['success'=>false,'message'=>'Doctor ka phone number sirf 10 digits ka hona chahiye.']);
            exit;
        }

        // Auto username generate: dr + firstname lowercase
        $firstName = strtolower(preg_replace('/[^a-zA-Z]/', '', explode(' ', trim($_POST['full_name']))[0]));
        $baseUsername = 'dr' . $firstName;
        $uname = $baseUsername;
        // Agar username already exist kare to increment karo (dr + name + 2, 3, 4...)
        $counter = 1;
        while (true) {
            $checkUname = $db->real_escape_string($uname);
            $ucheck = $db->query("SELECT COUNT(*) as c FROM users WHERE username='$checkUname'")->fetch_assoc()['c'];
            if ($ucheck == 0) break;
            $counter++;
            $uname = $baseUsername . $counter;
        }
        $uname = $db->real_escape_string($uname);
        $defaultPass = 'doctor123';

        // Email duplicate check — agar same email already hai to unique banao
        if ($em) {
            $emCheck = $db->query("SELECT COUNT(*) as c FROM users WHERE email='$em'")->fetch_assoc()['c'];
            if ($emCheck > 0) {
                // Email unique banao: timestamp suffix lagao
                $emParts = explode('@', $em);
                $em = $emParts[0] . time() . '@' . ($emParts[1] ?? 'hospital.com');
                $em = $db->real_escape_string($em);
            }
        }

        // Pehle users table mein login account banao
        if (!$db->query("INSERT INTO users (username,password,full_name,role,email,phone,status) VALUES ('$uname','$defaultPass','$name','doctor','$em','$ph','active')")) {
            echo json_encode(['success'=>false,'message'=>'User account banane mein error: ' . $db->error]);
            exit;
        }
        $newUserId = $db->insert_id;

        // Ab doctors table mein insert karo with user_id link
        if ($db->query("INSERT INTO doctors (user_id,doctor_id,full_name,specialization,qualification,department,schedule,phone,email) VALUES ('$newUserId','$did','$name','$spec','$qual','$dept','$sched','$ph','$em')")) {
            echo json_encode(['success'=>true,'message'=>"Dr. $name successfully add ho gaya!<br><br>🔐 <b>Login Credentials:</b><br>👤 Username: <b style='color:#6d28d9;font-size:15px'>$uname</b><br>🔑 Password: <b style='color:#6d28d9;font-size:15px'>$defaultPass</b><br><br><small style='color:#f59e0b'>⚠️ Yeh credentials note kar lo!</small>"]);
        } else {
            $db->query("DELETE FROM users WHERE id=$newUserId");
            echo json_encode(['success'=>false,'message'=>'Doctor save karne mein error: ' . $db->error]);
        }
        exit;
    }
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $force = isset($_POST['force']) && $_POST['force'] === '1';
        if ($id <= 0) {
            echo json_encode(['success'=>false,'message'=>'Invalid doctor ID.']);
            exit;
        }
        // Check active patients assigned
        $check = $db->query("SELECT COUNT(*) as cnt FROM patients WHERE assigned_doctor=$id AND status NOT IN ('Discharged','discharged')");
        if ($check) {
            $cnt = $check->fetch_assoc()['cnt'];
            if ($cnt > 0 && !$force) {
                echo json_encode(['success'=>false,'message'=>"This doctor has $cnt active patient(s) assigned.",'has_patients'=>true,'patient_count'=>$cnt]);
                exit;
            }
            // Force delete: reassign patients to NULL
            if ($cnt > 0 && $force) {
                $db->query("UPDATE patients SET assigned_doctor=NULL WHERE assigned_doctor=$id");
            }
        }
        // User_id pehle nikalo
        $drRow = $db->query("SELECT user_id FROM doctors WHERE id=$id")->fetch_assoc();
        if ($db->query("DELETE FROM doctors WHERE id=$id")) {
            if ($db->affected_rows > 0) {
                // Users table se bhi delete karo
                if ($drRow && !empty($drRow['user_id'])) {
                    $db->query("DELETE FROM users WHERE id=" . intval($drRow['user_id']));
                }
                echo json_encode(['success'=>true,'message'=>'Doctor successfully delete ho gaya!']);
            } else {
                echo json_encode(['success'=>false,'message'=>'Doctor not found.']);
            }
        } else {
            echo json_encode(['success'=>false,'message'=>'Delete failed: ' . $db->error]);
        }
        exit;
    }
    if ($action === 'toggle_status') {
        $id = intval($_POST['id']);
        $st = $db->real_escape_string($_POST['status']);
        $db->query("UPDATE doctors SET status='$st' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Status updated.']);
        exit;
    }
}

$pageTitle    = 'Doctors';
$pageSubtitle = 'Manage medical staff';
$activeMenu   = 'doctors';
$topActionBtn = "openModal('modal-add-doctor')";

$doctors = $db->query("
    SELECT d.*, (SELECT COUNT(*) FROM patients p WHERE p.assigned_doctor=d.id) as patient_count
    FROM doctors d ORDER BY d.id DESC
");

include '../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">All Doctors (<?= $doctors->num_rows ?>)</div></div>
    <div style="display:flex;gap:10px">
      <input type="text" id="drSearch" placeholder="🔍 Search doctors..." onkeyup="filterTable('drSearch','drTable')" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
      <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-doctor')">+ Add Doctor</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="drTable">
      <thead><tr><th>ID</th><th>Name</th><th>Specialization</th><th>Qualification</th><th>Department</th><th>Schedule</th><th>Patients</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php while($d = $doctors->fetch_assoc()):
          $stMap = ['active'=>'badge-success','on_leave'=>'badge-warning','inactive'=>'badge-gray'];
          $stLabel = ['active'=>'Active','on_leave'=>'On Leave','inactive'=>'Inactive'];
        ?>
        <tr>
          <td class="text-primary"><?= $d['doctor_id'] ?></td>
          <td><b><?= htmlspecialchars($d['full_name']) ?></b><br><span class="text-muted" style="font-size:11px"><?= $d['phone'] ?></span></td>
          <td><?= htmlspecialchars($d['specialization']??'-') ?></td>
          <td><?= htmlspecialchars($d['qualification']??'-') ?></td>
          <td><?= htmlspecialchars($d['department']??'-') ?></td>
          <td style="font-size:12px"><?= htmlspecialchars($d['schedule']??'-') ?></td>
          <td><b><?= $d['patient_count'] ?></b></td>
          <td><span class="badge <?= $stMap[$d['status']]??'badge-gray' ?>"><?= $stLabel[$d['status']]??$d['status'] ?></span></td>
          <td>
            <select onchange="toggleStatus(<?= $d['id'] ?>,this.value)" style="padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:white">
              <option value="active" <?= $d['status']==='active'?'selected':'' ?>>Active</option>
              <option value="on_leave" <?= $d['status']==='on_leave'?'selected':'' ?>>On Leave</option>
              <option value="inactive" <?= $d['status']==='inactive'?'selected':'' ?>>Inactive</option>
            </select>
            <button class="btn btn-sm btn-danger" onclick="deleteDoctor(<?= $d['id'] ?>,'<?= htmlspecialchars($d['full_name']) ?>')">Delete</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD DOCTOR MODAL -->
<div class="modal" id="modal-add-doctor">
  <div class="modal-header"><span class="modal-title">Add New Doctor</span><button class="modal-close" onclick="closeModal('modal-add-doctor')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Full Name <span class="required">*</span></label><input type="text" id="d_name" placeholder="Dr. Full Name"></div>
      <div class="fg"><label>Specialization</label><input type="text" id="d_spec" placeholder="e.g. Cardiologist"></div>
      <div class="fg"><label>Qualification</label><input type="text" id="d_qual" placeholder="MBBS, MD..."></div>
      <div class="fg"><label>Department</label><select id="d_dept"><option>Cardiology</option><option>Orthopedics</option><option>Gynecology</option><option>Pediatrics</option><option>Neurology</option><option>General</option><option>Dermatology</option><option>ENT</option></select></div>
      <div class="fg"><label>Schedule</label><input type="text" id="d_sched" placeholder="Mon-Sat 9AM-5PM"></div>
      <div class="fg"><label>Phone</label><input type="tel" id="d_ph" placeholder="10-digit number" maxlength="10" minlength="10" pattern="\d{10}"></div>
      <div class="fg form-full"><label>Email</label><input type="email" id="d_em" placeholder="Email address"></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-doctor')">Cancel</button>
    <button class="btn btn-primary" onclick="addDoctor()">✅ Add Doctor</button>
  </div>
</div>

<script>
function openModal(id) { document.getElementById('modal-overlay').classList.add('open'); document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById('modal-overlay').classList.remove('open'); document.getElementById(id)?.classList.remove('open'); }

async function addDoctor() {
    const name = document.getElementById('d_name').value.trim();
    if (!name) { showToast('Doctor name is required!','error'); return; }
    const ph = document.getElementById('d_ph').value.trim();
    if (ph && !/^\d{10}$/.test(ph)) { showToast('Phone number sirf 10 digits ka hona chahiye!','error'); return; }
    const res = await apiCall('doctors.php', { action:'add', full_name:name, specialization:document.getElementById('d_spec').value, qualification:document.getElementById('d_qual').value, department:document.getElementById('d_dept').value, schedule:document.getElementById('d_sched').value, phone:document.getElementById('d_ph').value, email:document.getElementById('d_em').value });
    if (res.success) { showToast(res.message,'success'); closeModal('modal-add-doctor'); setTimeout(()=>location.reload(),1500); }
    else showToast(res.message,'error');
}
async function deleteDoctor(id, name) {
    if (!confirm(`Remove Dr. ${name}?`)) return;
    const res = await apiCall('doctors.php', {action:'delete', id});
    if (res.success) { showToast(res.message,'success'); setTimeout(()=>location.reload(),1000); }
    else if (res.has_patients) {
        const force = confirm(`⚠️ Dr. ${name} ke paas ${res.patient_count} active patient(s) hain.\n\nKya aap phir bhi delete karna chahte hain? (Patients "Not Assigned" ho jayenge)`);
        if (!force) return;
        const res2 = await apiCall('doctors.php', {action:'delete', id, force:'1'});
        if (res2.success) { showToast(res2.message,'success'); setTimeout(()=>location.reload(),1000); }
        else showToast(res2.message,'error');
    }
    else showToast(res.message,'error');
}
async function toggleStatus(id, status) {
    const res = await apiCall('doctors.php', {action:'toggle_status', id, status});
    showToast(res.success ? 'Status updated!' : res.message, res.success ? 'success' : 'error');
}
</script>

<?php include '../../includes/footer.php'; ?>
