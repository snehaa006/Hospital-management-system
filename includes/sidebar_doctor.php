<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-wrap">
      <div class="logo-mark">🏥</div>
      <div>
        <h2>MediCare HMS</h2>
        <p>Doctor Portal</p>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="/pages/doctor/dashboard.php" class="nav-item <?= $current==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon">📊</span> Dashboard
    </a>

    <div class="nav-section-label">Clinical</div>
    <a href="/pages/doctor/appointments.php" class="nav-item <?= $current==='appointments.php'?'active':'' ?>">
      <span class="nav-icon">📅</span> My Appointments
    </a>
    <a href="/pages/doctor/patients.php" class="nav-item <?= $current==='patients.php'?'active':'' ?>">
      <span class="nav-icon">🏥</span> Admitted Patients
    </a>
    <a href="/pages/doctor/records.php" class="nav-item <?= $current==='records.php'?'active':'' ?>">
      <span class="nav-icon">📝</span> Medical Records
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role">Doctor</div>
      </div>
    </div>
    <a href="/logout.php" class="btn btn-secondary btn-block btn-sm">← Logout</a>
  </div>
</aside>
