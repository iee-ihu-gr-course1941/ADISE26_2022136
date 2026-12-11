-- Σταθερά δεδομένα του Onitama: κάρτες και αρχική διάταξη.
-- Σβήνει πρώτα τα παλιά, ώστε να μπορεί να τρέξει ξανά χωρίς σφάλμα.
DELETE FROM game_cards;
DELETE FROM card_moves;
DELETE FROM cards;
DELETE FROM board_empty;

-- Οι 16 κάρτες και το χρώμα τους (R ή B).
-- Το χρώμα της κάρτας στην άκρη καθορίζει ποιος παίζει πρώτος αν η κάρτα βρεθεί στην αρχή στην άκρη.
INSERT INTO cards (card_name, stamp_color) VALUES
('tiger','B'),   ('dragon','R'), ('frog','R'),  ('rabbit','B'),
('crab','B'),    ('elephant','R'),('goose','B'),('rooster','R'),
('monkey','B'),  ('mantis','R'), ('horse','R'), ('ox','B'),
('crane','B'),   ('boar','R'),   ('eel','B'),   ('cobra','R');

-- Οι κινήσεις κάθε κάρτας από τη σκοπιά του Red: (dx δεξιά, dy μπροστά).
INSERT INTO card_moves (card_name, dx, dy) VALUES
('tiger',0,2),('tiger',0,-1),
('dragon',-2,1),('dragon',2,1),('dragon',-1,-1),('dragon',1,-1),
('frog',-2,0),('frog',-1,1),('frog',1,-1),
('rabbit',2,0),('rabbit',1,1),('rabbit',-1,-1),
('crab',-2,0),('crab',2,0),('crab',0,1),
('elephant',-1,1),('elephant',1,1),('elephant',-1,0),('elephant',1,0),
('goose',-1,1),('goose',-1,0),('goose',1,0),('goose',1,-1),
('rooster',1,1),('rooster',1,0),('rooster',-1,0),('rooster',-1,-1),
('monkey',-1,1),('monkey',1,1),('monkey',-1,-1),('monkey',1,-1),
('mantis',-1,1),('mantis',1,1),('mantis',0,-1),
('horse',0,1),('horse',-1,0),('horse',0,-1),
('ox',0,1),('ox',1,0),('ox',0,-1),
('crane',0,1),('crane',-1,-1),('crane',1,-1),
('boar',0,1),('boar',-1,0),('boar',1,0),
('eel',-1,1),('eel',-1,-1),('eel',1,0),
('cobra',-1,0),('cobra',1,1),('cobra',1,-1);

-- Αρχική διάταξη: 25 θέσεις. M = master, S = student.
-- Red στη γραμμή y=1, Blue στη γραμμή y=5. Ο master είναι στη μεσαία στήλη (x=3), δηλαδή στον ναό.
INSERT INTO board_empty (x, y, piece_color, piece) VALUES
(1,1,'R','S'),(2,1,'R','S'),(3,1,'R','M'),(4,1,'R','S'),(5,1,'R','S'),
(1,2,NULL,NULL),(2,2,NULL,NULL),(3,2,NULL,NULL),(4,2,NULL,NULL),(5,2,NULL,NULL),
(1,3,NULL,NULL),(2,3,NULL,NULL),(3,3,NULL,NULL),(4,3,NULL,NULL),(5,3,NULL,NULL),
(1,4,NULL,NULL),(2,4,NULL,NULL),(3,4,NULL,NULL),(4,4,NULL,NULL),(5,4,NULL,NULL),
(1,5,'B','S'),(2,5,'B','S'),(3,5,'B','M'),(4,5,'B','S'),(5,5,'B','S');

-- Ο πίνακας board ξεκινά ως αντίγραφο της αρχικής διάταξης.
DELETE FROM board;
INSERT INTO board SELECT * FROM board_empty;