<?php
// Φέρνουμε τη σύνδεση με τη βάση από το db.php
require_once 'db.php';

// Αν φτάσαμε ως εδώ χωρίς σφάλμα, η σύνδεση πέτυχε και επιστρέφουμε απάντηση σε JSON
echo json_encode([
    'status' => 'ok',
    'message' => 'Η σύνδεση με τη MySQL πέτυχε!'
], JSON_UNESCAPED_UNICODE);