<?php
require 'config.php';
require 'header.php';

$specs = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll();
$sel   = (int)($_GET['specialty'] ?? 0);

$q = trim($_GET['q'] ?? '');                       // search text (doctor name)

// Doctors with their specialty: JOIN between doctors and specialties.
// Optional filters: specialty (=) and doctor name search (LIKE with % wildcards)
$where = []; $params = [];
if ($sel) { $where[] = "d.specialty_id = ?"; $params[] = $sel; }
if ($q !== '') { $where[] = "d.full_name LIKE ?"; $params[] = '%' . $q . '%'; }
$sql = "SELECT d.*, s.name AS specialty_name
        FROM doctors d JOIN specialties s ON s.specialty_id = d.specialty_id"
     . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY s.name, d.full_name";
$st = $pdo->prepare($sql);
$st->execute($params);
$doctors = $st->fetchAll();

// Weekly schedule of one doctor (sorted Saturday -> Friday in PHP below)
$sch = $pdo->prepare("SELECT * FROM doctor_schedules WHERE doctor_id = ?");
$dayOrder = array_flip(['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday']);
?>
<h1>Choose a Specialty and Doctor</h1>
<form method="get" class="spec-row">
  <input type="hidden" name="specialty" value="<?= $sel ?>">
  <input name="q" value="<?= h($q) ?>" placeholder="Search doctor by name">
  <button>Search</button>
  <?php if ($q !== ''): ?><a class="chip" href="?specialty=<?= $sel ?>">Clear</a><?php endif; ?>
</form>
<div class="spec-row">
  <a class="chip <?= !$sel ? 'on' : '' ?>" href="index.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">All</a>
  <?php foreach ($specs as $s): ?>
    <a class="chip <?= $sel == $s['specialty_id'] ? 'on' : '' ?>" href="?specialty=<?= (int)$s['specialty_id'] ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"><?= h($s['name']) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$doctors): ?><p class="card">No doctors found.</p><?php endif; ?>
<?php foreach ($doctors as $d): $sch->execute([$d['doctor_id']]); $rowsSch = $sch->fetchAll(); usort($rowsSch, fn($a, $b) => [$dayOrder[$a['day_of_week']], $a['start_time']] <=> [$dayOrder[$b['day_of_week']], $b['start_time']]); ?>
  <article class="doc">
    <div>
      <h3><?= h($d['full_name']) ?></h3>
      <div class="meta"><?= h($d['specialty_name']) ?> · Room <?= h($d['room_number']) ?> · Consultation fee: <?= number_format((float)$d['consultation_fee']) ?> EGP</div>
      <div class="sched">
        <?php foreach ($rowsSch as $r): ?>
          <span><?= h($r['day_of_week']) ?> <?= substr($r['start_time'], 0, 5) ?>–<?= substr($r['end_time'], 0, 5) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <div><a class="btn" href="book.php?doctor_id=<?= (int)$d['doctor_id'] ?>">Book an Appointment</a></div>
  </article>
<?php endforeach; ?>
<?php require 'footer.php'; ?>
