<?php
// Δηλώνουμε ότι η απάντηση του API θα είναι σε μορφή JSON και κωδικοποίηση UTF-8
header('Content-Type: application/json; charset=utf-8');

// Στοιχεία σύνδεσης με τη τοπική βάση δεδομένων (XAMPP)
$host = 'localhost';
$dbname = 'onitama_db';
$username = 'root';
$password = ''; // Στο XAMPP συνήθως είναι κενός

try {
    // Δημιουργούμε τη σύνδεση PDO προς τη βάση onitama_db
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password,
        [
            // Να βγάζει εξαίρεση (exception) αν υπάρξει σφάλμα στη βάση
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Να επιστρέφει τις γραμμές ως associative arrays (με όνομα στήλης)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    // Αν αποτύχει η σύνδεση, στέλνουμε HTTP 500 και μήνυμα λάθους σε JSON
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Αποτυχία σύνδεσης στη βάση δεδομένων'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}