<?php
session_start();
require_once 'includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    header("Location: pages/{$role}/dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role  = $_POST['role'] ?? '';
    $uname = trim($_POST['username'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    $db    = getDB();

    if ($role === 'admin') {
        // Simple hardcoded admin for demo; in production store in a Users table
        if ($uname === 'admin' && $pass === 'admin123') {
            $_SESSION['user_id']   = 0;
            $_SESSION['role']      = 'admin';
            $_SESSION['name']      = 'Administrator';
            header('Location: pages/admin/dashboard.php');
            exit;
        } else {
            $error = 'Invalid admin credentials.';
        }
    } elseif ($role === 'doctor') {
        $stmt = $db->prepare("SELECT s.staff_id, s.name, s.role FROM Staff s WHERE s.name = ? AND s.role = 'Doctor'");
        $stmt->bind_param('s', $uname);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        // Demo: password is just 'doctor123' for all doctors
        if ($user && $pass === 'doctor123') {
            $_SESSION['user_id'] = $user['staff_id'];
            $_SESSION['role']    = 'doctor';
            $_SESSION['name']    = $user['name'];
            header('Location: pages/doctor/dashboard.php');
            exit;
        } else {
            $error = 'Invalid doctor credentials. (Password: doctor123)';
        }
    } elseif ($role === 'patient') {
        $stmt = $db->prepare("SELECT patient_id, name FROM Patients WHERE name = ?");
        $stmt->bind_param('s', $uname);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        // Demo: password is 'patient123' for all patients
        if ($user && $pass === 'patient123') {
            $_SESSION['user_id'] = $user['patient_id'];
            $_SESSION['role']    = 'patient';
            $_SESSION['name']    = $user['name'];
            header('Location: pages/patient/dashboard.php');
            exit;
        } else {
            $error = 'Invalid patient credentials. (Password: patient123)';
        }
    } else {
        $error = 'Please select a role.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HMS — Login</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .auth-tagline { 
    text-align:center; 
    color:rgba(255,255,255,.5); 
    font-size:12px;
    margin-top:8px;
  }
  .demo-box {
    margin-top:18px;
    padding:14px;
    background:rgba(8,145,178,.07);
    border:1px solid var(--border-dark);
    border-radius:var(--radius-sm);
    font-size:12.5px;
    color:var(--text-muted);
  }
  .demo-box strong { color:var(--primary); }
</style>
</head>
<body class="auth-body">
<div class="auth-card">
  <div class="auth-logo">
    <div class="logo-icon">🏥</div>
    <h1>MediCare HMS</h1>
    <p>Hospital Management System</p>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="form-group">
      <label class="form-label">Login As</label>
      <div class="role-tabs">
        <button type="button" class="role-tab <?= (!isset($_POST['role']) || $_POST['role']==='admin') ? 'active':'' ?>" onclick="setRole('admin')">🛡 Admin</button>
        <button type="button" class="role-tab <?= isset($_POST['role']) && $_POST['role']==='doctor' ? 'active':'' ?>" onclick="setRole('doctor')">👨‍⚕️ Doctor</button>
        <button type="button" class="role-tab <?= isset($_POST['role']) && $_POST['role']==='patient' ? 'active':'' ?>" onclick="setRole('patient')">👤 Patient</button>
      </div>
      <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($_POST['role'] ?? 'admin') ?>">
    </div>

    <div class="form-group">
      <label class="form-label">Username / Name</label>
      <input type="text" name="username" class="form-control" 
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
             placeholder="Enter your name or username" required>
    </div>

    <div class="form-group">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" 
             placeholder="Enter password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
      Sign In →
    </button>
  </form>

  <div class="demo-box">
    <strong>Demo Credentials:</strong><br>
    Admin: <strong>admin</strong> / <strong>admin123</strong><br>
    Doctor: <strong>[Doctor Name]</strong> / <strong>doctor123</strong><br>
    Patient: <strong>[Patient Name]</strong> / <strong>patient123</strong>
  </div>
</div>

<script>
function setRole(role) {
  document.getElementById('roleInput').value = role;
  document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
  event.target.classList.add('active');
}
</script>
</body>
</html>
