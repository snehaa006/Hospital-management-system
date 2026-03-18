<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
    $stmt = $db->prepare("INSERT INTO Medications (name,price) VALUES (?,?)");
    $stmt->bind_param('sd', $_POST['name'], $_POST['price']);
    $stmt->execute() ? $msg='Medication added.' : $err=$db->error;
}

if (isset($_GET['delete'])) {
    $db->query("DELETE FROM Medications WHERE medication_id=".(int)$_GET['delete']);
    $msg = 'Medication deleted.';
}

$meds = getAllMedications();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Medications — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Medications</div>
        <div class="topbar-subtitle"><?= count($meds) ?> medications in formulary</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Medication</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Medication Name</th><th>Price (₹)</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($meds as $m): ?>
              <tr>
                <td><?= $m['medication_id'] ?></td>
                <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
                <td>₹<?= number_format($m['price'],2) ?></td>
                <td>
                  <a href="?delete=<?= $m['medication_id'] ?>" class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete <?= htmlspecialchars($m['name']) ?>?')">🗑</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$meds): ?>
              <tr><td colspan="4" style="text-align:center;padding:28px;color:var(--text-muted)">No medications added yet</td></tr>
              <?php endif; ?>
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
      <div class="modal-title">💊 Add Medication</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Medication Name *</label>
        <input type="text" name="name" class="form-control" required placeholder="e.g. Paracetamol 500mg">
      </div>
      <div class="form-group">
        <label class="form-label">Price per Unit (₹) *</label>
        <input type="number" name="price" class="form-control" required step="0.01" min="0" placeholder="e.g. 15.50">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add Medication</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
