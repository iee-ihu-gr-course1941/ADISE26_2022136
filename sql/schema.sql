-- Σχήμα βάσης για το Onitama (ένα παιχνίδι τη φορά).
-- Τρέχει πολλές φορές χωρίς πρόβλημα: σβήνει πρώτα τους πίνακες, μετά τους ξαναφτιάχνει.

-- Σβήνουμε πρώτα τους πίνακες που εξαρτώνται από άλλους (foreign keys).
DROP TABLE IF EXISTS matches;
DROP TABLE IF EXISTS game_cards;
DROP TABLE IF EXISTS card_moves;
DROP TABLE IF EXISTS cards;
DROP TABLE IF EXISTS game_status;
DROP TABLE IF EXISTS players;
DROP TABLE IF EXISTS board;
DROP TABLE IF EXISTS board_empty;

-- Το ταμπλό: μία γραμμή για κάθε θέση (25 συνολικά).
-- piece_color και piece είναι NULL όταν η θέση είναι άδεια.
CREATE TABLE board (
  x           TINYINT NOT NULL,
  y           TINYINT NOT NULL,
  piece_color ENUM('R','B') DEFAULT NULL,
  piece       ENUM('M','S') DEFAULT NULL,
  PRIMARY KEY (x, y)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Αντίγραφο με την αρχική διάταξη (ίδια δομή με το board) ώστε να αντιγράφουμε αυτό στο board στα reset.
CREATE TABLE board_empty LIKE board;

-- Οι δύο παίκτες. Δύο γραμμές πάντα: μία για R και μία για B.
-- username NULL σημαίνει ότι η θέση είναι ελεύθερη.
CREATE TABLE players (
  piece_color ENUM('R','B') NOT NULL,
  username    VARCHAR(20) DEFAULT NULL,
  token       VARCHAR(100) DEFAULT NULL,
  last_action TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (piece_color)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Η κατάσταση του παιχνιδιού. Έχει μία μόνο γραμμή.
CREATE TABLE game_status (
  status      ENUM('not active','initialized','started','ended','aborded') NOT NULL DEFAULT 'not active',
  p_turn      ENUM('R','B') DEFAULT NULL,
  result      ENUM('R','B') DEFAULT NULL,
  win_reason  ENUM('master captured','temple reached') DEFAULT NULL,
  last_change TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  match_id    INT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Ένα match ανά παιχνίδι. ΔΕΝ σβήνεται από το reset, ώστε να μένει το ιστορικό.
-- red_captures / blue_captures: πόσα πιόνια του αντιπάλου αιχμαλώτισε το Red / το Blue (μαζί με τον master).
CREATE TABLE matches (
  match_id      INT AUTO_INCREMENT PRIMARY KEY,
  red_name      VARCHAR(20) DEFAULT NULL,
  blue_name     VARCHAR(20) DEFAULT NULL,
  status        ENUM('started','ended','aborded') NOT NULL DEFAULT 'started',
  result        ENUM('R','B') DEFAULT NULL,
  win_reason    ENUM('master captured','temple reached') DEFAULT NULL,
  moves         SMALLINT NOT NULL DEFAULT 0,
  red_captures  TINYINT NOT NULL DEFAULT 0,
  blue_captures TINYINT NOT NULL DEFAULT 0,
  started_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ended_at      TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Οι 16 κάρτες. stamp_color είναι το χρώμα της κάρτας, δείχνει ποιος παίζει πρώτος αν η κάρτα βρεθεί στην αρχή στην άκρη.
CREATE TABLE cards (
  card_name   VARCHAR(20) NOT NULL,
  stamp_color ENUM('R','B') NOT NULL,
  PRIMARY KEY (card_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Οι κινήσεις κάθε κάρτας, από τη σκοπιά του Red.
-- dx: δεξιά (+) ή αριστερά (-). dy: μπροστά (+) ή πίσω (-).
CREATE TABLE card_moves (
  card_name VARCHAR(20) NOT NULL,
  dx        TINYINT NOT NULL,
  dy        TINYINT NOT NULL,
  PRIMARY KEY (card_name, dx, dy),
  FOREIGN KEY (card_name) REFERENCES cards (card_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Οι 5 κάρτες που παίζονται τώρα. owner: R, B ή S (η κάρτα στην άκρη).
CREATE TABLE game_cards (
  card_name VARCHAR(20) NOT NULL,
  owner     ENUM('R','B','S') NOT NULL,
  PRIMARY KEY (card_name),
  FOREIGN KEY (card_name) REFERENCES cards (card_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Αρχικές γραμμές που χρειάζονται οι πίνακες για να δουλέψει το API και απλά γίνονται update στην είσοδο των παικτών.
INSERT INTO players (piece_color) VALUES ('R'), ('B');
INSERT INTO game_status (status) VALUES ('not active');