<?php
require_once 'includes/config.php';

if (isset($_SESSION['user_id']))        { header('Location: dashboard.php'); exit; }
if (isset($_SESSION['patient_user_id'])){ header('Location: pages/patient/dashboard.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $panel    = $_POST['panel_type'] ?? 'admin';
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) { $error = 'Please enter username and password.'; }
    else {
        $db = getDB();

        if ($panel === 'patient') {
            $stmt = $db->prepare("SELECT pu.*, p.id as pid, CONCAT(p.first_name,' ',p.last_name) as full_name FROM patient_accounts pu JOIN patients p ON pu.patient_id=p.id WHERE pu.username=? AND pu.status='active'");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $pu = $stmt->get_result()->fetch_assoc();
            if ($pu && $password === $pu['password']) {
                $_SESSION['patient_user_id'] = $pu['id'];
                $_SESSION['patient_db_id']   = $pu['pid'];
                $_SESSION['patient_name']    = $pu['full_name'];
                $_SESSION['patient_uname']   = $pu['username'];
                $db->query("UPDATE patient_accounts SET last_login=NOW() WHERE id={$pu['id']}");
                header('Location: pages/patient/dashboard.php'); exit;
            } else { $error = 'Invalid patient username or password.'; }
        } else {
            // Map panel_type to expected role
            $panelRoleMap = [
                'admin'  => 'admin',
                'doctor' => 'doctor',
                'recep'  => 'receptionist',
            ];
            $expectedRole = $panelRoleMap[$panel] ?? null;

            if (!$expectedRole) {
                $error = 'Invalid panel selected.';
            } else {
                // Only fetch user if username AND role match the selected panel
                $stmt = $db->prepare("SELECT id,username,password,full_name,role FROM users WHERE username=? AND role=? AND status='active'");
                $stmt->bind_param('ss', $username, $expectedRole);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                if ($user && $password === $user['password']) {
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['username']  = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role']      = $user['role'];
                    if ($user['role'] === 'doctor') {
                        $dr = $db->query("SELECT id,doctor_id,department,specialization FROM doctors WHERE user_id={$user['id']} LIMIT 1")->fetch_assoc();
                        $_SESSION['doctor_db_id'] = $dr['id'] ?? null;
                        $_SESSION['doctor_id']    = $dr['doctor_id'] ?? null;
                        $_SESSION['doctor_dept']  = $dr['department'] ?? 'General';
                        $_SESSION['doctor_spec']  = $dr['specialization'] ?? '';
                    }
                    header('Location: dashboard.php'); exit;
                } else {
                    // Generic error — don't reveal whether username exists or role mismatch
                    $error = 'Invalid username or password.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SmartCare Hospital — Portal</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#04152d;--bg2:#071e3d;
  --teal:#6d28d9;--teal2:#7c3aed;--teal-glow:rgba(109,40,217,.22);
  --amber:#f59e0b;--rose:#f43f5e;
  --text:#ddeeff;--text2:#6a90b8;--text3:#2e4a68;
  --glass:rgba(255,255,255,.04);--glass2:rgba(255,255,255,.07);
  --border:rgba(255,255,255,.07);--border2:rgba(255,255,255,.12);
  --inp:rgba(255,255,255,.05);--inp-focus:rgba(109,40,217,.15);
}
[data-theme="light"]{
  --bg:#edf4ff;--bg2:#dce9fb;
  --text:#0b1f3a;--text2:#3d607f;--text3:#8aaac8;
  --glass:rgba(255,255,255,.65);--glass2:rgba(255,255,255,.88);
  --border:rgba(13,31,60,.07);--border2:rgba(13,31,60,.13);
  --inp:rgba(13,31,60,.04);--inp-focus:rgba(109,40,217,.12);
}

*{margin:0;padding:0;box-sizing:border-box}
html,body{height:100%;font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);overflow:hidden}

/* MESH */
.mesh{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}
.blob{position:absolute;border-radius:50%;filter:blur(110px);animation:drift 20s ease-in-out infinite}
.b1{width:800px;height:800px;background:radial-gradient(#003d7a55,transparent 60%);top:-300px;left:-200px}
.b2{width:600px;height:600px;background:radial-gradient(#6d28d918,transparent 60%);bottom:-200px;right:-100px;animation-delay:7s}
.b3{width:500px;height:500px;background:radial-gradient(#071e3d,transparent 60%);top:45%;left:38%;animation-delay:14s}
@keyframes drift{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(25px,-18px) scale(1.06)}}
[data-theme="light"] .blob{opacity:.4}

/* DIVIDER LINE */
.page{position:relative;z-index:2;height:100vh;display:grid;grid-template-columns:1fr 1px 1fr;overflow:hidden}
.divider-line{background:linear-gradient(to bottom,transparent,var(--border2) 25%,var(--teal) 50%,var(--border2) 75%,transparent);opacity:.6}

/* SHARED PANEL */
.panel{display:flex;flex-direction:column;justify-content:center;padding:48px 52px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:var(--border2) transparent}

/* LEFT */
.left{background:linear-gradient(155deg,rgba(109,40,217,.05) 0%,transparent 55%)}

/* RIGHT */
.right{background:linear-gradient(205deg,rgba(245,158,11,.04) 0%,transparent 55%)}

/* BRAND */
.brand{display:flex;align-items:center;gap:13px;margin-bottom:40px}
.brand-icon{width:46px;height:46px;background:linear-gradient(135deg,var(--teal),var(--teal2));border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 6px 22px var(--teal-glow),inset 0 1px 0 rgba(255,255,255,.18);flex-shrink:0}
.brand-name{font-family:'DM Serif Display',serif;font-size:19px;color:var(--text);line-height:1}
.brand-sub{font-size:10px;color:var(--text2);letter-spacing:1.6px;text-transform:uppercase;margin-top:3px}

/* PILL BADGE */
.pill{display:inline-flex;align-items:center;gap:7px;border-radius:50px;padding:5px 13px;font-size:10px;font-weight:700;letter-spacing:.9px;text-transform:uppercase;margin-bottom:18px;width:fit-content}
.pill-teal{background:rgba(109,40,217,.1);border:1px solid rgba(109,40,217,.22);color:var(--teal)}
.pill-amber{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.22);color:var(--amber)}
.pill-dot{width:6px;height:6px;border-radius:50%;animation:blink 2s ease-in-out infinite}
.dot-teal{background:var(--teal)}
.dot-amber{background:var(--amber)}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.35}}

/* HEADLINES */
.hl{font-family:'DM Serif Display',serif;font-size:34px;line-height:1.2;color:var(--text);margin-bottom:8px}
.hl em{color:var(--teal);font-style:italic}
.hl-amber em{color:var(--amber)}
.sub{font-size:13px;color:var(--text2);line-height:1.7;margin-bottom:28px}

/* MODE TOGGLE */
.mode-toggle{display:flex;background:var(--glass2);border:1px solid var(--border2);border-radius:13px;padding:4px;gap:3px;margin-bottom:24px}
.mode-btn{flex:1;padding:9px 0;border-radius:9px;border:none;background:none;font-family:'DM Sans',sans-serif;font-size:12px;font-weight:600;color:var(--text2);cursor:pointer;transition:all .22s;text-align:center}
.mode-btn.on{background:linear-gradient(135deg,var(--teal),var(--teal2));color:#fff;box-shadow:0 4px 14px var(--teal-glow)}
.mode-btn:hover:not(.on){color:var(--text)}

/* FORMS */
.form-sec{display:none;animation:up .28s ease}
.form-sec.on{display:block}
@keyframes up{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

.fg{margin-bottom:12px}
.fg label{display:block;font-size:10px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.8px;margin-bottom:6px}
.req{color:var(--rose)}
.iw{position:relative}
.ii{position:absolute;left:13px;top:50%;transform:translateY(-50%);font-size:14px;pointer-events:none}
.fg input,.fg select,.fg textarea{width:100%;padding:11px 13px 11px 40px;background:var(--inp);border:1.5px solid var(--border2);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:13px;outline:none;transition:all .2s;-webkit-appearance:none}
.fg select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='7'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%236a90b8' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:30px}
.fg textarea{padding:10px 13px;resize:none;min-height:64px}
.fg input::placeholder,.fg textarea::placeholder{color:var(--text3)}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--teal);box-shadow:0 0 0 3px var(--inp-focus)}
[data-theme="light"] .fg input,[data-theme="light"] .fg select,[data-theme="light"] .fg textarea{color:#0b1f3a}
.eye{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:14px;color:var(--text2);padding:3px}
.no-pad{padding-left:13px!important}

.row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}

.btn{width:100%;padding:13px;background:linear-gradient(135deg,var(--teal),var(--teal2));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:13px;font-weight:700;cursor:pointer;transition:all .22s;margin-top:4px;letter-spacing:.3px;position:relative;overflow:hidden}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 26px var(--teal-glow)}
.btn:active{transform:none}
.btn::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.18),transparent);transform:translateX(-200%)}
.btn:hover::after{transition:transform .5s;transform:translateX(200%)}

.err{background:rgba(244,63,94,.1);border:1px solid rgba(244,63,94,.22);border-radius:9px;padding:9px 13px;font-size:12px;color:#fda4af;margin-bottom:12px;display:flex;align-items:center;gap:7px}
[data-theme="light"] .err{background:#fee2e2;color:#991b1b}

.divdr{display:flex;align-items:center;gap:9px;margin:12px 0;color:var(--text3);font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase}
.divdr::before,.divdr::after{content:'';flex:1;height:1px;background:var(--border2)}

/* ROLE CARDS */
.roles{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:22px}
.rc{background:var(--glass);border:1.5px solid var(--border);border-radius:12px;padding:14px 10px;text-align:center;cursor:pointer;transition:all .2s;position:relative;overflow:hidden}
.rc::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,var(--teal),var(--teal2));opacity:0;transition:opacity .2s}
.rc.on{border-color:var(--teal);box-shadow:0 0 0 1px var(--teal),0 6px 20px var(--teal-glow)}
.rc.on::before{opacity:.07}
.rc:hover:not(.on){border-color:var(--border2);background:var(--glass2);transform:translateY(-2px)}
.rc-icon{font-size:22px;display:block;margin-bottom:6px;position:relative;z-index:1}
.rc-name{font-size:11px;font-weight:700;color:var(--text);position:relative;z-index:1;letter-spacing:.3px}
.rc-desc{font-size:9px;color:var(--text2);margin-top:2px;position:relative;z-index:1}
.rc.on .rc-name{color:var(--teal)}

.sp{display:none;animation:up .22s ease}
.sp.on{display:block}

.sp-title{font-size:15px;font-weight:700;color:var(--text);margin-bottom:16px;display:flex;align-items:center;gap:8px}

/* STATUS */
.status-bar{margin-top:24px;background:linear-gradient(135deg,rgba(109,40,217,.06),rgba(124,58,237,.04));border:1px solid rgba(109,40,217,.18);border-radius:14px;padding:18px 20px;position:relative;overflow:hidden}
.status-bar::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--teal),var(--teal2),transparent);border-radius:14px 14px 0 0}
.st-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.st-label{font-size:10px;font-weight:700;color:var(--teal);text-transform:uppercase;letter-spacing:1.4px;display:flex;align-items:center;gap:6px}
.st-live-badge{display:inline-flex;align-items:center;gap:4px;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.25);border-radius:50px;padding:2px 8px;font-size:9px;font-weight:700;color:#10b981;letter-spacing:.6px;text-transform:uppercase}
.st-live-dot{width:5px;height:5px;border-radius:50%;background:#10b981;animation:blink 1.4s ease-in-out infinite}
.st-grid{display:grid;grid-template-columns:1fr;gap:7px}
.st-row{display:flex;align-items:center;gap:10px;padding:9px 12px;background:var(--glass);border:1px solid var(--border);border-radius:9px;transition:all .2s}
.st-row:hover{background:var(--glass2);border-color:var(--border2)}
.st-dot-wrap{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.st-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.st-info{flex:1}
.st-count{font-size:15px;font-weight:700;color:var(--text);line-height:1}
.st-desc{font-size:10px;color:var(--text2);margin-top:1px;text-transform:uppercase;letter-spacing:.5px}

/* THEME BTN */
.theme-btn{position:fixed;top:18px;right:22px;z-index:200;background:var(--glass2);border:1px solid var(--border2);border-radius:50px;padding:7px 16px;font-family:'DM Sans',sans-serif;font-size:11px;font-weight:600;color:var(--text2);cursor:pointer;backdrop-filter:blur(14px);display:flex;align-items:center;gap:6px;transition:all .2s}
.theme-btn:hover{color:var(--text);background:var(--glass)}
</style>
</head>
<body>

<div class="mesh">
  <div class="blob b1"></div>
  <div class="blob b2"></div>
  <div class="blob b3"></div>
</div>

<button class="theme-btn" onclick="toggleTheme()" id="themeBtn">🌙 Dark</button>

<div class="page">

  <!-- ═══════════ LEFT · PATIENT PORTAL ═══════════ -->
  <div class="panel left">

    <div class="brand">
      <div class="brand-icon">🏥</div>
      <div>
        <div class="brand-name">SmartCare Hospital</div>
        <div class="brand-sub">Healthcare Management</div>
      </div>
    </div>

    <div class="pill pill-teal"><span class="pill-dot dot-teal"></span> Patient Portal</div>
    <h1 class="hl">Your Health,<br><em>Managed Here</em></h1>
    <p class="sub">Book appointments, view reports, and manage your complete health record — all in one place.</p>

    <!-- Toggle -->
    <div class="mode-toggle">
      <button class="mode-btn on" id="btn-li" onclick="switchMode('login')">🔑 Login</button>
      <button class="mode-btn" id="btn-rg" onclick="switchMode('register')">✨ New Registration</button>
    </div>

    <?php if ($error && ($_POST['panel_type']??'')===  'patient'): ?>
    <div class="err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Login -->
    <div class="form-sec on" id="sec-li">
      <form method="POST">
        <input type="hidden" name="panel_type" value="patient">
        <div class="fg">
          <label>Username</label>
          <div class="iw"><span class="ii">🧑</span><input type="text" name="username" placeholder="Patient username" required autocomplete="username"></div>
        </div>
        <div class="fg">
          <label>Password</label>
          <div class="iw"><span class="ii">🔒</span><input type="password" name="password" id="lp" placeholder="Password" required><button type="button" class="eye" onclick="ey('lp',this)">👁</button></div>
        </div>
        <button type="submit" class="btn">Sign In as Patient →</button>
      </form>
    </div>

    <!-- Register -->
    <div class="form-sec" id="sec-rg">
      <form method="POST" action="register.php">
        <div class="row2">
          <div class="fg"><label>First Name <span class="req">*</span></label><div class="iw"><span class="ii">🧑</span><input type="text" name="first_name" placeholder="First name" required></div></div>
          <div class="fg"><label>Last Name</label><div class="iw"><span class="ii">📝</span><input type="text" name="last_name" placeholder="Last name"></div></div>
        </div>
        <div class="row2">
          <div class="fg"><label>Phone <span class="req">*</span></label><div class="iw"><span class="ii">📱</span><input type="tel" name="phone" placeholder="10-digit number" required maxlength="10" minlength="10" pattern="\d{10}"></div></div>
          <div class="fg"><label>Date of Birth</label><div class="iw"><span class="ii">📅</span><input type="date" name="dob"></div></div>
        </div>
        <div class="row2">
          <div class="fg"><label>Gender</label><div class="iw"><span class="ii">⚧️</span><select name="gender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div></div>
          <div class="fg"><label>Department</label><div class="iw"><span class="ii">🏥</span><select name="department"><option>General</option><option>Cardiology</option><option>Orthopedics</option><option>Gynecology</option><option>Pediatrics</option><option>Neurology</option></select></div></div>
        </div>
        <div class="row2">
          <div class="fg"><label>Password <span class="req">*</span></label><div class="iw"><span class="ii">🔒</span><input type="password" name="password" id="rp1" placeholder="Min 6 characters" required><button type="button" class="eye" onclick="ey('rp1',this)">👁</button></div></div>
          <div class="fg"><label>Confirm Password <span class="req">*</span></label><div class="iw"><span class="ii">🔒</span><input type="password" name="password2" id="rp2" placeholder="Re-enter password" required><button type="button" class="eye" onclick="ey('rp2',this)">👁</button></div></div>
        </div>
        <button type="submit" class="btn">Register & Create Account →</button>
      </form>
    </div>

  </div>

  <!-- CENTRE DIVIDER -->
  <div class="divider-line"></div>

  <!-- ═══════════ RIGHT · STAFF PORTAL ═══════════ -->
  <div class="panel right">

    <div class="brand" style="visibility:hidden;margin-bottom:40px">placeholder</div>

    <div class="pill pill-amber"><span class="pill-dot dot-amber"></span> Staff Portal</div>
    <h2 class="hl hl-amber">Staff <em>Login</em></h2>
    <p class="sub">Select your role to access the hospital management system.</p>

    <!-- Role cards -->
    <div class="roles">
      <div class="rc on" id="rc-admin" onclick="switchRole('admin',this)">
        <span class="rc-icon">🛡️</span>
        <div class="rc-name">Admin</div>
        <div class="rc-desc">Full Access</div>
      </div>
      <div class="rc" id="rc-doctor" onclick="switchRole('doctor',this)">
        <span class="rc-icon">🩺</span>
        <div class="rc-name">Doctor</div>
        <div class="rc-desc">Clinical Panel</div>
      </div>
      <div class="rc" id="rc-recep" onclick="switchRole('recep',this)">
        <span class="rc-icon">🖥️</span>
        <div class="rc-name">Reception</div>
        <div class="rc-desc">Front Desk</div>
      </div>
    </div>

    <?php if ($error && ($_POST['panel_type']??'') !== 'patient'): ?>
    <div class="err">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Admin -->
    <div class="sp on" id="sp-admin">
      <div class="sp-title"><span>🛡️</span> Administrator Login</div>
      <form method="POST">
        <input type="hidden" name="panel_type" value="admin">
        <div class="fg"><label>Username</label><div class="iw"><span class="ii">👤</span><input type="text" name="username" placeholder="Admin username" required autocomplete="username"></div></div>
        <div class="fg"><label>Password</label><div class="iw"><span class="ii">🔒</span><input type="password" name="password" id="adp" placeholder="Password" required><button type="button" class="eye" onclick="ey('adp',this)">👁</button></div></div>
        <button type="submit" class="btn">Sign In as Admin →</button>
      </form>
    </div>

    <!-- Doctor -->
    <div class="sp" id="sp-doctor">
      <div class="sp-title"><span>🩺</span> Doctor Login</div>
      <form method="POST">
        <input type="hidden" name="panel_type" value="doctor">
        <div class="fg"><label>Doctor Username</label><div class="iw"><span class="ii">🩺</span><input type="text" name="username" placeholder="Enter username" required autocomplete="username"></div></div>
        <div class="fg"><label>Password</label><div class="iw"><span class="ii">🔒</span><input type="password" name="password" id="dop" placeholder="Password" required><button type="button" class="eye" onclick="ey('dop',this)">👁</button></div></div>
        <button type="submit" class="btn">Sign In as Doctor →</button>
      </form>
    </div>

    <!-- Reception -->
    <div class="sp" id="sp-recep">
      <div class="sp-title"><span>🖥️</span> Receptionist Login</div>
      <form method="POST">
        <input type="hidden" name="panel_type" value="recep">
        <div class="fg"><label>Username</label><div class="iw"><span class="ii">🖥️</span><input type="text" name="username" placeholder="Reception username" required autocomplete="username"></div></div>
        <div class="fg"><label>Password</label><div class="iw"><span class="ii">🔒</span><input type="password" name="password" id="rep" placeholder="Password" required><button type="button" class="eye" onclick="ey('rep',this)">👁</button></div></div>
        <button type="submit" class="btn">Sign In as Receptionist →</button>
      </form>
    </div>

    <!-- Live Status -->
    <div class="status-bar">
      <div class="st-header">
        <div class="st-label">🏥 Live Hospital Status</div>
        <div class="st-live-badge"><span class="st-live-dot"></span> Live</div>
      </div>
      <div class="st-grid">
        <div class="st-row">
          <div class="st-dot-wrap" style="background:rgba(16,185,129,.12)">
            <span class="st-dot" style="background:#10b981;box-shadow:0 0 7px #10b98188"></span>
          </div>
          <div class="st-info">
            <div class="st-count">3</div>
            <div class="st-desc">OPD Patients Waiting</div>
          </div>
          <span style="font-size:18px">🧑‍⚕️</span>
        </div>
        <div class="st-row">
          <div class="st-dot-wrap" style="background:rgba(245,158,11,.12)">
            <span class="st-dot" style="background:#f59e0b;box-shadow:0 0 7px #f59e0b88"></span>
          </div>
          <div class="st-info">
            <div class="st-count">2</div>
            <div class="st-desc">Emergency Alerts Active</div>
          </div>
          <span style="font-size:18px">🚨</span>
        </div>
        <div class="st-row">
          <div class="st-dot-wrap" style="background:rgba(6,182,212,.12)">
            <span class="st-dot" style="background:#06b6d4;box-shadow:0 0 7px #06b6d488"></span>
          </div>
          <div class="st-info">
            <div class="st-count">5</div>
            <div class="st-desc">Lab Reports Ready</div>
          </div>
          <span style="font-size:18px">🧪</span>
        </div>
      </div>
    </div>

  </div>

</div>

<script>
var theme = localStorage.getItem('gh_theme')||'dark';
document.documentElement.setAttribute('data-theme',theme);
document.getElementById('themeBtn').textContent = theme==='dark'?'☀️ Light':'🌙 Dark';
function toggleTheme(){
  theme=theme==='dark'?'light':'dark';
  document.documentElement.setAttribute('data-theme',theme);
  localStorage.setItem('gh_theme',theme);
  document.getElementById('themeBtn').textContent=theme==='dark'?'☀️ Light':'🌙 Dark';
}

function switchMode(m){
  document.getElementById('sec-li').classList.toggle('on',m==='login');
  document.getElementById('sec-rg').classList.toggle('on',m==='register');
  document.getElementById('btn-li').classList.toggle('on',m==='login');
  document.getElementById('btn-rg').classList.toggle('on',m==='register');
}

function switchRole(role,el){
  document.querySelectorAll('.rc').forEach(c=>c.classList.remove('on'));
  document.querySelectorAll('.sp').forEach(p=>p.classList.remove('on'));
  el.classList.add('on');
  document.getElementById('sp-'+role).classList.add('on');
}

function ey(id,btn){
  var i=document.getElementById(id);
  i.type=i.type==='password'?'text':'password';
  btn.textContent=i.type==='password'?'👁':'🙈';
}

<?php if($error && isset($_POST['panel_type'])): ?>
(function(){
  var pt='<?= htmlspecialchars($_POST['panel_type']) ?>';
  if(pt!=='patient'){
    var map={admin:'admin',doctor:'doctor',recep:'recep'};
    var r=map[pt]||'admin';
    document.querySelectorAll('.rc').forEach(c=>c.classList.remove('on'));
    document.querySelectorAll('.sp').forEach(p=>p.classList.remove('on'));
    var rc=document.getElementById('rc-'+r);
    if(rc)rc.classList.add('on');
    var sp=document.getElementById('sp-'+r);
    if(sp)sp.classList.add('on');
  }
})();
<?php endif; ?>
</script>
</body>
</html>
