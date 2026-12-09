<?php
require 'config.php';

// Change the status of an appointment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    if (in_array($_POST['status'], $STATUSES, true)) {
        $pdo->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?")
            ->execute([$_POST['status'], (int)$_POST['id']]);
    }
    header('Location: appointments.php?filter=' . urlencode($_POST['filter'] ?? '')); exit;
}

$filter = $_GET['filter'] ?? '';
if (!in_array($filter, $STATUSES, true)) $filter = '';   // ignore unknown values

// List appointments: JOIN across 4 tables + LEFT JOIN to the medical record (it may not exist yet)
$sql = "SELECT a.*, p.full_name AS patient, p.phone, d.full_name AS doctor, s.name AS specialty,
               m.record_id
        FROM appointments a
        JOIN patients p    ON p.patient_id = a.patient_id
        JOIN doctors d     ON d.doctor_id = a.doctor_id
        JOIN specialties s ON s.specialty_id = d.specialty_id
        LEFT JOIN medical_records m ON m.appointment_id = a.appointment_id"
     . ($filter ? " WHERE a.status = ?" : "") . " ORDER BY a.appointment_date DESC, a.time_slot";
$st = $pdo->prepare($sql);
$st->execute($filter ? [$filter] : []);
$rows = $st->fetchAll();
require 'header.php';
?>
<h1>Manage Appointments</h1>
<div class="spec-row">
  <a class="chip <?= !$filter ? 'on' : '' ?>" href="appointments.php">All</a>
  <?php foreach ($STATUSES as $s): ?><a class="chip <?= $filter === $s ? 'on' : '' ?>" href="?filter=<?= h($s) ?>"><?= h($s) ?></a><?php endforeach; ?>
</div>
<?php if (!$rows): ?><p class="card">No appointments found.</p><?php else: ?>
<table>
  <tr><th>#</th><th>Patient</th><th>Doctor / Specialty</th><th>Appointment</th><th>Status</th><th>Action</th><th>Medical Record</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int)$r['appointment_id'] ?></td>
    <td><?= h($r['patient']) ?><br><small><?= h($r['phone']) ?></small></td>
    <td><?= h($r['doctor']) ?><br><small><?= h($r['specialty']) ?></small></td>
    <td><?= h($r['appointment_date']) ?><br><?= substr($r['time_slot'], 0, 5) ?></td>
    <td><span class="badge <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
    <td>
      <?php if ($r['status'] === 'Booked'): foreach (['Completed' => ['ok', 'Complete'], 'Cancelled' => ['danger', 'Cancel']] as $k => $b): ?>
        <form class="inline" method="post">
          <input type="hidden" name="id" value="<?= (int)$r['appointment_id'] ?>"><input type="hidden" name="filter" value="<?= h($filter) ?>">
          <button class="<?= $b[0] ?>" name="status" value="<?= $k ?>"><?= $b[1] ?></button></form>
      <?php endforeach; endif; ?>
    </td>
    <td><?php if ($r['status'] === 'Completed'): ?>
      <a class="btn" href="record.php?appointment_id=<?= (int)$r['appointment_id'] ?>"><?= $r['record_id'] ? 'View / Edit' : 'Add Diagnosis' ?></a>
    <?php else: ?>—<?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require 'footer.php'; ?>
