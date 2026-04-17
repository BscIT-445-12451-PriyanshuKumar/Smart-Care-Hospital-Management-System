<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action']==='add') {
        $maxInvRow = $db->query("SELECT MAX(CAST(SUBSTRING_INDEX(invoice_no,'-',-1) AS UNSIGNED)) as m FROM billing WHERE invoice_no REGEXP '^INV-[0-9]+$'");
        $maxInvNum = $maxInvRow ? ($maxInvRow->fetch_assoc()['m'] ?? 0) : 0;
        $inv = 'INV-' . str_pad($maxInvNum + 1, 4, '0', STR_PAD_LEFT);
        while ($db->query("SELECT id FROM billing WHERE invoice_no='$inv'")->num_rows > 0) {
            $maxInvNum++;
            $inv = 'INV-' . str_pad($maxInvNum + 1, 4, '0', STR_PAD_LEFT);
        }
        $pid   = intval($_POST['patient_id']);
        $svc   = $db->real_escape_string($_POST['services']);
        $amt   = floatval($_POST['amount']);
        $disc  = floatval($_POST['discount']??0);
        $ins   = $db->real_escape_string($_POST['insurance_type']??'None');
        $iamt  = floatval($_POST['insurance_amount']??0);
        $net   = $amt - $disc - $iamt;
        $pm    = $db->real_escape_string($_POST['payment_mode']??'Cash');
        $st    = $pm==='Pending' ? 'Pending' : 'Paid';
        $date  = date('Y-m-d');
        $by    = $_SESSION['user_id'];
        $sql = "INSERT INTO billing (invoice_no,patient_id,services,amount,discount,insurance_type,insurance_amount,net_amount,payment_mode,status,bill_date,created_by)
                VALUES ('$inv',$pid,'$svc',$amt,$disc,'$ins',$iamt,$net,'$pm','$st','$date',$by)";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"Invoice $inv created!"]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
    if ($_POST['action']==='update_status') {
        $id=intval($_POST['id']); $st=$db->real_escape_string($_POST['status']);
        $db->query("UPDATE billing SET status='$st' WHERE id=$id");
        echo json_encode(['success'=>true,'message'=>'Updated.']); exit;
    }
}

$pageTitle='Billing'; $pageSubtitle='Financial management'; $activeMenu='billing';

$totalRev  = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE MONTH(bill_date)=MONTH(CURDATE()) AND status='Paid'")->fetch_assoc()['t'];
$totalPend = $db->query("SELECT COALESCE(SUM(net_amount),0) as t FROM billing WHERE status='Pending'")->fetch_assoc()['t'];
$billCount = $db->query("SELECT COUNT(*) as c FROM billing")->fetch_assoc()['c'];

$bills    = $db->query("SELECT b.*, CONCAT(p.first_name,' ',p.last_name) as patient_name, p.patient_id as pid FROM billing b JOIN patients p ON b.patient_id=p.id ORDER BY b.id DESC");
$patients = $db->query("SELECT id, patient_id, CONCAT(first_name,' ',last_name) as name FROM patients ORDER BY first_name");

include '../../includes/header.php';
?>

<div class="stats-grid stats-grid-3">
  <div class="stat-card blue"><div class="stat-icon">💰</div><div class="stat-val">₹<?= number_format($totalRev,0) ?></div><div class="stat-label">Monthly Revenue (Collected)</div></div>
  <div class="stat-card orange"><div class="stat-icon">⏳</div><div class="stat-val">₹<?= number_format($totalPend,0) ?></div><div class="stat-label">Pending Amount</div></div>
  <div class="stat-card green"><div class="stat-icon">🧾</div><div class="stat-val"><?= $billCount ?></div><div class="stat-label">Total Invoices</div></div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">All Invoices</div>
    <div style="display:flex;gap:10px">
      <input type="text" id="bSearch" placeholder="🔍 Search billing..." onkeyup="filterTable('bSearch','bTable')" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;font-family:inherit;font-size:13px;outline:none">
      <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-bill')">+ Create Invoice</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="bTable">
      <thead><tr><th>Invoice</th><th>Patient</th><th>Date</th><th>Services</th><th>Amount</th><th>Net</th><th>Insurance</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while($b=$bills->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?= $b['invoice_no'] ?></td>
          <td><b><?= htmlspecialchars($b['patient_name']) ?></b><br><span class="text-muted" style="font-size:11px"><?= $b['pid'] ?></span></td>
          <td><?= date('d M Y',strtotime($b['bill_date'])) ?></td>
          <td style="font-size:12px;max-width:150px"><?= htmlspecialchars($b['services']) ?></td>
          <td>₹<?= number_format($b['amount'],2) ?></td>
          <td><b>₹<?= number_format($b['net_amount'],2) ?></b></td>
          <td><?= $b['insurance_type']??'None' ?></td>
          <td><?= $b['payment_mode'] ?></td>
          <td>
            <select onchange="updateBillStatus(<?=$b['id']?>,this.value)" style="padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:white">
              <?php foreach(['Paid','Pending','Partial','Cancelled'] as $st): ?>
              <option value="<?=$st?>" <?=$b['status']===$st?'selected':''?>><?=$st?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><button class="btn btn-sm btn-secondary" onclick="printInvoice(<?= $b['id'] ?>, '<?= $b['invoice_no'] ?>', '<?= addslashes($b['patient_name']) ?>', '<?= $b['pid'] ?>', '<?= date('d M Y',strtotime($b['bill_date'])) ?>', '<?= addslashes($b['services']) ?>', '<?= $b['amount'] ?>', '<?= $b['discount'] ?>', '<?= $b['insurance_type']??'None' ?>', '<?= $b['insurance_amount'] ?>', '<?= $b['net_amount'] ?>', '<?= $b['payment_mode'] ?>', '<?= $b['status'] ?>')">🖨️</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal" id="modal-add-bill">
  <div class="modal-header"><span class="modal-title">Create Invoice</span><button class="modal-close" onclick="closeModal('modal-add-bill')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Patient <span class="required">*</span></label><select id="b_pid"><option value="">Select Patient</option><?php $patients->data_seek(0); while($p=$patients->fetch_assoc()): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option><?php endwhile;?></select></div>
      <div class="fg"><label>Services <span class="required">*</span></label><input type="text" id="b_svc" placeholder="Consultation, Lab Tests, X-Ray..."></div>
      <div class="fg"><label>Total Amount (₹) <span class="required">*</span></label><input type="number" id="b_amt" placeholder="0.00" step="0.01" oninput="calcNet()"></div>
      <div class="fg"><label>Discount (₹)</label><input type="number" id="b_disc" placeholder="0.00" step="0.01" value="0" oninput="calcNet()"></div>
      <div class="fg"><label>Insurance Type</label><select id="b_ins" onchange="calcNet()"><option>None</option><option>ESIC</option><option>Ayushman Bharat</option><option>Private</option><option>Government</option></select></div>
      <div class="fg"><label>Insurance Amount (₹)</label><input type="number" id="b_iamt" placeholder="0.00" step="0.01" value="0" oninput="calcNet()"></div>
      <div class="fg"><label>Net Amount (₹)</label><input type="number" id="b_net" placeholder="0.00" readonly style="background:#f8fafc;font-weight:700"></div>
      <div class="fg"><label>Payment Mode</label><select id="b_pm"><option>Cash</option><option>Card</option><option>UPI</option><option>Insurance</option><option>Pending</option></select></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-bill')">Cancel</button>
    <button class="btn btn-primary" onclick="createBill()">✅ Create Invoice</button>
  </div>
</div>

<script>
function openModal(id) { document.getElementById('modal-overlay').classList.add('open'); document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById('modal-overlay').classList.remove('open'); document.getElementById(id)?.classList.remove('open'); }
function calcNet() {
    const amt=parseFloat(document.getElementById('b_amt').value)||0, disc=parseFloat(document.getElementById('b_disc').value)||0, iamt=parseFloat(document.getElementById('b_iamt').value)||0;
    document.getElementById('b_net').value = (amt-disc-iamt).toFixed(2);
}
async function createBill() {
    const pid=document.getElementById('b_pid').value, svc=document.getElementById('b_svc').value, amt=document.getElementById('b_amt').value;
    if (!pid||!svc||!amt) { showToast('Patient, Services and Amount required!','error'); return; }
    const res = await apiCall('billing.php', { action:'add', patient_id:pid, services:svc, amount:amt, discount:document.getElementById('b_disc').value||0, insurance_type:document.getElementById('b_ins').value, insurance_amount:document.getElementById('b_iamt').value||0, payment_mode:document.getElementById('b_pm').value });
    if (res.success) { showToast(res.message,'success'); closeModal('modal-add-bill'); setTimeout(()=>location.reload(),1500); }
    else showToast(res.message,'error');
}
async function updateBillStatus(id, status) {
    const res = await apiCall('billing.php', {action:'update_status', id, status});
    showToast(res.success ? 'Updated!' : res.message, res.success?'success':'error');
}

function printInvoice(id, invNo, patientName, pid, date, services, amount, discount, insType, insAmt, netAmt, payMode, status) {
    const statusColor = status === 'Paid' ? '#16a34a' : status === 'Pending' ? '#d97706' : status === 'Cancelled' ? '#dc2626' : '#2563eb';
    const win = window.open('', '_blank', 'width=800,height=700');
    win.document.write(`<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice ${invNo}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: 'Segoe UI', Arial, sans-serif; background:#f5f5f5; color:#222; }
  .page { width:750px; margin:30px auto; background:#fff; border-radius:12px; box-shadow:0 4px 24px rgba(0,0,0,0.10); overflow:hidden; }
  .header { background:linear-gradient(135deg,#1a3c5e 0%,#2563eb 100%); color:#fff; padding:32px 40px 24px; }
  .header-top { display:flex; justify-content:space-between; align-items:flex-start; }
  .hospital-name { font-size:26px; font-weight:800; letter-spacing:1px; }
  .hospital-sub { font-size:13px; opacity:0.85; margin-top:4px; }
  .invoice-badge { background:rgba(255,255,255,0.18); border-radius:8px; padding:10px 20px; text-align:right; }
  .invoice-badge .inv-label { font-size:11px; opacity:0.8; text-transform:uppercase; letter-spacing:1px; }
  .invoice-badge .inv-no { font-size:20px; font-weight:700; margin-top:2px; }
  .header-bottom { margin-top:18px; display:flex; justify-content:space-between; font-size:13px; opacity:0.9; }
  .body { padding:32px 40px; }
  .info-row { display:flex; gap:24px; margin-bottom:28px; }
  .info-box { flex:1; background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:10px; padding:16px 20px; }
  .info-box .box-title { font-size:10px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
  .info-box .box-val { font-size:15px; font-weight:600; color:#1e293b; }
  .info-box .box-sub { font-size:12px; color:#64748b; margin-top:3px; }
  table { width:100%; border-collapse:collapse; margin-bottom:24px; }
  th { background:#f1f5f9; color:#475569; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding:10px 14px; text-align:left; }
  td { padding:12px 14px; border-bottom:1px solid #f1f5f9; font-size:14px; }
  .totals { margin-left:auto; width:300px; }
  .total-row { display:flex; justify-content:space-between; padding:7px 0; font-size:14px; color:#475569; }
  .total-row.net { font-size:17px; font-weight:700; color:#1e293b; border-top:2px solid #1e293b; margin-top:6px; padding-top:10px; }
  .status-badge { display:inline-block; padding:5px 16px; border-radius:20px; font-size:13px; font-weight:700; color:#fff; background:${statusColor}; }
  .footer { background:#f8fafc; border-top:1.5px solid #e2e8f0; padding:20px 40px; display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#94a3b8; }
  .footer .thanks { font-size:14px; font-weight:600; color:#475569; }
  @media print {
    body { background:#fff; }
    .page { box-shadow:none; margin:0; border-radius:0; }
    .print-btn { display:none !important; }
  }
</style>
</head>
<body>
<div class="page">
  <div class="header">
    <div class="header-top">
      <div>
        <div class="hospital-name">🏥 SmartCare Hospital</div>
        <div class="hospital-sub">Hospital Management System</div>
      </div>
      <div class="invoice-badge">
        <div class="inv-label">Invoice</div>
        <div class="inv-no">${invNo}</div>
      </div>
    </div>
    <div class="header-bottom">
      <span>📅 Date: ${date}</span>
      <span>💳 Mode: ${payMode}</span>
      <span><span class="status-badge">${status}</span></span>
    </div>
  </div>

  <div class="body">
    <div class="info-row">
      <div class="info-box">
        <div class="box-title">👤 Patient Details</div>
        <div class="box-val">${patientName}</div>
        <div class="box-sub">Patient ID: ${pid}</div>
      </div>
      <div class="info-box">
        <div class="box-title">🛡️ Insurance</div>
        <div class="box-val">${insType}</div>
        <div class="box-sub">Coverage: ₹${parseFloat(insAmt).toFixed(2)}</div>
      </div>
    </div>

    <table>
      <thead><tr><th>#</th><th>Services / Description</th><th style="text-align:right">Amount</th></tr></thead>
      <tbody>
        <tr>
          <td>1</td>
          <td>${services}</td>
          <td style="text-align:right">₹${parseFloat(amount).toFixed(2)}</td>
        </tr>
      </tbody>
    </table>

    <div class="totals">
      <div class="total-row"><span>Gross Amount</span><span>₹${parseFloat(amount).toFixed(2)}</span></div>
      <div class="total-row"><span>Discount</span><span>- ₹${parseFloat(discount).toFixed(2)}</span></div>
      <div class="total-row"><span>Insurance (${insType})</span><span>- ₹${parseFloat(insAmt).toFixed(2)}</span></div>
      <div class="total-row net"><span>Net Payable</span><span>₹${parseFloat(netAmt).toFixed(2)}</span></div>
    </div>
  </div>

  <div class="footer">
    <div class="thanks">🙏 Thank you for choosing SmartCare Hospital</div>
    <div>Generated: ${new Date().toLocaleString('en-IN')}</div>
  </div>
</div>

<div style="text-align:center;margin:20px 0" class="print-btn">
  <button onclick="window.print()" style="padding:10px 32px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;margin-right:10px">🖨️ Print</button>
  <button onclick="window.close()" style="padding:10px 24px;background:#e2e8f0;color:#475569;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer">✕ Close</button>
</div>
</body>
</html>`);
    win.document.close();
    win.focus();
}
</script>
<?php include '../../includes/footer.php'; ?>
