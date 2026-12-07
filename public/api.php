<?php
// Σημείο εισόδου του API: όλα τα αιτήματα φτάνουν πρώτα εδώ.

require_once __DIR__ . '/../lib/dbconnect.php';
require_once __DIR__ . '/../lib/util.php';
require_once __DIR__ . '/../lib/game.php';
require_once __DIR__ . '/../lib/users.php';

// Η μέθοδος του αιτήματος: GET, POST, PUT κ.λπ.
$method = $_SERVER['REQUEST_METHOD'];

// Το τμήμα του URL μετά το api.php, χωρίς καθέτους στο τέλος.
$path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');

// Το σώμα (body) του αιτήματος, που στέλνεται ως JSON. Αν δεν υπάρχει ή δεν είναι έγκυρο JSON, παίρνουμε κενό πίνακα.
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

// Δρομολόγηση.
if (preg_match('#^/v1/status$#D', $path)) {
    handle_status($method);
} elseif (preg_match('#^/v1/players(?:/([RB]))?$#D', $path, $matches)) {
    // Το (?:/([RB]))? σημαίνει: προαιρετικά / και ένα από τα R ή B. Αν υπάρχει, μπαίνει στο $matches[1].
    handle_player($method, $matches[1] ?? null, $input);
} else {
    json_error(404, 'Endpoint not found');
}

function handle_status(string $method): void
{
    if ($method === 'GET') {
        show_status();
    } else {
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για τα /v1/players: GET για προβολή, PUT για είσοδο (μόνο όταν έχει δοθεί χρώμα).
function handle_player(string $method, ?string $color, array $input): void
{
    if ($method === 'GET') {
        show_users($color);
    } elseif ($method === 'PUT' && $color !== null) {
        set_user($color, $input);
    } else {
        header($color === null ? 'Allow: GET' : 'Allow: GET, PUT');
        json_error(405, 'Method not allowed');
    }
}