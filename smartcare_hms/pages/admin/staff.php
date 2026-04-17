<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action']==='add') {
        $maxSRow = $db->query("SELECT MAX(CAST(SUBSTRING(staff_id,2) AS UNSIGNED)) as m FROM staff WHERE staff_id REGEXP '^S[0-9]+'");
        $maxSNum = $maxSRow ? ($maxSRow->fetch_assoc()['m'] ?? 0) : 0;
        $sid = 'S' . str_pad($maxSNum + 1, 3, '0', STR_PAD_LEFT);
        $name = $db->real_escape_string($_POST['full_name']);
        $role = $db->real_escape_string($_POST['role']??'Nurse');
        $dept = $db->real_escape_string($_POST['department']??'General Ward');
        $shft = $db->real_escape_string($_POST['shift']??'Morning');
        $ph   = $db->real_escape_string($_POST['phone']??'');
        // Phone validation: sirf 10 digits allowed
        if ($ph && !preg_match('/^\d{10}$/', trim($_POST['phone']??''))) {
            echo json_encode(['success'=>false,'message'=>'Staff ka phone number sirf 10 digits ka hona chahiye.']);
            exit;
        }
        $jd   = $db->real_escape_string($_POST['joining_date']??date('Y-m-d'));
        $sql  = "INSERT INTO staff (staff_id,full_name,role,department,shift,phone,joining_date) VALUES ('$sid','$name','$role','$dept','$shft','$ph','$jd')";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"$name added as $role!"]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
    if ($_POST['action']==='delete') { $id=intval($_POST['id']); $db->query("DELETE FROM staff WHERE id=$id"); echo json_encode(['success'=>true,'message'=>'Staff removed.']); exit; }
}

$pageTitle='Staff Management'; $pageSubtitle='Non-medical hospital staff'; $activeMenu='staff';
$staff = $db->query("SELECT * FROM staff ORDER BY id DESC");
include '../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">All Staff (<?= $staff->num_rows ?>)</div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-staff')">+ Add Staff</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>Name</th><th>Role</th><th>Department</th><th>Shift</th><th>Phone</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while($s=$staff->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?=$s['staff_id']?></td>
          <td><b><?=htmlspecialchars($s['full_name'])?></b></td>
          <td><?=$s['role']?></td><td><?=$s['department']?></td>
          <td><span class="badge badge-info"><?=$s['shift']?></span></td>
          <td><?=$s['phone']?></td>
          <td><?=$s['joining_date']?date('d M Y',strtotime($s['joining_date'])):'-'?></td>
          <td><span class="badge <?=$s['status']==='active'?'badge-success':'badge-gray'?>"><?=ucfirst($s['status'])?></span></td>
          <td><button class="btn btn-sm btn-danger" onclick="delStaff(<?=$s['id']?>,'<?=htmlspecialchars($s['full_name'])?>')">Delete</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal" id="modal-add-staff">
  <div class="modal-header"><span class="modal-title">Add Staff Member</span><button class="modal-close" onclick="closeModal('modal-add-staff')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Full Name <span class="required">*</span></label><input type="text" id="s_name" placeholder="Staff name"></div>
      <div class="fg"><label>Role</label><select id="s_role"><option>Nurse</option><option>Lab Technician</option><option>Pharmacist</option><option>Ward Boy</option><option>Receptionist</option><option>Security</option><option>Housekeeping</option></select></div>
      <div class="fg"><label>Department</label><select id="s_dept"><option>ICU</option><option>Emergency</option><option>General Ward</option><option>Laboratory</option><option>Pharmacy</option><option>OPD</option></select></div>
      <div class="fg"><label>Shift</label><select id="s_shift"><option>Morning</option><option>Evening</option><option>Night</option></select></div>
      <div class="fg"><label>Phone</label><input type="tel" id="s_ph" placeholder="10-digit number" maxlength="10" minlength="10" pattern="\d{10}"></div>
      <div class="fg"><label>Joining Date</label><input type="date" id="s_jd" value="<?=date('Y-m-d')?>"></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-staff')">Cancel</button>
    <button class="btn btn-primary" onclick="addStaff()">✅ Add Staff</button>
  </div>
</div>

<script>
function openModal(id) { document.getElementById('modal-overlay').classList.add('open'); document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById('modal-overlay').classList.remove('open'); document.getElementById(id)?.classList.remove('open'); }
async function addStaff() {
    const name=document.getElementById('s_name').value.trim();
    if (!name) { showToast('Name required!','error'); return; }
    const ph=document.getElementById('s_ph').value.trim();
    if (ph && !/^\d{10}$/.test(ph)) { showToast('Phone number sirf 10 digits ka hona chahiye!','error'); return; }
    const res=await apiCall('staff.php',{action:'add',full_name:name,role:document.getElementById('s_role').value,department:document.getElementById('s_dept').value,shift:document.getElementById('s_shift').value,phone:document.getElementById('s_ph').value,joining_date:document.getElementById('s_jd').value});
    if(res.success){showToast(res.message,'success');closeModal('modal-add-staff');setTimeout(()=>location.reload(),1500);}else showToast(res.message,'error');
}
async function delStaff(id,name){if(!confirm(`Remove ${name}?`))return;const res=await apiCall('staff.php',{action:'delete',id});if(res.success){showToast('Removed!','success');setTimeout(()=>location.reload(),1000);}else showToast(res.message,'error');}
</script>
<?php include '../../includes/footer.php'; ?>
