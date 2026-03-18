<?php
require_once '../../includes/auth.php';
requireLogin('doctor');
require_once '../../includes/functions.php';

$db = getDB();
$doctor_id = $_SESSION['user_id'];
$msg = '';

if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s  = $db->real_escape_string($_GET['status']);
    $db->query("UPDATE Appointments SET status='$s' WHERE appointment_id=$id AND doctor_id=$doctor_id");
    $msg = "Appointment marked as $s.";
}

$appointments = getAppointmentsByDoctor($doctor_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Appointments — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_doctor.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">My Appointments</div>
        <div class="topbar-subtitle"><?= count($appointments) ?> total</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Patient</th><th>Phone</th><th>Date & Time</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($appointments as $a): ?>
              <tr>
                <td><?= $a['appointment_id'] ?></td>
                <td><strong><?= htmlspecialchars($a['patient_name']) ?></strong></td>
                <td><?= htmlspecialchars($a['patient_phone']) ?></td>
                <td><?= date('d M Y H:i', strtotime($a['appointment_time'])) ?></td>
                <td>
                  <?php $cls = match($a['status']) { 'Scheduled'=>'badge-cyan','Completed'=>'badge-green','Cancelled'=>'badge-red',default=>'badge-gray' }; ?>
                  <span class="badge <?= $cls ?>"><?= $a['status'] ?></span>
                </td>
                <td>
                  <?php if($a['status']==='Scheduled'): ?>
                  <a href="?id=<?= $a['appointment_id'] ?>&status=Completed" class="btn btn-success btn-sm">✓ Complete</a>
                  <a href="?id=<?= $a['appointment_id'] ?>&status=Cancelled" class="btn btn-danger btn-sm">✕</a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$appointments): ?>
              <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted)">No appointments assigned</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
