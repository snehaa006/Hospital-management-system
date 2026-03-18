<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

// ADMIT PATIENT
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='admit') {
    $stmt = $db->prepare("INSERT INTO Admissions (patient_id,doctor_id,admission_date,status) VALUES (?,?,NOW(),'Admitted')");
    $stmt->bind_param('ii', $_POST['patient_id'], $_POST['doctor_id']);
    if ($stmt->execute()) {
        $aid = $db->insert_id;
        // Assign room
        if (!empty($_POST['room_id'])) {
            $rm = (int)$_POST['room_id'];
            $rs = $db->prepare("INSERT INTO Room_Allocation (admission_id,room_id,start_date) VALUES (?,?,NOW())");
            $rs->bind_param('ii', $aid, $rm);
            $rs->execute();
            $db->query("UPDATE Rooms SET status='Occupied' WHERE room_id=$rm");
        }
        $msg = "Patient admitted successfully (ID: $aid).";
    } else { $err = $db->error; }
}

// DISCHARGE
if (isset($_GET['discharge'])) {
    $aid = (int)$_GET['discharge'];
    $db->query("UPDATE Admissions SET status='Discharged', discharge_date=NOW() WHERE admission_id=$aid");
    // Free room
    $ra = $db->query("SELECT room_id FROM Room_Allocation WHERE admission_id=$aid AND end_date IS NULL")->fetch_assoc();
    if ($ra) {
        $db->query("UPDATE Room_Allocation SET end_date=NOW() WHERE admission_id=$aid AND end_date IS NULL");
        $db->query("UPDATE Rooms SET status='Available' WHERE room_id={$ra['room_id']}");
    }
    $msg = 'Patient discharged and room freed.';
}

$admissions = getAllAdmissions();
$active     = getActiveAdmissions();
$patients   = getAllPatients();
$doctors    = getAllDoctors();
$rooms      = getAvailableRooms();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admissions — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">IPD Admissions</div>
        <div class="topbar-subtitle"><?= count($active) ?> currently admitted</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
        <button class="btn btn-primary" onclick="openModal('admitModal')">+ Admit Patient</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <!-- ACTIVE -->
      <div class="section-header">
        <div class="section-title">🏥 Currently Admitted</div>
      </div>
      <div class="card mb-6">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Room</th><th>Admitted</th><th>Days</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($active as $a): ?>
              <?php $days = (int)((time() - strtotime($a['admission_date'])) / 86400) + 1; ?>
              <tr>
                <td><?= $a['admission_id'] ?></td>
                <td><strong><?= htmlspecialchars($a['patient_name']) ?></strong></td>
                <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                <td><?= $a['room_type'] ? htmlspecialchars($a['room_type'])." (₹{$a['cost_per_day']}/day)" : '<span class="text-muted">Not Assigned</span>' ?></td>
                <td><?= date('d M Y', strtotime($a['admission_date'])) ?></td>
                <td><span class="badge badge-amber"><?= $days ?> days</span></td>
                <td style="display:flex;gap:6px;flex-wrap:wrap">
                  <a href="/pages/admin/billing.php?generate=<?= $a['admission_id'] ?>" class="btn btn-secondary btn-sm">💰 Bill</a>
                  <a href="?discharge=<?= $a['admission_id'] ?>" class="btn btn-warning btn-sm"
                     onclick="return confirmDelete('Discharge this patient?')">🚪 Discharge</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$active): ?>
              <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--text-muted)">No active admissions</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- HISTORY -->
      <div class="section-header">
        <div class="section-title">📋 All Admissions History</div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Admitted</th><th>Discharged</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach(array_slice($admissions,0,50) as $a): ?>
              <tr>
                <td><?= $a['admission_id'] ?></td>
                <td><?= htmlspecialchars($a['patient_name']) ?></td>
                <td><?= htmlspecialchars($a['doctor_name']) ?></td>
                <td><?= date('d M Y', strtotime($a['admission_date'])) ?></td>
                <td><?= $a['discharge_date'] ? date('d M Y', strtotime($a['discharge_date'])) : '—' ?></td>
                <td>
                  <span class="badge <?= $a['status']==='Admitted' ? 'badge-amber' : 'badge-green' ?>"><?= $a['status'] ?></span>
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

<div class="modal-overlay" id="admitModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">🏥 Admit Patient</div>
      <button class="modal-close" onclick="closeModal('admitModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="admit">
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
        <label class="form-label">Attending Doctor *</label>
        <select name="doctor_id" class="form-control" required>
          <option value="">Select doctor</option>
          <?php foreach($doctors as $d): ?>
          <option value="<?= $d['doctor_id'] ?>"><?= htmlspecialchars($d['name']) ?> — <?= htmlspecialchars($d['specialization']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Assign Room (optional)</label>
        <select name="room_id" class="form-control">
          <option value="">No room assignment yet</option>
          <?php foreach($rooms as $r): ?>
          <option value="<?= $r['room_id'] ?>"><?= htmlspecialchars($r['room_type']) ?> — ₹<?= $r['cost_per_day'] ?>/day (<?= htmlspecialchars($r['hospital_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Admit Patient</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
