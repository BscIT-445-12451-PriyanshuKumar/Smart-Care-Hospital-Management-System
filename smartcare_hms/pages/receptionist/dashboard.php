<?php
require_once '../../includes/config.php';
requireRole('receptionist');
$db = getDB();

$pageTitle='Reception Desk'; $pageSubtitle="Today's front desk activity"; $activeMenu='dashboard';

$todayAppts   = $db->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE()")->fetch_assoc()['c'];
$waitingCount = $db->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE() AND status IN ('Waiting','Confirmed','Pending')")->fetch_assoc()['c'];
$todayPts     = $db->query("SELECT COUNT(*) as c FROM patients WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];
$completedToday=$db->query("SELECT COUNT(*) as c FROM appointments WHERE appointment_date=CURDATE() AND status='Completed'")->fetch_assoc()['c'];

$waitingQueue = $db->query("SELECT a.*, CONCAT(p.first_name,' ',p.last_name) as pname, d.full_name as dname FROM appointments a JOIN patients p ON a.patient_id=p.id JOIN doctors d ON a.doctor_id=d.id WHERE a.appointment_date=CURDATE() AND a.status IN ('Waiting','Confirmed','Pending') ORDER BY a.token_no ASC LIMIT 10");
$doctors = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");

include '../../includes/header.php';
?>

<div class="stats-grid">
  <div class="stat-card blue"><div class="stat-icon">📅</div><div class="stat-val"><?=$todayAppts?></div><div class="stat-label">Appointments Today</div></div>
  <div class="stat-card orange"><div class="stat-icon">⏳</div><div class="stat-val"><?=$waitingCount?></div><div class="stat-label">Waiting / Pending</div></div>
  <div class="stat-card green"><div class="stat-icon">✅</div><div class="stat-val"><?=$completedToday?></div><div class="stat-label">Completed Today</div></div>
  <div class="stat-card teal"><div class="stat-icon">📝</div><div class="stat-val"><?=$todayPts?></div><div class="stat-label">New Registrations</div></div>
</div>

<div class="grid-2">
  <!-- WAITING QUEUE -->
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Waiting Queue</div><div class="card-subtitle">Patients waiting to be seen</div></div>
      <button class="btn btn-secondary btn-sm" onclick="location.reload()">↻ Refresh</button>
    </div>
    <?php if($waitingQueue->num_rows===0): ?>
      <p class="text-muted" style="text-align:center;padding:30px">No patients in queue right now.</p>
    <?php else: while($q=$waitingQueue->fetch_assoc()): ?>
    <div class="queue-item">
      <div class="queue-token">T-<?=str_pad($q['token_no'],3,'0',STR_PAD_LEFT)?></div>
      <div style="flex:1">
        <div style="font-weight:600;font-size:14px"><?=htmlspecialchars($q['pname'])?></div>
        <div style="font-size:12px;color:var(--text-muted)"><?=htmlspecialchars($q['dname'])?> &nbsp;·&nbsp; <?=$q['type']?></div>
      </div>
      <div style="text-align:right">
        <div style="font-size:12px;color:var(--warning);font-weight:600">⏱ <?=date('h:i A',strtotime($q['appointment_time']))?></div>
        <button class="btn btn-sm btn-success" style="margin-top:4px" onclick="callPatient(<?=$q['id']?>,'<?=htmlspecialchars($q['pname'])?>')">📢 Call</button>
      </div>
    </div>
    <?php endwhile; endif; ?>
  </div>

  <!-- QUICK BOOK -->
  <div class="card">
    <div class="card-header"><div class="card-title">⚡ Quick Book Appointment</div></div>
    <div style="display:flex;flex-direction:column;gap:14px">
      <div class="fg"><label>Patient Name / ID</label><input type="text" id="qb_patient" placeholder="Type patient name..."></div>
      <div class="fg"><label>Doctor</label>
        <select id="qb_doctor">
          <option value="">Select Doctor</option>
          <?php $doctors->data_seek(0); while($d=$doctors->fetch_assoc()): ?>
          <option value="<?=$d['id']?>"><?=htmlspecialchars($d['full_name'])?> — <?=$d['department']?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Date</label><input type="date" id="qb_date" value="<?=date('Y-m-d')?>"></div>
      <div>
        <label style="font-size:13px;font-weight:600;display:block;margin-bottom:8px">Available Slots</label>
        <input type="hidden" id="selected_time">
        <div class="appt-slots">
          <?php
          $slots=['09:00'=>'9:00 AM','09:30'=>'9:30 AM','10:00'=>'10:00 AM','10:30'=>'10:30 AM','11:00'=>'11:00 AM','11:30'=>'11:30 AM','14:00'=>'2:00 PM','14:30'=>'2:30 PM','15:00'=>'3:00 PM','15:30'=>'3:30 PM','16:00'=>'4:00 PM','16:30'=>'4:30 PM'];
          $takenSlots=$db->query("SELECT TIME_FORMAT(appointment_time,'%H:%i') as t FROM appointments WHERE appointment_date='".date('Y-m-d')."'")->fetch_all(MYSQLI_ASSOC);
          $taken=array_column($takenSlots,'t');
          foreach($slots as $val=>$label):
            $cls=in_array($val,$taken)?'booked':'available';
          ?>
          <div class="slot <?=$cls?>" data-time="<?=$val?>" onclick="<?=$cls==='available'?'selectSlot(this)':''?>"><?=$label?></div>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="btn btn-primary" onclick="quickBook()">✅ Book Appointment</button>
    </div>
  </div>
</div>

<script>
async function callPatient(id, name) {
    const res = await apiCall('<?=BASE_URL?>pages/receptionist/appointments.php', {action:'update_status', id, status:'In Progress'});
    showToast(`Calling ${name} — Token updated!`, 'success');
    setTimeout(()=>location.reload(), 1500);
}

async function quickBook() {
    const patient = document.getElementById('qb_patient').value.trim();
    const doctor  = document.getElementById('qb_doctor').value;
    const date    = document.getElementById('qb_date').value;
    const time    = document.getElementById('selected_time').value;
    if (!patient || !doctor || !date || !time) { showToast('Fill all fields and select a time slot!', 'error'); return; }

    // First search patient by name
    const searchRes = await apiCall('<?=BASE_URL?>pages/receptionist/appointments.php', {action:'search_patient', name:patient});
    if (!searchRes.success || !searchRes.patient_id) { showToast('Patient not found. Please register patient first.', 'error'); return; }

    const bookRes = await apiCall('<?=BASE_URL?>pages/receptionist/appointments.php', {action:'add', patient_id:searchRes.patient_id, doctor_id:doctor, appointment_date:date, appointment_time:time, type:'OPD', department:'General'});
    if (bookRes.success) { showToast(bookRes.message, 'success'); setTimeout(()=>location.reload(), 1500); }
    else showToast(bookRes.message, 'error');
}
</script>
<?php include '../../includes/footer.php'; ?>
