<?php
// Επιστρέφει την κατάσταση του παιχνιδιού σε JSON.
// Το πεδίο must_pass είναι true όταν ο παίκτης που έχει σειρά δεν έχει καμία νόμιμη κίνηση (αδιέξοδο).
function show_status(): void
{
    global $mysqli; // Χρησιμοποιούμε τη σύνδεση που φτιάχνει το dbconnect.php

    $result = $mysqli->query(
        'SELECT status, p_turn, result, win_reason, last_change FROM game_status'
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as &$row) {
        $row['must_pass'] = $row['status'] === 'started'
            && $row['p_turn'] !== null
            && !player_has_moves($row['p_turn']);
    }
    unset($row);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($rows, JSON_PRETTY_PRINT);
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

    // Αν το status μόλις άλλαξε σε 'started' (affected_rows = 1), ξεκινά το παιχνίδι.
    // Το affected_rows προστατεύει από διπλή έναρξη αν δύο παίκτες μπουν ταυτόχρονα.
    if ($status === 'started' && $st->affected_rows === 1) {
        start_game();
    }
}

// Μοιράζει τις κάρτες και ορίζει ποιος παίζει πρώτος.
function start_game(): void
{
    global $mysqli;

    // 5 τυχαίες κάρτες (ORDER BY RAND() τις ανακατεύει, το LIMIT 5 κρατά τις πρώτες 5).
    $result = $mysqli->query('SELECT card_name, stamp_color FROM cards ORDER BY RAND() LIMIT 5');
    $cards = $result->fetch_all(MYSQLI_ASSOC);

    // Ποιος παίρνει ποια: οι δύο πρώτες στο Red, οι δύο επόμενες στο Blue, η τελευταία στην άκρη (S).
    $owners = ['R', 'R', 'B', 'B', 'S'];

    $st = $mysqli->prepare('INSERT INTO game_cards (card_name, owner) VALUES (?, ?)');
    foreach ($cards as $i => $card) {
        $name  = $card['card_name'];
        $owner = $owners[$i];
        $st->bind_param('ss', $name, $owner);
        $st->execute();
    }

    // Η κάρτα στην άκρη είναι η τελευταία (θέση 4). Το χρώμα της δείχνει ποιος ξεκινά.
    $first = $cards[4]['stamp_color'];
    $st = $mysqli->prepare('UPDATE game_status SET p_turn = ?');
    $st->bind_param('s', $first);
    $st->execute();
}

// Επαναφέρει ολόκληρο το παιχνίδι στην αρχική κατάσταση.
function reset_game(): void
{
    global $mysqli;

    // Transaction: όλες οι αλλαγές γίνονται μαζί ή καθόλου.
    $mysqli->begin_transaction();
    try {
        $mysqli->query('DELETE FROM board');
        $mysqli->query('INSERT INTO board SELECT * FROM board_empty');   // αντιγραφή της αρχικής διάταξης
        $mysqli->query('DELETE FROM game_cards');                        // καμία κάρτα σε παιχνίδι
        $mysqli->query('UPDATE players SET username = NULL, token = NULL');
        $mysqli->query(
            "UPDATE game_status
             SET status = 'not active', p_turn = NULL, result = NULL, win_reason = NULL"
        );
        $mysqli->commit();   // επιβεβαίωση όλων των αλλαγών
    } catch (Throwable $e) {
        $mysqli->rollback(); // ακύρωση όλων αν κάτι πήγε στραβά
        json_error(500, 'Reset failed');
    }

    show_status();
}

// Διαβάζει τη γραμμή του game_status ως πίνακα (status, p_turn, result κ.λπ.).
function read_status(): array
{
    global $mysqli;
    return $mysqli->query('SELECT * FROM game_status')->fetch_assoc();
}

// Ελέγχει για timeout. Καλείται στην αρχή κάθε αιτήματος.
function expire_game(): void
{
    global $mysqli;

    // Παιχνίδι σε εξέλιξη: ο παίκτης που έχει σειρά δεν έπαιξε για 5 λεπτά, άρα το παιχνίδι ακυρώνεται.
    // Το p_turn δεν αλλάζει, ώστε να φαίνεται ποιος έφυγε.
    $mysqli->query(
        "UPDATE game_status SET status = 'aborded'
         WHERE status = 'started' AND last_change < NOW() - INTERVAL 5 MINUTE"
    );

    // Ένας παίκτης περιμένει αντίπαλο πάνω από 5 λεπτά: ελευθερώνεται η θέση του.
    $result = $mysqli->query(
        "SELECT 1 FROM game_status
         WHERE status = 'initialized' AND last_change < NOW() - INTERVAL 5 MINUTE"
    );
    if ($result->num_rows === 1) {
        $mysqli->query('UPDATE players SET username = NULL, token = NULL');
        $mysqli->query("UPDATE game_status SET status = 'not active'");
    }
}