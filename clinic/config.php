<?php
// ---------- Secure database connection using PDO (PostgreSQL) ----------
$pdo = new PDO(
    'pgsql:host=localhost;port=5432;dbname=clinic_db',
    'postgres',
    'bodyamin2007',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errors are thrown as exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared statements
    ]
);

// Escapes output to protect against XSS
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$STATUSES = ['Booked', 'Completed', 'Cancelled'];
$DAYS     = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
