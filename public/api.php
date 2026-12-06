<?php
// Φορτώνουμε τη σύνδεση με τη βάση.
require_once __DIR__ . '/../lib/dbconnect.php';

header('Content-Type: application/json; charset=utf-8');

// Διαβάζουμε τη μοναδική γραμμή του game_status.
$result = $mysqli->query('SELECT * FROM game_status');

// fetch_all επιστρέφει όλες τις γραμμές ως πίνακα. JSON_PRETTY_PRINT το κάνει ευανάγνωστο.
echo json_encode($result->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT);