<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();
$msg = $err = '';

// AUTO-GENERATE BILL for an admission
if (isset($_GET['generate'])) {
    $aid = (int)$_GET['generate'];
    // Check if bill exists
    $existing = getBillByAdmission($aid);
    if (!$existing) {
        // Get admission details
        $adm = $db->query("SELECT ad.*, ra.start_date, ra.end_date, r.cost_per_day
            FROM Admissions ad
            LEFT JOIN Room_Allocation ra ON ad.admission_id = ra.admission_id AND ra.end_date IS NULL
            LEFT JOIN Rooms r ON ra.room_id = r.room_id
            WHERE ad.admission_id = $aid")->fetch_assoc();

        $room_cost = 0;
        if ($adm && $adm['cost_per_day']) {
            $start = new DateTime($adm['admission_date']);
            $end   = new DateTime();
            $days  = max(1, $start->diff($end)->days);
            $room_cost = $days * $adm['cost_per_day'];
        }

        // Medication costs
        $med_cost = 0;
        $mr = getMedicalRecordByAdmission($aid);
        if ($mr) {
            $prescriptions = getPrescriptionsByRecord($mr['record_id']);
            foreach ($prescriptions as $pr) $med_cost += (float)$pr['price'];
        }

        $total = $room_cost + $med_cost;
        $stmt = $db->prepare("INSERT INTO Billing (admission_id, total_amount, bill_date) VALUES (?,?,NOW())");
        $stmt->bind_param('id', $aid, $total);
        $stmt->execute() ? $msg = "Bill generated: ₹$total (Room: ₹$room_cost + Meds: ₹$med_cost)" : $err = $db->error;
    } else {
        $msg = "Bill already exists for this admission.";
    }
}

// RECORD PAYMENT
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='pay') {
    $stmt = $db->prepare("INSERT INTO Payments (bill_id,amount,payment_method,payment_date) VALUES (?,?,?,NOW())");
    $stmt->bind_param('ids', $_POST['bill_id'], $_POST['amount'], $_POST['method']);
    $stmt->execute() ? $msg='Payment recorded.' : $err=$db->error;
}

// Load all bills with details
$bills = $db->query("
    SELECT b.*, p.name AS patient_name, ad.admission_date, ad.discharge_date, ad.status AS adm_status,
           COALESCE((SELECT SUM(amount) FROM Payments WHERE bill_id=b.bill_id),0) AS paid
    FROM Billing b
    JOIN Admissions ad ON b.admission_id = ad.admission_id
    JOIN Patients p ON ad.patient_id = p.patient_id
    ORDER BY b.bill_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Billing — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Billing & Payments</div>
        <div class="topbar-subtitle"><?= count($bills) ?> bills generated</div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead>
              <tr><th>#</th><th>Patient</th><th>Admission</th><th>Total (₹)</th><th>Paid (₹)</th><th>Balance</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach($bills as $b):
                $balance = $b['total_amount'] - $b['paid'];
                $paid_full = $balance <= 0;
              ?>
              <tr>
                <td><?= $b['bill_id'] ?></td>
                <td><strong><?= htmlspecialchars($b['patient_name']) ?></strong></td>
                <td><?= date('d M Y', strtotime($b['admission_date'])) ?></td>
                <td>₹<?= number_format($b['total_amount'],2) ?></td>
                <td class="text-success">₹<?= number_format($b['paid'],2) ?></td>
                <td class="<?= $paid_full ? 'text-success' : 'text-danger' ?>">₹<?= number_format($balance,2) ?></td>
                <td><span class="badge <?= $paid_full ? 'badge-green' : 'badge-amber' ?>"><?= $paid_full ? 'Paid' : 'Pending' ?></span></td>
                <td>
                  <?php if(!$paid_full): ?>
                  <button class="btn btn-primary btn-sm" onclick="openPayModal(<?= $b['bill_id'] ?>,<?= $balance ?>)">💳 Pay</button>
                  <?php endif; ?>
                  <button class="btn btn-secondary btn-sm" onclick="openBillDetail(<?= $b['bill_id'] ?>)">🔍 View</button>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$bills): ?>
              <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--text-muted)">No bills generated yet. <a href="admissions.php">Go to Admissions →</a></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- PAYMENT MODAL -->
<div class="modal-overlay" id="payModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">💳 Record Payment</div>
      <button class="modal-close" onclick="closeModal('payModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="pay">
      <input type="hidden" name="bill_id" id="payBillId">
      <div class="form-group">
        <label class="form-label">Amount (₹) *</label>
        <input type="number" name="amount" id="payAmount" class="form-control" required step="0.01" min="1">
      </div>
      <div class="form-group">
        <label class="form-label">Payment Method *</label>
        <select name="method" class="form-control" required>
          <option>Cash</option>
          <option>Card</option>
          <option>UPI</option>
          <option>Net Banking</option>
          <option>Insurance</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Record Payment</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
initTableSearch('s','t');
function openPayModal(billId, balance) {
  document.getElementById('payBillId').value = billId;
  document.getElementById('payAmount').value = balance.toFixed(2);
  openModal('payModal');
}
function openBillDetail(billId) {
  window.location.href = '/pages/admin/bill_detail.php?id=' + billId;
}
</script>
</body>
</html>
