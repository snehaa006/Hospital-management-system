<?php
require_once '../../includes/auth.php';
requireLogin('patient');
require_once '../../includes/functions.php';

$patient_id  = $_SESSION['user_id'];
$patient     = getPatientById($patient_id);
$appointments = getAppointmentsByPatient($patient_id);
$admissions  = getAdmissionsByPatient($patient_id);
$bills       = getBillsByPatient($patient_id);

$active_appts  = array_filter($appointments, fn($a) => $a['status']==='Scheduled');
$active_admiss = array_filter($admissions,   fn($a) => $a['status']==='Admitted');
$pending_bills = array_filter($bills, function($b) use ($patient_id) {
    global $db;
    $paid = getDB()->query("SELECT COALESCE(SUM(amount),0) s FROM Payments WHERE bill_id={$b['bill_id']}")->fetch_assoc()['s'];
    return ($b['total_amount'] - $paid) > 0;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Patient Dashboard — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_patient.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Welcome, <?= htmlspecialchars($patient['name']) ?>!</div>
        <div class="topbar-subtitle">Your health dashboard · <?= date('l, d M Y') ?></div>
      </div>
      <div class="topbar-actions">
        <a href="book_appointment.php" class="btn btn-primary">+ Book Appointment</a>
      </div>
    </div>

    <div class="page-content">
      <!-- Profile Card -->
      <div class="card mb-6" style="padding:22px">
        <div style="display:flex;align-items:center;gap:18px">
          <div class="user-avatar" style="width:60px;height:60px;font-size:22px;background:linear-gradient(135deg,var(--primary),var(--accent))">
            <?= strtoupper(substr($patient['name'],0,1)) ?>
          </div>
          <div>
            <div style="font-family:var(--font-display);font-size:18px;font-weight:700"><?= htmlspecialchars($patient['name']) ?></div>
            <div style="color:var(--text-muted);font-size:13px">
              <?= $patient['age'] ?> yrs · <?= $patient['gender'] ?> · 📞 <?= htmlspecialchars($patient['phone']) ?>
            </div>
            <div style="color:var(--text-muted);font-size:13px">📍 <?= htmlspecialchars($patient['address']) ?></div>
          </div>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
        <div class="stat-card">
          <div class="stat-icon cyan">📅</div>
          <div class="stat-value"><?= count($active_appts) ?></div>
          <div class="stat-label">Upcoming Appointments</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">🏥</div>
          <div class="stat-value"><?= count($active_admiss) ?></div>
          <div class="stat-label">Active Admissions</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">📋</div>
          <div class="stat-value"><?= count($appointments) ?></div>
          <div class="stat-label">Total Visits</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red">💰</div>
          <div class="stat-value"><?= count($pending_bills) ?></div>
          <div class="stat-label">Pending Bills</div>
        </div>
      </div>

      <!-- Recent Appointments -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px">
        <div class="card">
          <div class="card-header">
            <div class="card-title">📅 Recent Appointments</div>
            <a href="appointments.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Doctor</th><th>Date</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach(array_slice($appointments,0,5) as $a): ?>
                <tr>
                  <td>
                    <strong>Dr. <?= htmlspecialchars($a['doctor_name']) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($a['specialization']) ?></small>
                  </td>
                  <td><?= date('d M Y', strtotime($a['appointment_time'])) ?></td>
                  <td>
                    <?php $cls = match($a['status']) { 'Scheduled'=>'badge-cyan','Completed'=>'badge-green','Cancelled'=>'badge-red',default=>'badge-gray' }; ?>
                    <span class="badge <?= $cls ?>"><?= $a['status'] ?></span>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$appointments): ?>
                <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted)">No appointments yet. <a href="book_appointment.php">Book one →</a></td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <div class="card-title">💰 Recent Bills</div>
            <a href="bills.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach(array_slice($bills,0,5) as $b):
                  $paid = getDB()->query("SELECT COALESCE(SUM(amount),0) s FROM Payments WHERE bill_id={$b['bill_id']}")->fetch_assoc()['s'];
                  $bal  = $b['total_amount'] - $paid;
                ?>
                <tr>
                  <td><?= date('d M Y', strtotime($b['bill_date'])) ?></td>
                  <td>₹<?= number_format($b['total_amount'],2) ?></td>
                  <td><span class="badge <?= $bal<=0 ? 'badge-green' : 'badge-amber' ?>"><?= $bal<=0 ? 'Paid' : 'Due ₹'.number_format($bal,2) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if(!$bills): ?>
                <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted)">No bills generated yet</td></tr>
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
