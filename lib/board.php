<?php
// Διαβάζει το ταμπλό από τη βάση ως πίνακα από 25 θέσεις.
// Η σειρά είναι από y=5 (πάνω, πλευρά του Blue) προς y=1 (κάτω, πλευρά του Red).
function read_board(): array
{
    global $mysqli;

    $result = $mysqli->query('SELECT x, y, piece_color, piece FROM board ORDER BY y DESC, x ASC');
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    // Μετατρέπουμε τα x,y σε αριθμούς (η βάση τα επιστρέφει ως κείμενο).
    foreach ($rows as &$row) {
        $row['x'] = (int)$row['x'];
        $row['y'] = (int)$row['y'];
    }
    unset($row);

    return $rows;
}

// Δείχνει το ταμπλό. Αν το token ανήκει στον παίκτη που έχει σειρά και το παιχνίδι τρέχει,
// προσθέτει σε κάθε πιόνι του τις νόμιμες κινήσεις (πεδίο 'moves').
function show_board(?string $token): void
{
    $rows = read_board();

    $color = current_color($token);
    if ($color !== null) {
        $status = read_status();
        if ($status['status'] === 'started' && $status['p_turn'] === $color) {
            add_valid_moves_to_board($rows, $color);
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($rows, JSON_PRETTY_PRINT);
}