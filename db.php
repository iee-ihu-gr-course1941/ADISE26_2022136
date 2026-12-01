<?php
declare(strict_types=1); // Ενεργοποιεί αυστηρούς ελέγχους τύπων στην PHP για λιγότερα σφάλματα

// Δηλώνουμε ότι το API επιστρέφει δεδομένα σε μορφή JSON με κωδικοποίηση UTF-8
header('Content-Type: application/json; charset=utf-8');

// Στοιχεία σύνδεσης με τη βάση δεδομένων στο τοπικό XAMPP
$host = '127.0.0.1';    // Διεύθυνση διακομιστή MySQL (localhost / IP)
$dbName = 'onitama_db'; // Το όνομα της βάσης που δημιουργήσαμε
$username = 'root';     // Βασικός χρήστης MySQL στο XAMPP
$password = '';         // Κενός κωδικός από προεπιλογή στο τοπικό XAMPP
$charset = 'utf8';   // Κωδικοποίηση χαρακτήρων συμβατή με τη βάση μας

// Data Source Name (DSN): λέει στο PDO ποιον driver και ποια βάση θα χρησιμοποιήσει
$dsn = "mysql:host={$host};dbname={$dbName};charset={$charset}";

// Ρυθμίσεις ασφάλειας και συμπεριφοράς του PDO
$options = [
    // Πετάει PDOException σε κάθε σφάλμα βάσης ώστε να το πιάνουμε με try/catch
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    // Επιστρέφει τα αποτελέσματα των SELECT ως associative arrays (π.χ. $row['id'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Απενεργοποιεί την προσομοίωση prepared statements και χρησιμοποιεί πραγματικά της MySQL
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // Δημιουργία του αντικειμένου σύνδεσης PDO που θα χρησιμοποιούν τα endpoints
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Αν αποτύχει η σύνδεση, επιστρέφουμε HTTP 500 (Internal Server Error) σε JSON
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Database connection failed',
        // Κατά την ανάπτυξη βοηθάει να βλέπεις το μήνυμα σφάλματος
        'details' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
    exit; // Σταματάμε αμέσως την εκτέλεση του script
}

/**
 * Βοηθητική συνάρτηση για ενιαίες απαντήσεις JSON από τα endpoints.
 *
 * @param array<string, mixed> $data Τα δεδομένα που θα σταλούν στον client
 * @param int $statusCode Ο HTTP κωδικός κατάστασης (π.χ. 200, 201, 400, 404)
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}