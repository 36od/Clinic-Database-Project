<?php
require 'config.php';
$id = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);

// Only completed appointments can have a medical record
$st = $pdo->prepare("SELECT a.*, p.full_name AS patient, d.full_name AS doctor
                     FROM appointments a
                     JOIN patients p ON p.patient_id = a.patient_id
                     JOIN doctors d  ON d.doctor_id = a.doctor_id
                     WHERE a.appointment_id = ? AND a.status = 'Completed'");
$st->execute([$id]);
$a = $st->fetch();
if (!$a) { header('Location: appointments.php'); exit; }

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // One-to-one relationship (UNIQUE appointment_id): update the record if it exists, otherwise insert it
    $diag = trim($_POST['diagnosis'] ?? ''); $presc = trim($_POST['prescription'] ?? '');
    $chk = $pdo->prepare("SELECT record_id FROM medical_records WHERE appointment_id = ?");
    $chk->execute([$id]);
    if ($chk->fetch()) {
        $pdo->prepare("UPDATE medical_records SET diagnosis = ?, prescription = ? WHERE appointment_id = ?")
            ->execute([$diag, $presc, $id]);
    } else {
        $pdo->prepare("INSERT INTO medical_records (appointment_id, diagnosis, prescription) VALUES (?,?,?)")
            ->execute([$id, $diag, $presc]);
    }
    $saved = true;
}
$m = $pdo->prepare("SELECT * FROM medical_records WHERE appointment_id = ?");
$m->execute([$id]);
$rec = $m->fetch() ?: ['diagnosis' => '', 'prescription' => ''];
require 'header.php';
?>
<h1>Medical Record</h1>
<p class="meta">Patient: <?= h($a['patient']) ?> · Doctor: <?= h($a['doctor']) ?> · <?= h($a['appointment_date']) ?> <?= substr($a['time_slot'], 0, 5) ?></p>
<?php if ($saved): ?><div class="msg ok">The diagnosis and prescription have been saved.</div><?php endif; ?>
<form class="card" method="post">
  <input type="hidden" name="appointment_id" value="<?= $id ?>">
  <label for="d">Diagnosis</label><textarea id="d" name="diagnosis" rows="4" required><?= h($rec['diagnosis']) ?></textarea>
  <label for="r">Prescription</label><textarea id="r" name="prescription" rows="4"><?= h($rec['prescription']) ?></textarea>
  <p><button>Save</button> <a class="btn" href="appointments.php">Back to Appointments</a></p>
</form>
<?php require 'footer.php'; ?>
