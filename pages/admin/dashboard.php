<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$stats   = getDashboardStats();
$revenue = getMonthlyRevenue();
$appts   = getAllAppointments();
$appts   = array_slice($appts, 0, 8);
$rooms   = getAllRooms();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Admin Dashboard</div>
        <div class="topbar-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?> · <?= date('D, d M Y') ?></div>
      </div>
      <div class="topbar-actions">
        <a href="patients.php" class="btn btn-secondary btn-sm">👤 Add Patient</a>
        <a href="admissions.php" class="btn btn-primary btn-sm">+ Admit Patient</a>
      </div>
    </div>

    <div class="page-content">
      <!-- STATS -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon cyan">👤</div>
          <div class="stat-value"><?= $stats['total_patients'] ?></div>
          <div class="stat-label">Total Patients</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue">👨‍⚕️</div>
          <div class="stat-value"><?= $stats['total_doctors'] ?></div>
          <div class="stat-label">Total Doctors</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">🏥</div>
          <div class="stat-value"><?= $stats['active_admissions'] ?></div>
          <div class="stat-label">Active Admissions</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">📅</div>
          <div class="stat-value"><?= $stats['today_appointments'] ?></div>
          <div class="stat-label">Today's Appointments</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple">🛏️</div>
          <div class="stat-value"><?= $stats['available_rooms'] ?></div>
          <div class="stat-label">Available Rooms</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">💰</div>
          <div class="stat-value">₹<?= number_format($stats['total_revenue']) ?></div>
          <div class="stat-label">Total Revenue</div>
        </div>
      </div>

      <!-- CHARTS + ROOMS -->
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px">
        <div class="card">
          <div class="card-header">
            <div class="card-title">📈 Monthly Revenue (Last 6 Months)</div>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="revenueChart"></canvas>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-header">
            <div class="card-title">🛏️ Room Status</div>
          </div>
          <div class="card-body">
            <div class="chart-container">
              <canvas id="roomChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- RECENT APPOINTMENTS -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">📅 Recent Appointments</div>
          <a href="appointments.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>#</th>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Date & Time</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($appts as $a): ?>
              <tr>
                <td><?= $a['appointment_id'] ?></td>
                <td><?= htmlspecialchars($a['patient_name']) ?></td>
                <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                <td><?= date('d M Y H:i', strtotime($a['appointment_time'])) ?></td>
                <td>
                  <?php
                  $cls = match($a['status']) {
                    'Scheduled'  => 'badge-cyan',
                    'Completed'  => 'badge-green',
                    'Cancelled'  => 'badge-red',
                    default      => 'badge-gray'
                  };
                  ?>
                  <span class="badge <?= $cls ?>"><?= $a['status'] ?></span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$appts): ?>
              <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:32px">No appointments yet</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
// Revenue chart
const revData = <?= json_encode(array_values($revenue)) ?>;
drawBarChart('revenueChart',
  revData.map(r => r.month),
  revData.map(r => parseFloat(r.revenue)),
  'Revenue (₹)'
);

// Room chart
const rooms = <?= json_encode($rooms) ?>;
const avail    = rooms.filter(r => r.status === 'Available').length;
const occupied = rooms.filter(r => r.status === 'Occupied').length;
const maint    = rooms.filter(r => r.status === 'Maintenance').length;
drawDoughnutChart('roomChart',
  ['Available', 'Occupied', 'Maintenance'],
  [avail, occupied, maint]
);
</script>
</body>
</html>
