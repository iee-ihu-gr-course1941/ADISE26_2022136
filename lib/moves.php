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