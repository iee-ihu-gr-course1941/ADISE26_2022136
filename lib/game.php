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

    // Δημιουργούμε το match με τα ονόματα των δύο παικτών.
    $mysqli->query(
        "INSERT INTO matches (red_name, blue_name)
         SELECT (SELECT username FROM players WHERE piece_color = 'R'),
                (SELECT username FROM players WHERE piece_color = 'B')"
    );
    $matchId = $mysqli->insert_id;

    // Η κάρτα στην άκρη είναι η τελευταία (θέση 4). Το χρώμα της δείχνει ποιος ξεκινά.
    $first = $cards[4]['stamp_color'];
    $st = $mysqli->prepare('UPDATE game_status SET p_turn = ?, match_id = ?');
    $st->bind_param('si', $first, $matchId);
    $st->execute();
}

// Επαναφέρει τα δεδομένα του παιχνιδιού στην αρχική κατάσταση, χωρίς να στείλει απάντηση.
// Επιστρέφει false αν κάτι πήγε στραβά. Το ιστορικό (matches) δεν σβήνεται.
function reset_game_data(): bool
{
    global $mysqli;

    // Transaction: όλες οι αλλαγές γίνονται μαζί ή καθόλου.
    $mysqli->begin_transaction();
    try {
        // Αν το match τρέχει ακόμα, κλείνει ως ακυρωμένο. Τα ήδη τελειωμένα δεν πειράζονται.
        $mysqli->query("UPDATE matches SET status = 'aborded', ended_at = NOW() WHERE status = 'started'");
        $mysqli->query('DELETE FROM board');
        $mysqli->query('INSERT INTO board SELECT * FROM board_empty');   // αντιγραφή της αρχικής διάταξης
        $mysqli->query('DELETE FROM game_cards');                        // καμία κάρτα σε παιχνίδι
        $mysqli->query('UPDATE players SET username = NULL, token = NULL');
        $mysqli->query("UPDATE game_status SET status = 'not active', p_turn = NULL, result = NULL, win_reason = NULL, match_id = NULL");
        $mysqli->commit();   // επιβεβαίωση όλων των αλλαγών
        return true;
    } catch (Throwable $e) {
        $mysqli->rollback(); // ακύρωση όλων αν κάτι πήγε στραβά
        return false;
    }
}

// Reset από τον χρήστη (POST /v1/board): κάνει το reset και επιστρέφει το νέο status. Απαιτεί token παίκτη όσο το παιχνίδι τρέχει.
function reset_game(?string $token): void
{
    // Παιχνίδι που τρέχει ή περιμένει αντίπαλο: μόνο οι παίκτες του μπορούν να το μηδενίσουν.
    $status = read_status()['status'];
    if (in_array($status, ['initialized', 'started'], true) && current_color($token) === null) {
        json_error(403, 'Only a player of this game can reset it');
    }

    if (!reset_game_data()) {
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

    // Το match του παιχνιδιού που ακυρώνεται λόγω timeout σημειώνεται ως aborded στον πίνακα matches
    $mysqli->query(
        "UPDATE matches m JOIN game_status g ON g.match_id = m.match_id
         SET m.status = 'aborded', m.ended_at = NOW()
         WHERE g.status = 'started' AND g.last_change < NOW() - INTERVAL 3 MINUTE"
    );

    // Παιχνίδι σε εξέλιξη: ο παίκτης που έχει σειρά δεν έπαιξε για 3 λεπτά, άρα το παιχνίδι ακυρώνεται.
    // Το p_turn δεν αλλάζει, ώστε να φαίνεται ποιος έφυγε.
    $mysqli->query(
        "UPDATE game_status SET status = 'aborded' WHERE status = 'started' AND last_change < NOW() - INTERVAL 3 MINUTE"
    );

    // Ένας παίκτης περιμένει αντίπαλο πάνω από 5 λεπτά: ελευθερώνεται η θέση του.
    $result = $mysqli->query(
        "SELECT 1 FROM game_status WHERE status = 'initialized' AND last_change < NOW() - INTERVAL 5 MINUTE"
    );
    if ($result->num_rows === 1) {
        $mysqli->query('UPDATE players SET username = NULL, token = NULL');
        $mysqli->query("UPDATE game_status SET status = 'not active'");
    }
    // Παιχνίδι που τελείωσε ή ακυρώθηκε και έμεινε έτσι 1 λεπτό: αυτόματο reset,
    // ώστε η σελίδα να ξεκινά πάντα από την αρχική φάση (είσοδος παικτών).
    $result = $mysqli->query(
        "SELECT 1 FROM game_status WHERE status IN ('ended', 'aborded') AND last_change < NOW() - INTERVAL 1 MINUTE"
    );
    if ($result->num_rows === 1) {
        reset_game_data();
    }
}


// Επιστρέφει το score του τρέχοντος match (404 αν δεν έχει ξεκινήσει).
function show_match(): void
{
    global $mysqli;

    // Το match του τρέχοντος παιχνιδιού: το match_id γράφεται στο game_status όταν ξεκινά το παιχνίδι
    // και μηδενίζεται στο reset. Πριν μπουν και οι δύο παίκτες δεν υπάρχει, άρα δεν δείχνουμε score.
    $row = $mysqli->query(
        'SELECT m.match_id, m.red_name, m.blue_name, m.status, m.result, m.win_reason,
                m.moves, m.red_captures, m.blue_captures, m.started_at, m.ended_at
         FROM game_status g
         JOIN matches m ON m.match_id = g.match_id'
    )->fetch_assoc();

    if ($row === null) {
        json_error(404, 'No match yet');
    }
    foreach (['match_id', 'moves', 'red_captures', 'blue_captures'] as $k) {
        $row[$k] = (int)$row[$k];
    }

    // Νίκες μεταξύ των δύο παικτών σε matches που έπαιξαν μεταξύ τους (όποιο χρώμα κι αν είχαν).
    $a = $row['red_name'];
    $b = $row['blue_name'];
    $st = $mysqli->prepare(
        "SELECT
            COALESCE(SUM((red_name = ? AND result = 'R') OR (blue_name = ? AND result = 'B')), 0) AS a_wins,
            COALESCE(SUM((red_name = ? AND result = 'R') OR (blue_name = ? AND result = 'B')), 0) AS b_wins
         FROM matches
         WHERE status = 'ended'
           AND ((red_name = ? AND blue_name = ?) OR (red_name = ? AND blue_name = ?))"
    );
    $st->bind_param('ssssssss', $a, $a, $b, $b, $a, $b, $b, $a);
    $st->execute();
    $wins = $st->get_result()->fetch_assoc();

    // Το red_wins είναι οι νίκες του παίκτη που είναι Red στο τρέχον match, το blue_wins του Blue.
    $row['red_wins']  = (int)$wins['a_wins'];
    $row['blue_wins'] = (int)$wins['b_wins'];

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([$row], JSON_PRETTY_PRINT);
}

// Leaderboard: οι 5 παίκτες με τις περισσότερες νίκες (μόνο από matches που τελείωσαν κανονικά).
// Κάθε match δίνει δύο γραμμές (μία για το Red, μία για το Blue) και τις ενώνουμε με UNION ALL,
// ώστε το ίδιο όνομα να αθροίζεται όποιο χρώμα κι αν είχε.
function show_leaderboard(): void
{
    global $mysqli;

    $result = $mysqli->query(
        "SELECT name AS username,
                SUM(won) AS wins,
                SUM(won AND win_reason = 'master captured') AS wins_master,
                SUM(won AND win_reason = 'temple reached')  AS wins_temple,
                SUM(captures) AS captures,
                COUNT(*) AS games
         FROM (
             SELECT red_name AS name, (result = 'R') AS won, win_reason, red_captures AS captures
             FROM matches WHERE status = 'ended'
             UNION ALL
             SELECT blue_name AS name, (result = 'B') AS won, win_reason, blue_captures AS captures
             FROM matches WHERE status = 'ended'
         ) AS t
         GROUP BY name
         ORDER BY wins DESC, captures DESC, name ASC
         LIMIT 5"
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    // Η SUM επιστρέφει κείμενο, τα μετατρέπουμε σε αριθμούς.
    foreach ($rows as &$row) {
        foreach (['wins', 'wins_master', 'wins_temple', 'captures', 'games'] as $k) {
            $row[$k] = (int)$row[$k];
        }
    }
    unset($row);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($rows, JSON_PRETTY_PRINT);
}