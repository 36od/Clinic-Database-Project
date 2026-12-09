<?php
require 'config.php';

// Per specialty: completed visits and revenue
// - LEFT JOIN keeps specialties that have no completed visits (they show 0)
// - COUNT counts completed appointments only; SUM adds the doctor's fee for each of them (NULL when there are none, shown as 0)
// - GROUP BY aggregates the rows per specialty
$sql = "SELECT s.name,
               COUNT(a.appointment_id) AS visits,
               SUM(d.consultation_fee) AS revenue
        FROM specialties s
        LEFT JOIN doctors d ON d.specialty_id = s.specialty_id
        LEFT JOIN appointments a ON a.doctor_id = d.doctor_id AND a.status = 'Completed'
        GROUP BY s.specialty_id, s.name
        ORDER BY s.name";
$rows = $pdo->query($sql)->fetchAll();
require 'header.php';
?>
<h1>Completed Visits and Revenue Report</h1>
<table>
  <tr><th>Specialty</th><th>Completed Visits</th><th>Total Revenue (EGP)</th></tr>
  <?php $totalVisits = 0; $totalRevenue = 0; foreach ($rows as $r): $totalVisits += (int)$r['visits']; $totalRevenue += (float)$r['revenue']; ?>
  <tr>
    <td><?= h($r['name']) ?></td>
    <td><?= (int)$r['visits'] ?></td>
    <td><?= number_format((float)$r['revenue'], 2) ?></td>
  </tr>
  <?php endforeach; ?>
  <tfoot><tr><td>Total</td><td><?= $totalVisits ?></td><td><?= number_format($totalRevenue, 2) ?></td></tr></tfoot>
</table>
<?php require 'footer.php'; ?>
