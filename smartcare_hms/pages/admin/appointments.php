<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add') {
        $maxARow = $db->query("SELECT MAX(CAST(SUBSTRING(appointment_id,2) AS UNSIGNED)) as m FROM appointments WHERE appointment_id REGEXP '^A[0-9]+'");
        $maxANum = $maxARow ? ($maxARow->fetch_assoc()['m'] ?? 0) : 0;
        $aid = 'A' . str_pad($maxANum + 1, 3, '0', STR_PAD_LEFT);
        $pid   = intval($_POST['patient_id']);
        $did   = intval($_POST['doctor_id']);
        $date  = $db->real_escape_string($_POST['appointment_date']);
        $time  = $db->real_escape_string($_POST['appointment_time']);
        $type  = $db->real_escape_string($_POST['type']??'OPD');
        $dept  = $db->real_escape_string($_POST['department']??'General');
        $comp  = $db->real_escape_string($_POST['complaint']??'');
        $by    = $_SESSION['user_id'];
        $tok   = $db->query("SELECT COALESCE(MAX(token_no),0)+1 as t FROM appointments WHERE appointment_date='$date'")->fetch_assoc()['t'];

        $sql = "INSERT INTO appointments (appointment_id,patient_id,doctor_id,appointment_date,appointment_time,type,department,complaint,status,booked_by,token_no)
                VALUES ('$aid',$pid,$did,'$date','$time','$type','$dept','$comp','Confirmed',$by,$tok)";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"Appointment $aid booked! Token: T-".str_pad($tok,3,'0',STR_PAD_LEFT)]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
    if ($action === 'update_status') {
        $id = intval($_POST['id']); $st = $db->real_escape_string($_POST['status']);
        $db->query("UPDATE appointments SET status='$st' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Status updated.']); exit;
    }
    if ($action === 'delete') {
        $id = intval($_POST['id']); $db->query("DELETE FROM appointments WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Appointment deleted.']); exit;
    }
}

$pageTitle    = 'Appointments';
$pageSubtitle = 'All scheduled appointments';
$activeMenu   = 'appointments';
$topActionBtn = "openModal('modal-add-appt')";

$filter = $_GET['filter'] ?? 'all';
$where  = $filter === 'today' ? "WHERE a.appointment_date = CURDATE()" : ($filter === 'pending' ? "WHERE a.status IN ('Pending','Waiting','Confirmed')" : '');

$appts = $db->query("
    SELECT a.*, CONCAT(p.first_name,' ',p.last_name) as patient_name, p.patient_id as pid,
           d.full_name as doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    $where ORDER BY a.appointment_date DESC, a.appointment_time ASC
");

$patients = $db->query("SELECT id, patient_id, CONCAT(first_name,' ',last_name) as name FROM patients ORDER BY first_name");
$doctors  = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");

include '../../includes/header.php';
?>

<div style="display:flex;gap:8px;margin-bottom:20px">
  <a href="?filter=all"   class="btn <?= $filter==='all'?'btn-primary':'btn-secondary' ?> btn-sm">All</a>
  <a href="?filter=today" class="btn <?= $filter==='today'?'btn-primary':'btn-secondary' ?> btn-sm">Today</a>
  <a href="?filter=pending" class="btn <?= $filter==='pending'?'btn-primary':'btn-secondary' ?> btn-sm">Pending</a>
</div>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Appointments (<?= $appts->num_rows ?>)</div></div>
    <div style="display:flex;gap:10px">
      <input type="text" id="aSearch" placeholder="🔍 Search..." onkeyup="filterTable('aSearch','aTable')" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
      <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-appt')">+ Book Appointment</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="aTable">
      <thead><tr><th>ID</th><th>Token</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php while($a = $appts->fetch_assoc()):
          $stMap = ['Pending'=>'badge-warning','Confirmed'=>'badge-success','Waiting'=>'badge-warning','In Progress'=>'badge-purple','Completed'=>'badge-info','Cancelled'=>'badge-danger'];
        ?>
        <tr>
          <td class="text-primary"><?= $a['appointment_id'] ?></td>
          <td><b>T-<?= str_pad($a['token_no'],3,'0',STR_PAD_LEFT) ?></b></td>
          <td><b><?= htmlspecialchars($a['patient_name']) ?></b><br><span class="text-muted" style="font-size:11px"><?= $a['pid'] ?></span></td>
          <td><?= htmlspecialchars($a['doctor_name']) ?></td>
          <td><?= date('d M Y', strtotime($a['appointment_date'])) ?></td>
          <td><?= date('h:i A', strtotime($a['appointment_time'])) ?></td>
          <td><span class="badge badge-purple"><?= $a['type'] ?></span></td>
          <td>
            <select onchange="updateApptStatus(<?= $a['id'] ?>,this.value)" style="padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:white">
              <?php foreach(['Pending','Confirmed','Waiting','In Progress','Completed','Cancelled'] as $st): ?>
              <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><button class="btn btn-sm btn-danger" onclick="deleteAppt(<?= $a['id'] ?>)">Delete</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL -->
<div class="modal" id="modal-add-appt">
  <div class="modal-header"><span class="modal-title">Book Appointment</span><button class="modal-close" onclick="closeModal('modal-add-appt')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Patient <span class="required">*</span></label><select id="a_pid"><option value="">Select Patient</option><?php $patients->data_seek(0); while($p=$patients->fetch_assoc()): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option><?php endwhile;?></select></div>
      <div class="fg"><label>Doctor <span class="required">*</span></label><select id="a_did"><option value="">Select Doctor</option><?php $doctors->data_seek(0); while($d=$doctors->fetch_assoc()): ?><option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> — <?=$d['department']?></option><?php endwhile;?></select></div>
      <div class="fg"><label>Date <span class="required">*</span></label><input type="date" id="a_date" value="<?=date('Y-m-d')?>"></div>
      <div class="fg"><label>Time <span class="required">*</span></label><input type="time" id="a_time" value="09:00"></div>
      <div class="fg"><label>Type</label><select id="a_type"><option>OPD</option><option>Follow-up</option><option>Emergency</option><option>Consultation</option><option>IPD</option></select></div>
      <div class="fg"><label>Department</label><select id="a_dept"><option>General</option><option>Cardiology</option><option>Orthopedics</option><option>Gynecology</option><option>Pediatrics</option><option>Neurology</option></select></div>
      <div class="fg form-full"><label>Chief Complaint</label><textarea id="a_comp" placeholder="Patient's complaint..."></textarea></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-appt')">Cancel</button>
    <button class="btn btn-primary" onclick="bookAppt()">✅ Book Appointment</button>
  </div>
</div>

<script>
function openModal(id) { document.getElementById('modal-overlay').classList.add('open'); document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById('modal-overlay').classList.remove('open'); document.getElementById(id)?.classList.remove('open'); }

async function bookAppt() {
    const pid = document.getElementById('a_pid').value;
    const did = document.getElementById('a_did').value;
    const date = document.getElementById('a_date').value;
    const time = document.getElementById('a_time').value;
    if (!pid||!did||!date||!time) { showToast('Patient, Doctor, Date and Time are required!','error'); return; }
    const res = await apiCall('appointments.php', { action:'add', patient_id:pid, doctor_id:did, appointment_date:date, appointment_time:time, type:document.getElementById('a_type').value, department:document.getElementById('a_dept').value, complaint:document.getElementById('a_comp').value });
    if (res.success) { showToast(res.message,'success'); closeModal('modal-add-appt'); setTimeout(()=>location.reload(),1500); }
    else showToast(res.message,'error');
}
async function updateApptStatus(id, status) {
    const res = await apiCall('appointments.php', {action:'update_status', id, status});
    showToast(res.success ? 'Updated!' : res.message, res.success?'success':'error');
}
async function deleteAppt(id) {
    if (!confirm('Delete this appointment?')) return;
    const res = await apiCall('appointments.php', {action:'delete', id});
    if (res.success) { showToast('Deleted!','success'); setTimeout(()=>location.reload(),1000); }
}
</script>
<?php include '../../includes/footer.php'; ?>
