# Onitama Web API

Web API για το επιτραπέζιο παιχνίδι **Onitama**, σε PHP με αποθήκευση της κατάστασης στη MySQL και ανταλλαγή δεδομένων σε JSON. Ατομική εργασία για το μάθημα «Ανάπτυξη Διαδικτυακών Συστημάτων και Εφαρμογών» (ADISE26). Το API χρησιμοποιείται από CLI με `curl` ή μέσω Postman και από browser μέσω μιας σελίδας.

Link εφαρμογής: _(θα συμπληρωθεί μετά το ανέβασμα στον server)_

# Πληροφορίες παιχνιδιού
Δύο παίκτες, Red(R) και Blue(B), παίζουν σε ένα ταμπλό 5x5. Ο καθένας έχει έναν master(M) στο κέντρο της πρώτης του πεντάδας που είναι ο ναός και τέσσερις students(S), δύο από δεξιά του και δύο από αριστερά του. Από τις 16 κάρτες κινήσεων επιλέγονται 5 τυχαίες: δύο για κάθε παίκτη και μία για την άκρη. Κάθε κάρτα έχει μια κωδική ονομασία ζώου ,ένα από τα δύο χρώματα Red(R) ή Blue(B) και 2-4 θέσεις που είναι πιθανές κινήσεις που μπορεί να κάνει κάθε πιόνι. Ξεκινά ο παίκτης που έχει ίδιο χρώμα με την κάρτα στην άκρη.

Σε κάθε γύρο ο παίκτης διαλέγει ένα πιόνι και μία από τις δύο κάρτες του και κινεί το πιόνι σε μια από τις πιθανές θέσεις όπως δείχνει η κάρτα. Η κίνηση είναι έγκυρη εάν είναι εντός ταμπλό και εάν δεν υπάρχει δικό του πιόνι στην θέση που είναι θα πάει. Αν υπάρχει πιόνι του αντιπάλου στη θέση που θα πάει το αιχμαλωτίζει. Μετά η κάρτα που έπαιξε πηγαίνει στην άκρη και παίρνει αυτή που ήταν εκεί. 

Νίκη: Aιχμαλωτίζοντας τον master του αντιπάλου, ή πηγαίνοντας τον δικό σου master στον ναό του αντιπάλου (το μεσαίο τετράγωνο της πίσω γραμμής του, από εκεί που ξεκινάει ο αντίπαλος master(M) )

Αδιέξοδο: Αν ο παίκτης που έχει σειρά δεν έχει καμία νόμιμη κίνηση, δεν χάνει. Πρέπει να δώσει μία κάρτα του στην άκρη, να πάρει αυτή που ήταν εκεί και να περάσει τη σειρά (`POST /v1/pass`).

Timeout: Αν ο παίκτης που έχει σειρά δεν παίξει μέσα σε διάστημα 3 λεπτών, το παιχνίδι ακυρώνεται (`aborted`). Αν ένας παίκτης περιμένει αντίπαλο πάνω από 5 λεπτά, η θέση του ελευθερώνεται.Όταν ένα παιχνίδι έχει τελειώσει (ended) ή ακυρωθεί (aborded) και περάσει 1 λεπτό, γίνεται αυτόματα reset και ένα νέο παιχνίδι μπορεί να ξεκινήσει.

# Συντεταγμένες
Το ταμπλό έχει `x` από 1 (αριστερά) έως 5 (δεξιά) και `y` από 1 έως 5. Το Red ξεκινά στη γραμμή `y=1` και προχωρά προς το `y=5`, και το Blue αντίστροφα. Οι κινήσεις των καρτών αποθηκεύονται από τη σκοπιά του Red ως `(dx, dy)` (`dx` δεξιά, `dy` μπροστά). Για το Blue αντιστρέφονται και τα δύο.

# Δομή του project
public/    api.php (σημείο εισόδου), .htaccess  ,index.html,  style.css,  app.js (σελίδα για browser)
lib/       dbconnect.php, util.php, auth.php, game.php, users.php,board.php, moves.php, cards.php
private/   db_upass.example.php (το db_upass.php δεν ανεβαίνει στο GitHub)
sql/       schema.sql (πίνακες), data.sql (κάρτες και αρχική διάταξη)
logs/      αρχεία καταγραφής σφαλμάτων


# Εγκατάσταση
1) Δημιούργησε μια βάση MySQL με όνομα `onitama` (κωδικοποίηση `utf8mb4_bin`).
2) Εισήγαγε με τη σειρά τα `sql/schema.sql` και `sql/data.sql`.
3) Αντίγραψε το `private/db_upass.example.php` σε `private/db_upass.php` και συμπλήρωσε τα στοιχεία σύνδεσης.
4) Ο Apache πρέπει να έχει `AcceptPathInfo On` (υπάρχει στο `public/.htaccess`) και ο φάκελος `public` να είναι προσβάσιμος.

Στη συνέχεια το API βρίσκεται στο `<base>/api.php/v1/...`, π.χ. τοπικά `http://localhost/ADISE26_2022136/public/api.php/v1/status`.

# Βάση δεδομένων
Πίνακας      Περιεχόμενο 

`board`           Το ταμπλό: για κάθε θέση (x,y) το πιόνι που υπάρχει (`piece_color` R/B, `piece` M/S)
`board_empty`     Η αρχική διάταξη, από την οποία γίνεται το reset
`players`         Οι δύο παίκτες: `username`, `token`, `last_action`
`game_status`     `status`, `p_turn`, `result`, `win_reason`, `last_change`, `match_id` (το τρέχον match)
`cards`           Οι 16 κάρτες και το χρώμα τους
`card_moves`      Οι κινήσεις κάθε κάρτας `(dx, dy)`
`game_cards`      Οι 5 κάρτες του τρέχοντος παιχνιδιού και ο κάτοχός τους (`R`, `B` ή `S` για την άκρη)
`matches`         Ένα match ανά παιχνίδι: ονόματα, νικητής, λόγος νίκης, κινήσεις και αιχμαλωσίες ανά παίκτη

# Γενικά για το API
- Τα δεδομένα στέλνονται και λαμβάνονται σε JSON. Το σώμα των αιτημάτων PUT και POST στέλνεται με `Content-Type: application/json`.
- Ο παίκτης αναγνωρίζεται από το token που παίρνει κατά την είσοδο. Το token στέλνεται στο header `App-Token`.
- Σφάλματα επιστρέφονται ως `{"errormesg": "..."}` με τον κατάλληλο HTTP κωδικό:
  `400` λάθος αίτημα ή παράνομη κίνηση, `403` δεν είσαι παίκτης ή δεν είναι η σειρά σου, `404` άγνωστο endpoint,
  `405` μη επιτρεπτή μέθοδος (με header `Allow`), `500` σφάλμα server.
- Τιμές του `status`: 
  `not active` (δεν έχει μπει κανείς),
  `initialized` (περιμένει αντίπαλο),
  `started` (σε εξέλιξη),
  `ended` (τελείωσε με νικητή),
  `aborded` (ακυρώθηκε λόγω timeout).

# Παιχνίδι από browser
1) Άνοιξε `http://localhost/ADISE26_2022136/public/`.
2) Γράψε όνομα και διάλεξε Red ή Blue.
3) Ο δεύτερος παίκτης ανοίγει την ίδια διεύθυνση σε νέα καρτέλα ή σε άλλον browser, γράφει όνομα και διαλέγει το χρώμα που έμεινε.
4) Πάτα ένα φωτισμένο πιόνι και μετά ένα πράσινο τετράγωνο. Αν ταιριάζουν δύο κάρτες στην κίνηση, διάλεξε μία.
5) Σε αδιέξοδο εμφανίζεται το κουμπί «Πάσο» στις κάρτες σου.
6) Το «Νέο παιχνίδι» μηδενίζει το παιχνίδι και για τους δύο. Εμφανίζεται μόνο στους παίκτες, ή σε όλους όταν το παιχνίδι έχει τελειώσει.
7) Κάτω από το ταμπλό φαίνονται το ιστορικό score μεταξύ των παικτών και το leaderboard με τους 5 παίκτες με τις περισσότερες νίκες.
8) Όποιος ανοίξει τη σελίδα ενώ παίζεται παιχνίδι μπαίνει ως θεατής.

Ο browser και το `curl` χρησιμοποιούν το ίδιο παιχνίδι. Η σελίδα ανανεώνεται κάθε 2 δευτερόλεπτα.

# Endpoints

# `GET /v1/status` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/status]
Επιστρέφει την κατάσταση του παιχνιδιού.
[
  {
      "status": "started",     #Σε τι φάση βρίσκεται το παιχνίδι: `not active` ,`initialized`,`started`,`ended`,`aborded`
      "p_turn": "R",      #Ποιος παίζει (`R` ή `B`). Σε `aborded` δείχνει ποιος δεν έπαιξε.
      "result": null,      #Ο νικητής (`R` ή `B`) όταν το παιχνίδι τελειώσει.
      "win_reason": null,      #Πως κέρδισε `master captured` ή `temple reached`.
      "last_change": "2026-12-03 10:23:08",      #Τελευταία τροποποίηση   
      "must_pass": false      #`true` όταν ο παίκτης που έχει σειρά δεν έχει καμία κίνηση (αδιέξοδο) και πρέπει να πάει πάσο.
  }
]

# `GET /v1/match` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/match]
Επιστρέφει το score του τρέχοντος match. Πριν μπουν και οι δύο παίκτες, και μετά από reset, δεν υπάρχει match και επιστρέφει `404`. Τα `red_wins` και `blue_wins` είναι οι νίκες των δύο παικτών μεταξύ τους.
[
  {
    "match_id": 3,
    "red_name": "SPIROS",
    "blue_name": "NIKOS",
    "status": "ended",        #`started`, `ended` ή `aborded`
    "result": "R",            #Ο νικητής. `null` αν το match ακυρώθηκε ή τρέχει ακόμα
    "win_reason": "master captured",
    "moves": 14,              #Πόσες κινήσεις έγιναν (το πάσο δεν μετράει)
    "red_captures": 3,        #Πόσα πιόνια του Blue αιχμαλώτισε το Red (μαζί με τον master)
    "blue_captures": 2,       #Πόσα πιόνια του Red αιχμαλώτισε το Blue
    "red_wins": 2,            #Νίκες του παίκτη που είναι Red τώρα, απέναντι στον Blue, σε όλα τα ολοκληρωμένα matches μεταξύ τους
    "blue_wins": 1,           #Νίκες του Blue απέναντι στον Red
    "started_at": "2026-12-15 17:00:00",
    "ended_at": "2026-12-15 17:12:41"
  }
]

# `GET /v1/leaderboard` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/leaderboard]
Οι 5 παίκτες με τις περισσότερες νίκες, από όλα τα matches που τελείωσαν με νικητή (τα `aborded` δεν μετράνε). Ο παίκτης αναγνωρίζεται από το όνομά του. Ισοβαθμία: περισσότερες αιχμαλωσίες, μετά αλφαβητικά.
[
  {
    "username": "SPIROS",
    "wins": 4,
    "wins_master": 3,         #Νίκες με `master captured`
    "wins_temple": 1,         #Νίκες με `temple reached`
    "captures": 11,           #Σύνολο πιονιών που έχει αιχμαλωτίσει σε όλα του τα matches
    "games": 6                #Matches που έπαιξε μέχρι τέλους
  }
]

# `GET /v1/players` και `GET /v1/players/{R|B}` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/players/R]
Επιστρέφει το όνομα και το χρώμα των παικτών. Αν μια ή και οι δύο θέσεις είναι ελεύθερες επιστρέφει `username: null`.
[
  {
    "username": "SPIROS",     #Όνομα παίκτη
     "piece_color": "R"       #Χρώμα πάικτη
  },  
  {"username": null,
   "piece_color": "B"
  }
]


# `PUT /v1/players/{R|B}` [curl -i -X PUT -H "Content-Type: application/json" -d '{"username":"SPIROS"}' http://localhost/ADISE26_2022136/public/api.php/v1/players/R]
Είσοδος στο παιχνίδι: δεσμεύει το χρώμα και επιστρέφει το token.
[
  {
    "username": "SPIROS",
    "piece_color": "R",
    "token": "5cd9e57c36703a6a6df05560a5763e98"
  }
]

Σφάλμα `400` αν το χρώμα είναι πιασμένο ή λείπει το όνομα. Όταν μπουν και οι δύο παίκτες, το `status` αλλάζει σε `started`, μοιράζονται οι κάρτες και ορίζεται ποιος ξεκινά ανάλογα το χρώμα της κάρτας που βρίσκεται στην άκρη.

# `GET /v1/board` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/board]
Επιστρέφει τις 25 θέσεις του ταμπλό (`x`, `y`, `piece_color`, `piece`). Άδεια θέση έχει `null`. 
{
      "x": 5,     #Θέση x
      "y": 5,     #Θέση y
      "piece_color": "B",     #Χρώμα πιονιού
      "piece": "S"      "Είδος πιονιού
},
{
      "x": 1,
      "y": 4,
      "piece_color": null,
      "piece": null
},

Αν σταλεί `App-Token` [curl -i -H "App-Token: ***" http://localhost/ADISE26_2022136/public/api.php/v1/board] του παίκτη που έχει σειρά, κάθε πιόνι του έχει και πεδίο `moves` με τις νόμιμες κινήσεις του:

{
    "x": 1,
    "y": 5,
    "piece_color": "B",
    "piece": "S",
    "moves": [
        {
            "card": "boar",
            "x": 1,
            "y": 4
        },
        {
            "card": "crab",
            "x": 1,
            "y": 4
        }
    ]
},


# `POST /v1/board`  [curl -i -X POST http://localhost/ADISE26_2022136/public/api.php/v1/board]
Κάνει reset ολόκληρο το παιχνίδι (ταμπλό, κάρτες, παίκτες, status) στην αρχική κατάσταση. Επιστρέφει το νέο status. Χρειάζεται μετά από `ended` ή `aborded` για νέο παιχνίδι ή περιμένεις 1 λεπτό για αυτόματο reset. Όσο το παιχνίδι είναι initialized ή started, απαιτεί App-Token παίκτη του παιχνιδιού, αλλιώς επιστρέφει 403 Only a player of this game can reset it. Σε not active, ended και aborded δεν χρειάζεται token.

# `PUT /v1/board/piece/{x}/{y}` [curl -i -X PUT -H "Content-Type: application/json" -H "App-Token:***" -d '{"x":1,"y":4,"card":"boar"}' http://localhost/ADISE26_2022136/public/api.php/v1/board/piece/1/5]
Κινεί το πιόνι που βρίσκεται στη θέση `(x, y)`. Απαιτεί `App-Token`. Το πιόνι από τη θέση (x:1,y:5) θα πάει στην (x:1,y:4) με την χρήση της κάρτας "boar".

Ο server ελέγχει ότι το παιχνίδι είναι `started`, ότι είναι η σειρά σου και ότι η κίνηση είναι νόμιμη. Μετά μετακινεί το πιόνι (με αιχμαλωσία αν χρειάζεται), ελέγχει για νίκη, ανταλλάσσει την κάρτα με την άκρη και περνά τη σειρά. Επιστρέφει το νέο ταμπλό.
Σφάλματα: `400` (`Game is not in action`, `This move is illegal`, λάθος σώμα) και `403` (`You are not a player of this game`, `It is not your turn`).

# `POST /v1/pass` [curl -i -X POST -H "Content-Type: application/json" -H "App-Token: ***" -d '{"card":"tiger"}' http://localhost/ADISE26_2022136/public/api.php/v1/pass]
Πάσο λόγω αδιεξόδου. Απαιτεί `App-Token`. Επιτρέπεται μόνο αν δεν έχεις καμία νόμιμη κίνηση, αλλιώς θα επιστρέψει:`400 You have legal moves, you cannot pass`. Επιστρέφει το νέο status. Επιλέγει να δώσει την κάρτα "tiger" για όποια βρίσκεται στην άκρη.

# `GET /v1/cards` [curl -i http://localhost/ADISE26_2022136/public/api.php/v1/cards]
Επιστρέφει τις 5 κάρτες του παιχνιδιού: ο `owner` είναι `R`, `B` ή `S` (στην άκρη), μαζί με το `stamp_color` της κάρτας και τις κινήσεις `(dx, dy)` της κάθε κάρτας.
{
        "owner": "R",
        "card_name": "cobra",
        "stamp_color": "R",
        "moves": [
            {
                "dx": -1,
                "dy": 0
            },
            {
                "dx": 1,
                "dy": -1
            },
            {
                "dx": 1,
                "dy": 1
            }
        ]
},

# `GET /v1/me` [curl -i -H "App-Token: 089049b934c4dee18cb813a4869e0c7d" http://localhost/ADISE26_2022136/public/api.php/v1/me]
Απαιτεί `App-Token`. Επιστρέφει το χρώμα του παίκτη, π.χ. `{"piece_color":"R"}`. Με άκυρο ή ληγμένο token επιστρέφει `403`.
{"piece_color":"B"}


# Παράδειγμα πλήρους ροής (curl)
```bash
BASE="http://localhost/ADISE26_2022136/public/api.php/v1"

# 1. Reset
curl -X POST $BASE/board

# 2. Είσοδος των δύο παικτών (κρατάμε τα tokens)
curl -X PUT -H "Content-Type: application/json" -d '{"username":"SPIROS"}' $BASE/players/R
curl -X PUT -H "Content-Type: application/json" -d '{"username":"NIKOS"}'  $BASE/players/B

# 3. Ποιος παίζει 
curl $BASE/status

#4. Ποιες κάρτες υπάρχουν
curl $BASE/cards

# 5. Οι νόμιμες κινήσεις του παίκτη που έχει σειρά
curl -H "App-Token: TOKEN_R" $BASE/board

# 6. Κίνηση: από το (1,1) στο (1,3) με την κάρτα tiger
curl -X PUT -H "Content-Type: application/json" -H "App-Token: TOKEN_R" \
     -d '{"x":1,"y":3,"card":"tiger"}' $BASE/board/piece/1/1
```