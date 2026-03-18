<?php
// includes/sidebar_admin.php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-wrap">
      <div class="logo-mark">🏥</div>
      <div>
        <h2>MediCare HMS</h2>
        <p>Hospital Management</p>
      </div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="/pages/admin/dashboard.php" class="nav-item <?= $current==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon">📊</span> Dashboard
    </a>

    <div class="nav-section-label">Hospital</div>
    <a href="/pages/admin/hospitals.php" class="nav-item <?= $current==='hospitals.php'?'active':'' ?>">
      <span class="nav-icon">🏥</span> Hospitals
    </a>
    <a href="/pages/admin/departments.php" class="nav-item <?= $current==='departments.php'?'active':'' ?>">
      <span class="nav-icon">🏢</span> Departments
    </a>
    <a href="/pages/admin/staff.php" class="nav-item <?= $current==='staff.php'?'active':'' ?>">
      <span class="nav-icon">👨‍⚕️</span> Staff & Doctors
    </a>
    <a href="/pages/admin/rooms.php" class="nav-item <?= $current==='rooms.php'?'active':'' ?>">
      <span class="nav-icon">🛏️</span> Rooms
    </a>
    <a href="/pages/admin/medications.php" class="nav-item <?= $current==='medications.php'?'active':'' ?>">
      <span class="nav-icon">💊</span> Medications
    </a>

    <div class="nav-section-label">Patients</div>
    <a href="/pages/admin/patients.php" class="nav-item <?= $current==='patients.php'?'active':'' ?>">
      <span class="nav-icon">👤</span> Patients
    </a>
    <a href="/pages/admin/appointments.php" class="nav-item <?= $current==='appointments.php'?'active':'' ?>">
      <span class="nav-icon">📅</span> Appointments
    </a>
    <a href="/pages/admin/admissions.php" class="nav-item <?= $current==='admissions.php'?'active':'' ?>">
      <span class="nav-icon">🏥</span> Admissions
    </a>

    <div class="nav-section-label">Finance</div>
    <a href="/pages/admin/billing.php" class="nav-item <?= $current==='billing.php'?'active':'' ?>">
      <span class="nav-icon">💰</span> Billing
    </a>
    <a href="/pages/admin/payments.php" class="nav-item <?= $current==='payments.php'?'active':'' ?>">
      <span class="nav-icon">💳</span> Payments
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role">Administrator</div>
      </div>
    </div>
    <a href="/logout.php" class="btn btn-secondary btn-block btn-sm">← Logout</a>
  </div>
</aside>
