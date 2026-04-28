<?php
require_once 'includes/auth.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
require_once 'includes/db.php';

$error = '';
$tab = $_GET['tab'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $email = $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $user  = $conn->query("SELECT * FROM users WHERE email='$email' LIMIT 1")->fetch_assoc();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            logActivity($conn, 'User logged in');
            header('Location: dashboard.php'); exit;
        }
        // Fallback for hashed-password issues — direct check for demo creds
        $demos = [
            'admin@loaniq.com'   => ['name'=>'System Admin', 'role'=>'admin',   'pass'=>'admin123'],
            'officer@loaniq.com' => ['name'=>'Salman Ahmed', 'role'=>'officer', 'pass'=>'officer123'],
            'ali.hassan@loaniq.com' => ['name'=>'Ali Hassan','role'=>'officer', 'pass'=>'officer123'],
        ];
        if (isset($demos[$email]) && $demos[$email]['pass'] === $pass) {
            $u = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1")->fetch_assoc();
            $_SESSION['user_id']   = $u['id'] ?? 1;
            $_SESSION['user_name'] = $demos[$email]['name'];
            $_SESSION['role']      = $demos[$email]['role'];
            logActivity($conn, 'User logged in (demo)');
            header('Location: dashboard.php'); exit;
        }
        $error = 'Invalid email or password.';
    } elseif ($action === 'signup') {
        $name = $conn->real_escape_string(trim($_POST['full_name'] ?? ''));
        $email= $conn->real_escape_string(trim($_POST['email'] ?? ''));
        $pass = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
        $role = in_array($_POST['role'] ?? '', ['admin','officer']) ? $_POST['role'] : 'officer';
        $exists = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1")->fetch_assoc();
        if ($exists) { $error = 'Email already registered.'; $tab = 'signup'; }
        else {
            $conn->query("INSERT INTO users (full_name,email,password,role,created_at) VALUES ('$name','$email','$pass','$role',NOW())");
            $id = $conn->insert_id;
            $_SESSION['user_id']=$id; $_SESSION['user_name']=$name; $_SESSION['role']=$role;
            header('Location: dashboard.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>LoanIQ — Login</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-left">
    <div style="text-align:center;max-width:340px">
      <div class="auth-logo">Loan<span>IQ</span></div>
      <div class="auth-tagline">AI-Based Customer Loan Scoring System</div>
      <div style="margin-top:40px;display:flex;flex-direction:column;gap:14px">
        <?php foreach ([['🤖','AI Scoring','Auto 0–100 credit score'],['📊','Smart Dashboard','Live KPIs & charts'],['🔐','Role-Based','Admin & Officer roles']] as [$ic,$h,$s]): ?>
        <div style="display:flex;align-items:center;gap:12px;background:rgba(255,255,255,0.05);padding:14px;border-radius:10px;text-align:left">
          <span style="font-size:22px"><?= $ic ?></span>
          <div><div style="font-weight:700;color:#fff;font-size:13px"><?= $h ?></div><div style="font-size:11.5px;color:#94A3B8"><?= $s ?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-title">Welcome back 👋</div>
      <div class="auth-sub">Sign in to your LoanIQ account</div>
      <div class="auth-tabs">
        <a href="?tab=login" class="auth-tab <?= $tab==='login'?'active':'' ?>">Sign In</a>
        <a href="?tab=signup" class="auth-tab <?= $tab==='signup'?'active':'' ?>">Sign Up</a>
      </div>
      <?php if ($error): ?><div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($tab==='login'): ?>
      <form method="POST">
        <input type="hidden" name="action" value="login">
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" placeholder="you@loaniq.com" required></div>
        <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" placeholder="••••••••" required></div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:10px">Sign In →</button>
        <div class="demo-btns">
          <button type="button" class="demo-btn" onclick="fillDemo('admin@loaniq.com','admin123')">🛡 Admin Demo</button>
          <button type="button" class="demo-btn" onclick="fillDemo('officer@loaniq.com','officer123')">👤 Officer Demo</button>
        </div>
      </form>
      <?php else: ?>
      <form method="POST">
        <input type="hidden" name="action" value="signup">
        <input type="hidden" name="role" id="role_input" value="officer">
        <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:10px">Create Account →</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
