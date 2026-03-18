<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-wrap">
      <div class="logo-mark">🏥</div>
      <div>
        <h2>MediCare HMS</h2>
        <p>Patient Portal</p>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="/pages/patient/dashboard.php" class="nav-item <?= $current==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon">📊</span> My Dashboard
    </a>

    <div class="nav-section-label">Services</div>
    <a href="/pages/patient/book_appointment.php" class="nav-item <?= $current==='book_appointment.php'?'active':'' ?>">
      <span class="nav-icon">📅</span> Book Appointment
    </a>
    <a href="/pages/patient/appointments.php" class="nav-item <?= $current==='appointments.php'?'active':'' ?>">
      <span class="nav-icon">📋</span> My Appointments
    </a>
    <a href="/pages/patient/admissions.php" class="nav-item <?= $current==='admissions.php'?'active':'' ?>">
      <span class="nav-icon">🏥</span> My Admissions
    </a>
    <a href="/pages/patient/bills.php" class="nav-item <?= $current==='bills.php'?'active':'' ?>">
      <span class="nav-icon">💰</span> Bills & Payments
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role">Patient</div>
      </div>
    </div>
    <a href="/logout.php" class="btn btn-secondary btn-block btn-sm">← Logout</a>
  </div>
</aside>
