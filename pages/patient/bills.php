<?php
require_once '../../includes/auth.php';
requireLogin('patient');
require_once '../../includes/functions.php';

$patient_id = $_SESSION['user_id'];
$bills      = getBillsByPatient($patient_id);

// Attach paid amount to each bill
$db = getDB();
foreach ($bills as &$b) {
    $b['paid']    = (float)$db->query("SELECT COALESCE(SUM(amount),0) s FROM Payments WHERE bill_id={$b['bill_id']}")->fetch_assoc()['s'];
    $b['balance'] = $b['total_amount'] - $b['paid'];
    $b['payments'] = getPaymentsByBill($b['bill_id']);
}
unset($b);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bills & Payments — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_patient.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Bills & Payments</div>
        <div class="topbar-subtitle"><?= count($bills) ?> total bills</div>
      </div>
    </div>
    <div class="page-content">
      <?php if(!$bills): ?>
      <div class="card" style="text-align:center;padding:48px">
        <div style="font-size:48px;margin-bottom:12px">🎉</div>
        <div style="font-weight:700;font-size:16px">No bills generated yet</div>
        <div style="color:var(--text-muted);margin-top:4px">Bills will appear here after hospital admissions</div>
      </div>
      <?php endif; ?>

      <?php foreach($bills as $b): ?>
      <div class="card mb-6">
        <div class="card-header">
          <div>
            <div class="card-title">Invoice #INV-<?= str_pad($b['bill_id'],5,'0',STR_PAD_LEFT) ?></div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:3px">
              <?= date('d M Y', strtotime($b['bill_date'])) ?> · 
              Admitted: <?= date('d M Y', strtotime($b['admission_date'])) ?>
              <?= $b['discharge_date'] ? ' → Discharged: '.date('d M Y', strtotime($b['discharge_date'])) : '' ?>
            </div>
          </div>
          <div style="text-align:right">
            <div style="font-family:var(--font-display);font-size:22px;font-weight:800;color:var(--primary)">₹<?= number_format($b['total_amount'],2) ?></div>
            <span class="badge <?= $b['balance']<=0 ? 'badge-green' : 'badge-amber' ?>">
              <?= $b['balance']<=0 ? '✓ Fully Paid' : 'Due ₹'.number_format($b['balance'],2) ?>
            </span>
          </div>
        </div>
        <?php if($b['payments']): ?>
        <div class="card-body" style="padding-top:0">
          <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin:16px 0 8px">Payment History</div>
          <?php foreach($b['payments'] as $py): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)">
            <div>
              <span class="badge badge-green"><?= $py['payment_method'] ?></span>
              <span style="margin-left:10px;font-size:13px;color:var(--text-muted)"><?= date('d M Y H:i', strtotime($py['payment_date'])) ?></span>
            </div>
            <span class="text-success fw-bold">₹<?= number_format($py['amount'],2) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
