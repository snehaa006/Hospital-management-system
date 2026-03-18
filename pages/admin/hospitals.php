<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if ($_POST['action']==='add_hospital') {
        $stmt = $db->prepare("INSERT INTO Hospitals (name,address,phone) VALUES (?,?,?)");
        $stmt->bind_param('sss', $_POST['name'], $_POST['address'], $_POST['phone']);
        $stmt->execute() ? $msg='Hospital added.' : $err=$db->error;
    } elseif ($_POST['action']==='add_dept') {
        $stmt = $db->prepare("INSERT INTO Departments (hospital_id,name) VALUES (?,?)");
        $stmt->bind_param('is', $_POST['hospital_id'], $_POST['dept_name']);
        $stmt->execute() ? $msg='Department added.' : $err=$db->error;
    }
}

$hospitals   = getAllHospitals();
$departments = getAllDepartments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hospitals — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div><div class="topbar-title">Hospitals & Departments</div></div>
      <div class="topbar-actions">
        <button class="btn btn-secondary" onclick="openModal('addDeptModal')">+ Add Department</button>
        <button class="btn btn-primary" onclick="openModal('addHospModal')">+ Add Hospital</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px">
        <div>
          <div class="section-header"><div class="section-title">🏥 Hospitals</div></div>
          <div class="card">
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>#</th><th>Name</th><th>Phone</th></tr></thead>
                <tbody>
                  <?php foreach($hospitals as $h): ?>
                  <tr>
                    <td><?= $h['hospital_id'] ?></td>
                    <td><strong><?= htmlspecialchars($h['name']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($h['address']) ?></small></td>
                    <td><?= htmlspecialchars($h['phone']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if(!$hospitals): ?><tr><td colspan="3" style="text-align:center;padding:24px;color:var(--text-muted)">No hospitals yet</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div>
          <div class="section-header"><div class="section-title">🏢 Departments</div></div>
          <div class="card">
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>#</th><th>Dept Name</th><th>Hospital</th></tr></thead>
                <tbody>
                  <?php foreach($departments as $d): ?>
                  <tr>
                    <td><?= $d['department_id'] ?></td>
                    <td><strong><?= htmlspecialchars($d['name']) ?></strong></td>
                    <td><?= htmlspecialchars($d['hospital_name']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if(!$departments): ?><tr><td colspan="3" style="text-align:center;padding:24px;color:var(--text-muted)">No departments yet</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Hospital Modal -->
<div class="modal-overlay" id="addHospModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">🏥 Add Hospital</div>
      <button class="modal-close" onclick="closeModal('addHospModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_hospital">
      <div class="form-group"><label class="form-label">Hospital Name *</label><input type="text" name="name" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
      <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
      <button type="submit" class="btn btn-primary btn-block">Add Hospital</button>
    </form>
  </div>
</div>

<!-- Add Department Modal -->
<div class="modal-overlay" id="addDeptModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">🏢 Add Department</div>
      <button class="modal-close" onclick="closeModal('addDeptModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_dept">
      <div class="form-group">
        <label class="form-label">Hospital *</label>
        <select name="hospital_id" class="form-control" required>
          <option value="">Select hospital</option>
          <?php foreach($hospitals as $h): ?><option value="<?= $h['hospital_id'] ?>"><?= htmlspecialchars($h['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Department Name *</label><input type="text" name="dept_name" class="form-control" required placeholder="e.g. Cardiology"></div>
      <button type="submit" class="btn btn-primary btn-block">Add Department</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
</body>
</html>
