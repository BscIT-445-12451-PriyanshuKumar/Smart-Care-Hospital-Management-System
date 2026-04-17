<?php
require_once '../../includes/config.php';
requireRole('doctor');
$db = getDB();
$docId = $_SESSION['doctor_db_id'] ?? 0;

// AJAX: view patient
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='view') {
    header('Content-Type: application/json');
    $id  = intval($_POST['id']);
    $p   = $db->query("SELECT p.*, CONCAT(p.first_name,' ',p.last_name) as full_name, d.full_name as doctor_name, d.specialization as doc_spec FROM patients p LEFT JOIN doctors d ON p.assigned_doctor=d.id WHERE p.id=$id LIMIT 1")->fetch_assoc();
    if (!$p) { echo json_encode(['success'=>false,'message'=>'Not found']); exit; }
    $appts = $db->query("SELECT a.appointment_date,a.appointment_time,a.type,a.status,a.complaint,d.full_name as dname FROM appointments a JOIN doctors d ON a.doctor_id=d.id WHERE a.patient_id=$id ORDER BY a.appointment_date DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
    $rxs   = $db->query("SELECT r.prescription_id,r.diagnosis,r.medicines,r.instructions,r.next_visit,r.created_at,d.full_name as dname FROM prescriptions r JOIN doctors d ON r.doctor_id=d.id WHERE r.patient_id=$id ORDER BY r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    $labs  = $db->query("SELECT report_id,test_name,report_date,result,status FROM lab_reports WHERE patient_id=$id ORDER BY id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'patient'=>$p,'appts'=>$appts,'rxs'=>$rxs,'labs'=>$labs]);
    exit;
}

$pageTitle='My Patients'; $pageSubtitle='Patients assigned to you'; $activeMenu='patients';
$patients=$db->query("SELECT DISTINCT p.*, CONCAT(p.first_name,' ',p.last_name) as name FROM patients p LEFT JOIN appointments a ON a.patient_id=p.id AND a.doctor_id=$docId WHERE p.assigned_doctor=$docId OR a.doctor_id=$docId ORDER BY p.id DESC");
include '../../includes/header.php';
?>

<style>
.view-modal{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:white;border-radius:20px;width:820px;max-width:97vw;max-height:92vh;overflow-y:auto;box-shadow:0 32px 80px rgba(0,0,0,.3);z-index:1000;display:none}
.view-modal.open{display:block;animation:mup .3s ease}
@keyframes mup{from{opacity:0;transform:translate(-50%,-58%)}to{opacity:1;transform:translate(-50%,-50%)}}
.pt-hero{background:linear-gradient(135deg,#4c1d95,#6d28d9);color:white;padding:24px 28px;border-radius:20px 20px 0 0;display:flex;align-items:center;gap:18px}
.pt-avatar-big{width:66px;height:66px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;flex-shrink:0;border:3px solid rgba(255,255,255,.35)}
.pt-tabs{display:flex;border-bottom:2px solid #e2e8f0;padding:0 24px;background:#fafafa}
.pt-tab{padding:13px 18px;font-size:13px;font-weight:600;color:#6b7280;cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-2px;transition:all .2s}
.pt-tab.active{color:#4c1d95;border-bottom-color:#4c1d95}
.pt-panel{display:none;padding:24px 28px}.pt-panel.active{display:block}
.info-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:16px}
.info-box{background:#f8fafc;border-radius:10px;padding:12px 14px}
.info-box .ib-label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px}
.info-box .ib-val{font-size:14px;font-weight:600;color:#1a1a2e}
.tl-item{display:flex;gap:12px;padding:11px 0;border-bottom:1px solid #f0f4f8}
.tl-item:last-child{border-bottom:none}
.tl-dot{width:9px;height:9px;border-radius:50%;background:var(--primary);margin-top:5px;flex-shrink:0}
.close-view{position:absolute;top:16px;right:20px;background:rgba(255,255,255,.2);border:none;color:white;width:30px;height:30px;border-radius:50%;cursor:pointer;font-size:15px}
.empty-state{text-align:center;padding:36px;color:#9ca3af;font-size:14px}
.empty-state span{font-size:36px;display:block;margin-bottom:8px}
</style>

<div class="patient-cards">
<?php while($p=$patients->fetch_assoc()):
  $age=$p['dob']?date_diff(date_create($p['dob']),date_create('today'))->y:'N/A';
  $stMap=['Admitted'=>'badge-success','OPD'=>'badge-info','Discharged'=>'badge-warning','Critical'=>'badge-danger','Emergency'=>'badge-danger']; ?>
  <div class="patient-card">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
      <div class="pc-avatar"><?=strtoupper(substr($p['name'],0,1))?></div>
      <div>
        <div style="font-weight:700;font-size:15px"><?=htmlspecialchars($p['name'])?></div>
        <div style="font-size:12px;color:var(--text-muted)"><?=$p['patient_id']?> · Age <?=$age?></div>
      </div>
    </div>
    <div style="font-size:13px;color:var(--text-muted);margin-bottom:8px">🩸 <?=$p['blood_group']??'?'?> &nbsp;|&nbsp; <?=ucfirst($p['gender']??'')?> &nbsp;|&nbsp; <?=$p['phone']?></div>
    <div style="font-size:13px;margin-bottom:12px">🏥 <?=htmlspecialchars($p['department']??'General')?></div>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
      <span class="badge <?=$stMap[$p['status']]??'badge-gray'?>"><?=$p['status']?></span>
      <div style="display:flex;gap:6px">
        <button class="btn btn-sm btn-secondary" onclick="viewPatient(<?=$p['id']?>)">👁 View</button>
        <a href="prescriptions.php?pid=<?=$p['id']?>" class="btn btn-sm btn-primary">💊 Rx</a>
      </div>
    </div>
  </div>
<?php endwhile; ?>
</div>
<?php if($patients->num_rows===0): ?><div class="card"><p class="text-muted" style="text-align:center;padding:40px">No patients assigned to you yet.</p></div><?php endif; ?>

<!-- VIEW MODAL -->
<div id="modal-overlay" class="modal-overlay" onclick="closeViewModal()"></div>
<div class="view-modal" id="view-patient-modal">
  <button class="close-view" onclick="closeViewModal()">✕</button>
  <div class="pt-hero">
    <div class="pt-avatar-big" id="vp-avatar">P</div>
    <div style="flex:1">
      <div style="font-size:20px;font-weight:700" id="vp-name"></div>
      <div style="font-size:13px;opacity:.85;margin-top:4px" id="vp-subinfo"></div>
    </div>
    <div style="text-align:right">
      <div id="vp-blood" style="font-size:20px;font-weight:700"></div>
      <div id="vp-status-badge" style="display:inline-block;margin-top:6px;padding:5px 14px;border-radius:20px;font-size:13px;font-weight:700;background:rgba(255,255,255,.2)"></div>
    </div>
  </div>
  <div class="pt-tabs">
    <div class="pt-tab active" onclick="switchTab('info',this)">📋 Info</div>
    <div class="pt-tab" onclick="switchTab('appts',this)">📅 Appointments</div>
    <div class="pt-tab" onclick="switchTab('rx',this)">💊 Prescriptions</div>
    <div class="pt-tab" onclick="switchTab('labs',this)">🧪 Lab Reports</div>
  </div>
  <div class="pt-panel active" id="pt-info">
    <div class="info-grid" id="vp-info-grid"></div>
    <div id="vp-addr-box" style="background:#f8fafc;border-radius:10px;padding:14px 16px">
      <div style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;margin-bottom:4px">📍 Address</div>
      <div id="vp-address" style="font-size:14px"></div>
    </div>
  </div>
  <div class="pt-panel" id="pt-appts"><div id="vp-appts-list"></div></div>
  <div class="pt-panel" id="pt-rx"><div id="vp-rx-list"></div></div>
  <div class="pt-panel" id="pt-labs"><div id="vp-labs-list"></div></div>
</div>

<script>
async function viewPatient(id) {
    showToast('Loading...','info');
    const res = await apiCall('patients.php', {action:'view', id});
    if (!res.success) { showToast(res.message||'Error','error'); return; }
    const p = res.patient;
    document.getElementById('vp-avatar').textContent = (p.full_name||'P')[0].toUpperCase();
    document.getElementById('vp-name').textContent   = p.full_name||'—';
    document.getElementById('vp-subinfo').textContent = (p.patient_id||'')+'  ·  '+(p.department||'General')+'  ·  '+(p.doctor_name||'—');
    document.getElementById('vp-blood').textContent  = p.blood_group ? '🩸 '+p.blood_group : '';
    document.getElementById('vp-status-badge').textContent = p.status||'OPD';
    const age = p.dob ? calcAge(p.dob) : 'N/A';
    const infoItems=[
        {label:'Patient ID',val:p.patient_id},{label:'Age',val:age+' years'},{label:'Gender',val:cap(p.gender)},
        {label:'Date of Birth',val:fmtDate(p.dob)},{label:'Blood Group',val:p.blood_group},{label:'Phone',val:p.phone},
        {label:'Email',val:p.email},{label:'Emergency',val:p.emergency_contact},{label:'Insurance',val:p.insurance_no},
        {label:'Department',val:p.department},{label:'Status',val:p.status},{label:'Registered',val:fmtDate(p.created_at)},
    ];
    document.getElementById('vp-info-grid').innerHTML = infoItems.map(i=>`<div class="info-box"><div class="ib-label">${i.label}</div><div class="ib-val">${esc(i.val)}</div></div>`).join('');
    document.getElementById('vp-address').textContent = p.address||'Not provided';

    // Appointments
    const aEl=document.getElementById('vp-appts-list');
    aEl.innerHTML = res.appts.length===0 ? emptyState('📅','No appointments') :
        res.appts.map(a=>`<div class="tl-item"><div class="tl-dot"></div><div style="flex:1"><div style="display:flex;justify-content:space-between"><b>${esc(a.dname)}</b><span class="badge ${stBadge(a.status)}">${esc(a.status)}</span></div><div style="font-size:12px;color:#6b7280">${fmtDate(a.appointment_date)} · ${fmtTime(a.appointment_time)} · ${esc(a.type)}</div>${a.complaint?`<div style="font-size:12px;font-style:italic;margin-top:3px">"${esc(a.complaint)}"</div>`:''}</div></div>`).join('');

    // Rx
    const rxEl=document.getElementById('vp-rx-list');
    rxEl.innerHTML = res.rxs.length===0 ? emptyState('💊','No prescriptions') :
        res.rxs.map(r=>`<div style="background:#f8fafc;border-radius:12px;padding:16px;margin-bottom:12px;border-left:4px solid #4c1d95"><div style="display:flex;justify-content:space-between;margin-bottom:8px"><b style="color:#4c1d95">${esc(r.prescription_id)}</b><span style="font-size:12px;color:#6b7280">${fmtDate(r.created_at)}</span></div><div style="margin-bottom:6px"><b>Diagnosis:</b> ${esc(r.diagnosis)}</div><pre style="font-family:inherit;font-size:13px;background:#fff;padding:10px;border-radius:8px;white-space:pre-wrap;border:1px solid #e2e8f0;margin:0">${esc(r.medicines)}</pre>${r.next_visit?`<div style="font-size:12px;color:#6d28d9;margin-top:8px;font-weight:600">📅 Next Visit: ${fmtDate(r.next_visit)}</div>`:''}</div>`).join('');

    // Labs
    const labEl=document.getElementById('vp-labs-list');
    labEl.innerHTML = res.labs.length===0 ? emptyState('🧪','No lab reports') :
        res.labs.map(l=>`<div class="tl-item"><div class="tl-dot" style="background:${l.status==='Done'?'#5b21b6':'#f4a261'}"></div><div style="flex:1"><div style="display:flex;justify-content:space-between"><b>${esc(l.test_name)}</b><span class="badge ${l.status==='Done'?'badge-success':'badge-warning'}">${esc(l.status)}</span></div><div style="font-size:12px;color:#6b7280">${fmtDate(l.report_date)} · ${esc(l.report_id)}</div>${l.result?`<div style="font-size:13px;margin-top:6px;background:#f8fafc;padding:8px 10px;border-radius:8px">${esc(l.result)}</div>`:''}</div></div>`).join('');

    switchTab('info', document.querySelector('.pt-tab'));
    document.getElementById('modal-overlay').classList.add('open');
    document.getElementById('view-patient-modal').classList.add('open');
}
function closeViewModal(){document.getElementById('modal-overlay').classList.remove('open');document.getElementById('view-patient-modal').classList.remove('open');}
function switchTab(tab,el){document.querySelectorAll('.pt-tab').forEach(t=>t.classList.remove('active'));document.querySelectorAll('.pt-panel').forEach(p=>p.classList.remove('active'));if(el)el.classList.add('active');const panel=document.getElementById('pt-'+tab);if(panel)panel.classList.add('active');}
function calcAge(dob){const d=new Date(dob),now=new Date();let a=now.getFullYear()-d.getFullYear();if(now.getMonth()<d.getMonth()||(now.getMonth()===d.getMonth()&&now.getDate()<d.getDate()))a--;return a;}
function fmtDate(s){if(!s||s==='0000-00-00')return '—';const d=new Date(s);return isNaN(d)?s:d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'});}
function fmtTime(s){if(!s)return '—';const[h,m]=s.split(':');const hh=parseInt(h);return(hh%12||12)+':'+m+' '+(hh<12?'AM':'PM');}
function cap(s){return s?s.charAt(0).toUpperCase()+s.slice(1):'';}
function esc(s){if(!s||s==='null')return '—';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
function emptyState(icon,msg){return `<div class="empty-state"><span>${icon}</span>${msg}</div>`;}
function stBadge(s){const m={Confirmed:'badge-success',Waiting:'badge-warning',Pending:'badge-warning','In Progress':'badge-purple',Completed:'badge-info',Cancelled:'badge-danger'};return m[s]||'badge-gray';}
</script>
<?php include '../../includes/footer.php'; ?>
