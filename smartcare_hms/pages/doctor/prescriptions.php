<?php
require_once '../../includes/config.php';
requireRole('doctor');
$db = getDB();
$docId = $_SESSION['doctor_db_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action']==='add') {
        $maxRxRow = $db->query("SELECT MAX(CAST(SUBSTRING(prescription_id,3) AS UNSIGNED)) as m FROM prescriptions WHERE prescription_id REGEXP '^RX[0-9]+'");
        $maxRxNum = $maxRxRow ? ($maxRxRow->fetch_assoc()['m'] ?? 0) : 0;
        $rid = 'RX' . str_pad($maxRxNum + 1, 4, '0', STR_PAD_LEFT);
        $pid  = intval($_POST['patient_id']);
        $diag = $db->real_escape_string($_POST['diagnosis']??'');
        $meds = $db->real_escape_string($_POST['medicines']??'');
        $inst = $db->real_escape_string($_POST['instructions']??'');
        $nv   = $db->real_escape_string($_POST['next_visit']??'');
        $nv   = $nv ?: 'NULL';
        $nvVal= $nv==='NULL' ? 'NULL' : "'$nv'";
        $sql  = "INSERT INTO prescriptions (prescription_id,patient_id,doctor_id,diagnosis,medicines,instructions,next_visit) VALUES ('$rid',$pid,$docId,'$diag','$meds','$inst',$nvVal)";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"Prescription $rid saved!"]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
    if ($_POST['action']==='delete') {
        $id=intval($_POST['id']);
        $db->query("DELETE FROM prescriptions WHERE id=$id AND doctor_id=$docId");
        echo json_encode(['success'=>true,'message'=>'Prescription deleted.']); exit;
    }
}

$pageTitle='Prescriptions'; $pageSubtitle='Write and manage prescriptions'; $activeMenu='prescriptions';

$preselectedPid = intval($_GET['pid'] ?? 0);
$myPatients = $db->query("SELECT DISTINCT p.id, p.patient_id, CONCAT(p.first_name,' ',p.last_name) as name FROM patients p LEFT JOIN appointments a ON a.patient_id=p.id AND a.doctor_id=$docId WHERE p.assigned_doctor=$docId OR a.doctor_id=$docId ORDER BY p.first_name");
$rxList     = $db->query("SELECT r.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid FROM prescriptions r JOIN patients p ON r.patient_id=p.id WHERE r.doctor_id=$docId ORDER BY r.created_at DESC LIMIT 20");

include '../../includes/header.php';
?>

<div class="card">
  <div class="card-header"><div class="card-title">✍️ Write New Prescription</div></div>
  <div class="form-grid">
    <div class="fg">
      <label>Patient <span class="required">*</span></label>
      <select id="rx_pid">
        <option value="">Select Patient</option>
        <?php $myPatients->data_seek(0); while($p=$myPatients->fetch_assoc()): ?>
        <option value="<?=$p['id']?>" <?=$p['id']===$preselectedPid?'selected':''?>><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="fg"><label>Date</label><input type="date" id="rx_date" value="<?=date('Y-m-d')?>"></div>
    <div class="fg"><label>Diagnosis <span class="required">*</span></label><input type="text" id="rx_diag" placeholder="e.g. Viral Fever, Hypertension"></div>
    <div class="fg"><label>Next Visit</label><input type="date" id="rx_nv"></div>
    <div class="fg form-full">
      <label>Medicines <span class="required">*</span></label>
      <textarea id="rx_meds" rows="5" placeholder="Medicine 1 - 500mg - 1-0-1 x 5 days&#10;Medicine 2 - 10mg  - 0-0-1 x 7 days&#10;Medicine 3 - 250mg - 1-1-1 x 3 days"></textarea>
    </div>
    <div class="fg form-full">
      <label>Instructions / Advice</label>
      <textarea id="rx_inst" rows="3" placeholder="Complete bed rest for 3 days. Drink 3L water daily. Avoid oily food..."></textarea>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" onclick="saveRx(false)">💾 Save Prescription</button>
    <button class="btn btn-secondary" onclick="saveRx(true)">🖨️ Save & Print</button>
    <button class="btn btn-secondary" onclick="clearRx()">🗑️ Clear</button>
  </div>
</div>

<!-- Printable Prescription -->
<div id="rx-print-area" style="display:none; padding:30px; font-family:Arial,sans-serif">
  <div style="text-align:center; border-bottom:2px solid #4c1d95; padding-bottom:16px; margin-bottom:20px">
    <h2 style="color:#4c1d95; margin:0">🏥 SmartCare Hospital</h2>
    <p style="margin:4px 0; font-size:13px; color:#666">123 Medical Lane, Healthcare City | Ph: 9999999999</p>
    <h3 style="margin:8px 0 0">PRESCRIPTION</h3>
  </div>
  <div style="display:flex; justify-content:space-between; margin-bottom:16px; font-size:14px">
    <div><b>Patient:</b> <span id="pr-pname"></span></div>
    <div><b>Date:</b> <span id="pr-date"></span></div>
    <div><b>Doctor:</b> <?=htmlspecialchars($_SESSION['full_name'])?></div>
  </div>
  <div style="margin-bottom:12px; font-size:14px"><b>Diagnosis:</b> <span id="pr-diag"></span></div>
  <div style="margin-bottom:12px">
    <b style="font-size:14px">Rx — Medicines:</b>
    <pre id="pr-meds" style="font-family:Arial; font-size:14px; background:#f8fafc; padding:12px; border-radius:8px; border-left:4px solid #4c1d95; margin-top:8px; white-space:pre-wrap"></pre>
  </div>
  <div style="margin-bottom:12px; font-size:14px"><b>Instructions:</b><br><span id="pr-inst"></span></div>
  <div style="font-size:14px"><b>Next Visit:</b> <span id="pr-nv"></span></div>
  <div style="margin-top:40px; text-align:right"><div style="border-top:1px solid #333; display:inline-block; padding-top:8px; min-width:200px; font-size:13px">Doctor's Signature</div></div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Recent Prescriptions</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Rx ID</th><th>Patient</th><th>Date</th><th>Diagnosis</th><th>Medicines</th><th>Next Visit</th><th>Actions</th></tr></thead>
      <tbody>
        <?php while($r=$rxList->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?=$r['prescription_id']?></td>
          <td><b><?=htmlspecialchars($r['pname'])?></b><br><span class="text-muted" style="font-size:11px"><?=$r['pid']?></span></td>
          <td><?=date('d M Y',strtotime($r['created_at']))?></td>
          <td><?=htmlspecialchars($r['diagnosis']??'-')?></td>
          <td style="font-size:12px;max-width:200px;white-space:pre-line"><?=htmlspecialchars(substr($r['medicines']??'',0,80)).(strlen($r['medicines']??'')>80?'...':'')?></td>
          <td><?=$r['next_visit']?date('d M Y',strtotime($r['next_visit'])):'-'?></td>
          <td>
            <button class="btn btn-sm btn-secondary" onclick='loadRx(<?=json_encode($r)?>)'>Edit</button>
            <button class="btn btn-sm btn-danger" onclick="delRx(<?=$r['id']?>)">Delete</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
async function saveRx(printAfter) {
    const pid=document.getElementById('rx_pid').value, diag=document.getElementById('rx_diag').value.trim(), meds=document.getElementById('rx_meds').value.trim();
    if (!pid||!diag||!meds) { showToast('Patient, Diagnosis and Medicines are required!','error'); return; }
    const res=await apiCall('prescriptions.php',{action:'add',patient_id:pid,diagnosis:diag,medicines:meds,instructions:document.getElementById('rx_inst').value,next_visit:document.getElementById('rx_nv').value});
    if(res.success){
        showToast(res.message,'success');
        if(printAfter) {
            // populate print area then print
            const pSel=document.getElementById('rx_pid');
            document.getElementById('pr-pname').textContent=pSel.options[pSel.selectedIndex]?.text||'';
            document.getElementById('pr-date').textContent=document.getElementById('rx_date').value;
            document.getElementById('pr-diag').textContent=diag;
            document.getElementById('pr-meds').textContent=meds;
            document.getElementById('pr-inst').textContent=document.getElementById('rx_inst').value;
            document.getElementById('pr-nv').textContent=document.getElementById('rx_nv').value||'As needed';
            const el=document.getElementById('rx-print-area');
            el.style.display='block';
            setTimeout(()=>{ window.print(); el.style.display='none'; },300);
        }
        clearRx();
        setTimeout(()=>location.reload(),printAfter?2500:1500);
    } else showToast(res.message,'error');
}

function clearRx() {
    ['rx_pid','rx_diag','rx_meds','rx_inst','rx_nv'].forEach(id=>{const el=document.getElementById(id);if(el)el.tagName==='SELECT'?(el.selectedIndex=0):(el.value='');});
    document.getElementById('rx_date').value='<?=date('Y-m-d')?>';
}

function loadRx(r) {
    document.getElementById('rx_pid').value=r.patient_id;
    document.getElementById('rx_diag').value=r.diagnosis||'';
    document.getElementById('rx_meds').value=r.medicines||'';
    document.getElementById('rx_inst').value=r.instructions||'';
    document.getElementById('rx_nv').value=r.next_visit||'';
    window.scrollTo({top:0,behavior:'smooth'});
    showToast('Prescription loaded for editing','info');
}

function printRx() {
    const pid=document.getElementById('rx_pid').value;
    const pname=document.getElementById('rx_pid').options[document.getElementById('rx_pid').selectedIndex]?.text||'';
    if(!pid){showToast('Select a patient first!','error');return;}
    document.getElementById('pr-pname').textContent=pname;
    document.getElementById('pr-date').textContent=document.getElementById('rx_date').value;
    document.getElementById('pr-diag').textContent=document.getElementById('rx_diag').value;
    document.getElementById('pr-meds').textContent=document.getElementById('rx_meds').value;
    document.getElementById('pr-inst').textContent=document.getElementById('rx_inst').value;
    document.getElementById('pr-nv').textContent=document.getElementById('rx_nv').value||'As needed';
    const el=document.getElementById('rx-print-area');
    el.style.display='block';
    window.print();
    el.style.display='none';
}

async function delRx(id){if(!confirm('Delete this prescription?'))return;const res=await apiCall('prescriptions.php',{action:'delete',id});if(res.success){showToast('Deleted!','success');setTimeout(()=>location.reload(),1000);}else showToast(res.message,'error');}
</script>

<style>@media print{body *{visibility:hidden}#rx-print-area,#rx-print-area *{visibility:visible}#rx-print-area{position:fixed;top:0;left:0;width:100%}}</style>
<?php include '../../includes/footer.php'; ?>
