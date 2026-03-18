<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

// ADD STAFF/DOCTOR
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
    $db->begin_transaction();
    try {
        $stmt = $db->prepare("INSERT INTO Staff (hospital_id,name,role,phone,salary) VALUES (?,?,?,?,?)");
        $stmt->bind_param('isssd', $_POST['hospital_id'], $_POST['name'], $_POST['role'], $_POST['phone'], $_POST['salary']);
        $stmt->execute();
        $staff_id = $db->insert_id;

        if ($_POST['role'] === 'Doctor') {
            $stmt2 = $db->prepare("INSERT INTO Doctors (doctor_id,department_id,specialization) VALUES (?,?,?)");
            $stmt2->bind_param('iis', $staff_id, $_POST['department_id'], $_POST['specialization']);
            $stmt2->execute();
        }
        $db->commit();
        $msg = 'Staff member added successfully.';
    } catch (Exception $e) {
        $db->rollback();
        $err = $e->getMessage();
    }
}

$staff       = getAllStaff();
$doctors     = getAllDoctors();
$hospitals   = getAllHospitals();
$departments = getAllDepartments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Staff & Doctors — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Staff & Doctors</div>
        <div class="topbar-subtitle"><?= count($staff) ?> total staff members</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Staff</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <!-- DOCTORS GRID -->
      <div class="section-header mb-4">
        <div class="section-title">👨‍⚕️ Doctors (<?= count($doctors) ?>)</div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:16px;margin-bottom:28px">
        <?php foreach($doctors as $d): ?>
        <div class="card" style="padding:20px">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
            <div class="user-avatar" style="width:44px;height:44px;font-size:16px"><?= strtoupper(substr($d['name'],0,1)) ?></div>
            <div>
              <div style="font-weight:700;font-size:14px"><?= htmlspecialchars($d['name']) ?></div>
              <div style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($d['specialization']) ?></div>
            </div>
          </div>
          <div style="font-size:12.5px;color:var(--text-muted)">🏢 <?= htmlspecialchars($d['dept_name']) ?></div>
          <div style="font-size:12.5px;color:var(--text-muted)">📞 <?= htmlspecialchars($d['phone']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if(!$doctors): ?><p class="text-muted">No doctors added yet.</p><?php endif; ?>
      </div>

      <!-- ALL STAFF TABLE -->
      <div class="section-header">
        <div class="section-title">👥 All Staff</div>
      </div>
      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Name</th><th>Role</th><th>Hospital</th><th>Phone</th><th>Salary</th></tr></thead>
            <tbody>
              <?php foreach($staff as $s): ?>
              <tr>
                <td><?= $s['staff_id'] ?></td>
                <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                <td>
                  <?php $cls = match($s['role']) { 'Doctor'=>'badge-cyan','Nurse'=>'badge-green','Admin'=>'badge-blue',default=>'badge-gray' }; ?>
                  <span class="badge <?= $cls ?>"><?= $s['role'] ?></span>
                </td>
                <td><?= htmlspecialchars($s['hospital_name']) ?></td>
                <td><?= htmlspecialchars($s['phone']) ?></td>
                <td>₹<?= number_format($s['salary'],0) ?></td>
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
      <div class="modal-title">👤 Add Staff Member</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Role *</label>
          <select name="role" class="form-control" required onchange="toggleDoctorFields(this.value)">
            <option value="">Select role</option>
            <option>Doctor</option><option>Nurse</option><option>Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Hospital *</label>
          <select name="hospital_id" class="form-control" required>
            <option value="">Select hospital</option>
            <?php foreach($hospitals as $h): ?>
            <option value="<?= $h['hospital_id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div id="doctorFields" style="display:none">
        <div class="form-group">
          <label class="form-label">Department</label>
          <select name="department_id" class="form-control">
            <option value="">Select department</option>
            <?php foreach($departments as $d): ?>
            <option value="<?= $d['department_id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Specialization</label>
          <input type="text" name="specialization" class="form-control" placeholder="e.g. Cardiologist">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Salary (₹)</label>
          <input type="number" name="salary" class="form-control" min="0">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add Staff</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
initTableSearch('s','t');
function toggleDoctorFields(role) {
  document.getElementById('doctorFields').style.display = role==='Doctor' ? 'block' : 'none';
}
</script>
</body>
</html>
