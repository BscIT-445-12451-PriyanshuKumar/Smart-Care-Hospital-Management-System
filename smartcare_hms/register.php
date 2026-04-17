<?php
require_once 'includes/config.php';

// Already logged in redirect
if (isset($_SESSION['patient_user_id'])) { header('Location: pages/patient/dashboard.php'); exit; }
if (isset($_SESSION['user_id']))         { header('Location: dashboard.php'); exit; }

$db = getDB();
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fn   = trim($_POST['first_name'] ?? '');
    $ln   = trim($_POST['last_name']  ?? '');
    $dob  = trim($_POST['dob']  ?? '');
    $gen  = trim($_POST['gender'] ?? 'male');
    $bg   = trim($_POST['blood_group'] ?? '');
    $ph   = trim($_POST['phone']  ?? '');
    $em   = trim($_POST['email']  ?? '');
    $ec   = trim($_POST['emergency_contact'] ?? '');
    $ins  = trim($_POST['insurance_no'] ?? '');
    $ref  = trim($_POST['referred_by'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $addr = trim($_POST['address'] ?? '');
    $dept = trim($_POST['department'] ?? 'General');
    $pass = trim($_POST['password'] ?? '');
    $pass2= trim($_POST['password2'] ?? '');

    if (!$fn || !$ph || !$pass) {
        $error = 'Name, phone and password are required.';
    } elseif (!preg_match('/^\d{10}$/', $ph)) {
        $error = 'Please enter a valid 10-digit phone number (sirf 10 digits, kuch aur nahi).';
    } elseif ($ec && !preg_match('/^\d{10}$/', $ec)) {
        $error = 'Emergency contact bhi sirf 10 digits ka hona chahiye.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match. Please try again.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password kam se kam 6 characters ka hona chahiye.';
    } else {
        // Check phone already registered
        $chk = $db->prepare("SELECT id FROM patients WHERE phone=?");
        $chk->bind_param('s', $ph);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = 'This phone number is already registered. Please login or contact admin.';
        } else {
            // Generate patient ID - MAX use karo taaki deleted records se conflict na ho
            $maxRow = $db->query("SELECT MAX(CAST(SUBSTRING(patient_id,2) AS UNSIGNED)) as m FROM patients WHERE patient_id REGEXP '^P[0-9]+'");
            $maxNum = $maxRow ? ($maxRow->fetch_assoc()['m'] ?? 0) : 0;
            $pid = 'P' . str_pad($maxNum + 1, 3, '0', STR_PAD_LEFT);
            // Agar ye ID already exist kare to aage badha do (edge case)
            while ($db->query("SELECT id FROM patients WHERE patient_id='$pid'")->num_rows > 0) {
                $maxNum++;
                $pid = 'P' . str_pad($maxNum + 1, 3, '0', STR_PAD_LEFT);
            }
            $sFn   = $db->real_escape_string($fn);
            $sLn   = $db->real_escape_string($ln);
            $sDob  = $db->real_escape_string($dob);
            $sGen  = $db->real_escape_string($gen);
            $sBg   = $db->real_escape_string($bg);
            $sPh   = $db->real_escape_string($ph);
            $sEm   = $db->real_escape_string($em);
            $sEc   = $db->real_escape_string($ec);
            $sAddr = $db->real_escape_string($addr);
            $sDept = $db->real_escape_string($dept);
            $sIns  = $db->real_escape_string($ins);
            $sRef  = $db->real_escape_string($ref);
            $sCity = $db->real_escape_string($city);
            $fullAddr = $sCity ? "$sAddr, $sCity" : $sAddr;

            $sql = "INSERT INTO patients (patient_id,first_name,last_name,dob,gender,blood_group,phone,email,emergency_contact,insurance_no,referred_by,address,department,status,registered_by)
                    VALUES ('$pid','$sFn','$sLn','$sDob','$sGen','$sBg','$sPh','$sEm','$sEc','$sIns','$sRef','$fullAddr','$sDept','OPD',NULL)";
            if ($db->query($sql)) {
                $newId = $db->insert_id;
                // Create username
                $rawFn = preg_replace('/[^a-z0-9]/', '', strtolower($fn));
                $rawLn = preg_replace('/[^a-z0-9]/', '', strtolower($ln));
                $base  = $rawFn . ($rawLn ? '.' . $rawLn : '');
                if (!$base) $base = 'patient' . $newId;
                $uname = $base; $ctr = 1;
                while ($db->query("SELECT id FROM patient_accounts WHERE username='$uname'")->num_rows > 0) {
                    $uname = $base . $ctr; $ctr++;
                }
                $sUname = $db->real_escape_string($uname);
                $sPass  = $db->real_escape_string($pass);
                $db->query("INSERT INTO patient_accounts (patient_id, username, password, status) VALUES ($newId, '$sUname', '$sPass', 'active')");
                $success = "🎉 Registration successful! Your Patient ID is: <b>$pid</b><br>Login with Username <b>$uname</b>";
            } else {
                $error = 'Registration fail hua: ' . $db->error;
            }
        }
    }
}

$doctorsList = $db->query("SELECT id, full_name, department FROM doctors WHERE status='active' ORDER BY full_name");
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SmartCare Hospital — Patient Registration</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;1,600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#0f172a;--bg2:#1e293b;--surface:rgba(255,255,255,.04);--border:rgba(255,255,255,.1);
  --text:#f1f5f9;--text2:rgba(255,255,255,.55);--text3:rgba(255,255,255,.25);
  --teal:#6d28d9;--teal2:#7c3aed;--teal-glow:rgba(109,40,217,.35);
  --input-bg:rgba(255,255,255,.06);--input-border:rgba(255,255,255,.1);--input-focus:rgba(109,40,217,.4);
  --card:rgba(255,255,255,.04);--shadow:0 32px 80px rgba(0,0,0,.4);
}
[data-theme="light"]{
  --bg:#f0f4f8;--bg2:#e2e8f0;--surface:#ffffff;--border:#e2e8f0;
  --text:#0f172a;--text2:#64748b;--text3:#94a3b8;
  --input-bg:#f8fafc;--input-border:#e2e8f0;--input-focus:rgba(109,40,217,.2);
  --card:#ffffff;--shadow:0 20px 60px rgba(0,0,0,.1);
}
*{margin:0;padding:0;box-sizing:border-box;transition:background .3s,color .3s,border-color .3s}
body{font-family:'Inter',sans-serif;min-height:100vh;background:var(--bg);padding:40px 20px}

.bg-layer{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none}
.blob{position:absolute;border-radius:50%;filter:blur(80px);animation:blobmove 12s ease-in-out infinite}
.blob1{width:500px;height:500px;background:radial-gradient(circle,rgba(109,40,217,.2),transparent 70%);top:-150px;right:-100px}
.blob2{width:400px;height:400px;background:radial-gradient(circle,rgba(99,102,241,.15),transparent 70%);bottom:-100px;left:-80px;animation-delay:4s}
@keyframes blobmove{0%,100%{transform:scale(1) translate(0,0)}50%{transform:scale(1.1) translate(20px,-20px)}}

.theme-toggle{position:fixed;top:20px;right:20px;z-index:100;background:var(--surface);border:1px solid var(--border);border-radius:50px;padding:8px 16px;display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;color:var(--text2);font-family:'Inter',sans-serif;backdrop-filter:blur(12px)}
.theme-toggle:hover{background:var(--bg2);color:var(--text)}

.container{max-width:720px;margin:0 auto;position:relative;z-index:1}
.header{text-align:center;margin-bottom:36px}
.logo{display:inline-flex;align-items:center;gap:14px;margin-bottom:20px;text-decoration:none}
.logo-icon{width:52px;height:52px;background:linear-gradient(135deg,var(--teal),var(--teal2));border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:26px;box-shadow:0 8px 24px var(--teal-glow)}
.logo-name{font-family:'Playfair Display',serif;font-size:22px;color:var(--text);font-weight:700;text-align:left}
.logo-tag{font-size:11px;color:var(--text2);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px}
.page-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--text);margin-bottom:8px}
.page-sub{font-size:14px;color:var(--text2)}

.card{background:var(--card);border:1px solid var(--border);border-radius:24px;padding:36px;backdrop-filter:blur(24px);box-shadow:var(--shadow)}

.section-title{font-size:13px;font-weight:700;color:var(--teal);text-transform:uppercase;letter-spacing:.8px;margin:24px 0 16px;padding-bottom:8px;border-bottom:1px solid var(--border)}
.section-title:first-child{margin-top:0}

.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-grid .full{grid-column:1/-1}

.fg{display:flex;flex-direction:column;gap:6px}
.fg label{font-size:11px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.7px}
.fg .required{color:#f87171}
.input-wrap{position:relative}
.input-wrap .i-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:15px;pointer-events:none}
.fg input,.fg select,.fg textarea{width:100%;padding:12px 14px 12px 40px;background:var(--input-bg);border:1.5px solid var(--input-border);border-radius:10px;color:var(--text);font-family:'Inter',sans-serif;font-size:14px;outline:none;transition:all .2s;-webkit-appearance:none}
.fg select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%2394a3b8' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px}
.fg textarea{padding:12px 14px;resize:vertical;min-height:80px}
.fg input::placeholder,.fg textarea::placeholder{color:var(--text3)}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--teal);box-shadow:0 0 0 3px var(--input-focus);background:var(--surface)}
[data-theme="light"] .fg input,[data-theme="light"] .fg select,[data-theme="light"] .fg textarea{color:#0f172a}
.eye-btn{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:15px;color:var(--text2);padding:4px}

.no-icon{padding-left:14px !important}

.alert{border-radius:12px;padding:14px 18px;font-size:14px;margin-bottom:20px;display:flex;align-items:flex-start;gap:10px}
.alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fca5a5}
.alert-success{background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#6ee7b7}
[data-theme="light"] .alert-error{background:#fee2e2;color:#991b1b}
[data-theme="light"] .alert-success{background:#d1fae5;color:#065f46}

.btn-submit{width:100%;padding:15px;background:linear-gradient(135deg,var(--teal),var(--teal2));color:#fff;border:none;border-radius:12px;font-family:'Inter',sans-serif;font-size:15px;font-weight:700;cursor:pointer;transition:all .25s;letter-spacing:.3px;margin-top:24px;position:relative;overflow:hidden}
.btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px var(--teal-glow)}
.btn-submit:active{transform:translateY(0)}

.login-link{text-align:center;margin-top:20px;font-size:13px;color:var(--text2)}
.login-link a{color:var(--teal);text-decoration:none;font-weight:600}
.login-link a:hover{text-decoration:underline}

.info-note{background:rgba(109,40,217,.08);border:1px solid rgba(109,40,217,.2);border-radius:10px;padding:12px 16px;font-size:12px;color:var(--teal);margin-bottom:20px;line-height:1.6}

@media(max-width:580px){.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="bg-layer"><div class="blob blob1"></div><div class="blob blob2"></div></div>
<button class="theme-toggle" onclick="toggleTheme()" id="themeBtn">🌙 Dark Mode</button>

<div class="container">
  <div class="header">
    <a href="index.php" class="logo">
      <div class="logo-icon">🏥</div>
      <div>
        <div class="logo-name">SmartCare Hospital</div>
        <div class="logo-tag">Healthcare Management System</div>
      </div>
    </a>
    <h1 class="page-title">Patient Registration</h1>
    <p class="page-sub">Create your account and access hospital services</p>
  </div>

  <div class="card">
    <?php if ($error): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success">
      <?= $success ?><br>
      <a href="index.php" style="color:inherit;font-weight:700;text-decoration:underline;margin-top:8px;display:inline-block">→ Sign In</a>
    </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <div class="info-note">
      ℹ️ Please enter your phone number carefully — it will be linked to your <b>patient ID</b> and doctors will contact you on this number.
    </div>

    <form method="POST" novalidate>
      <div class="section-title">👤 Personal Information</div>
      <div class="form-grid">
        <div class="fg">
          <label>First Name <span class="required">*</span></label>
          <div class="input-wrap"><span class="i-icon">🧑</span><input type="text" name="first_name" value="<?=htmlspecialchars($_POST['first_name']??'')?>" placeholder="First name" required></div>
        </div>
        <div class="fg">
          <label>Last Name</label>
          <div class="input-wrap"><span class="i-icon">📝</span><input type="text" name="last_name" value="<?=htmlspecialchars($_POST['last_name']??'')?>" placeholder="Surname (optional)"></div>
        </div>
        <div class="fg">
          <label>Date of Birth</label>
          <div class="input-wrap"><span class="i-icon">📅</span><input type="date" name="dob" value="<?=htmlspecialchars($_POST['dob']??'')?>"></div>
        </div>
        <div class="fg">
          <label>Gender</label>
          <div class="input-wrap"><span class="i-icon">⚧️</span>
          <select name="gender">
            <option value="male" <?=($_POST['gender']??'')==='male'?'selected':''?>>Male (Purush)</option>
            <option value="female" <?=($_POST['gender']??'')==='female'?'selected':''?>>Female (Mahila)</option>
            <option value="other" <?=($_POST['gender']??'')==='other'?'selected':''?>>Other</option>
          </select></div>
        </div>
        <div class="fg">
          <label>Blood Group</label>
          <div class="input-wrap"><span class="i-icon">🩸</span>
          <select name="blood_group">
            <option value="">Select / Unknown</option>
            <?php foreach(['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg2): ?>
            <option value="<?=$bg2?>" <?=($_POST['blood_group']??'')===$bg2?'selected':''?>><?=$bg2?></option>
            <?php endforeach; ?>
          </select></div>
        </div>
        <div class="fg">
          <label>Department</label>
          <div class="input-wrap"><span class="i-icon">🏥</span>
          <select name="department">
            <?php foreach(['General','Cardiology','Orthopedics','Gynecology','Pediatrics','Neurology','Dermatology','ENT','Ophthalmology','Psychiatry'] as $d): ?>
            <option value="<?=$d?>" <?=($_POST['department']??'General')===$d?'selected':''?>><?=$d?></option>
            <?php endforeach; ?>
          </select></div>
        </div>
      </div>

      <div class="section-title">📞 Contact Information</div>
      <div class="form-grid">
        <div class="fg">
          <label>Phone Number <span class="required">*</span></label>
          <div class="input-wrap"><span class="i-icon">📱</span><input type="tel" name="phone" value="<?=htmlspecialchars($_POST['phone']??'')?>" placeholder="10-digit mobile number" maxlength="10" minlength="10" pattern="\d{10}" required></div>
        </div>
        <div class="fg">
          <label>Email Address</label>
          <div class="input-wrap"><span class="i-icon">✉️</span><input type="email" name="email" value="<?=htmlspecialchars($_POST['email']??'')?>" placeholder="Email (optional)"></div>
        </div>
        <div class="fg">
          <label>Emergency Contact</label>
          <div class="input-wrap"><span class="i-icon">🆘</span><input type="tel" name="emergency_contact" value="<?=htmlspecialchars($_POST['emergency_contact']??'')?>" placeholder="Family member ka number (10 digits)" maxlength="10" minlength="10" pattern="\d{10}"></div>
        </div>
        <div class="fg">
          <label>City / Shahar</label>
          <div class="input-wrap"><span class="i-icon">🏙️</span><input type="text" name="city" value="<?=htmlspecialchars($_POST['city']??'')?>" placeholder="Aapka shahar (e.g. Ranchi)"></div>
        </div>
        <div class="fg full">
          <label>Home Address / Ghar ka Pata</label>
          <div class="input-wrap"><textarea name="address" class="no-icon" placeholder="Mohalla, Colony, District..."><?=htmlspecialchars($_POST['address']??'')?></textarea></div>
        </div>
      </div>

      <div class="section-title">🏥 Medical Information</div>
      <div class="form-grid">
        <div class="fg">
          <label>Insurance Number (if any)</label>
          <div class="input-wrap"><span class="i-icon">📋</span><input type="text" name="insurance_no" value="<?=htmlspecialchars($_POST['insurance_no']??'')?>" placeholder="Policy / Insurance no. (optional)"></div>
        </div>
        <div class="fg">
          <label>Referred By (Doctor / Hospital)</label>
          <div class="input-wrap"><span class="i-icon">👨‍⚕️</span><input type="text" name="referred_by" value="<?=htmlspecialchars($_POST['referred_by']??'')?>" placeholder="Kisi ne bheja ho to naam likhein"></div>
        </div>
      </div>

      <div class="section-title">🔐 Login Credentials</div>
      <div class="info-note">
        💡 Your <b>username</b> will be automatically generated from your name (e.g., <i>rahul.sharma</i>). Just choose a password below.
      </div>
      <div class="form-grid">
        <div class="fg">
          <label>Password <span class="required">*</span></label>
          <div class="input-wrap"><span class="i-icon">🔒</span><input type="password" name="password" id="pass1" placeholder="Kam se kam 6 characters" required><button type="button" class="eye-btn" onclick="toggleEye('pass1',this)">👁</button></div>
        </div>
        <div class="fg">
          <label>Confirm Password <span class="required">*</span></label>
          <div class="input-wrap"><span class="i-icon">🔒</span><input type="password" name="password2" id="pass2" placeholder="Re-enter password" required><button type="button" class="eye-btn" onclick="toggleEye('pass2',this)">👁</button></div>
        </div>
      </div>

      <button type="submit" class="btn-submit">🏥 Register as Patient →</button>
    </form>
    <?php endif; ?>

    <div class="login-link">
      Already registered? <a href="index.php">Sign In →</a>
    </div>
  </div>
</div>

<script>
var theme = localStorage.getItem('gh_theme') || 'dark';
document.documentElement.setAttribute('data-theme', theme);
document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️ Light Mode' : '🌙 Dark Mode';
function toggleTheme() {
    theme = theme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('gh_theme', theme);
    document.getElementById('themeBtn').textContent = theme === 'dark' ? '☀️ Light Mode' : '🌙 Dark Mode';
}
function toggleEye(inputId, btn) {
    var input = document.getElementById(inputId);
    if (input.type === 'password') { input.type = 'text'; btn.textContent = '🙈'; }
    else { input.type = 'password'; btn.textContent = '👁'; }
}
</script>
</body>
</html>
