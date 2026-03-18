<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

// ADD PATIENT
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
    $stmt = $db->prepare("INSERT INTO Patients (name,age,gender,phone,address) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sisss', $_POST['name'], $_POST['age'], $_POST['gender'], $_POST['phone'], $_POST['address']);
    $stmt->execute() ? $msg='Patient added successfully.' : $err=$db->error;
}

// DELETE PATIENT
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->query("DELETE FROM Patients WHERE patient_id=$id");
    $msg = 'Patient deleted.';
}

$patients = getAllPatients();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Patients — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Patients Management</div>
        <div class="topbar-subtitle"><?= count($patients) ?> total patients registered</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="searchInput" class="form-control" placeholder="🔍 Search patients..." style="width:220px">
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Patient</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div class="card">
        <div class="table-wrap">
          <table class="table" id="patientsTable">
            <thead>
              <tr><th>#</th><th>Name</th><th>Age</th><th>Gender</th><th>Phone</th><th>Address</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach($patients as $p): ?>
              <tr>
                <td><?= $p['patient_id'] ?></td>
                <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                <td><?= $p['age'] ?></td>
                <td><span class="badge badge-cyan"><?= $p['gender'] ?></span></td>
                <td><?= htmlspecialchars($p['phone']) ?></td>
                <td><?= htmlspecialchars(substr($p['address'],0,40)) ?>...</td>
                <td>
                  <a href="?delete=<?= $p['patient_id'] ?>" class="btn btn-danger btn-sm" 
                     onclick="return confirmDelete('Delete patient <?= htmlspecialchars($p['name']) ?>?')">🗑</a>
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

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">👤 Register New Patient</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="Patient full name">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Age *</label>
          <input type="number" name="age" class="form-control" required min="0" max="150">
        </div>
        <div class="form-group">
          <label class="form-label">Gender *</label>
          <select name="gender" class="form-control" required>
            <option value="">Select gender</option>
            <option>Male</option><option>Female</option><option>Other</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" placeholder="+91 XXXXX XXXXX">
      </div>
      <div class="form-group">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="2" placeholder="Full address"></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Register Patient</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('searchInput','patientsTable');</script>
</body>
</html>
