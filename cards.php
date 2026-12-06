<?php
declare(strict_types=1); // Ενεργοποιεί αυστηρούς ελέγχους τύπων στην PHP

/**
 * Επιστρέφει τον πλήρη κατάλογο των καρτών κίνησης του Onitama.
 *
 * Κάθε κάρτα έχει:
 * - code: μοναδικός κωδικός / όνομα κάρτας (π.χ. για αποθήκευση στο game_cards.card_code)
 * - name: εμφανίσιμο όνομα
 * - moves: πίνακας από σχετικές κινήσεις [dRow, dCol] από τη σκοπιά του 'red'
 *          (dRow < 0 σημαίνει κίνηση "προς τα μπροστά" προς row 0,
 *           dCol < 0 σημαίνει αριστερά, dCol > 0 σημαίνει δεξιά)
 *
 * @return array<string, array{code: string, name: string, moves: array<int, array{0: int, 1: int}>}>
 */
function getOnitamaCards(): array
{
    return [
        'tiger' => [
            'code' => 'tiger',
            'name' => 'Tiger',
            'color' => 'blue',
            // 2 τετράγωνα μπροστά, ή 1 τετράγωνο πίσω
            'moves' => [
                [-2, 0],
                [1, 0],
            ],
        ],
        'dragon' => [
            'code' => 'dragon',
            'name' => 'Dragon',
            'color' => 'red',
            // Διαγώνια μπροστά (2 τετράγωνα) και πλάγια/πίσω διαγώνια (1 τετράγωνο)
            'moves' => [
                [-1, -2],
                [-1, 2],
                [1, -1],
                [1, 1],
            ],
        ],
        'frog' => [
            'code' => 'frog',
            'name' => 'Frog',
            'color' => 'red',
            // Αριστερά μπροστά διαγώνια, αριστερά πλάγια, δεξιά πίσω διαγώνια
            'moves' => [
                [-1, -1],
                [0, -2],
                [1, 1],
            ],
        ],
        'rabbit' => [
            'code' => 'rabbit',
            'name' => 'Rabbit',
            'color' => 'blue',
            // Δεξιά μπροστά διαγώνια, δεξιά πλάγια, αριστερά πίσω διαγώνια
            'moves' => [
                [-1, 1],
                [0, 2],
                [1, -1],
                
            ],
        ],
        'crab' => [
            'code' => 'crab',
            'name' => 'Crab',
            'color' => 'blue',
            // 1 μπροστά, ή 2 αριστερά / 2 δεξιά
            'moves' => [
                [-1, 0],
                [0, -2],
                [0, 2],
            ],
        ],
        'elephant' => [
            'code' => 'elephant',
            'name' => 'Elephant',
            'color' => 'red',
            // 1 μπροστά ή διαγώνια μπροστά, ή 1 αριστερά / 1 δεξιά
            'moves' => [
                [-1, -1],
                [-1, 0], 
                [-1, 1],
                [0, 1],
            ],
        ],
        'goose' => [
            'code' => 'goose',
            'name' => 'Goose',
            'color' => 'blue',
            // Αριστερά/δεξιά μπροστά διαγώνια και αριστερά/δεξιά πλάγια (1 τετράγωνο)
            'moves' => [
                [-1, -1],
                [0, -1],
                [0, 1],
                [1, 1],
            ],
        ],
        'rooster' => [
            'code' => 'rooster',
            'name' => 'Rooster',
            'color' => 'red',
            // Δεξιά/αριστερά μπροστά διαγώνια και δεξιά/αριστερά πλάγια (1 τετράγωνο)
            'moves' => [
                [-1, 1],
                [0, -1],
                [0, 1],
                [1, -1],
            ],
        ],
        'monkey' => [
            'code' => 'monkey',
            'name' => 'Monkey',
            'color' => 'blue',
            // Τέσσερις διαγώνιες κινήσεις κατά 1 τετράγωνο
            'moves' => [
                [-1, -1],
                [-1, 1],
                [1, -1],
                [1, 1],
            ],
        ],
        'mantis' => [
            'code' => 'mantis',
            'name' => 'Mantis',
            'color' => 'red',
            // Δύο διαγώνιες μπροστά (1 τετράγωνο) και 1 πίσω
            'moves' => [
                [-1, -1],
                [-1, 1],
                [1, 0],
            ],
        ],
        'horse' => [
            'code' => 'horse',
            'name' => 'Horse',
            'color' => 'red',
            // 1 μπροστά, 1 αριστερά, 1 πίσω
            'moves' => [
                [-1, 0],
                [0, -1],
                [1, 0],
            ],
        ],
        'ox' => [
            'code' => 'ox',
            'name' => 'Ox',
            'color' => 'blue',
            // 1 μπροστά, 1 δεξιά, 1 πίσω
            'moves' => [
                [-1, 0],
                [0, 1],
                [1, 0],
            ],
        ],
        'crane' => [
            'code' => 'crane',
            'name' => 'Crane',
            'color' => 'blue',
            // 1 μπροστά, ή δύο πίσω διαγώνιες (1 τετράγωνο)
            'moves' => [
                [-1, 0],
                [1, -1],
                [1, 1],
            ],
        ],
        'boar' => [
            'code' => 'boar',
            'name' => 'Boar',
            'color' => 'red',
            // 1 μπροστά, 1 αριστερά, 1 δεξιά
            'moves' => [
                [-1, 0],
                [0, -1],
                [0, 1],
            ],
        ],
        'eel' => [
            'code' => 'eel',
            'name' => 'Eel',
            'color' => 'blue',
            // Αριστερά μπροστά διαγώνια, δεξιά πλάγια, αριστερά πίσω διαγώνια
            'moves' => [
                [-1, -1],
                [0, 1],
                [1, -1],
            ],
        ],
        'cobra' => [
            'code' => 'cobra',
            'name' => 'Cobra',
            'color' => 'red',
            // Δεξιά μπροστά διαγώνια, αριστερά πλάγια, δεξιά πίσω διαγώνια
            'moves' => [
                [-1, 1],
                [0, -1],
                [1, 1],
            ],
        ],
    ];
}

/**
 * Επιστρέφει μια κάρτα βάσει του κωδικού της ή null αν δεν υπάρχει.
 *
 * @return array{code: string, name: string, moves: array<int, array{0: int, 1: int}>}|null
 */
function getCardByCode(string $code): ?array
{
    $cards = getOnitamaCards();
    

    return $cards[$code] ?? null;
}

/**
 * Διαλέγει $count τυχαίες και μοναδικές κάρτες από τις 16 κάρτες του Onitama.
 *
 * @return array<int, array{code: string, name: string, moves: array<int, array{0: int, 1: int}>}>
 */
function drawRandomCards(int $count = 5): array
{
    $cards = array_values(getOnitamaCards());
    shuffle($cards);

    return array_slice($cards, 0, $count);
}

/**
 * Ελέγχει αν η μετάβαση από (fromRow, fromCol) σε (toRow, toCol)
 * είναι έγκυρη για τη συγκεκριμένη κάρτα και πλευρά ('red' ή 'blue').
 */
function isValidCardMove(
    string $cardCode,
    string $playerSide,
    int $fromRow,
    int $fromCol,
    int $toRow,
    int $toCol
): bool {
    // Ελέγχουμε πρώτα ότι οι συντεταγμένες είναι μέσα στο ταμπλό 5x5 (0..4)
    if (
        $fromRow < 0 || $fromRow > 4 ||
        $fromCol < 0 || $fromCol > 4 ||
        $toRow < 0 || $toRow > 4 ||
        $toCol < 0 || $toCol > 4
    ) {
        return false;
    }

    $card = getCardByCode($cardCode);
    if ($card === null) {
        return false;
    }

    // Υπολογίζουμε τη διαφορά κίνησης που έγινε στην πράξη
    $actualDRow = $toRow - $fromRow;
    $actualDCol = $toCol - $fromCol;

    // Αν παίζει ο 'blue', αντιστρέφουμε τις σχετικές κινήσεις της κάρτας
    $multiplier = ($playerSide === 'blue') ? -1 : 1;

    foreach ($card['moves'] as [$dRow, $dCol]) {
        $expectedDRow = $dRow * $multiplier;
        $expectedDCol = $dCol * $multiplier;

        if ($actualDRow === $expectedDRow && $actualDCol === $expectedDCol) {
            return true;
        }
    }

    return false;
}