<?php
// Δείχνει τους παίκτες. Αν $color είναι null δείχνει και τους δύο, αλλιώς μόνο τον ζητούμενο.
// Σημείωση: δεν επιστρέφουμε ποτέ το token στα GET.
function show_users(?string $color): void
{
    global $mysqli;

    if ($color === null) {
        $result = $mysqli->query(
            'SELECT username, piece_color FROM players ORDER BY piece_color'
        );
    } else {
        // Prepared statement: το ? αντικαθίσταται με ασφάλεια από την τιμή, ώστε να μην γίνεται SQL injection.
        $st = $mysqli->prepare(
            'SELECT username, piece_color FROM players WHERE piece_color = ?'
        );
        $st->bind_param('s', $color);   // 's' = η τιμή είναι κείμενο (string)
        $st->execute();
        $result = $st->get_result();
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT);
}

// Είσοδος παίκτη: δεσμεύει το χρώμα $color για το όνομα που δόθηκε στο σώμα του αιτήματος.
function set_user(string $color, array $input): void
{
    global $mysqli;

    // Παίρνουμε το όνομα από το JSON. Το trim αφαιρεί κενά αρχή/τέλους.
    //$username = trim((string)($input['username'] ?? ''));
    $username = $input['username'] ?? '';
    $username = is_string($username) ? trim($username) : '';
    $username = mb_strtoupper($username); // Όλα τα ονόματα αποθηκεύονται με κεφαλαία, ώστε να είναι ίδια σε όλο το API, το score και το leaderboard.
    if ($username === '' || mb_strlen($username) > 20) {
        json_error(400, 'username is required (max 20 characters)');
    }

    // Τυχαίο token 32 χαρακτήρων (16 τυχαία bytes σε δεκαεξαδική μορφή).
    $token = bin2hex(random_bytes(16));

    // Ενημερώνουμε τη γραμμή ΜΟΝΟ αν η θέση είναι ελεύθερη (username IS NULL).
    // Ο έλεγχος και η αλλαγή γίνονται σε μία εντολή, ώστε δύο ταυτόχρονοι παίκτες να μην πάρουν το ίδιο χρώμα.
    $st = $mysqli->prepare(
        'UPDATE players SET username = ?, token = ?, last_action = NOW() WHERE piece_color = ? AND username IS NULL'
    );
    $st->bind_param('sss', $username, $token, $color);
    $st->execute();

    // Αν δεν άλλαξε καμία γραμμή, η θέση ήταν ήδη πιασμένη.
    if ($st->affected_rows !== 1) {
        json_error(400, 'This color is already taken');
    }

    update_game_status();

    // Επιστρέφουμε τα στοιχεία του παίκτη ΜΑΖΙ με το token (μόνο εδώ το βλέπει).
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        [['username' => $username, 'piece_color' => $color, 'token' => $token]],
        JSON_PRETTY_PRINT
    );
}