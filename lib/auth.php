<?php
// Authentication. Βρίσκει ποιος παίκτης (R ή B) αντιστοιχεί στο token. Επιστρέφει null αν το token λείπει ή δεν υπάρχει.
function current_color(?string $token): ?string
{
    global $mysqli;

    if ($token === null || $token === '') {
        return null;
    }

    $st = $mysqli->prepare('SELECT piece_color FROM players WHERE token = ?');
    $st->bind_param('s', $token);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();   // null αν δεν βρέθηκε γραμμή

    return $row['piece_color'] ?? null;
}