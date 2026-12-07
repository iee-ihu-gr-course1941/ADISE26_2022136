<?php
// Επιστρέφει όλες τις 25 θέσεις του ταμπλό σε JSON.
// Η σειρά είναι από y=5 (πάνω, πλευρά του Blue) προς y=1 (κάτω, πλευρά του Red).
function show_board(): void
{
    global $mysqli;

    $result = $mysqli->query('SELECT x, y, piece_color, piece FROM board ORDER BY y DESC, x ASC');

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT);
}