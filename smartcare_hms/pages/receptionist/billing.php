<?php
require_once '../../includes/config.php';
requireRole('receptionist');
$db = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action']==='add') {
        $maxInvR = $db->query("SELECT MAX(CAST(SUBSTRING_INDEX(invoice_no,'-',-1) AS UNSIGNED)) as m FROM billing WHERE invoice_no REGEXP '^INV-[0-9]+$'");
        $maxInvN = $maxInvR ? ($maxInvR->fetch_assoc()['m'] ?? 0) : 0;
        $inv = 'INV-' . str_pad($maxInvN + 1, 4, '0', STR_PAD_LEFT);
        // Ensure uniqueness
        while ($db->query("SELECT id FROM billing WHERE invoice_no='$inv'")->num_rows > 0) {
            $maxInvN++;
            $inv = 'INV-' . str_pad($maxInvN + 1, 4, '0', STR_PAD_LEFT);
        }
        $pid  = intval($_POST['patient_id']);
        $svc  = $db->real_escape_string($_POST['services']);
        $amt  = floatval($_POST['amount']);
        $disc = floatval($_POST['discount']??0);
        $ins  = $db->real_escape_string($_POST['insurance_type']??'None');
        $iamt = floatval($_POST['insurance_amount']??0);
        $net  = $amt - $disc - $iamt;
        $pm   = $db->real_escape_string($_POST['payment_mode']??'Cash');
        $st   = ($pm==='Pending') ? 'Pending' : 'Paid';
        $date = date('Y-m-d');
        $by   = $_SESSION['user_id'];
        $sql  = "INSERT INTO billing (invoice_no,patient_id,services,amount,discount,insurance_type,insurance_amount,net_amount,payment_mode,status,bill_date,created_by) VALUES ('$inv',$pid,'$svc',$amt,$disc,'$ins',$iamt,$net,'$pm','$st','$date',$by)";
        if ($db->query($sql)) echo json_encode(['success'=>true,'message'=>"Invoice $inv created!"]);
        else echo json_encode(['success'=>false,'message'=>$db->error]);
        exit;
    }
}

$pageTitle='Billing'; $pageSubtitle='Patient invoices'; $activeMenu='billing';
$bills    = $db->query("SELECT b.*, CONCAT(p.first_name,' ',p.last_name) as pname, p.patient_id as pid FROM billing b JOIN patients p ON b.patient_id=p.id ORDER BY b.id DESC LIMIT 50");
$patients = $db->query("SELECT id, patient_id, CONCAT(first_name,' ',last_name) as name FROM patients ORDER BY first_name");

include '../../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Billing Records</div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-bill')">+ Create Invoice</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Invoice No.</th><th>Patient</th><th>Date</th><th>Services</th><th>Amount</th><th>Net</th><th>Mode</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php while($b=$bills->fetch_assoc()): ?>
        <tr>
          <td class="text-primary"><?=$b['invoice_no']?></td>
          <td><b><?=htmlspecialchars($b['pname'])?></b><br><span class="text-muted" style="font-size:11px"><?=$b['pid']?></span></td>
          <td><?=date('d M Y',strtotime($b['bill_date']))?></td>
          <td style="font-size:12px;max-width:160px"><?=htmlspecialchars($b['services'])?></td>
          <td>₹<?=number_format($b['amount'],2)?></td>
          <td><b>₹<?=number_format($b['net_amount'],2)?></b></td>
          <td><?=$b['payment_mode']?></td>
          <td><span class="badge <?=$b['status']==='Paid'?'badge-success':($b['status']==='Pending'?'badge-warning':'badge-danger')?>"><?=$b['status']?></span></td>
          <td><button class="btn btn-sm btn-secondary" onclick="printBill('<?=$b['invoice_no']?>','<?=htmlspecialchars($b['pname'])?>','<?=$b['bill_date']?>','<?=htmlspecialchars($b['services'])?>','<?=$b['net_amount']?>','<?=$b['payment_mode']?>')">🖨️ Print</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CREATE BILL MODAL -->
<div class="modal" id="modal-add-bill">
  <div class="modal-header"><span class="modal-title">Create Invoice</span><button class="modal-close" onclick="closeModal('modal-add-bill')">✕</button></div>
  <div class="modal-body">
    <div class="form-grid">
      <div class="fg"><label>Patient <span class="required">*</span></label><select id="b_pid"><option value="">Select Patient</option><?php $patients->data_seek(0); while($p=$patients->fetch_assoc()): ?><option value="<?=$p['id']?>"><?=htmlspecialchars($p['name'])?> (<?=$p['patient_id']?>)</option><?php endwhile;?></select></div>
      <div class="fg"><label>Services <span class="required">*</span></label><input type="text" id="b_svc" placeholder="Consultation, Lab Tests..."></div>
      <div class="fg"><label>Total Amount (₹) <span class="required">*</span></label><input type="number" id="b_amt" placeholder="0.00" step="0.01" oninput="calcNet()"></div>
      <div class="fg"><label>Discount (₹)</label><input type="number" id="b_disc" value="0" step="0.01" oninput="calcNet()"></div>
      <div class="fg"><label>Insurance</label><select id="b_ins" onchange="calcNet()"><option>None</option><option>ESIC</option><option>Ayushman Bharat</option><option>Private</option></select></div>
      <div class="fg"><label>Insurance Amount (₹)</label><input type="number" id="b_iamt" value="0" step="0.01" oninput="calcNet()"></div>
      <div class="fg"><label>Net Payable (₹)</label><input type="number" id="b_net" readonly style="background:#f0fdf4;font-weight:700;color:#065f46"></div>
      <div class="fg"><label>Payment Mode</label><select id="b_pm"><option>Cash</option><option>Card</option><option>UPI</option><option>Insurance</option><option>Pending</option></select></div>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary" onclick="closeModal('modal-add-bill')">Cancel</button>
    <button class="btn btn-primary" onclick="createBill()">✅ Create Invoice</button>
  </div>
</div>

<!-- PRINT BILL AREA -->
<div id="print-bill" style="display:none;padding:30px;font-family:Arial,sans-serif">
  <div style="text-align:center;border-bottom:2px solid #4c1d95;padding-bottom:16px;margin-bottom:20px">
    <h2 style="color:#4c1d95;margin:0">🏥 SmartCare Hospital</h2>
    <p style="margin:4px 0;font-size:13px;color:#666">123 Medical Lane, Healthcare City | Ph: 9999999999</p>
    <h3 style="margin:8px 0 0">PAYMENT INVOICE</h3>
  </div>
  <div style="display:flex;justify-content:space-between;margin-bottom:16px;font-size:14px">
    <div><b>Invoice:</b> <span id="pr-inv"></span></div>
    <div><b>Date:</b> <span id="pr-bdate"></span></div>
  </div>
  <div style="margin-bottom:12px;font-size:14px"><b>Patient:</b> <span id="pr-bpname"></span></div>
  <div style="margin-bottom:12px;font-size:14px"><b>Services:</b> <span id="pr-bsvc"></span></div>
  <table style="width:100%;border-collapse:collapse;font-size:14px;margin-bottom:20px">
    <tr style="background:#f0f4f8"><th style="padding:8px;text-align:left;border:1px solid #ccc">Description</th><th style="padding:8px;text-align:right;border:1px solid #ccc">Amount</th></tr>
    <tr><td style="padding:8px;border:1px solid #ccc" id="pr-bsvc2"></td><td style="padding:8px;text-align:right;border:1px solid #ccc;font-weight:700" id="pr-bnet"></td></tr>
  </table>
  <div style="font-size:14px"><b>Payment Mode:</b> <span id="pr-bpm"></span></div>
  <div style="margin-top:40px;display:flex;justify-content:space-between">
    <div style="border-top:1px solid #333;padding-top:8px;min-width:180px;font-size:13px;text-align:center">Patient Signature</div>
    <div style="border-top:1px solid #333;padding-top:8px;min-width:180px;font-size:13px;text-align:center">Cashier Signature</div>
  </div>
</div>

<script>
function openModal(id){document.getElementById('modal-overlay').classList.add('open');document.getElementById(id).classList.add('open');}
function closeModal(id){document.getElementById('modal-overlay').classList.remove('open');document.getElementById(id)?.classList.remove('open');}
function calcNet(){const a=parseFloat(document.getElementById('b_amt').value)||0,d=parseFloat(document.getElementById('b_disc').value)||0,i=parseFloat(document.getElementById('b_iamt').value)||0;document.getElementById('b_net').value=(a-d-i).toFixed(2);}
async function createBill(){
    const pid=document.getElementById('b_pid').value,svc=document.getElementById('b_svc').value,amt=document.getElementById('b_amt').value;
    if(!pid||!svc||!amt){showToast('Patient, Services and Amount required!','error');return;}
    const res=await apiCall('billing.php',{action:'add',patient_id:pid,services:svc,amount:amt,discount:document.getElementById('b_disc').value||0,insurance_type:document.getElementById('b_ins').value,insurance_amount:document.getElementById('b_iamt').value||0,payment_mode:document.getElementById('b_pm').value});
    if(res.success){showToast(res.message,'success');closeModal('modal-add-bill');setTimeout(()=>location.reload(),1500);}else showToast(res.message,'error');
}
function printBill(inv,pname,date,svc,net,pm){
    document.getElementById('pr-inv').textContent=inv;
    document.getElementById('pr-bdate').textContent=date;
    document.getElementById('pr-bpname').textContent=pname;
    document.getElementById('pr-bsvc').textContent=svc;
    document.getElementById('pr-bsvc2').textContent=svc;
    document.getElementById('pr-bnet').textContent='₹'+parseFloat(net).toFixed(2);
    document.getElementById('pr-bpm').textContent=pm;
    const el=document.getElementById('print-bill');el.style.display='block';window.print();el.style.display='none';
}
</script>
<style>@media print{body *{visibility:hidden}#print-bill,#print-bill *{visibility:visible}#print-bill{position:fixed;top:0;left:0;width:100%}}</style>
<?php include '../../includes/footer.php'; ?>
