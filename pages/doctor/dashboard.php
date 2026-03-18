<?php
require_once '../../includes/auth.php';
requireLogin('doctor');
require_once '../../includes/functions.php';

$doctor_id   = $_SESSION['user_id'];
$appointments = getAppointmentsByDoctor($doctor_id);
$admissions   = getAdmissionsByDoctor($doctor_id);
$today_appts  = array_filter($appointments, fn($a) => date('Y-m-d', strtotime($a['appointment_time'])) === date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Doctor Dashboard — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_doctor.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Doctor Dashboard</div>
        <div class="topbar-subtitle">Dr. <?= htmlspecialchars($_SESSION['name']) ?> · <?= date('l, d M Y') ?></div>
      </div>
    </div>

    <div class="page-content">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon cyan">📅</div>
          <div class="stat-value"><?= count($today_appts) ?></div>
          <div class="stat-label">Today's Appointments</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">🏥</div>
          <div class="stat-value"><?= count($admissions) ?></div>
          <div class="stat-label">Admitted Patients</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">📋</div>
          <div class="stat-value"><?= count($appointments) ?></div>
          <div class="stat-label">Total Appointments</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px">
        <!-- Today's Appointments -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">📅 Today's Schedule</div>
            <a href="appointments.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Patient</th><th>Time</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach($today_appts as $a): ?>
                <tr>
                  <td>
                    <strong><?= htmlspecialchars($a['patient_name']) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($a['patient_phone']) ?></small>
                  </td>
                  <td><?= date('H:i', strtotime($a['appointment_time'])) ?></td>
                  <td><span class="badge badge-cyan"><?= $a['status'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$today_appts): ?>
                <tr><td colspan="3" style="text-align:center;padding:24px;color:var(--text-muted)">No appointments today</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Admitted Patients -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">🏥 My Admitted Patients</div>
            <a href="patients.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Patient</th><th>Room</th><th>Days</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach(array_slice($admissions,0,6) as $a):
                  $days = max(1,(int)((time()-strtotime($a['admission_date']))/86400));
                ?>
                <tr>
                  <td><strong><?= htmlspecialchars($a['patient_name']) ?></strong></td>
                  <td><?= $a['room_type'] ?? '—' ?></td>
                  <td><span class="badge badge-amber"><?= $days ?>d</span></td>
                  <td><a href="records.php?admission_id=<?= $a['admission_id'] ?>" class="btn btn-primary btn-sm">📝</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$admissions): ?>
                <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--text-muted)">No admitted patients</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
