<?php
require 'config.php';
$phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
$note = '';

// Cancel an existing booking (only if it is still "Booked" and belongs to this phone number)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    $q = $pdo->prepare("UPDATE appointments
                        SET status = 'Cancelled'
                        WHERE appointment_id = ?
                          AND status = 'Booked'
                          AND patient_id IN (SELECT patient_id FROM patients WHERE phone = ?)");
    $q->execute([(int)$_POST['cancel'], $phone]);
    $note = $q->rowCount() ? 'The booking has been cancelled.' : 'This booking could not be cancelled.';
}

$rows = [];
if ($phone) {
    $q = $pdo->prepare("SELECT a.*, d.full_name AS doctor, d.room_number, s.name AS specialty
                        FROM appointments a
                        JOIN patients p ON p.patient_id = a.patient_id
                        JOIN doctors d ON d.doctor_id = a.doctor_id
                        JOIN specialties s ON s.specialty_id = d.specialty_id
                        WHERE p.phone = ? ORDER BY a.appointment_date DESC, a.time_slot DESC");
    $q->execute([$phone]);
    $rows = $q->fetchAll();
}
require 'header.php';
?>
<h1>My Bookings</h1>
<form class="card" method="get">
  <label for="ph">Phone number used for the booking</label>
  <input id="ph" name="phone" value="<?= h($phone) ?>" required>
  <p><button>Show My Bookings</button></p>
</form>
<?php if ($note): ?><div class="msg ok"><?= h($note) ?></div><?php endif; ?>
<?php if ($phone && !$rows): ?><div class="msg err">No bookings were found for this phone number.</div><?php endif; ?>
<?php if ($rows): ?>
<table>
  <tr><th>Doctor</th><th>Specialty</th><th>Room</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= h($r['doctor']) ?></td><td><?= h($r['specialty']) ?></td><td><?= h($r['room_number']) ?></td>
    <td><?= h($r['appointment_date']) ?></td><td><?= substr($r['time_slot'], 0, 5) ?></td>
    <td><span class="badge <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
    <td><?php if ($r['status'] === 'Booked'): ?>
      <form class="inline" method="post" onsubmit="return confirm('Cancel this booking?')">
        <input type="hidden" name="phone" value="<?= h($phone) ?>">
        <button class="danger" name="cancel" value="<?= (int)$r['appointment_id'] ?>">Cancel</button></form>
    <?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php require 'footer.php'; ?>
