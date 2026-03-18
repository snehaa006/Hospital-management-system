<?php
require_once '../../includes/auth.php';
requireLogin('doctor');
require_once '../../includes/functions.php';

$doctor_id  = $_SESSION['user_id'];
$admissions = getAdmissionsByDoctor($doctor_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admitted Patients — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_doctor.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Admitted Patients</div>
        <div class="topbar-subtitle"><?= count($admissions) ?> currently under my care</div>
      </div>
    </div>
    <div class="page-content">
      <div class="card">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>#</th><th>Patient</th><th>Room</th><th>Admitted On</th><th>Days</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($admissions as $a):
                $days = max(1,(int)((time()-strtotime($a['admission_date']))/86400));
              ?>
              <tr>
                <td><?= $a['admission_id'] ?></td>
                <td><strong><?= htmlspecialchars($a['patient_name']) ?></strong></td>
                <td><?= $a['room_type'] ? htmlspecialchars($a['room_type']) : '<span class="text-muted">Not assigned</span>' ?></td>
                <td><?= date('d M Y', strtotime($a['admission_date'])) ?></td>
                <td><span class="badge badge-amber"><?= $days ?> day<?= $days>1?'s':'' ?></span></td>
                <td>
                  <a href="records.php?admission_id=<?= $a['admission_id'] ?>" class="btn btn-primary btn-sm">📝 Medical Record</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$admissions): ?>
              <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted)">No admitted patients</td></tr>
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
