<?php
require_once '../../includes/auth.php';
requireLogin('patient');
require_once '../../includes/functions.php';

$db = getDB();
$patient_id = $_SESSION['user_id'];
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    // Check double booking
    $chk = $db->prepare("SELECT COUNT(*) c FROM Appointments WHERE doctor_id=? AND appointment_time=? AND status='Scheduled'");
    $chk->bind_param('is', $_POST['doctor_id'], $_POST['appointment_time']);
    $chk->execute();
    $count = $chk->get_result()->fetch_assoc()['c'];
    if ($count > 0) {
        $err = 'This doctor already has an appointment at the selected time. Please choose a different slot.';
    } else {
        $stmt = $db->prepare("INSERT INTO Appointments (patient_id,doctor_id,appointment_time,status) VALUES (?,?,?,'Scheduled')");
        $stmt->bind_param('iis', $patient_id, $_POST['doctor_id'], $_POST['appointment_time']);
        $stmt->execute() ? $msg='Appointment booked successfully!' : $err=$db->error;
    }
}

$doctors     = getAllDoctors();
$departments = getAllDepartments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Appointment — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_patient.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Book Appointment</div>
        <div class="topbar-subtitle">Schedule an OPD consultation</div>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?> <a href="appointments.php">View your appointments →</a></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start">
        <!-- Booking Form -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">📅 New Appointment</div>
          </div>
          <div class="card-body">
            <form method="POST">
              <div class="form-group">
                <label class="form-label">Filter by Department</label>
                <select id="deptFilter" class="form-control" onchange="filterDoctors()">
                  <option value="">All Departments</option>
                  <?php foreach($departments as $d): ?>
                  <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Select Doctor *</label>
                <select name="doctor_id" id="doctorSelect" class="form-control" required>
                  <option value="">Choose a doctor</option>
                  <?php foreach($doctors as $d): ?>
                  <option value="<?= $d['doctor_id'] ?>" data-dept="<?= htmlspecialchars($d['dept_name']) ?>">
                    Dr. <?= htmlspecialchars($d['name']) ?> — <?= htmlspecialchars($d['specialization']) ?> (<?= htmlspecialchars($d['dept_name']) ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Preferred Date & Time *</label>
                <input type="datetime-local" name="appointment_time" class="form-control" required min="<?= date('Y-m-d\TH:i') ?>">
              </div>
              <button type="submit" class="btn btn-primary btn-block btn-lg">Confirm Booking</button>
            </form>
          </div>
        </div>

        <!-- Doctors list -->
        <div>
          <div class="section-title mb-4">👨‍⚕️ Available Doctors</div>
          <div id="doctorCards" style="display:flex;flex-direction:column;gap:12px">
            <?php foreach($doctors as $d): ?>
            <div class="card doctor-card" data-dept="<?= htmlspecialchars($d['dept_name']) ?>" style="padding:16px;cursor:pointer;transition:border-color .2s" onclick="selectDoctor(<?= $d['doctor_id'] ?>)">
              <div style="display:flex;align-items:center;gap:12px">
                <div class="user-avatar" style="width:44px;height:44px;font-size:16px"><?= strtoupper(substr($d['name'],0,1)) ?></div>
                <div style="flex:1">
                  <div style="font-weight:700">Dr. <?= htmlspecialchars($d['name']) ?></div>
                  <div style="font-size:13px;color:var(--text-muted)"><?= htmlspecialchars($d['specialization']) ?></div>
                  <div style="font-size:12px;color:var(--primary)"><?= htmlspecialchars($d['dept_name']) ?></div>
                </div>
                <div style="font-size:12px;color:var(--text-muted)">📞 <?= htmlspecialchars($d['phone']) ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
function filterDoctors() {
  const dept = document.getElementById('deptFilter').value.toLowerCase();
  document.querySelectorAll('.doctor-card').forEach(card => {
    card.style.display = !dept || card.dataset.dept.toLowerCase().includes(dept) ? '' : 'none';
  });
  document.querySelectorAll('#doctorSelect option').forEach(opt => {
    if (!opt.value) return;
    opt.style.display = !dept || opt.dataset.dept.toLowerCase().includes(dept) ? '' : 'none';
  });
}

function selectDoctor(id) {
  document.getElementById('doctorSelect').value = id;
  document.querySelectorAll('.doctor-card').forEach(c => c.style.borderColor = '');
  event.currentTarget.style.borderColor = 'var(--primary)';
}
</script>
</body>
</html>
