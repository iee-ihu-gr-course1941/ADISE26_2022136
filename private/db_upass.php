<?php
// Ρυθμίσεις σύνδεσης με τη MySQL.
// Αυτό το αρχείο (.example) ανεβαίνει στο GitHub ως υπόδειγμα.
// Το πραγματικό db_upass.php έχει τις ίδιες γραμμές και ΔΕΝ ανεβαίνει (.gitignore).

$DB_HOST   = 'localhost';  // Διεύθυνση του server της MySQL
$DB_NAME   = 'onitama';    // Όνομα της βάσης (θα τη φτιάξουμε στο επόμενο στάδιο)
$DB_USER   = 'root';       // Χρήστης της MySQL (στο XAMPP είναι το root)
$DB_PASS   = '';           // Κωδικός (στο XAMPP είναι κενός)
$DB_SOCKET = null;         // Διαδρομή socket. Στον υπολογιστή σου null, στον server της σχολής θα χρειαστεί τιμή