<?php
// Κάθε αρχείο PHP ξεκινά με το <?php. Ό,τι υπάρχει πριν από αυτό εμφανίζεται ως απλό κείμενο.

// Λέμε στον client (browser, curl, Postman) ότι η απάντηση είναι JSON σε UTF-8.
header('Content-Type: application/json; charset=utf-8');

// Στέλνουμε την απάντηση. Η json_encode μετατρέπει έναν πίνακα της PHP σε JSON.
echo json_encode([
    'ok'   => true,                      // Δείχνει ότι το αίτημα έφτασε και εκτελέστηκε
    // Το $_SERVER['PATH_INFO'] είναι το τμήμα του URL μετά το api.php (π.χ. /v1/status).
    // Το ?? '' σημαίνει: αν δεν υπάρχει (π.χ. καλέσεις μόνο api.php), βάλε κενό κείμενο.
    'path' => $_SERVER['PATH_INFO'] ?? '',
]);