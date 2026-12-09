<?php
require 'config.php';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'specialty' && trim($_POST['name'] ?? '') !== '') {
        try {
            $pdo->prepare("INSERT INTO specialties (name, description) VALUES (?,?)")
                ->execute([trim($_POST['name']), trim($_POST['description'] ?? '')]);
            $msg = 'The specialty has been added.';
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') { $err = 'This specialty already exists.'; }   // unique_violation
            else { throw $e; }
        }

    } elseif ($act === 'doctor') {
        $fee = (float)($_POST['fee'] ?? -1);
        if (trim($_POST['full_name'] ?? '') === '' || trim($_POST['room'] ?? '') === '' || $fee < 0) {
            $err = 'Please enter the doctor name, room number and a valid fee.';
        } else {
            $pdo->prepare("INSERT INTO doctors (specialty_id, full_name, consultation_fee, room_number) VALUES (?,?,?,?)")
                ->execute([(int)$_POST['specialty_id'], trim($_POST['full_name']), $fee, trim($_POST['room'])]);
            $msg = 'The doctor has been added. Add a weekly schedule using the third form.';
        }

    } elseif ($act === 'schedule') {
        $start = $_POST['start'] ?? ''; $end = $_POST['end'] ?? ''; $dur = (int)($_POST['dur'] ?? 0);
        if (!in_array($_POST['day'] ?? '', $DAYS, true) || $start === '' || $end === '' || $end <= $start || $dur <= 0) {
            $err = 'Please choose a day, an end time later than the start time, and a duration greater than 0.';
        } else {
            $pdo->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes) VALUES (?,?,?,?,?)")
                ->execute([(int)$_POST['doctor_id'], $_POST['day'], $start, $end, $dur]);
            $msg = 'The weekly schedule has been added.';
        }
    }
}
$specs = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll();
$docs  = $pdo->query("SELECT doctor_id, full_name FROM doctors ORDER BY full_name")->fetchAll();
require 'header.php';
?>
<h1>Add Specialty / Doctor / Schedule</h1>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= h($err) ?></div><?php endif; ?>

<form class="card" method="post"><h2>New Specialty</h2><input type="hidden" name="action" value="specialty">
  <label for="sn">Specialty name</label><input id="sn" name="name" required>
  <label for="sd">Description</label><textarea id="sd" name="description" rows="2"></textarea>
  <p><button>Add Specialty</button></p></form>

<form class="card" method="post"><h2>New Doctor</h2><input type="hidden" name="action" value="doctor">
  <label for="ds">Specialty</label>
  <select id="ds" name="specialty_id" required><?php foreach ($specs as $s): ?><option value="<?= (int)$s['specialty_id'] ?>"><?= h($s['name']) ?></option><?php endforeach; ?></select>
  <label for="dn">Doctor name</label><input id="dn" name="full_name" required>
  <label for="df">Consultation fee (EGP)</label><input id="df" type="number" step="0.01" min="0" name="fee" required>
  <label for="dr">Room number</label><input id="dr" name="room" required>
  <p><button>Add Doctor</button></p></form>

<form class="card" method="post"><h2>Weekly Schedule for a Doctor</h2><input type="hidden" name="action" value="schedule">
  <label for="sd1">Doctor</label>
  <select id="sd1" name="doctor_id" required><?php foreach ($docs as $d): ?><option value="<?= (int)$d['doctor_id'] ?>"><?= h($d['full_name']) ?></option><?php endforeach; ?></select>
  <label for="sday">Day</label>
  <select id="sday" name="day"><?php foreach ($DAYS as $day): ?><option value="<?= h($day) ?>"><?= h($day) ?></option><?php endforeach; ?></select>
  <label for="st">From</label><input id="st" type="time" name="start" required>
  <label for="en">To</label><input id="en" type="time" name="end" required>
  <label for="du">Slot duration (minutes)</label><input id="du" type="number" min="5" name="dur" value="30" required>
  <p><button>Add Schedule</button></p></form>
<?php require 'footer.php'; ?>
