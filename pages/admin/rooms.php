<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
    $stmt = $db->prepare("INSERT INTO Rooms (hospital_id,room_type,cost_per_day,status) VALUES (?,?,?,'Available')");
    $stmt->bind_param('isd', $_POST['hospital_id'], $_POST['room_type'], $_POST['cost_per_day']);
    $stmt->execute() ? $msg='Room added.' : $err=$db->error;
}

if (isset($_GET['delete'])) {
    $db->query("DELETE FROM Rooms WHERE room_id=".(int)$_GET['delete']);
    $msg = 'Room deleted.';
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $r = $db->query("SELECT status FROM Rooms WHERE room_id=$id")->fetch_assoc();
    $ns = $r['status']==='Available' ? 'Maintenance' : 'Available';
    $db->query("UPDATE Rooms SET status='$ns' WHERE room_id=$id");
    $msg = "Room status set to $ns.";
}

$rooms = getAllRooms();
$hospitals = getAllHospitals();
$avail = count(array_filter($rooms, fn($r) => $r['status']==='Available'));
$occ   = count(array_filter($rooms, fn($r) => $r['status']==='Occupied'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rooms — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Room Management</div>
        <div class="topbar-subtitle"><?= $avail ?> available · <?= $occ ?> occupied</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
        <button class="btn btn-primary" onclick="openModal('addModal')">+ Add Room</button>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat-card">
          <div class="stat-icon green">✅</div>
          <div class="stat-value"><?= $avail ?></div>
          <div class="stat-label">Available</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber">🔴</div>
          <div class="stat-value"><?= $occ ?></div>
          <div class="stat-label">Occupied</div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red">🔧</div>
          <div class="stat-value"><?= count($rooms) - $avail - $occ ?></div>
          <div class="stat-label">Maintenance</div>
        </div>
      </div>

      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead><tr><th>#</th><th>Hospital</th><th>Type</th><th>Cost/Day</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($rooms as $r): ?>
              <tr>
                <td><?= $r['room_id'] ?></td>
                <td><?= htmlspecialchars($r['hospital_name']) ?></td>
                <td><?= htmlspecialchars($r['room_type']) ?></td>
                <td>₹<?= number_format($r['cost_per_day'],2) ?></td>
                <td>
                  <?php $cls = match($r['status']) { 'Available'=>'badge-green','Occupied'=>'badge-red','Maintenance'=>'badge-amber',default=>'badge-gray' }; ?>
                  <span class="badge <?= $cls ?>"><?= $r['status'] ?></span>
                </td>
                <td style="display:flex;gap:6px">
                  <?php if($r['status']!=='Occupied'): ?>
                  <a href="?toggle=<?= $r['room_id'] ?>" class="btn btn-secondary btn-sm">🔄 Toggle</a>
                  <a href="?delete=<?= $r['room_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Delete room?')">🗑</a>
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
      <div class="modal-title">🛏️ Add Room</div>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label class="form-label">Hospital *</label>
        <select name="hospital_id" class="form-control" required>
          <option value="">Select hospital</option>
          <?php foreach($hospitals as $h): ?>
          <option value="<?= $h['hospital_id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Room Type *</label>
        <select name="room_type" class="form-control" required>
          <option>General Ward</option>
          <option>Semi-Private</option>
          <option>Private</option>
          <option>ICU</option>
          <option>NICU</option>
          <option>Operation Theatre</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Cost Per Day (₹) *</label>
        <input type="number" name="cost_per_day" class="form-control" required min="0" step="50" placeholder="e.g. 2000">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add Room</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
