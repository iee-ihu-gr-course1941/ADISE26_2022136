<?php

ini_set('display_errors', '0');
// Καταγραφή σφαλμάτων PHP στο logs/php-error.log (χρήσιμο για debug στον server).
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

// Σημείο εισόδου του API: όλα τα αιτήματα φτάνουν πρώτα εδώ.

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/board.php';
require_once __DIR__ . '/../lib/cards.php';
require_once __DIR__ . '/../lib/dbconnect.php';
require_once __DIR__ . '/../lib/game.php';
require_once __DIR__ . '/../lib/moves.php';
require_once __DIR__ . '/../lib/users.php';
require_once __DIR__ . '/../lib/util.php';

// Η μέθοδος του αιτήματος: GET, POST, PUT κ.λπ.
$method = $_SERVER['REQUEST_METHOD'];

// Το τμήμα του URL μετά το api.php, χωρίς καθέτους στο τέλος.
$path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');

// Το σώμα (body) του αιτήματος, που στέλνεται ως JSON. Αν δεν υπάρχει ή δεν είναι έγκυρο JSON, παίρνουμε κενό πίνακα.
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = [];
}

// Το token του παίκτη, που στέλνεται στο header "App-Token". Η PHP το βλέπει ως HTTP_APP_TOKEN.
$token = $_SERVER['HTTP_APP_TOKEN'] ?? null;

// Έλεγχος timeout πριν εξυπηρετηθεί οποιοδήποτε αίτημα.
expire_game();

// Δρομολόγηση.
if (preg_match('#^/v1/status$#D', $path)) {
    handle_status($method);
}elseif (preg_match('#^/v1/match$#D', $path)) {
    handle_match($method);
}elseif (preg_match('#^/v1/leaderboard$#D', $path)) {
    handle_leaderboard($method);
}elseif (preg_match('#^/v1/me$#D', $path)) {
    handle_me($method, $token);
}elseif (preg_match('#^/v1/board$#D', $path)) {
    handle_board($method, $token);
} elseif (preg_match('#^/v1/board/piece/([1-5])/([1-5])$#D', $path, $matches)) {
    // Οι δύο ομάδες ([1-5]) είναι το x και το y του πιονιού που θέλουμε να κινήσουμε.
    handle_piece($method, (int)$matches[1], (int)$matches[2], $input, $token);
} elseif (preg_match('#^/v1/pass$#D', $path)) {
    handle_pass($method, $input, $token);
} elseif (preg_match('#^/v1/cards$#D', $path)) {
    handle_cards($method);
} elseif (preg_match('#^/v1/players(?:/([RB]))?$#D', $path, $matches)) {
    // Το (?:/([RB]))? σημαίνει: προαιρετικά / και ένα από τα R ή B. Αν υπάρχει, μπαίνει στο $matches[1].
    handle_player($method, $matches[1] ?? null, $input);
} else {
    json_error(404, 'Endpoint not found');
}

// Χειριστής για το /v1/status: επιτρέπεται μόνο GET.
function handle_status(string $method): void
{
    if ($method === 'GET') {
        show_status();
    } else {
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/match: score του τρέχοντος ή τελευταίου match (μόνο GET).
function handle_match(string $method): void
{
    if ($method === 'GET') {
        show_match();
    } else {
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/leaderboard: οι top 5 παίκτες (μόνο GET).
function handle_leaderboard(string $method): void
{
    if ($method === 'GET') {
        show_leaderboard();
    } else {
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/me: λέει σε ποιο χρώμα ανήκει το token.
function handle_me(string $method, ?string $token): void
{
    if ($method !== 'GET') {
        header('Allow: GET');
        json_error(405, 'Method not allowed');
    }
    $color = current_color($token);
    if ($color === null) {
        json_error(403, 'You are not a player of this game');
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['piece_color' => $color]);
}

// Χειριστής για το /v1/board: GET δείχνει το ταμπλό, POST κάνει reset.
function handle_board(string $method, ?string $token): void
{
    if ($method === 'GET') {
        show_board($token);
    } elseif ($method === 'POST') {
        reset_game($token);
    } else {
        header('Allow: GET, POST');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/board/piece/{x}/{y}: PUT κινεί το πιόνι που βρίσκεται εκεί.
function handle_piece(string $method, int $x, int $y, array $input, ?string $token): void
{
    if ($method === 'PUT') {
        move_piece($x, $y, $input, $token);
    } else {
        header('Allow: PUT');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/pass: POST για πάσο όταν δεν υπάρχει καμία κίνηση.
function handle_pass(string $method, array $input, ?string $token): void
{
    if ($method === 'POST') {
        pass_turn($input, $token);
    } else {
        header('Allow: POST');
        json_error(405, 'Method not allowed');
    }
}

// Χειριστής για το /v1/cards: επιτρέπεται μόνο GET.
function handle_cards(string $method): void
{
    if ($method === 'GET') {
        show_cards();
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

