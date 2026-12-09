<?php
require 'config.php';

$doctorId = (int)($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$st = $pdo->prepare("SELECT d.*, s.name AS specialty_name
                     FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id
                     WHERE d.doctor_id = ?");
$st->execute([$doctorId]);
$doc = $st->fetch();
if (!$doc) { header('Location: index.php'); exit; }

$date  = $_GET['date'] ?? $_POST['date'] ?? '';
$error = $success = '';

/** Returns true only for a real calendar date in YYYY-MM-DD format */
function validDate(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

/** Available slots for a doctor on a date: the weekly schedule minus slots that are already booked */
function availableSlots(PDO $pdo, int $doctorId, string $date): array {
    if (!validDate($date) || $date < date('Y-m-d')) return [];
    $day = date('l', strtotime($date));                          // Saturday, Sunday, ...
    $q = $pdo->prepare("SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?");
    $q->execute([$doctorId, $day]);
    $taken = $pdo->prepare("SELECT time_slot FROM appointments
                            WHERE doctor_id = ? AND appointment_date = ? AND status <> 'Cancelled'");
    $taken->execute([$doctorId, $date]);
    $taken = array_map(fn($t) => substr($t, 0, 5), $taken->fetchAll(PDO::FETCH_COLUMN));
    $slots = [];
    foreach ($q as $s) {
        $t = strtotime($s['start_time']); $end = strtotime($s['end_time']);
        for (; $t + $s['slot_duration_minutes'] * 60 <= $end; $t += $s['slot_duration_minutes'] * 60) {
            $hm = date('H:i', $t);
            if (!in_array($hm, $taken, true)) $slots[] = $hm;
        }
    }
    return $slots;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot  = $_POST['slot'] ?? '';
    $name  = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (!$name || !$phone || !in_array($slot, availableSlots($pdo, $doctorId, $date), true)) {
        $error = 'Please enter your name and phone number and choose an available time slot.';
    } else {
        try {
            $pdo->beginTransaction();

            // Patient: reuse the record with the same phone number, or create a new one
            $p = $pdo->prepare("SELECT patient_id FROM patients WHERE phone = ?");
            $p->execute([$phone]);
            $pid = $p->fetchColumn();
            if ($pid) {
                $pdo->prepare("UPDATE patients SET full_name = ?, email = ? WHERE patient_id = ?")
                    ->execute([$name, $email ?: null, $pid]);
            } else {
                $pdo->prepare("INSERT INTO patients (full_name, phone, email) VALUES (?,?,?)")
                    ->execute([$name, $phone, $email ?: null]);
                $p->execute([$phone]);          // read the new patient_id back
                $pid = $p->fetchColumn();
            }

            // A cancelled appointment still occupies the slot (UNIQUE), so delete it before booking the slot again
            $pdo->prepare("DELETE FROM appointments
                           WHERE doctor_id = ? AND appointment_date = ? AND time_slot = ? AND status = 'Cancelled'")
                ->execute([$doctorId, $date, $slot]);

            // Appointment: the UNIQUE constraint uq_doctor_slot rejects a second booking
            // for the same doctor, date and time
            $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, time_slot, status)
                           VALUES (?,?,?,?, 'Booked')")->execute([$pid, $doctorId, $date, $slot]);

            $pdo->commit();
            $success = "Your appointment with {$doc['full_name']} on $date at $slot is confirmed.";
            $date = '';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // 23505 = unique_violation in PostgreSQL; only our slot index means "slot taken"
            if ($e->getCode() === '23505' && strpos($e->getMessage(), 'uq_doctor_slot') !== false) {
                $error = 'Sorry, this time slot was just booked with the same doctor. Please choose another slot.';
            } else {
                throw $e;
            }
        }
    }
}
$slots = availableSlots($pdo, $doctorId, $date);

require 'header.php';
?>
<h1>Book an Appointment with <?= h($doc['full_name']) ?></h1>
<p class="meta"><?= h($doc['specialty_name']) ?> · Room <?= h($doc['room_number']) ?> · Consultation fee: <?= number_format((float)$doc['consultation_fee']) ?> EGP</p>

<?php if ($error): ?><div class="msg err"><?= h($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="msg ok"><?= h($success) ?> <a href="my_bookings.php">View my bookings</a></div><?php endif; ?>

<form class="card" method="get">
  <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
  <label for="date">Select a date</label>
  <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= h($date) ?>" required>
  <p><button>Show Available Slots</button></p>
</form>

<?php if ($date): ?>
  <?php if (!$slots): ?>
    <div class="msg err">No slots are available on this day (the doctor does not work on this day or all slots are booked). Please try another date.</div>
  <?php else: ?>
  <form class="card" method="post">
    <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
    <input type="hidden" name="date" value="<?= h($date) ?>">
    <strong>Available slots on <?= h($date) ?></strong>
    <div class="slots">
      <?php foreach ($slots as $i => $s): ?>
        <label><input type="radio" name="slot" value="<?= h($s) ?>" <?= $i === 0 ? 'required' : '' ?>><span><?= h($s) ?></span></label>
      <?php endforeach; ?>
    </div>
    <label for="n">Full name</label><input id="n" name="full_name" required>
    <label for="p">Phone number</label><input id="p" name="phone" required>
    <label for="e">Email</label><input id="e" type="email" name="email">
    <p><button>Confirm Booking</button></p>
  </form>
  <?php endif; ?>
<?php endif; ?>
<?php require 'footer.php'; ?>
