<?php
require_once '../../includes/auth.php';
requireLogin('doctor');
require_once '../../includes/functions.php';

$db        = $_GET['admission_id'] ?? null ? getDB() : getDB();
$doctor_id = $_SESSION['user_id'];
$msg = $err = '';

// Pre-selected admission from query string
$selected_admission = isset($_GET['admission_id']) ? (int)$_GET['admission_id'] : null;

// SAVE MEDICAL RECORD
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_record') {
    $db = getDB();
    $aid = (int)$_POST['admission_id'];
    $existing = getMedicalRecordByAdmission($aid);
    if ($existing) {
        $stmt = $db->prepare("UPDATE Medical_Records SET diagnosis=?, treatment=? WHERE admission_id=?");
        $stmt->bind_param('ssi', $_POST['diagnosis'], $_POST['treatment'], $aid);
    } else {
        $stmt = $db->prepare("INSERT INTO Medical_Records (admission_id,diagnosis,treatment) VALUES (?,?,?)");
        $stmt->bind_param('iss', $aid, $_POST['diagnosis'], $_POST['treatment']);
    }
    $stmt->execute() ? $msg='Medical record saved.' : $err=$db->error;
    $selected_admission = $aid;
}

// ADD PRESCRIPTION
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add_prescription') {
    $db = getDB();
    $aid = (int)$_POST['admission_id'];
    $mr  = getMedicalRecordByAdmission($aid);
    if (!$mr) {
        $err = 'Please save a medical record first before adding prescriptions.';
    } else {
        $stmt = $db->prepare("INSERT INTO Prescriptions (record_id,medication_id,dosage) VALUES (?,?,?)");
        $stmt->bind_param('iis', $mr['record_id'], $_POST['medication_id'], $_POST['dosage']);
        $stmt->execute() ? $msg='Prescription added.' : $err=$db->error;
    }
    $selected_admission = $aid;
}

// DELETE PRESCRIPTION
if (isset($_GET['del_presc'])) {
    $pid = (int)$_GET['del_presc'];
    getDB()->query("DELETE FROM Prescriptions WHERE prescription_id=$pid");
    $msg = 'Prescription removed.';
    $selected_admission = isset($_GET['admission_id']) ? (int)$_GET['admission_id'] : null;
}

$admissions  = getAdmissionsByDoctor($doctor_id);
$meds        = getAllMedications();
$record      = $selected_admission ? getMedicalRecordByAdmission($selected_admission) : null;
$prescriptions = $record ? getPrescriptionsByRecord($record['record_id']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Medical Records — HMS</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="layout">
  <?php include '../../includes/sidebar_doctor.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div>
        <div class="topbar-title">Medical Records & Prescriptions</div>
        <div class="topbar-subtitle">Add diagnosis, treatment and prescriptions</div>
      </div>
    </div>
    <div class="page-content">
      <?php if($msg): ?><div class="alert alert-success">✓ <?= $msg ?></div><?php endif; ?>
      <?php if($err): ?><div class="alert alert-error">✕ <?= $err ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:280px 1fr;gap:22px">
        <!-- Patient List -->
        <div class="card" style="height:fit-content">
          <div class="card-header">
            <div class="card-title">🏥 Admitted Patients</div>
          </div>
          <div style="padding:8px">
            <?php foreach($admissions as $a): ?>
            <?php $days = max(1,(int)((time()-strtotime($a['admission_date']))/86400)); ?>
            <a href="?admission_id=<?= $a['admission_id'] ?>"
               style="display:block;padding:12px;border-radius:8px;text-decoration:none;margin-bottom:4px;
                      background:<?= $selected_admission==$a['admission_id'] ? 'var(--primary)' : 'transparent' ?>;
                      color:<?= $selected_admission==$a['admission_id'] ? '#fff' : 'var(--text)' ?>;
                      border:1px solid <?= $selected_admission==$a['admission_id'] ? 'var(--primary)' : 'var(--border)' ?>">
              <div style="font-weight:600;font-size:14px"><?= htmlspecialchars($a['patient_name']) ?></div>
              <div style="font-size:12px;opacity:.7"><?= $a['room_type'] ?? 'No room' ?> · <?= $days ?>d</div>
            </a>
            <?php endforeach; ?>
            <?php if(!$admissions): ?>
            <div style="padding:16px;text-align:center;color:var(--text-muted);font-size:13px">No admitted patients</div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Record Panel -->
        <div>
          <?php if($selected_admission): ?>
          <!-- Medical Record Form -->
          <div class="card mb-6">
            <div class="card-header">
              <div class="card-title">📝 Medical Record</div>
              <?php if($record): ?><span class="badge badge-green">✓ Saved</span><?php endif; ?>
            </div>
            <div class="card-body">
              <form method="POST">
                <input type="hidden" name="action" value="save_record">
                <input type="hidden" name="admission_id" value="<?= $selected_admission ?>">
                <div class="form-group">
                  <label class="form-label">Diagnosis *</label>
                  <textarea name="diagnosis" class="form-control" rows="3" required placeholder="Enter diagnosis..."><?= htmlspecialchars($record['diagnosis'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                  <label class="form-label">Treatment Plan *</label>
                  <textarea name="treatment" class="form-control" rows="3" required placeholder="Enter treatment plan..."><?= htmlspecialchars($record['treatment'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">💾 Save Record</button>
              </form>
            </div>
          </div>

          <!-- Prescriptions -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">💊 Prescriptions</div>
              <button class="btn btn-primary btn-sm" onclick="openModal('prescModal')"
                <?= $record ? '' : 'disabled title="Save medical record first"' ?>>+ Add</button>
            </div>
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>Medication</th><th>Dosage</th><th>Price</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach($prescriptions as $pr): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($pr['med_name']) ?></strong></td>
                    <td><?= htmlspecialchars($pr['dosage']) ?></td>
                    <td>₹<?= number_format($pr['price'],2) ?></td>
                    <td>
                      <a href="?del_presc=<?= $pr['prescription_id'] ?>&admission_id=<?= $selected_admission ?>"
                         class="btn btn-danger btn-sm"
                         onclick="return confirmDelete('Remove this prescription?')">🗑</a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if(!$prescriptions): ?>
                  <tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-muted)">No prescriptions yet</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <?php else: ?>
          <div class="card" style="display:flex;align-items:center;justify-content:center;min-height:300px">
            <div style="text-align:center;color:var(--text-muted)">
              <div style="font-size:48px;margin-bottom:12px">👈</div>
              <div style="font-weight:600">Select a patient from the left</div>
              <div style="font-size:13px;margin-top:4px">to view or add medical records</div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Prescription Modal -->
<div class="modal-overlay" id="prescModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">💊 Add Prescription</div>
      <button class="modal-close" onclick="closeModal('prescModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add_prescription">
      <input type="hidden" name="admission_id" value="<?= $selected_admission ?>">
      <div class="form-group">
        <label class="form-label">Medication *</label>
        <select name="medication_id" class="form-control" required>
          <option value="">Select medication</option>
          <?php foreach($meds as $m): ?>
          <option value="<?= $m['medication_id'] ?>"><?= htmlspecialchars($m['name']) ?> — ₹<?= $m['price'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Dosage Instructions *</label>
        <input type="text" name="dosage" class="form-control" required placeholder="e.g. 1 tablet twice daily after meals">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Add Prescription</button>
    </form>
  </div>
</div>

<script src="/assets/js/app.js"></script>
</body>
</html>
