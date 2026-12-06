<?php
// Στέλνει σφάλμα σε μορφή JSON και σταματά την εκτέλεση.
// $code: ο HTTP κωδικός (π.χ. 400 κακό αίτημα, 404 δεν βρέθηκε, 405 λάθος μέθοδος).
// $message: το κείμενο που θα δει ο client στο πεδίο errormesg.
function json_error(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['errormesg' => $message]);
    exit; // Σταματάμε εδώ, τίποτα άλλο δεν εκτελείται.
}