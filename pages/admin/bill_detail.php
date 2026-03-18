<?php
require_once '../../includes/auth.php';
requireLogin('admin');
require_once '../../includes/functions.php';

$db   = getDB();
$id   = (int)($_GET['id'] ?? 0);

$bill = $db->query("
    SELECT b.*, p.name AS patient_name, p.age, p.gender, p.phone AS patient_phone,
           p.address AS patient_address,
           ad.admission_date, ad.discharge_date, ad.status AS adm_status,
           s.name AS doctor_name, d.specialization,
           r.room_type, r.cost_per_day, ra.start_date AS room_start
    FROM Billing b
    JOIN Admissions ad ON b.admission_id = ad.admission_id
    JOIN Patients p    ON ad.patient_id  = p.patient_id
    JOIN Staff s       ON ad.doctor_id   = s.staff_id
    JOIN Doctors doc   ON ad.doctor_id   = doc.doctor_id
    JOIN Departments d ON doc.department_id = d.department_id
    LEFT JOIN Room_Allocation ra ON ad.admission_id = ra.admission_id
    LEFT JOIN Rooms r  ON ra.room_id = r.room_id
    WHERE b.bill_id = $id
    LIMIT 1
")->fetch_assoc();

if (!$bill) { die('Bill not found.'); }

$payments = getPaymentsByBill($id);
$paid     = array_sum(array_column($payments, 'amount'));
$balance  = $bill['total_amount'] - $paid;

$mr = getMedicalRecordByAdmission($bill['admission_id']);
$prescriptions = $mr ? getPrescriptionsByRecord($mr['record_id']) : [];

$days = 1;
if ($bill['admission_date']) {
    $end  = $bill['discharge_date'] ?? date('Y-m-d H:i:s');
    $days = max(1, (int)((strtotime($end) - strtotime($bill['admission_date'])) / 86400));
}
$room_cost = $bill['cost_per_day'] ? $days * $bill['cost_per_day'] : 0;
$med_cost  = array_sum(array_column($prescriptions, 'price'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Invoice #<?= $id ?> — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
  .invoice-header { background:linear-gradient(135deg,#042f4b,#0891b2); color:#fff; padding:32px; border-radius:12px 12px 0 0; }
  .invoice-body { padding:28px; }
  .inv-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--border); font-size:14px; }
  .inv-total { font-weight:800; font-size:16px; color:var(--primary); }
  @media print { .no-print { display:none!important; } }
</style>
</head>
<body style="background:#f0f9ff;padding:20px">

<div style="max-width:780px;margin:0 auto">
  <!-- Back button -->
  <div class="no-print" style="margin-bottom:16px;display:flex;gap:10px">
    <a href="billing.php" class="btn btn-secondary btn-sm">← Back to Billing</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Print Invoice</button>
  </div>

  <div class="card" style="overflow:visible">
    <!-- HEADER -->
    <div class="invoice-header">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div>
          <div style="font-family:var(--font-display);font-size:26px;font-weight:800;letter-spacing:-.5px">MediCare HMS</div>
          <div style="opacity:.7;font-size:13px;margin-top:4px">Hospital Management System</div>
        </div>
        <div style="text-align:right">
          <div style="font-family:var(--font-display);font-size:22px;font-weight:700">INVOICE</div>
          <div style="opacity:.8;font-size:13px">#INV-<?= str_pad($id,5,'0',STR_PAD_LEFT) ?></div>
          <div style="opacity:.7;font-size:12px;margin-top:4px"><?= date('d M Y', strtotime($bill['bill_date'])) ?></div>
        </div>
      </div>
    </div>

    <div class="invoice-body">
      <!-- PATIENT + DOCTOR INFO -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:28px">
        <div>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px">Patient Details</div>
          <div style="font-weight:700;font-size:16px"><?= htmlspecialchars($bill['patient_name']) ?></div>
          <div style="color:var(--text-muted);font-size:13px"><?= $bill['age'] ?> yrs · <?= $bill['gender'] ?></div>
          <div style="color:var(--text-muted);font-size:13px">📞 <?= htmlspecialchars($bill['patient_phone']) ?></div>
          <div style="color:var(--text-muted);font-size:13px">📍 <?= htmlspecialchars($bill['patient_address']) ?></div>
        </div>
        <div>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px">Admission Details</div>
          <div style="font-weight:600">Dr. <?= htmlspecialchars($bill['doctor_name']) ?></div>
          <div style="color:var(--text-muted);font-size:13px"><?= htmlspecialchars($bill['specialization']) ?></div>
          <div style="color:var(--text-muted);font-size:13px">📅 Admitted: <?= date('d M Y', strtotime($bill['admission_date'])) ?></div>
          <?php if($bill['discharge_date']): ?>
          <div style="color:var(--text-muted);font-size:13px">🚪 Discharged: <?= date('d M Y', strtotime($bill['discharge_date'])) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- BILL ITEMS -->
      <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px">Bill Breakdown</div>

      <?php if($bill['room_type']): ?>
      <div class="inv-row">
        <span>🛏️ <?= htmlspecialchars($bill['room_type']) ?> (<?= $days ?> day<?= $days>1?'s':'' ?> × ₹<?= number_format($bill['cost_per_day'],2) ?>)</span>
        <span>₹<?= number_format($room_cost,2) ?></span>
      </div>
      <?php endif; ?>

      <?php foreach($prescriptions as $pr): ?>
      <div class="inv-row">
        <span>💊 <?= htmlspecialchars($pr['med_name']) ?> <small style="color:var(--text-muted)">(<?= htmlspecialchars($pr['dosage']) ?>)</small></span>
        <span>₹<?= number_format($pr['price'],2) ?></span>
      </div>
      <?php endforeach; ?>

      <?php if(!$bill['room_type'] && !$prescriptions): ?>
      <div class="inv-row"><span>Consultation / Services</span><span>₹<?= number_format($bill['total_amount'],2) ?></span></div>
      <?php endif; ?>

      <!-- TOTALS -->
      <div style="margin-top:16px;padding-top:12px;border-top:2px solid var(--border-dark)">
        <div class="inv-row"><span class="text-muted">Sub Total</span><span>₹<?= number_format($bill['total_amount'],2) ?></span></div>
        <div class="inv-row"><span class="text-success">Amount Paid</span><span class="text-success">- ₹<?= number_format($paid,2) ?></span></div>
        <div class="inv-row inv-total" style="border:none;margin-top:8px">
          <span>Balance Due</span>
          <span style="color:<?= $balance<=0 ? 'var(--success)' : 'var(--danger)' ?>">₹<?= number_format($balance,2) ?></span>
        </div>
      </div>

      <!-- PAYMENT HISTORY -->
      <?php if($payments): ?>
      <div style="margin-top:24px">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:10px">Payment History</div>
        <?php foreach($payments as $py): ?>
        <div class="inv-row">
          <span><?= date('d M Y H:i', strtotime($py['payment_date'])) ?> · <span class="badge badge-green"><?= $py['payment_method'] ?></span></span>
          <span class="text-success">₹<?= number_format($py['amount'],2) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- DIAGNOSIS -->
      <?php if($mr): ?>
      <div style="margin-top:28px;padding:18px;background:var(--bg);border-radius:var(--radius-sm)">
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:8px">Clinical Summary</div>
        <div><strong>Diagnosis:</strong> <?= htmlspecialchars($mr['diagnosis']) ?></div>
        <div><strong>Treatment:</strong> <?= htmlspecialchars($mr['treatment']) ?></div>
      </div>
      <?php endif; ?>

      <div style="margin-top:32px;text-align:center;color:var(--text-muted);font-size:12px">
        Thank you for choosing MediCare HMS · This is a computer-generated invoice
      </div>
    </div>
  </div>
</div>
</body>
</html>
