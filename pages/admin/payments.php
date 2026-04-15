<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db = getDB();

$payments = $db->query("
    SELECT py.*, b.total_amount, b.admission_id, p.name AS patient_name
    FROM Payments py
    JOIN Billing b ON py.bill_id = b.bill_id
    JOIN Admissions ad ON b.admission_id = ad.admission_id
    JOIN Patients p ON ad.patient_id = p.patient_id
    ORDER BY py.payment_date DESC
    LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

$total = array_sum(array_column($payments, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payments — HMS Admin</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_admin.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Payment History</div>
        <div class="topbar-subtitle">Total collected: ₹<?= number_format($total,2) ?></div>
      </div>
      <div class="topbar-actions">
        <input type="text" id="s" class="form-control" placeholder="🔍 Search..." style="width:200px">
      </div>
    </div>
    <div class="page-content">
      <div class="card">
        <div class="table-wrap">
          <table class="table" id="t">
            <thead>
              <tr><th>#</th><th>Patient</th><th>Bill #</th><th>Amount (₹)</th><th>Method</th><th>Date</th></tr>
            </thead>
            <tbody>
              <?php foreach($payments as $py): ?>
              <tr>
                <td><?= $py['payment_id'] ?></td>
                <td><strong><?= htmlspecialchars($py['patient_name']) ?></strong></td>
                <td>BILL-<?= $py['bill_id'] ?></td>
                <td class="text-success fw-bold">₹<?= number_format($py['amount'],2) ?></td>
                <td>
                  <?php
                  $mc = match($py['payment_method']) {
                    'Cash'=>'badge-green','Card'=>'badge-blue','UPI'=>'badge-cyan',
                    'Insurance'=>'badge-amber',default=>'badge-gray'
                  };
                  ?>
                  <span class="badge <?= $mc ?>"><?= $py['payment_method'] ?></span>
                </td>
                <td><?= date('d M Y H:i', strtotime($row['payment_date'] ?? 'now')) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(!$payments): ?>
              <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-muted)">No payments recorded yet</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/app.js"></script>
<script>initTableSearch('s','t');</script>
</body>
</html>
