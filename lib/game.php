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

// Ενημερώνει το status ανάλογα με το πόσοι παίκτες έχουν μπει (0, 1 ή 2).
function update_game_status(): void
{
    global $mysqli;

    $result = $mysqli->query('SELECT COUNT(*) AS n FROM players WHERE username IS NOT NULL');
    $n = (int)$result->fetch_assoc()['n'];

    // Ο αριθμός των παικτών είναι ο δείκτης στη λίστα: 0 -> not active, 1 -> initialized, 2 -> started.
    $statuses = ['not active', 'initialized', 'started'];
    $status = $statuses[$n];

    // Αλλάζουμε μόνο αν το παιχνίδι δεν έχει ήδη τελειώσει (ended/aborded).
    $st = $mysqli->prepare(
        "UPDATE game_status SET status = ? WHERE status IN ('not active', 'initialized')"
    );
    $st->bind_param('s', $status);
    $st->execute();
}