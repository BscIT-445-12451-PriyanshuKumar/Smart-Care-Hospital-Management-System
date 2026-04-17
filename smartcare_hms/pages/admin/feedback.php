<?php
require_once '../../includes/config.php';
requireRole('admin');
$db = getDB();

// ── AJAX handlers ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'update_status') {
        $id     = intval($_POST['id']);
        $status = $db->real_escape_string($_POST['status']);
        $db->query("UPDATE feedback SET status='$status' WHERE id=$id");
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'reply') {
        $id       = intval($_POST['id']);
        $response = $db->real_escape_string($_POST['response']);
        $db->query("UPDATE feedback SET response='$response', status='replied' WHERE id=$id");
        echo json_encode(['success' => true, 'message' => 'Reply sent!']);
        exit;
    }
    if ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        $db->query("DELETE FROM feedback WHERE id=$id");
        echo json_encode(['success' => true]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

// ── Stats ──────────────────────────────────────────────────────
$pageTitle    = 'Feedback';
$pageSubtitle = 'Patient feedback & reviews';
$activeMenu   = 'feedback';

$totalFb  = $db->query("SELECT COUNT(*) as c FROM feedback")->fetch_assoc()['c'];
$newFb    = $db->query("SELECT COUNT(*) as c FROM feedback WHERE status='new'")->fetch_assoc()['c'];
$avgRat   = $db->query("SELECT ROUND(AVG(rating),1) as a FROM feedback")->fetch_assoc()['a'] ?? '—';
$replied  = $db->query("SELECT COUNT(*) as c FROM feedback WHERE status='replied'")->fetch_assoc()['c'];

// Category breakdown
$catRows = $db->query("SELECT category, COUNT(*) as cnt FROM feedback GROUP BY category ORDER BY cnt DESC");
$catData = [];
$catMax  = 1;
while ($r = $catRows->fetch_assoc()) {
    $catData[] = $r;
    if ($r['cnt'] > $catMax) $catMax = $r['cnt'];
}

// All feedback with doctor name
$feedbacks = $db->query("
    SELECT f.*, d.full_name as doctor_name
    FROM feedback f
    LEFT JOIN doctors d ON f.doctor_id = d.id
    ORDER BY f.id DESC
");

include '../../includes/header.php';
?>

<style>
/* ── STAT CARDS ── */
.fb-stat-row{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:26px}
.fb-scard{background:var(--card,#fff);border-radius:16px;padding:22px 20px;box-shadow:var(--shadow);border:1px solid var(--border);display:flex;align-items:center;gap:16px}
.fb-sicon{width:54px;height:54px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:26px;flex-shrink:0}
.fb-sval{font-size:28px;font-weight:800;color:var(--text);line-height:1.1}
.fb-slabel{font-size:12px;color:var(--text-muted);font-weight:500;margin-top:3px}
.ic-teal{background:rgba(109,40,217,.13);color:#6d28d9}
.ic-amber{background:rgba(245,158,11,.13);color:#d97706}
.ic-blue{background:rgba(59,130,246,.13);color:#3b82f6}
.ic-green{background:rgba(16,185,129,.13);color:#10b981}

/* ── TOP ROW (chart + filters) ── */
.fb-top-row{display:grid;grid-template-columns:320px 1fr;gap:18px;margin-bottom:22px;align-items:start}
.fb-cat-card{background:var(--card,#fff);border-radius:16px;padding:20px 22px;box-shadow:var(--shadow);border:1px solid var(--border)}
.fb-cat-title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--text-muted);margin-bottom:14px}
.cat-row{display:flex;align-items:center;gap:10px;margin-bottom:9px;font-size:13px}
.cat-label{width:80px;font-weight:600;color:var(--text);flex-shrink:0;font-size:12px}
.cat-track{flex:1;background:#f1f5f9;border-radius:20px;height:9px;overflow:hidden}
.cat-fill{height:100%;border-radius:20px;background:linear-gradient(90deg,#6d28d9,#7c3aed);transition:width .4s}
.cat-count{font-weight:700;color:var(--text);min-width:20px;text-align:right;font-size:12px}

/* ── FILTER / SEARCH BAR ── */
.fb-filter-card{background:var(--card,#fff);border-radius:16px;padding:20px 22px;box-shadow:var(--shadow);border:1px solid var(--border)}
.filter-title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--text-muted);margin-bottom:14px}
.flt-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.flt-chip{padding:7px 16px;border-radius:20px;border:1.5px solid var(--border,#e2e8f0);background:var(--bg,#f8fafc);color:var(--text-muted);font-size:13px;font-weight:600;cursor:pointer;transition:all .18s;font-family:inherit}
.flt-chip.active{background:var(--primary,#4c1d95);color:#fff;border-color:var(--primary,#4c1d95)}
.flt-chip:hover:not(.active){background:var(--border,#e2e8f0);color:var(--text)}
.flt-chip .flt-badge{display:inline-block;background:rgba(255,255,255,.25);border-radius:10px;padding:1px 7px;font-size:11px;margin-left:5px}
.fb-search{width:100%;padding:10px 14px;border:1.5px solid var(--border,#e2e8f0);border-radius:10px;font-family:inherit;font-size:13px;outline:none;background:var(--bg,#f8fafc);color:var(--text);box-sizing:border-box}
.fb-search:focus{border-color:#6d28d9}

/* ── FEEDBACK CARDS ── */
.fb-list-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.fb-list-title{font-size:15px;font-weight:700;color:var(--text)}
.fb-count-badge{font-size:12px;color:var(--text-muted);font-weight:500}

.fb-card{background:var(--card,#fff);border-radius:16px;padding:20px 22px;margin-bottom:14px;box-shadow:var(--shadow);border:1px solid var(--border);border-left:5px solid #e2e8f0;transition:box-shadow .2s,transform .15s}
.fb-card:hover{box-shadow:0 8px 28px rgba(76,29,149,.13);transform:translateY(-1px)}
.fb-card.s-new{border-left-color:#f59e0b}
.fb-card.s-read{border-left-color:#94a3b8}
.fb-card.s-replied{border-left-color:#10b981}

.fb-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px;flex-wrap:wrap}
.fb-patient-info{display:flex;align-items:center;gap:12px}
.fb-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#6d28d9,#7c3aed);color:#fff;display:flex;align-items:center;justify-content:center;font-size:17px;font-weight:700;flex-shrink:0}
.fb-pname{font-size:15px;font-weight:700;color:var(--text)}
.fb-pmeta{font-size:12px;color:var(--text-muted);margin-top:2px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.fb-tag{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}
.fb-tag-cat{background:rgba(139,92,246,.1);color:#7c3aed}
.fb-tag-doc{background:rgba(5,191,219,.1);color:#7c3aed}

.fb-right{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0}
.star-row{display:flex;gap:2px;font-size:17px}
.fb-date{font-size:11px;color:var(--text-muted);font-weight:500}

.fb-msg-box{background:var(--bg,#f8fafc);border-radius:10px;padding:12px 14px;font-size:14px;color:var(--text);line-height:1.65;margin:10px 0;border-left:3px solid #e2e8f0;font-style:italic}

.fb-reply-block{background:rgba(16,185,129,.06);border:1px solid rgba(16,185,129,.2);border-radius:10px;padding:12px 14px;margin-top:8px;font-size:13px}
.fb-reply-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#059669;margin-bottom:4px}
.fb-reply-text{color:var(--text);line-height:1.6}

.fb-actions-row{display:flex;align-items:center;gap:8px;margin-top:12px;flex-wrap:wrap}
.fa-btn{padding:7px 14px;border-radius:8px;border:1.5px solid var(--border);background:var(--bg);color:var(--text);font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;transition:all .15s}
.fa-btn:hover{background:var(--border)}
.fa-btn-teal{background:rgba(109,40,217,.1);color:#6d28d9;border-color:rgba(109,40,217,.3)}
.fa-btn-teal:hover{background:rgba(109,40,217,.2)}
.fa-btn-green{background:rgba(16,185,129,.1);color:#059669;border-color:rgba(16,185,129,.3)}
.fa-btn-green:hover{background:rgba(16,185,129,.2)}
.fa-btn-red{background:rgba(239,68,68,.08);color:#dc2626;border-color:rgba(239,68,68,.2)}
.fa-btn-red:hover{background:rgba(239,68,68,.15)}

.fb-reply-form{display:none;margin-top:14px;border-top:1px solid var(--border);padding-top:14px}
.fb-reply-form textarea{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:13px;resize:vertical;background:var(--bg);color:var(--text);outline:none;box-sizing:border-box;min-height:80px}
.fb-reply-form textarea:focus{border-color:#6d28d9}
.fb-reply-form-btns{display:flex;gap:8px;margin-top:8px}

.fb-empty{text-align:center;padding:60px 20px;color:var(--text-muted)}
.fb-empty .em-ico{font-size:48px;margin-bottom:12px}
.fb-empty p{font-size:15px;margin:0}

/* status badge */
.sb{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.sb-new{background:#fef3c7;color:#d97706}
.sb-read{background:#f1f5f9;color:#64748b}
.sb-replied{background:#d1fae5;color:#059669}
</style>

<!-- ── STAT CARDS ── -->
<div class="fb-stat-row">
  <div class="fb-scard">
    <div class="fb-sicon ic-teal">⭐</div>
    <div><div class="fb-sval"><?= $totalFb ?></div><div class="fb-slabel">Total Feedback</div></div>
  </div>
  <div class="fb-scard">
    <div class="fb-sicon ic-amber">🔔</div>
    <div><div class="fb-sval"><?= $newFb ?></div><div class="fb-slabel">New (Unread)</div></div>
  </div>
  <div class="fb-scard">
    <div class="fb-sicon ic-blue">📊</div>
    <div><div class="fb-sval"><?= $avgRat ?><span style="font-size:16px;font-weight:500;color:var(--text-muted)"> /5</span></div><div class="fb-slabel">Avg Rating</div></div>
  </div>
  <div class="fb-scard">
    <div class="fb-sicon ic-green">✅</div>
    <div><div class="fb-sval"><?= $replied ?></div><div class="fb-slabel">Replied</div></div>
  </div>
</div>

<!-- ── TOP ROW: Category Chart + Filter Card ── -->
<div class="fb-top-row">
  <!-- Category Chart -->
  <div class="fb-cat-card">
    <div class="fb-cat-title">📊 By Category</div>
    <?php if (empty($catData)): ?>
    <div style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0">No data yet</div>
    <?php else: ?>
    <?php foreach ($catData as $cat): ?>
    <div class="cat-row">
      <span class="cat-label"><?= htmlspecialchars($cat['category']) ?></span>
      <div class="cat-track"><div class="cat-fill" style="width:<?= round($cat['cnt']/$catMax*100) ?>%"></div></div>
      <span class="cat-count"><?= $cat['cnt'] ?></span>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Filter + Search -->
  <div class="fb-filter-card">
    <div class="filter-title">🔍 Filter & Search</div>
    <div class="flt-chips">
      <button class="flt-chip active" onclick="setFilter('all',this)">All <span class="flt-badge"><?= $totalFb ?></span></button>
      <button class="flt-chip" onclick="setFilter('new',this)">🔔 New <span class="flt-badge"><?= $newFb ?></span></button>
      <button class="flt-chip" onclick="setFilter('read',this)">👁 Read</button>
      <button class="flt-chip" onclick="setFilter('replied',this)">✅ Replied <span class="flt-badge"><?= $replied ?></span></button>
    </div>
    <input type="text" class="fb-search" id="fbSearch" placeholder="🔍 Patient naam, message ya category se dhundho..." oninput="applyFilters()">

    <!-- Rating filter -->
    <div style="margin-top:14px">
      <div class="filter-title" style="margin-bottom:8px">⭐ Rating</div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button class="flt-chip active" onclick="setRatingFilter(0,this)">All</button>
        <button class="flt-chip" onclick="setRatingFilter(5,this)">⭐⭐⭐⭐⭐</button>
        <button class="flt-chip" onclick="setRatingFilter(4,this)">⭐⭐⭐⭐</button>
        <button class="flt-chip" onclick="setRatingFilter(3,this)">⭐⭐⭐</button>
        <button class="flt-chip" onclick="setRatingFilter(2,this)">⭐⭐</button>
        <button class="flt-chip" onclick="setRatingFilter(1,this)">⭐</button>
      </div>
    </div>
  </div>
</div>

<!-- ── FEEDBACK LIST ── -->
<div class="fb-list-header">
  <div class="fb-list-title">💬 Patient Feedback</div>
  <div class="fb-count-badge" id="fbVisible"><?= $totalFb ?> feedback dikh rahe hain</div>
</div>

<div id="fbList">
<?php
$feedbacks->data_seek(0);
$hasAny = false;
while ($f = $feedbacks->fetch_assoc()):
    $hasAny = true;
    $rating  = intval($f['rating']);
    $stars   = str_repeat('⭐', $rating) . str_repeat('☆', 5 - $rating);
    $sClass  = ['new'=>'s-new','read'=>'s-read','replied'=>'s-replied'][$f['status']] ?? 's-read';
    $sbClass = ['new'=>'sb-new','read'=>'sb-read','replied'=>'sb-replied'][$f['status']] ?? 'sb-read';
    $initial = strtoupper(substr($f['patient_name'] ?? 'P', 0, 1));
    $dt      = $f['created_at'] ? date('d M Y, g:i A', strtotime($f['created_at'])) : '—';
?>
<div class="fb-card <?= $sClass ?>"
     data-status="<?= $f['status'] ?>"
     data-rating="<?= $rating ?>"
     data-text="<?= strtolower(htmlspecialchars($f['patient_name'] . ' ' . $f['message'] . ' ' . $f['category'] . ' ' . ($f['doctor_name'] ?? ''))) ?>">

  <div class="fb-card-top">
    <!-- Left: patient info -->
    <div class="fb-patient-info">
      <div class="fb-avatar"><?= $initial ?></div>
      <div>
        <div class="fb-pname">👤 <?= htmlspecialchars($f['patient_name'] ?? 'Unknown') ?></div>
        <div class="fb-pmeta">
          <span class="fb-tag fb-tag-cat">🏷️ <?= htmlspecialchars($f['category']) ?></span>
          <?php if ($f['doctor_name']): ?>
          <span class="fb-tag fb-tag-doc">👨‍⚕️ Dr. <?= htmlspecialchars($f['doctor_name']) ?></span>
          <?php endif; ?>
          <span class="sb <?= $sbClass ?>"><?= ucfirst($f['status']) ?></span>
        </div>
      </div>
    </div>

    <!-- Right: stars + date -->
    <div class="fb-right">
      <div class="star-row"><?= $stars ?></div>
      <div class="fb-date">🕒 <?= $dt ?></div>
    </div>
  </div>

  <!-- Message -->
  <div class="fb-msg-box">"<?= nl2br(htmlspecialchars($f['message'])) ?>"</div>

  <!-- Existing reply -->
  <?php if ($f['response']): ?>
  <div class="fb-reply-block">
    <div class="fb-reply-label">🏥 Hospital Reply</div>
    <div class="fb-reply-text"><?= nl2br(htmlspecialchars($f['response'])) ?></div>
  </div>
  <?php endif; ?>

  <!-- Action buttons -->
  <div class="fb-actions-row">
    <?php if ($f['status'] === 'new'): ?>
    <button class="fa-btn fa-btn-green" onclick="markRead(<?= $f['id'] ?>, this)">👁 Mark Read</button>
    <?php endif; ?>
    <button class="fa-btn fa-btn-teal" onclick="toggleReplyForm(<?= $f['id'] ?>)">💬 <?= $f['response'] ? 'Edit Reply' : 'Reply' ?></button>
    <button class="fa-btn fa-btn-red" onclick="deleteFb(<?= $f['id'] ?>, this)">🗑 Delete</button>
    <span style="margin-left:auto;font-size:12px;color:var(--text-muted);font-weight:600">ID #<?= $f['id'] ?></span>
  </div>

  <!-- Reply form -->
  <div class="fb-reply-form" id="rf-<?= $f['id'] ?>">
    <textarea id="rt-<?= $f['id'] ?>" placeholder="Patient ko reply likhein..."><?= htmlspecialchars($f['response'] ?? '') ?></textarea>
    <div class="fb-reply-form-btns">
      <button class="fa-btn fa-btn-teal" onclick="sendReply(<?= $f['id'] ?>)">✅ Reply Bhejo</button>
      <button class="fa-btn" onclick="toggleReplyForm(<?= $f['id'] ?>)">Cancel</button>
    </div>
  </div>

</div>
<?php endwhile; ?>
<?php if (!$hasAny): ?>
<div class="fb-empty"><div class="em-ico">💬</div><p>Abhi tak koi feedback nahi aaya.</p></div>
<?php endif; ?>
</div>

<div id="fbEmpty" style="display:none" class="fb-empty">
  <div class="em-ico">🔍</div><p>Is filter mein koi feedback nahi mila.</p>
</div>

<script>
var currentStatusFilter = 'all';
var currentRatingFilter = 0;

function setFilter(status, btn) {
    currentStatusFilter = status;
    document.querySelectorAll('.flt-chips .flt-chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    applyFilters();
}

function setRatingFilter(rating, btn) {
    currentRatingFilter = rating;
    btn.closest('div').querySelectorAll('.flt-chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    applyFilters();
}

function applyFilters() {
    var q = (document.getElementById('fbSearch').value || '').toLowerCase().trim();
    var cards = document.querySelectorAll('#fbList .fb-card');
    var visible = 0;
    cards.forEach(function(c) {
        var okStatus = currentStatusFilter === 'all' || c.dataset.status === currentStatusFilter;
        var okRating = currentRatingFilter === 0 || parseInt(c.dataset.rating) === currentRatingFilter;
        var okSearch = !q || c.dataset.text.includes(q);
        var show = okStatus && okRating && okSearch;
        c.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('fbEmpty').style.display = visible === 0 && cards.length > 0 ? 'block' : 'none';
    document.getElementById('fbVisible').textContent = visible + ' feedback dikh rahe hain';
}

function toggleReplyForm(id) {
    var form = document.getElementById('rf-' + id);
    var isOpen = form.style.display === 'block';
    form.style.display = isOpen ? 'none' : 'block';
    if (!isOpen) document.getElementById('rt-' + id).focus();
}

async function sendReply(id) {
    var text = document.getElementById('rt-' + id).value.trim();
    if (!text) { showToast('Reply likhna zaroori hai!', 'error'); return; }
    var res = await apiCall('feedback.php', { action: 'reply', id, response: text });
    if (res.success) {
        showToast('✅ Reply bhej di!', 'success');
        setTimeout(() => location.reload(), 800);
    } else showToast(res.message || 'Error!', 'error');
}

async function markRead(id, btn) {
    var res = await apiCall('feedback.php', { action: 'update_status', id, status: 'read' });
    if (res.success) {
        showToast('Read mark ho gaya!', 'success');
        var card = btn.closest('.fb-card');
        card.dataset.status = 'read';
        card.classList.remove('s-new'); card.classList.add('s-read');
        card.querySelector('.sb').className = 'sb sb-read';
        card.querySelector('.sb').textContent = 'Read';
        btn.remove();
        applyFilters();
    } else showToast('Error!', 'error');
}

async function deleteFb(id, btn) {
    if (!confirm('Yeh feedback delete karna chahte ho?')) return;
    var res = await apiCall('feedback.php', { action: 'delete', id });
    if (res.success) {
        showToast('Feedback delete ho gaya!', 'success');
        var card = btn.closest('.fb-card');
        card.style.transition = 'opacity .3s,transform .3s';
        card.style.opacity = '0'; card.style.transform = 'translateX(20px)';
        setTimeout(() => { card.remove(); applyFilters(); }, 320);
    } else showToast('Error!', 'error');
}
</script>

<?php include '../../includes/footer.php'; ?>
