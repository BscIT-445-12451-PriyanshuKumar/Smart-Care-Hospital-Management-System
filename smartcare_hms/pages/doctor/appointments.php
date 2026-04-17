<?php
require_once '../../includes/config.php';
requireRole('doctor');
$db = getDB();
$docId = $_SESSION['doctor_db_id'] ?? 0;

// Safety check - agar session mein doctor ID nahi hai
if (!$docId) {
    die('<div style="padding:40px;text-align:center;color:red;font-family:sans-serif">
        <h2>Session Error</h2>
        <p>Doctor ID not found in session. Please <a href="../../index.php">logout and login again</a>.</p>
    </div>');
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // Book appointment (doctor khud book kar sakta hai)
    if ($_POST['action']==='book') {
        $pid  = intval($_POST['patient_id']);
        $date = $db->real_escape_string($_POST['appointment_date']??date('Y-m-d'));
        $time = $db->real_escape_string($_POST['appointment_time']??'09:00');
        $type = $db->real_escape_string($_POST['type']??'OPD');
        $comp = $db->real_escape_string($_POST['complaint']??'');
        $dept = $db->real_escape_string($_SESSION['doctor_dept']??'General');
        if (!$pid) { echo json_encode(['success'=>false,'message'=>'Please select a patient!']); exit; }
        $maxRow = $db->query("SELECT COALESCE(MAX(id),0)+1 as c FROM appointments")->fetch_assoc();
        $aid  = 'A' . str_pad($maxRow['c'], 3, '0', STR_PAD_LEFT);
        $tok  = $db->query("SELECT COALESCE(MAX(token_no),0)+1 as t FROM appointments WHERE appointment_date='$date'")->fetch_assoc()['t'];
        // booked_by NULL kyunki doctor ke paas users table entry hai session mein
        $by   = intval($_SESSION['user_id'] ?? 0);
        $sql  = "INSERT INTO appointments (appointment_id,patient_id,doctor_id,appointment_date,appointment_time,type,department,complaint,status,booked_by,token_no)
                 VALUES ('$aid',$pid,$docId,'$date','$time','$type','$dept','$comp','Confirmed'," . ($by ? $by : 'NULL') . ",$tok)";
        if ($db->query($sql)) {
            echo json_encode(['success'=>true,'message'=>"Appointment booked successfully! Token: T-".str_pad($tok,3,'0',STR_PAD_LEFT)]);
        } else {
            echo json_encode(['success'=>false,'message'=>'DB Error: '.$db->error]);
        }
        exit;
    }

    if ($_POST['action']==='update_status') {
        $id=intval($_POST['id']); $st=$db->real_escape_string($_POST['status']);
        $db->query("UPDATE appointments SET status='$st' WHERE id=$id AND doctor_id=$docId");
        echo json_encode(['success'=>true,'message'=>'Status updated successfully.']); exit;
    }
}

$pageTitle='My Appointments'; $pageSubtitle='Your scheduled appointments'; $activeMenu='appointments';
$filter=$_GET['filter']??'today';
$where=$filter==='today'?"AND a.appointment_date=CURDATE()":($filter==='pending'?"AND a.status IN ('Pending','Confirmed','Waiting')":($filter==='all'?'':'AND a.appointment_date>=CURDATE()'));

$appts=$db->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid, p.phone FROM appointments a JOIN patients p ON a.patient_id=p.id WHERE a.doctor_id=$docId $where ORDER BY a.appointment_date ASC, a.appointment_time ASC");

// Patients list for booking modal
$patients = $db->query("SELECT id, patient_id, CONCAT(first_name,' ',last_name) as name FROM patients ORDER BY first_name");

include '../../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="?filter=today"   class="btn <?=$filter==='today'?'btn-primary':'btn-secondary'?> btn-sm">Today</a>
    <a href="?filter=pending" class="btn <?=$filter==='pending'?'btn-primary':'btn-secondary'?> btn-sm">Pending</a>
    <a href="?filter=upcoming" class="btn <?=$filter==='upcoming'?'btn-primary':'btn-secondary'?> btn-sm">Upcoming</a>
    <a href="?filter=all"     class="btn <?=$filter==='all'?'btn-primary':'btn-secondary'?> btn-sm">All</a>
  </div>
  <!-- Doctor bhi appointment book kar sakta hai -->
  <button class="btn btn-primary btn-sm" onclick="openModal('modal-doc-book')">+ New Appointment</button>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Appointments (<?=$appts->num_rows?>)</div>
    <input type="text" id="dSearch" placeholder="🔍 Search..." onkeyup="filterTable('dSearch','dTable')" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
  </div>
  <div class="table-wrap">
    <table id="dTable">
      <thead><tr><th>Token</th><th>Patient</th><th>Date</th><th>Time</th><th>Type</th><th>Complaint</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php if($appts->num_rows === 0): ?>
        <tr><td colspan="8" style="text-align:center;padding:30px;color:#94a3b8">
          No appointments found for this filter.<br>
          <small>Upar se filter change karo ya "+ New Appointment" se book karo.</small>
        </td></tr>
        <?php else: while($a=$appts->fetch_assoc()):
          $stMap=['Pending'=>'badge-warning','Confirmed'=>'badge-success','Waiting'=>'badge-warning','In Progress'=>'badge-purple','Completed'=>'badge-info','Cancelled'=>'badge-danger']; ?>
        <tr>
          <td><b>T-<?=str_pad($a['token_no'],3,'0',STR_PAD_LEFT)?></b></td>
          <td>
            <b><?=htmlspecialchars($a['pname'])?></b><br>
            <span class="text-muted" style="font-size:11px"><?=$a['pid']?> · <?=$a['phone']?></span>
          </td>
          <td><?=date('d M Y',strtotime($a['appointment_date']))?></td>
          <td><?=date('h:i A',strtotime($a['appointment_time']))?></td>
          <td><span class="badge badge-purple"><?=$a['type']?></span></td>
          <td style="font-size:12px;max-width:180px"><?=htmlspecialchars($a['complaint']??'-')?></td>
          <td>
            <select onchange="updAppt(<?=$a['id']?>,this.value)" style="padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:white">
              <?php foreach(['Pending','Confirmed','Waiting','In Progress','Completed','Cancelled'] as $st): ?>
              <option value="<?=$st?>" <?=$a['status']===$st?'selected':''?>><?=$st?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><a href="prescriptions.php?pid=<?=$a['patient_id']?>" class="btn btn-sm btn-primary">💊 Rx</a></td>
        </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- DOCTOR BOOKING MODAL -->
<div class="modal" id="modal-doc-book">
  <div class="modal-header">
    <span class="modal-title">📅 Book New Appointment</span>
    <button class="modal-close" onclick="closeModal('modal-doc-book')">✕</button>
  </div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg">
        <label>Patient <span class="required">*</span></label>
        <select id="db_pid">
          <option value="">-- Select Patient --</option>
          <?php $patients->data_seek(0); while($p=$patients->fetch_assoc()): ?>
          <option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Date <span class="required">*</span></label><input type="date" id="db_date" value="<?=date('Y-m-d')?>"></div>
      <div class="fg"><label>Time <span class="required">*</span></label><input type="time" id="db_time" value="09:00"></div>
      <div class="fg">
        <label>Type</label>
        <select id="db_type"><option>OPD</option><option>Follow-up</option><option>Consultation</option><option>Emergency</option></select>
      </div>
      <div class="fg form-full"><label>Chief Complaint</label><textarea id="db_comp" placeholder="Patient's main complaint..."></textarea></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-doc-book')">Cancel</button>
    <button class="btn btn-primary" id="docBookBtn" onclick="docBookAppt()">✅ Book Appointment</button>
  </div>
</div>

<script>
function openModal(id){document.getElementById('modal-overlay').classList.add('open');document.getElementById(id).classList.add('open');}
function closeModal(id){document.getElementById('modal-overlay').classList.remove('open');document.getElementById(id)?.classList.remove('open');}

async function docBookAppt(){
    const pid  = document.getElementById('db_pid').value;
    const date = document.getElementById('db_date').value;
    const time = document.getElementById('db_time').value;
    if(!pid||!date||!time){showToast('Patient, Date and Time are required!','error');return;}
    const btn = document.getElementById('docBookBtn');
    btn.disabled=true; btn.textContent='⏳ Booking...';
    const res = await apiCall('appointments.php',{
        action:'book', patient_id:pid,
        appointment_date:date, appointment_time:time,
        type:document.getElementById('db_type').value,
        complaint:document.getElementById('db_comp').value
    });
    btn.disabled=false; btn.textContent='✅ Book Appointment';
    if(res.success){
        showToast(res.message,'success');
        closeModal('modal-doc-book');
        setTimeout(()=>location.reload(),1500);
    } else {
        showToast(res.message||'An error occurred, please try again','error');
    }
}

async function updAppt(id,status){
    const res=await apiCall('appointments.php',{action:'update_status',id,status});
    showToast(res.success?'Status updated successfully!':res.message, res.success?'success':'error');
    setTimeout(()=>location.reload(),1000);
}
</script>
<?php include '../../includes/footer.php'; ?>
