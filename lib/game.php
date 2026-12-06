<?php
// Επιστρέφει την κατάσταση του παιχνιδιού σε JSON.
function show_status(): void
{
    global $mysqli; // Χρησιμοποιούμε τη σύνδεση που φτιάχνει το dbconnect.php

    $result = $mysqli->query(
        'SELECT status, p_turn, result, win_reason, last_change FROM game_status'
    );

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT);
}