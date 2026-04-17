<?php
require_once '../../includes/config.php';
requireRole('doctor');
$db = getDB();
$docId = $_SESSION['doctor_db_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action']==='add') {
        $maxLabRow = $db->query("SELECT MAX(CAST(SUBSTRING(report_id,4) AS UNSIGNED)) as m FROM lab_reports WHERE report_id REGEXP '^LAB[0-9]+'");
        $maxLabNum = $maxLabRow ? ($maxLabRow->fetch_assoc()['m'] ?? 0) : 0;
        $rid = 'LAB' . str_pad($maxLabNum + 1, 4, '0', STR_PAD_LEFT);
        $pid  = intval($_POST['patient_id']);
        $test = $db->real_escape_string($_POST['test_name']);
        $date = $db->real_escape_string($_POST['report_date']??date('Y-m-d'));
        $res  = $db->real_escape_string($_POST['result']??'');
        $st   = $db->real_escape_string($_POST['status']??'Pending');
        $sql  = "INSERT INTO lab_reports (report_id,patient_id,doctor_id,test_name,report_date,result,status) VALUES ('$rid',$pid,$docId,'$test','$date','$res','$st')";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"Lab report $rid added!"]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
    if ($_POST['action']==='update_result') {
        $id  = intval($_POST['id']);
        $res = $db->real_escape_string($_POST['result'] ?? '');
        $allowedStatus = ['Pending','Done','Cancelled'];
        $st  = in_array($_POST['status'] ?? '', $allowedStatus) ? $_POST['status'] : 'Done';
        $st  = $db->real_escape_string($st);
        if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid report ID.']); exit; }
        $q = $db->query("UPDATE lab_reports SET result='$res', status='$st' WHERE id=$id AND doctor_id=$docId");
        if ($q && $db->affected_rows >= 0) {
            echo json_encode(['success'=>true,'message'=>'Report updated successfully.']);
        } else {
            echo json_encode(['success'=>false,'message'=>'Update failed: ' . $db->error]);
        }
        exit;
    }
}

$pageTitle='Lab Reports'; $pageSubtitle='Patient lab reports and results'; $activeMenu='reports';
$myPatients = $db->query("SELECT DISTINCT p.id, p.patient_id, CONCAT(p.first_name,' ',p.last_name) as name FROM patients p LEFT JOIN appointments a ON a.patient_id=p.id AND a.doctor_id=$docId WHERE p.assigned_doctor=$docId OR a.doctor_id=$docId ORDER BY p.first_name");
$reports    = $db->query("SELECT r.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid FROM lab_reports r JOIN patients p ON r.patient_id=p.id WHERE r.doctor_id=$docId ORDER BY r.id DESC");

include '../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Lab Reports (<?=$reports->num_rows?>)</div></div>
    <div style="display:flex;gap:10px">
      <button class="btn btn-secondary btn-sm" onclick="printAllReports()">🖨️ Print All</button>
      <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-report')">+ Add Report</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="reports-table">
      <thead><tr><th>Report ID</th><th>Patient</th><th>Test Name</th><th>Date</th><th>Result</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while($r=$reports->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?=$r['report_id']?></td>
          <td><b><?=htmlspecialchars($r['pname'])?></b><br><span class="text-muted" style="font-size:11px"><?=$r['pid']?></span></td>
          <td><?=htmlspecialchars($r['test_name'])?></td>
          <td><?=date('d M Y',strtotime($r['report_date']))?></td>
          <td style="font-size:13px;max-width:220px"><?=htmlspecialchars($r['result']??'Pending...')?></td>
          <td><span class="badge <?=$r['status']==='Done'?'badge-success':($r['status']==='Pending'?'badge-warning':'badge-danger')?>"><?=$r['status']?></span></td>
          <td style="display:flex;gap:6px">
            <button class="btn btn-sm btn-secondary" onclick='editReport(<?=json_encode($r)?>)'>✏️ Update</button>
            <button class="btn btn-sm" style="background:#7c3aed;color:#fff" onclick='printReport(<?=json_encode($r)?>)'>🖨️ Print</button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ADD REPORT MODAL -->
<div class="modal" id="modal-add-report">
  <div class="modal-header"><span class="modal-title">Add Lab Report</span><button class="modal-close" onclick="closeModal('modal-add-report')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Patient <span class="required">*</span></label>
        <select id="lab_pid"><option value="">Select Patient</option>
          <?php $myPatients->data_seek(0); while($p=$myPatients->fetch_assoc()): ?>
          <option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Test Name <span class="required">*</span></label><input type="text" id="lab_test" placeholder="e.g. CBC, X-Ray Chest, MRI Brain"></div>
      <div class="fg"><label>Report Date</label><input type="date" id="lab_date" value="<?=date('Y-m-d')?>"></div>
      <div class="fg"><label>Status</label><select id="lab_st"><option value="Pending">Pending</option><option value="Done">Done</option></select></div>
      <div class="fg form-full"><label>Result / Findings</label><textarea id="lab_res" rows="4" placeholder="Enter test results and findings..."></textarea></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-report')">Cancel</button>
    <button class="btn btn-primary" onclick="addReport()">✅ Save Report</button>
  </div>
</div>

<!-- EDIT REPORT MODAL -->
<div class="modal" id="modal-edit-report">
  <div class="modal-header"><span class="modal-title">✏️ Update Lab Report</span><button class="modal-close" onclick="closeModal('modal-edit-report')">✕</button></div>
  <div class="modal-body">
    <input type="hidden" id="edit_rid">
    <div class="fg" style="margin-bottom:16px"><label>Test Name</label><input type="text" id="edit_test" readonly style="background:#f8fafc;cursor:not-allowed"></div>
    <div class="fg" style="margin-bottom:16px">
      <label>Status <span class="required">*</span></label>
      <select id="edit_st">
        <option value="Pending">Pending</option>
        <option value="Done">Done</option>
        <option value="Cancelled">Cancelled</option>
      </select>
    </div>
    <div class="fg"><label>Result / Findings <span style="font-weight:400;color:#94a3b8">(optional for Pending)</span></label><textarea id="edit_res" rows="5" placeholder="Enter test results and findings... (can be left blank if still pending)"></textarea></div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-edit-report')">Cancel</button>
    <button class="btn btn-primary" onclick="updateReport()">✅ Update Report</button>
  </div>
</div>

<script>
function openModal(id){document.getElementById('modal-overlay').classList.add('open');document.getElementById(id).classList.add('open');}
function closeModal(id){document.getElementById('modal-overlay').classList.remove('open');document.getElementById(id)?.classList.remove('open');}

async function addReport(){
    const pid=document.getElementById('lab_pid').value,test=document.getElementById('lab_test').value.trim();
    if(!pid||!test){showToast('Patient and Test Name required!','error');return;}
    const res=await apiCall('reports.php',{action:'add',patient_id:pid,test_name:test,report_date:document.getElementById('lab_date').value,result:document.getElementById('lab_res').value,status:document.getElementById('lab_st').value});
    if(res.success){showToast(res.message,'success');closeModal('modal-add-report');setTimeout(()=>location.reload(),1500);}else showToast(res.message,'error');
}

function editReport(r){
    document.getElementById('edit_rid').value=r.id;
    document.getElementById('edit_test').value=r.test_name;
    document.getElementById('edit_res').value=r.result||'';
    document.getElementById('edit_st').value=r.status;
    openModal('modal-edit-report');
}

async function updateReport(){
    const id=document.getElementById('edit_rid').value;
    const res=document.getElementById('edit_res').value.trim();
    const st=document.getElementById('edit_st').value;
    if(!id){showToast('Report ID missing!','error');return;}
    const response=await apiCall('reports.php',{action:'update_result',id,result:res,status:st});
    if(response.success){showToast(response.message,'success');closeModal('modal-edit-report');setTimeout(()=>location.reload(),1500);}else showToast(response.message,'error');
}

function printReport(r) {
    var win = window.open('', '_blank', 'width=800,height=600');
    var statusColor = r.status==='Done' ? '#16a34a' : (r.status==='Pending' ? '#d97706' : '#dc2626');
    var resultHtml = r.result ? r.result.replace(/\n/g,'<br>') : '<em style="color:#9ca3af">Results pending...</em>';
    var html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Lab Report - ' + r.report_id + '</title>'
        + '<style>body{font-family:Arial,sans-serif;margin:0;padding:0;color:#1a1a2e}'
        + '.header{background:linear-gradient(135deg,#4c1d95,#6d28d9);color:white;padding:28px 36px}'
        + '.header h1{margin:0;font-size:22px}.header p{margin:6px 0 0;opacity:.85;font-size:13px}'
        + '.body{padding:36px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px}'
        + '.section{margin-bottom:18px}.label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}'
        + '.value{font-size:15px;font-weight:600;color:#1a1a2e;padding:12px 16px;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0}'
        + '.result-box{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px;font-size:14px;line-height:1.8;min-height:80px}'
        + '.badge{display:inline-block;padding:5px 16px;border-radius:20px;font-size:13px;font-weight:700;color:#fff}'
        + '.sign-area{margin-top:48px;display:flex;justify-content:flex-end}'
        + '.sign-box{text-align:center;border-top:2px solid #4c1d95;width:200px;padding-top:10px;font-size:13px;color:#4c1d95;font-weight:600}'
        + '.footer{border-top:1px solid #e2e8f0;margin-top:36px;padding-top:18px;text-align:center;font-size:11px;color:#9ca3af;line-height:1.6}'
        + '@media print{body{-webkit-print-color-adjust:exact;print-color-adjust:exact}}'
        + '</style></head><body>'
        + '<div class="header"><h1>🏥 SmartCare Hospital</h1><p>Laboratory Report &nbsp;|&nbsp; Official Copy</p></div>'
        + '<div class="body">'
        + '<div class="grid">'
        + '<div class="section"><div class="label">Report ID</div><div class="value">' + r.report_id + '</div></div>'
        + '<div class="section"><div class="label">Report Date</div><div class="value">' + r.report_date + '</div></div>'
        + '</div>'
        + '<div class="section"><div class="label">Patient</div><div class="value">' + (r.pname||'—') + ' &nbsp;<small style="color:#6b7280;font-weight:400">(' + (r.pid||'—') + ')</small></div></div>'
        + '<div class="section"><div class="label">Test Name</div><div class="value">' + r.test_name + '</div></div>'
        + '<div class="section"><div class="label">Status</div><div><span class="badge" style="background:' + statusColor + '">' + r.status + '</span></div></div>'
        + '<div class="section"><div class="label">Result / Findings</div><div class="result-box">' + resultHtml + '</div></div>'
        + '<div class="sign-area"><div class="sign-box">Doctor\'s Signature</div></div>'
        + '<div class="footer">SmartCare Hospital Healthcare Management System<br>Printed: ' + new Date().toLocaleString('en-IN') + '<br>This is an official document. Unauthorized alteration is prohibited.</div>'
        + '</div></body></html>';
    win.document.write(html);
    win.document.close();
    win.focus();
    setTimeout(function(){ win.print(); }, 400);
}

function printAllReports() {
    var rows = document.querySelectorAll('table tbody tr');
    if (!rows.length) { showToast('No reports to print', 'error'); return; }
    var win = window.open('', '_blank', 'width=1000,height=700');
    var rowsHtml = '';
    rows.forEach(function(row) {
        var cells = row.querySelectorAll('td');
        var status = cells[5] ? cells[5].textContent.trim() : '';
        var cls = status==='Done'?'#16a34a':status==='Pending'?'#d97706':'#dc2626';
        rowsHtml += '<tr>'
            + '<td>' + (cells[0]?cells[0].textContent.trim():'') + '</td>'
            + '<td>' + (cells[1]?cells[1].innerText.replace(/\s+/g,' ').trim():'') + '</td>'
            + '<td>' + (cells[2]?cells[2].textContent.trim():'') + '</td>'
            + '<td>' + (cells[3]?cells[3].textContent.trim():'') + '</td>'
            + '<td>' + (cells[4]?cells[4].textContent.trim().substring(0,80):'') + '</td>'
            + '<td><span style="background:'+cls+';color:#fff;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700">' + status + '</span></td>'
            + '</tr>';
    });
    var html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>All Lab Reports</title>'
        + '<style>body{font-family:Arial,sans-serif;margin:0;padding:0}'
        + '.header{background:linear-gradient(135deg,#4c1d95,#6d28d9);color:white;padding:22px 36px}'
        + '.header h1{margin:0;font-size:20px}.header p{margin:5px 0 0;opacity:.85;font-size:13px}'
        + '.body{padding:24px}table{width:100%;border-collapse:collapse;font-size:12px}'
        + 'th{background:#4c1d95;color:#fff;padding:10px 12px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.5px}'
        + 'td{padding:9px 12px;border-bottom:1px solid #e2e8f0;vertical-align:top}'
        + 'tr:nth-child(even){background:#f8fafc}'
        + '.footer{border-top:1px solid #e2e8f0;margin-top:24px;padding-top:14px;text-align:center;font-size:11px;color:#9ca3af}'
        + '@media print{body{-webkit-print-color-adjust:exact;print-color-adjust:exact}}'
        + '</style></head><body>'
        + '<div class="header"><h1>🏥 SmartCare Hospital — Lab Reports Summary</h1><p>Printed: ' + new Date().toLocaleString('en-IN') + '</p></div>'
        + '<div class="body"><table>'
        + '<thead><tr><th>Report ID</th><th>Patient</th><th>Test Name</th><th>Date</th><th>Result</th><th>Status</th></tr></thead>'
        + '<tbody>' + rowsHtml + '</tbody></table>'
        + '<div class="footer">SmartCare Hospital Healthcare Management System &nbsp;·&nbsp; Official Document &nbsp;·&nbsp; Confidential</div>'
        + '</div></body></html>';
    win.document.write(html);
    win.document.close();
    win.focus();
    setTimeout(function(){ win.print(); }, 400);
}

</script>
<?php include '../../includes/footer.php'; ?>
