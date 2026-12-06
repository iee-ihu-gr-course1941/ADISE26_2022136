<?php
// Σύνδεση με τη MySQL. Το αρχείο αυτό θα το φορτώνουν όλα τα υπόλοιπα.

// Φορτώνουμε τις ρυθμίσεις (host, όνομα βάσης, χρήστης, κωδικός).
// Το __DIR__ είναι ο φάκελος αυτού του αρχείου (lib), το ../ ανεβαίνει ένα επίπεδο.
require_once __DIR__ . '/../private/db_upass.php';

try {
    // Δημιουργούμε τη σύνδεση. Η μεταβλητή $mysqli θα χρησιμοποιείται παντού στο API.
    $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, null, $DB_SOCKET);

    // Ορίζουμε κωδικοποίηση UTF-8 για την επικοινωνία με τη βάση.
    $mysqli->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Αν αποτύχει η σύνδεση, απαντάμε με σφάλμα 500 σε JSON και σταματάμε.
    // Δεν στέλνουμε το πραγματικό μήνυμα του σφάλματος, γιατί αποκαλύπτει πληροφορίες για τη βάση.
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['errormesg' => 'Database connection failed']);
    exit;
}