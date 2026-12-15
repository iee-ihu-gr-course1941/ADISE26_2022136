<?php
// Επιστρέφει τις κάρτες που κρατά ο παίκτης $color, μαζί με τις κινήσεις τους.
// Μορφή: ['elephant' => [[-1,0],[-1,1],[1,0],[1,1]], 'rabbit' => [...]]
function get_hand(string $color): array
{
    global $mysqli;

    $st = $mysqli->prepare(
        'SELECT gc.card_name, cm.dx, cm.dy
         FROM game_cards gc
         JOIN card_moves cm ON cm.card_name = gc.card_name
         WHERE gc.owner = ?'
    );
    $st->bind_param('s', $color);
    $st->execute();

    $hand = [];
    foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $hand[$r['card_name']][] = [(int)$r['dx'], (int)$r['dy']];
    }
    return $hand;
}

// Προσθέτει σε κάθε πιόνι του παίκτη $color το πεδίο 'moves' με τις νόμιμες κινήσεις του.
// Κάθε κίνηση είναι: ['card' => όνομα κάρτας, 'x' => νέο x, 'y' => νέο y].
function add_valid_moves_to_board(array &$rows, string $color): void
{
    $hand = get_hand($color);

    // Το Red κινείται με τα dx,dy όπως είναι. Το Blue με αντεστραμμένα (πολλαπλασιασμός με -1).
    $sign = ($color === 'R') ? 1 : -1;

    // Φτιάχνουμε έναν πίνακα $board[x][y] που δείχνει (με αναφορά &) στην αντίστοιχη γραμμή του $rows.
    // Έτσι ό,τι γράφουμε στο $board[x][y] γράφεται και στο $rows.
    $board = [];
    foreach ($rows as &$row) {
        $board[$row['x']][$row['y']] = &$row;
    }
    unset($row);

    for ($x = 1; $x <= 5; $x++) {
        for ($y = 1; $y <= 5; $y++) {
            // Μας ενδιαφέρουν μόνο τα δικά μας πιόνια.
            if ($board[$x][$y]['piece_color'] !== $color) {
                continue;
            }

            $board[$x][$y]['moves'] = [];

            foreach ($hand as $card => $moves) {
                foreach ($moves as [$dx, $dy]) {
                    $nx = $x + $sign * $dx;
                    $ny = $y + $sign * $dy;

                    // Έξω από το ταμπλό: δεν επιτρέπεται.
                    if ($nx < 1 || $nx > 5 || $ny < 1 || $ny > 5) {
                        continue;
                    }
                    // Δικό μας πιόνι στον προορισμό: δεν επιτρέπεται.
                    if ($board[$nx][$ny]['piece_color'] === $color) {
                        continue;
                    }

                    $board[$x][$y]['moves'][] = ['card' => $card, 'x' => $nx, 'y' => $ny];
                }
            }
        }
    }
}

// Εκτελεί την κίνηση του πιονιού από τη θέση ($x,$y) στη θέση που δίνεται στο $input (x, y, card).
function move_piece(int $x, int $y, array $input, ?string $token): void
{
    global $mysqli;

    // 1. Ποιος είσαι;
    $color = current_color($token);
    if ($color === null) {
        json_error(403, 'You are not a player of this game');
    }

    // 2. Έλεγχος του σώματος του αιτήματος. Τα x,y πρέπει να είναι ακέραιοι αριθμοί και η card κείμενο.
    $card = $input['card'] ?? null;
    $nx   = $input['x'] ?? null;
    $ny   = $input['y'] ?? null;
    if (!is_string($card) || !is_int($nx) || !is_int($ny)) {
        json_error(400, 'Body must contain card (text) and x, y (numbers)');
    }

    // 3. Ξεκινά το transaction. Η $fail ακυρώνει τα πάντα και στέλνει σφάλμα.
    $mysqli->begin_transaction();
    $fail = function (int $code, string $message) use ($mysqli): void {
        $mysqli->rollback();
        json_error($code, $message);
    };

    // Κλειδώνουμε τη γραμμή του status. Ένα δεύτερο ταυτόχρονο αίτημα θα περιμένει εδώ.
    $status = $mysqli->query('SELECT * FROM game_status FOR UPDATE')->fetch_assoc();
    if ($status['status'] !== 'started') {
        $fail(400, 'Game is not in action');
    }
    if ($status['p_turn'] !== $color) {
        $fail(403, 'It is not your turn');
    }

    // 4. Υπολογίζουμε τις νόμιμες κινήσεις και ψάχνουμε αν η ζητούμενη υπάρχει.
    $rows = read_board();
    add_valid_moves_to_board($rows, $color);

    $legal = false;
    $moverPiece = null;   // 'M' ή 'S' (τι πιόνι κινείται)
    foreach ($rows as $r) {
        if ($r['x'] === $x && $r['y'] === $y && $r['piece_color'] === $color) {
            $moverPiece = $r['piece'];
            foreach ($r['moves'] as $m) {
                if ($m['card'] === $card && $m['x'] === $nx && $m['y'] === $ny) {
                    $legal = true;
                    break;
                }
            }
        }
    }
    if (!$legal) {
        $fail(400, 'This move is illegal');
    }

    // 5. Τι υπάρχει στον προορισμό (για να δούμε αν αιχμαλωτίζουμε τον master).
    $targetPiece = null;
    foreach ($rows as $r) {
        if ($r['x'] === $nx && $r['y'] === $ny) {
            $targetPiece = $r['piece'];
        }
    }

    // 6. Μετακίνηση του πιονιού: γράφουμε στον προορισμό, αδειάζουμε την αφετηρία.
    $st = $mysqli->prepare('UPDATE board SET piece_color = ?, piece = ? WHERE x = ? AND y = ?');
    $st->bind_param('ssii', $color, $moverPiece, $nx, $ny);
    $st->execute();

    $st = $mysqli->prepare('UPDATE board SET piece_color = NULL, piece = NULL WHERE x = ? AND y = ?');
    $st->bind_param('ii', $x, $y);
    $st->execute();

    // 7. Έλεγχος νίκης.
    $winReason = null;
    if ($targetPiece === 'M') {
        // Αιχμαλώτισες τον master του αντιπάλου.
        $winReason = 'master captured';
    } elseif ($moverPiece === 'M' && $nx === 3
        && (($color === 'R' && $ny === 5) || ($color === 'B' && $ny === 1))) {
        // Ο master σου έφτασε στον ναό του αντιπάλου (μεσαίο τετράγωνο της πίσω γραμμής του).
        $winReason = 'temple reached';
    }

    // 8. Ανταλλαγή καρτών: η κάρτα που έπαιξες πάει στην άκρη και παίρνεις αυτή που ήταν εκεί.
    swap_with_side($color, $card);

    // 8α. Στατιστικά match: +1 κίνηση, και +1 capture αν υπήρχε πιόνι αντιπάλου στον προορισμό.
    $captured = ($targetPiece !== null) ? 1 : 0;
    $capCol   = ($color === 'R') ? 'red_captures' : 'blue_captures';   // μόνο από δύο σταθερές, όχι από τον χρήστη
    $st = $mysqli->prepare("UPDATE matches SET moves = moves + 1, $capCol = $capCol + ? WHERE match_id = ?");
    $st->bind_param('ii', $captured, $status['match_id']);
    $st->execute();

    // 9. Τέλος παιχνιδιού ή αλλαγή σειράς.
    if ($winReason !== null) {
        $st = $mysqli->prepare("UPDATE game_status SET status = 'ended', p_turn = NULL, result = ?, win_reason = ?");
        $st->bind_param('ss', $color, $winReason);
        $st->execute();

        // Γράφουμε το τελικό αποτέλεσμα και στο match. Από εδώ και πέρα μετράει στο leaderboard.
        $st = $mysqli->prepare("UPDATE matches SET status = 'ended', ended_at = NOW(), result = ?, win_reason = ? WHERE match_id = ?");
        $st->bind_param('ssi', $color, $winReason, $status['match_id']);
        $st->execute();
    } else {
        $next = ($color === 'R') ? 'B' : 'R';
        $st = $mysqli->prepare('UPDATE game_status SET p_turn = ?');
        $st->bind_param('s', $next);
        $st->execute();
    }

    // 10. Σημειώνουμε ότι ο παίκτης ήταν ενεργός (θα χρησιμεύσει στο timeout).
    $st = $mysqli->prepare('UPDATE players SET last_action = NOW() WHERE piece_color = ?');
    $st->bind_param('s', $color);
    $st->execute();

    // Επιβεβαίωση όλων των αλλαγών.
    $mysqli->commit();

    // Επιστρέφουμε το νέο ταμπλό.
    show_board($token);
}


// Επιστρέφει true αν ο παίκτης $color έχει τουλάχιστον μία νόμιμη κίνηση με τις κάρτες του.
function player_has_moves(string $color): bool
{
    $rows = read_board();
    add_valid_moves_to_board($rows, $color);

    foreach ($rows as $r) {
        // Μόνο τα πιόνια του παίκτη έχουν πεδίο 'moves'. Αν κάποιο έχει έστω μία κίνηση, δεν είναι αδιέξοδο.
        if (!empty($r['moves'])) {
            return true;
        }
    }
    return false;
}

// Ανταλλάσσει την κάρτα $card του παίκτη $color με την κάρτα που βρίσκεται στην άκρη.
function swap_with_side(string $color, string $card): void
{
    global $mysqli;

    $side = $mysqli->query("SELECT card_name FROM game_cards WHERE owner = 'S'")->fetch_assoc()['card_name'];

    // Η κάρτα της άκρης πάει στον παίκτη...
    $st = $mysqli->prepare('UPDATE game_cards SET owner = ? WHERE card_name = ?');
    $st->bind_param('ss', $color, $side);
    $st->execute();

    // ...και η κάρτα που έπαιξε ή άφησε πάει στην άκρη.
    $st = $mysqli->prepare("UPDATE game_cards SET owner = 'S' WHERE card_name = ?");
    $st->bind_param('s', $card);
    $st->execute();
}

// Πάσο λόγω αδιεξόδου: ο παίκτης που δεν έχει κίνηση ανταλλάσσει μία κάρτα με την άκρη και περνά τη σειρά.
function pass_turn(array $input, ?string $token): void
{
    global $mysqli;

    $color = current_color($token);
    if ($color === null) {
        json_error(403, 'You are not a player of this game');
    }

    $card = $input['card'] ?? null;
    if (!is_string($card)) {
        json_error(400, 'Body must contain card (text)');
    }

    $mysqli->begin_transaction();
    $fail = function (int $code, string $message) use ($mysqli): void {
        $mysqli->rollback();
        json_error($code, $message);
    };

    // Κλείδωμα του status, όπως και στην κίνηση.
    $status = $mysqli->query('SELECT * FROM game_status FOR UPDATE')->fetch_assoc();
    if ($status['status'] !== 'started') {
        $fail(400, 'Game is not in action');
    }
    if ($status['p_turn'] !== $color) {
        $fail(403, 'It is not your turn');
    }

    // Το πάσο επιτρέπεται ΜΟΝΟ αν δεν υπάρχει καμία νόμιμη κίνηση.
    if (player_has_moves($color)) {
        $fail(400, 'You have legal moves, you cannot pass');
    }

    // Η κάρτα πρέπει να είναι στο χέρι σου.
    $st = $mysqli->prepare('SELECT 1 FROM game_cards WHERE card_name = ? AND owner = ?');
    $st->bind_param('ss', $card, $color);
    $st->execute();
    if ($st->get_result()->num_rows === 0) {
        $fail(400, 'You do not hold this card');
    }

    swap_with_side($color, $card);

    // Η σειρά περνά στον αντίπαλο.
    $next = ($color === 'R') ? 'B' : 'R';
    $st = $mysqli->prepare('UPDATE game_status SET p_turn = ?');
    $st->bind_param('s', $next);
    $st->execute();

    $st = $mysqli->prepare('UPDATE players SET last_action = NOW() WHERE piece_color = ?');
    $st->bind_param('s', $color);
    $st->execute();

    $mysqli->commit();

    show_status();
}