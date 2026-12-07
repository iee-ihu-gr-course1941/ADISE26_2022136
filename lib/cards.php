<?php
// Δείχνει τις 5 κάρτες που παίζονται: ποιος κρατά ποια (R, B ή S = στην άκρη) και τις κινήσεις τους.
function show_cards(): void
{
    global $mysqli;

    // JOIN: ενώνουμε τον πίνακα game_cards (ποιος έχει ποια) με τον cards (χρώμα κάρτας).
    $result = $mysqli->query(
        "SELECT gc.owner, c.card_name, c.stamp_color
         FROM game_cards gc
         JOIN cards c ON c.card_name = gc.card_name
         ORDER BY FIELD(gc.owner, 'R', 'B', 'S'), c.card_name"
    );
    $cards = $result->fetch_all(MYSQLI_ASSOC);

    // Φέρνουμε και τις κινήσεις των καρτών.
    $result = $mysqli->query('SELECT card_name, dx, dy FROM card_moves ORDER BY card_name, dx, dy');
    $moves = [];
    foreach ($result->fetch_all(MYSQLI_ASSOC) as $m) {
        // Ομαδοποιούμε ανά κάρτα. Το (int) μετατρέπει το κείμενο σε αριθμό.
        $moves[$m['card_name']][] = ['dx' => (int)$m['dx'], 'dy' => (int)$m['dy']];
    }

    // Βάζουμε σε κάθε κάρτα τη λίστα με τις κινήσεις της.
    foreach ($cards as &$card) {
        $card['moves'] = $moves[$card['card_name']];
    }
    unset($card);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($cards, JSON_PRETTY_PRINT);
}