<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
    // Check double booking
    $chk = $db->prepare("SELECT COUNT(*) c FROM Appointments WHERE doctor_id=? AND appointment_time=? AND status='Scheduled'");
    $chk->bind_param('is', $_POST['doctor_id'], $_POST['appointment_time']);
    $chk->execute();
    $count = $chk->get_result()->fetch_assoc()['c'];
    if ($count > 0) {
        $err = 'Doctor already has an appointment at this time. Please choose a different slot.';
    } else {
        $stmt = $db->prepare("INSERT INTO Appointments (patient_id,doctor_id,appointment_time,status) VALUES (?,?,?,'Scheduled')");
        $stmt->bind_param('iis', $_POST['patient_id'], $_POST['doctor_id'], $_POST['appointment_time']);
        $stmt->execute() ? $msg='Appointment booked successfully.' : $err=$db->error;
    }
}

if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $s  = $db->real_escape_string($_GET['status']);
    $db->query("UPDATE Appointments SET status='$s' WHERE appointment_id=$id");
    $msg = "Appointment marked as {$_GET['status']}.";
}

$appointments = getAllAppointments();
$patients = getAllPatients();
$doctors  = getAllDoctors();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Appointments — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Appointments (OPD)</div>
        <div class="topbar-subtitle"><?= count($appointments) ?> total appointments</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Book Appointment</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Date & Time</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($appointments as $a): ?>
              <tr>
                <td><?= $a['appointment_id'] ?></td>
                <td><?= htmlspecialchars($a['patient_name']) ?></td>
                <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                <td><?= date('d M Y H:i', strtotime($a['appointment_time'])) ?></td>
                <td>
                  <?php $cls = match($a['status']) { 'Scheduled'=>'badge-cyan','Completed'=>'badge-green','Cancelled'=>'badge-red',default=>'badge-gray' }; ?>
                  <span class="badge <?= $cls ?>"><?= $a['status'] ?></span>
                </td>
                <td>
                  <?php if($a['status']==='Scheduled'): ?>
                  <a href="?id=<?= $a['appointment_id'] ?>&status=Completed" class="btn btn-success btn-sm">✓ Done</a>
                  <a href="?id=<?= $a['appointment_id'] ?>&status=Cancelled" class="btn btn-danger btn-sm">✕</a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">📅 Book Appointment</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Patient *</label>
        <select name="patient_id" class="form-control" required>
          <option value="">Select patient</option>
          <?php foreach($patients as $p): ?>
          <option value="<?= $p['patient_id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Doctor *</label>
        <select name="doctor_id" class="form-control" required>
          <option value="">Select doctor</option>
          <?php foreach($doctors as $d): ?>
          <option value="<?= $d['doctor_id'] ?>"><?= htmlspecialchars($d['name']) ?> — <?= htmlspecialchars($d['specialization']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Appointment Date & Time *</label>
        <input type="datetime-local" name="appointment_time" class="form-control" required min="<?= date('Y-m-d\TH:i') ?>">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Book Appointment</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
