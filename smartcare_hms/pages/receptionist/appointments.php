<?php
require_once '../../includes/config.php';
requireRole('receptionist');
$db = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'search_patient') {
        $name = $db->real_escape_string(trim($_POST['name']??''));
        $r = $db->query("SELECT id FROM patients WHERE CONCAT(first_name,' ',last_name) LIKE '%$name%' OR patient_id='$name' LIMIT 1")->fetch_assoc();
        echo json_encode($r ? ['success'=>true,'patient_id'=>$r['id']] : ['success'=>false,'message'=>'Patient not found']);
        exit;
    }

    if ($action === 'add') {
        // Safe unique appointment_id using MAX
        $maxRow = $db->query("SELECT COALESCE(MAX(id),0)+1 as c FROM appointments")->fetch_assoc();
        $aid  = 'A' . str_pad($maxRow['c'], 3, '0', STR_PAD_LEFT);
        $pid  = intval($_POST['patient_id']);
        $did  = intval($_POST['doctor_id']);
        $date = $db->real_escape_string($_POST['appointment_date']??date('Y-m-d'));
        $time = $db->real_escape_string($_POST['appointment_time']??'09:00');
        $type = $db->real_escape_string($_POST['type']??'OPD');
        $dept = $db->real_escape_string($_POST['department']??'General');
        $comp = $db->real_escape_string($_POST['complaint']??'');
        $by   = intval($_SESSION['user_id']);

        // Validate patient and doctor exist
        if (!$pid || !$did) {
            echo json_encode(['success'=>false,'message'=>'Patient and Doctor selection is required!']); exit;
        }

        $tok = $db->query("SELECT COALESCE(MAX(token_no),0)+1 as t FROM appointments WHERE appointment_date='$date'")->fetch_assoc()['t'];
        $sql = "INSERT INTO appointments (appointment_id,patient_id,doctor_id,appointment_date,appointment_time,type,department,complaint,status,booked_by,token_no)
                VALUES ('$aid',$pid,$did,'$date','$time','$type','$dept','$comp','Confirmed',$by,$tok)";
        if ($db->query($sql)) {
            echo json_encode(['success'=>true,'message'=>"Appointment book ho gaya! Token: T-".str_pad($tok,3,'0',STR_PAD_LEFT)]);
        } else {
            echo json_encode(['success'=>false,'message'=>'DB Error: '.$db->error]);
        }
        exit;
    }

    if ($action === 'update_status') {
        $id=intval($_POST['id']); $st=$db->real_escape_string($_POST['status']);
        $db->query("UPDATE appointments SET status='$st' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Updated.']); exit;
    }

    if ($action === 'cancel') {
        $id=intval($_POST['id']);
        $db->query("UPDATE appointments SET status='Cancelled' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Appointment cancel ho gaya.']); exit;
    }
}

$pageTitle='Appointments'; $pageSubtitle='Book and manage appointments'; $activeMenu='appointments';
$filter = $_GET['filter']??'today';
$where  = $filter==='today'?"WHERE a.appointment_date=CURDATE()":($filter==='all'?'':'WHERE a.appointment_date>=CURDATE()');

$appts    = $db->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid, d.full_name as dname FROM appointments a JOIN patients p ON a.patient_id=p.id JOIN doctors d ON a.doctor_id=d.id $where ORDER BY a.appointment_date ASC, a.token_no ASC");
$patients = $db->query("SELECT id, patient_id, CONCAT(first_name,' ',last_name) as name FROM patients ORDER BY first_name");
$doctors  = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");

include '../../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div style="display:flex;gap:8px">
    <a href="?filter=today"    class="btn <?=$filter==='today'?'btn-primary':'btn-secondary'?> btn-sm">Aaj</a>
    <a href="?filter=upcoming" class="btn <?=$filter==='upcoming'?'btn-primary':'btn-secondary'?> btn-sm">Upcoming</a>
    <a href="?filter=all"      class="btn <?=$filter==='all'?'btn-primary':'btn-secondary'?> btn-sm">Sab</a>
  </div>
  <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-appt')">+ Book Appointment</button>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Appointments (<?=$appts->num_rows?>)</div>
    <input type="text" id="aSearch" placeholder="🔍 Search..." onkeyup="filterTable('aSearch','aTable')" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
  </div>
  <div class="table-wrap">
    <table id="aTable">
      <thead><tr><th>Token</th><th>Patient</th><th>Doctor</th><th>Date & Time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if($appts->num_rows === 0): ?>
        <tr><td colspan="7" style="text-align:center;padding:30px;color:#94a3b8">No appointments found for this filter.</td></tr>
        <?php else: while($a=$appts->fetch_assoc()):
          $stMap=['Pending'=>'badge-warning','Confirmed'=>'badge-success','Waiting'=>'badge-warning','In Progress'=>'badge-purple','Completed'=>'badge-info','Cancelled'=>'badge-danger']; ?>
        <tr>
          <td><b style="font-size:16px">T-<?=str_pad($a['token_no'],3,'0',STR_PAD_LEFT)?></b></td>
          <td><b><?=htmlspecialchars($a['pname'])?></b><br><span class="text-muted" style="font-size:11px"><?=$a['pid']?></span></td>
          <td><?=htmlspecialchars($a['dname'])?><br><span class="text-muted" style="font-size:11px"><?=$a['department']?></span></td>
          <td><?=date('d M Y',strtotime($a['appointment_date']))?><br><span class="text-muted" style="font-size:11px"><?=date('h:i A',strtotime($a['appointment_time']))?></span></td>
          <td><span class="badge badge-purple"><?=$a['type']?></span></td>
          <td><span class="badge <?=$stMap[$a['status']]??'badge-gray'?>"><?=$a['status']?></span></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap">
            <?php if(!in_array($a['status'],['Completed','Cancelled'])): ?>
            <button class="btn btn-sm btn-success" onclick="updStatus(<?=$a['id']?>,'Completed')">✅</button>
            <button class="btn btn-sm btn-warning" onclick="updStatus(<?=$a['id']?>,'Waiting')">⏳</button>
            <button class="btn btn-sm btn-danger"  onclick="cancelAppt(<?=$a['id']?>)">✕</button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- BOOK MODAL -->
<div class="modal" id="modal-add-appt">
  <div class="modal-header"><span class="modal-title">📅 Appointment Book Karo</span><button class="modal-close" onclick="closeModal('modal-add-appt')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg">
        <label>Patient <span class="required">*</span></label>
        <select id="a_pid">
          <option value="">-- Patient Select Karo --</option>
          <?php $patients->data_seek(0); while($p=$patients->fetch_assoc()): ?>
          <option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option>
          <?php endwhile;?>
        </select>
      </div>
      <div class="fg">
        <label>Doctor <span class="required">*</span></label>
        <select id="a_did">
          <option value="">-- Doctor Select Karo --</option>
          <?php $doctors->data_seek(0); while($d=$doctors->fetch_assoc()): ?>
          <option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> — <?=$d['department']?></option>
          <?php endwhile;?>
        </select>
      </div>
      <div class="fg"><label>Date <span class="required">*</span></label><input type="date" id="a_date" value="<?=date('Y-m-d')?>"></div>
      <div class="fg"><label>Time <span class="required">*</span></label><input type="time" id="a_time" value="09:00"></div>
      <div class="fg"><label>Type</label><select id="a_type"><option>OPD</option><option>Follow-up</option><option>Emergency</option><option>Consultation</option></select></div>
      <div class="fg"><label>Department</label><select id="a_dept"><option>General</option><option>Cardiology</option><option>Orthopedics</option><option>Gynecology</option><option>Pediatrics</option><option>Neurology</option></select></div>
      <div class="fg form-full"><label>Chief Complaint</label><textarea id="a_comp" placeholder="Marij ki problem likho..."></textarea></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-appt')">Cancel</button>
    <button class="btn btn-primary" id="bookBtn" onclick="bookAppt()">✅ Book Appointment</button>
  </div>
</div>

<script>
function openModal(id){document.getElementById('modal-overlay').classList.add('open');document.getElementById(id).classList.add('open');}
function closeModal(id){document.getElementById('modal-overlay').classList.remove('open');document.getElementById(id)?.classList.remove('open');}

async function bookAppt(){
    const pid   = document.getElementById('a_pid').value;
    const did   = document.getElementById('a_did').value;
    const date  = document.getElementById('a_date').value;
    const time  = document.getElementById('a_time').value;
    if(!pid || !did || !date || !time){
        showToast('Patient, Doctor, Date and Time are required!','error'); return;
    }
    const btn = document.getElementById('bookBtn');
    btn.disabled = true; btn.textContent = '⏳ Booking...';
    const res = await apiCall('appointments.php',{
        action:'add', patient_id:pid, doctor_id:did,
        appointment_date:date, appointment_time:time,
        type:document.getElementById('a_type').value,
        department:document.getElementById('a_dept').value,
        complaint:document.getElementById('a_comp').value
    });
    btn.disabled = false; btn.textContent = '✅ Book Appointment';
    if(res.success){
        showToast(res.message,'success');
        closeModal('modal-add-appt');
        setTimeout(()=>location.reload(),1500);
    } else {
        showToast(res.message || 'An error occurred, please try again','error');
    }
}

async function updStatus(id,status){
    const res=await apiCall('appointments.php',{action:'update_status',id,status});
    showToast(res.success?'Status update ho gaya!':res.message, res.success?'success':'error');
    setTimeout(()=>location.reload(),1000);
}
async function cancelAppt(id){
    if(!confirm('Are you sure you want to cancel this appointment?'))return;
    const res=await apiCall('appointments.php',{action:'cancel',id});
    if(res.success){showToast('Appointment cancel ho gaya!','success');setTimeout(()=>location.reload(),1000);}
    else showToast(res.message,'error');
}
</script>
<?php include '../../includes/footer.php'; ?>
