<?php
require_once '../../includes/auth.php';
requireLogin('patient');
require_once '../../includes/functions.php';

$patient_id   = $_SESSION['user_id'];
$appointments = getAppointmentsByPatient($patient_id);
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
  <?php include '../../includes/sidebar_patient.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">My Appointments</div>
        <div class="topbar-subtitle"><?= count($appointments) ?> total appointments</div>
      </div>
      <div class="topbar-actions">
        <a href="book_appointment.php" class="btn btn-primary btn-sm">+ Book New</a>
      </div>
    </div>
    <div class="page-content">
      <div class="card">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>#</th><th>Doctor</th><th>Department</th><th>Date & Time</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach($appointments as $a): ?>
              <tr>
                <td><?= $a['appointment_id'] ?></td>
                <td><strong>Dr. <?= htmlspecialchars($a['doctor_name']) ?></strong></td>
                <td><?= htmlspecialchars($a['specialization']) ?></td>
                <td><?= date('d M Y H:i', strtotime($a['appointment_time'])) ?></td>
                <td>
                  <?php $cls = match($a['status']) { 'Scheduled'=>'badge-cyan','Completed'=>'badge-green','Cancelled'=>'badge-red',default=>'badge-gray' }; ?>
                  <span class="badge <?= $cls ?>"><?= $a['status'] ?></span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$appointments): ?>
              <tr><td colspan="5" style="text-align:center;padding:32px;color:var(--text-muted)">
                No appointments yet. <a href="book_appointment.php">Book your first appointment →</a>
              </td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
