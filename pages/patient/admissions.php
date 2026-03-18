<?php
require_once '../../includes/auth.php';
requireLogin('patient');
require_once '../../includes/functions.php';

$patient_id = $_SESSION['user_id'];
$admissions = getAdmissionsByPatient($patient_id);
$selected   = isset($_GET['admission_id']) ? (int)$_GET['admission_id'] : null;
$record     = $selected ? getMedicalRecordByAdmission($selected) : null;
$prescriptions = $record ? getPrescriptionsByRecord($record['record_id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Admissions — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_patient.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">My Admissions</div>
        <div class="topbar-subtitle">Admission history and medical records</div>
      </div>
    </div>
    <div class="page-content">
      <div style="display:grid;grid-template-columns:280px 1fr;gap:22px">
        <!-- Admissions List -->
        <div class="card" style="height:fit-content">
          <div class="card-header"><div class="card-title">🏥 Admissions</div></div>
          <div style="padding:8px">
            <?php foreach($admissions as $a): ?>
            <a href="?admission_id=<?= $a['admission_id'] ?>"
               style="display:block;padding:12px;border-radius:8px;text-decoration:none;margin-bottom:4px;
                      background:<?= $selected==$a['admission_id'] ? 'var(--primary)' : 'transparent' ?>;
                      color:<?= $selected==$a['admission_id'] ? '#fff' : 'var(--text)' ?>;
                      border:1px solid <?= $selected==$a['admission_id'] ? 'var(--primary)' : 'var(--border)' ?>">
              <div style="font-weight:600;font-size:13px">Admission #<?= $a['admission_id'] ?></div>
              <div style="font-size:12px;opacity:.8"><?= date('d M Y', strtotime($a['admission_date'])) ?></div>
              <div style="font-size:12px;opacity:.7"><?= $a['room_type'] ?? 'No room assigned' ?></div>
              <span style="font-size:11px;padding:2px 8px;border-radius:100px;
                           background:<?= $selected==$a['admission_id'] ? 'rgba(255,255,255,.2)' : ($a['status']==='Admitted' ? 'rgba(245,158,11,.1)' : 'rgba(16,185,129,.1)') ?>;
                           color:<?= $selected==$a['admission_id'] ? '#fff' : ($a['status']==='Admitted' ? '#92400e' : '#065f46') ?>">
                <?= $a['status'] ?>
              </span>
            </a>
            <?php endforeach; ?>
            <?php if(!$admissions): ?>
            <div style="padding:16px;text-align:center;color:var(--text-muted);font-size:13px">No admissions yet</div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Detail Panel -->
        <div>
          <?php if($selected && $record): ?>
          <div class="card mb-6">
            <div class="card-header">
              <div class="card-title">📝 Medical Record</div>
            </div>
            <div class="card-body">
              <div class="form-group">
                <label class="form-label">Diagnosis</label>
                <div style="padding:12px;background:var(--bg);border-radius:var(--radius-sm);font-size:14px"><?= htmlspecialchars($record['diagnosis']) ?></div>
              </div>
              <div class="form-group">
                <label class="form-label">Treatment</label>
                <div style="padding:12px;background:var(--bg);border-radius:var(--radius-sm);font-size:14px"><?= htmlspecialchars($record['treatment']) ?></div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><div class="card-title">💊 Prescriptions</div></div>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>Medication</th><th>Dosage</th><th>Price</th></tr></thead>
                <tbody>
                  <?php foreach($prescriptions as $pr): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($pr['med_name']) ?></strong></td>
                    <td><?= htmlspecialchars($pr['dosage']) ?></td>
                    <td>₹<?= number_format($pr['price'],2) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if(!$prescriptions): ?>
                  <tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text-muted)">No prescriptions</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <?php elseif($selected): ?>
          <div class="card" style="display:flex;align-items:center;justify-content:center;min-height:200px">
            <div style="text-align:center;color:var(--text-muted)">
              <div style="font-size:36px;margin-bottom:8px">📋</div>
              <div>No medical record available for this admission yet</div>
            </div>
          </div>
          <?php else: ?>
          <div class="card" style="display:flex;align-items:center;justify-content:center;min-height:300px">
            <div style="text-align:center;color:var(--text-muted)">
              <div style="font-size:48px;margin-bottom:12px">👈</div>
              <div style="font-weight:600">Select an admission</div>
              <div style="font-size:13px;margin-top:4px">to view medical records and prescriptions</div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
