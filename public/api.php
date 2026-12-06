<?php
// Σημείο εισόδου του API: όλα τα αιτήματα φτάνουν πρώτα εδώ.

// Φορτώνουμε τα υπόλοιπα αρχεία. Το __DIR__ είναι ο φάκελος public, το ../ ανεβαίνει ένα επίπεδο.
require_once __DIR__ . '/../lib/dbconnect.php';
require_once __DIR__ . '/../lib/util.php';
require_once __DIR__ . '/../lib/game.php';

// Η μέθοδος του αιτήματος: GET, POST, PUT κ.λπ.
$method = $_SERVER['REQUEST_METHOD'];

// Το τμήμα του URL μετά το api.php (π.χ. /v1/status).
// Το rtrim αφαιρεί τυχόν καθέτους στο τέλος, ώστε το /v1/status/ να ισοδυναμεί με το /v1/status.
$path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');

// Δρομολόγηση: ελέγχουμε τη διαδρομή με preg_match (κανονική έκφραση).
// Το ^ σημαίνει αρχή, το $ τέλος, και το D εξασφαλίζει ότι δεν υπάρχει τίποτα μετά το τέλος.
if (preg_match('#^/v1/status$#D', $path)) {
    handle_status($method);
} else {
    // Οποιαδήποτε άλλη διαδρομή δεν υπάρχει.
    json_error(404, 'Endpoint not found');
}

// Χειριστής για το /v1/status: επιτρέπεται μόνο GET.
function handle_status(string $method): void
{
    if ($method === 'GET') {
        show_status();
    } else {
        // Το header Allow λέει στον client ποιες μέθοδοι επιτρέπονται.
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
}