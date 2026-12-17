// Το browser κομμάτι του Onitama. Δεν έχει κανόνες: όλα τα ελέγχει το API.

// Σχετική διαδρομή: η σελίδα και το api.php είναι στον ίδιο φάκελο (public).
const API = 'api.php/v1';

// Το token μένει ξεχωριστά σε κάθε καρτέλα, άρα δύο καρτέλες = δύο παίκτες.
let token = sessionStorage.getItem('token');
let me = null;          // 'R', 'B' ή null (θεατής)
let state = null;       // { status, board, cards, players, match, leaderboard }
let selected = null;    // το επιλεγμένο πιόνι { x, y }
let busy = false;       // true όσο στέλνεται μια ενέργεια
let version = 0;        // για να αγνοούμε απαντήσεις που άργησαν
let lastDrawn = '';     // τι σχεδιάσαμε τελευταία, για να μη ξανασχεδιάζουμε χωρίς λόγο

const $ = (id) => document.getElementById(id);

// Στέλνει ένα αίτημα στο API. Αν η απάντηση είναι σφάλμα, πετά εξαίρεση.
async function api(path, method = 'GET', body = null) {
    const options = { method, headers: {}, cache: 'no-store' };
    if (token) {
        options.headers['App-Token'] = token;
    }
    if (body) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const response = await fetch(`${API}/${path}`, options);
    const data = await response.json().catch(() => null);

    if (!response.ok || data === null) {
        const error = new Error(data?.errormesg ?? `Σφάλμα server (${response.status})`);
        error.code = response.status;
        throw error;
    }
    return data;
}

function forgetToken() {
    token = null;
    me = null;
    selected = null;
    sessionStorage.removeItem('token');
}

// Φέρνει τη νέα κατάσταση από το API και ξανασχεδιάζει.
async function refresh() {
    const mine = ++version;
    try {
        // Ποιος είμαι; Αν έγινε reset ή έληξε ο χρόνος, το token δεν ισχύει πια.
        let color = null;
        if (token) {
            try {
                color = (await api('me')).piece_color;
            } catch (e) {
                if (e.code !== 403) throw e;
                forgetToken();
            }
        }

        const [status, board, cards, players, match, leaderboard] = await Promise.all([
            api('status'), api('board'), api('cards'), api('players'),
            // Αν δεν έχει παιχτεί ακόμη κανένα match το API δίνει 404: το αντιμετωπίζουμε ως "κανένα match".
            api('match').catch((e) => {
                if (e.code === 404) return [];
                throw e;
            }),
            api('leaderboard'),
        ]);
        if (mine !== version) return;   // ξεκίνησε νεότερη ανανέωση

        me = color;
        state = { status: status[0], board, cards, players, match: match[0] ?? null, leaderboard };
        $('error').textContent = lastError;
        draw();
    } catch (e) {
        $('error').textContent = e.message;
    }
}

let lastError = '';

// Εκτελεί μια ενέργεια του παίκτη (είσοδος, κίνηση, πάσο, reset).
async function act(action) {
    if (busy) return;
    busy = true;
    lastError = '';
    try {
        await action();
    } catch (e) {
        lastError = e.message;
    }
    selected = null;
    $('chooser').hidden = true;
    lastDrawn = '';
    await refresh();
    busy = false;
}

function join(color) {
    act(async () => {
        const data = await api(`players/${color}`, 'PUT', { username: $('username').value });
        token = data[0].token;
        sessionStorage.setItem('token', token);
    });
}

function move(from, m) {
    act(() => api(`board/piece/${from.x}/${from.y}`, 'PUT', { card: m.card, x: m.x, y: m.y }));
}

// ---------- Σχεδίαση ----------

// Φτιάχνει ένα στοιχείο HTML. Το textContent δεν εκτελεί ποτέ κώδικα.
function el(tag, className = '', text = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
}

function draw() {
    // Αν δεν άλλαξε τίποτα, δεν πειράζουμε τη σελίδα.
    const snapshot = JSON.stringify([state, me, selected]);
    if (snapshot === lastDrawn) return;
    lastDrawn = snapshot;

    $('chooser').hidden = true;
    drawTexts();
    drawBoard();
    drawCards();
    drawScore();
    drawLeaderboard();
}

function playerName(color) {
    const player = state.players.find((p) => p.piece_color === color);
    return player?.username ?? '(ελεύθερο)';
}

function drawTexts() {
    const s = state.status;
    const colorName = { R: 'Red', B: 'Blue' };

    // Θεατής: δεν είσαι παίκτης, αλλά υπάρχει παιχνίδι που τρέχει ή μόλις τελείωσε.
    const watching = me === null && ['started', 'ended', 'aborded'].includes(s.status);
    $('players').textContent =
        `Red: ${playerName('R')}  |  Blue: ${playerName('B')}` +
        (me ? `  |  Είσαι ο ${colorName[me]}` : watching ? '  |  Παρακολουθείς το παιχνίδι' : '');

    let text = 'Διάλεξε όνομα και χρώμα για να παίξεις.';
    if (s.status === 'initialized') {
        text = 'Περιμένουμε αντίπαλο...';
    } else if (s.status === 'started') {
        text = s.p_turn === me ? 'Η σειρά σου!' : `Παίζει ο ${colorName[s.p_turn] ?? '...'}`;
        if (s.must_pass && s.p_turn === me) {
            text = 'Δεν έχεις κίνηση: διάλεξε κάρτα για πάσο.';
        }
    } else if (s.status === 'ended') {
        const reason = s.win_reason === 'master captured' ? 'αιχμαλώτισε τον master' : 'έφτασε στον ναό';
        text = `Νίκησε ο ${colorName[s.result]} (${playerName(s.result)}): ${reason}.`;
    } else if (s.status === 'aborded') {
        text = 'Το παιχνίδι ακυρώθηκε λόγω χρόνου.';
    }
    $('status').textContent = text;

    // Φόρμα εισόδου
    $('join').hidden = me !== null || !['not active', 'initialized'].includes(s.status);
    $('join-r').disabled = playerName('R') !== '(ελεύθερο)';
    $('join-b').disabled = playerName('B') !== '(ελεύθερο)';

    // Το "Νέο παιχνίδι" το βλέπουν οι παίκτες, ή όλοι όταν το παιχνίδι έχει τελειώσει.
    // Οι θεατές δεν μπορούν να διακόψουν παιχνίδι που τρέχει.
    $('reset-box').hidden = me === null && !['ended', 'aborded'].includes(s.status);
}

function drawBoard() {
    // Το API στέλνει τις θέσεις με το Red κάτω. Για τον Blue τις αντιστρέφουμε (180 μοίρες).
    const cells = me === 'B' ? [...state.board].reverse() : state.board;

    const from = selected && state.board.find((c) => c.x === selected.x && c.y === selected.y);
    const targets = from?.moves ?? [];

    $('board').replaceChildren(...cells.map((cell) => {
        const button = el('button', 'cell');
        button.type = 'button';
        button.setAttribute('aria-label', `x ${cell.x}, y ${cell.y}`);

        if (cell.x === 3 && cell.y === 1) button.classList.add('temple-R');
        if (cell.x === 3 && cell.y === 5) button.classList.add('temple-B');
        if (cell.piece) {
            button.append(el('span', `piece ${cell.piece_color} ${cell.piece}`, cell.piece));
        }
        // Το πεδίο moves υπάρχει μόνο στα δικά σου πιόνια, όταν είναι η σειρά σου.
        if (cell.moves?.length) button.classList.add('movable');
        if (cell === from) button.classList.add('selected');
        if (targets.some((m) => m.x === cell.x && m.y === cell.y)) button.classList.add('target');

        button.addEventListener('click', () => clickCell(cell));
        return button;
    }));
}

function clickCell(cell) {
    if (busy) return;

    const from = selected && state.board.find((c) => c.x === selected.x && c.y === selected.y);
    const options = (from?.moves ?? []).filter((m) => m.x === cell.x && m.y === cell.y);

    if (options.length === 1) {
        move(selected, options[0]);
    } else if (options.length > 1) {
        // Δύο κάρτες πάνε στο ίδιο τετράγωνο: ρωτάμε ποια.
        const start = selected;
        $('chooser').replaceChildren(el('span', '', 'Με ποια κάρτα; '), ...options.map((m) => {
            const button = el('button', '', m.card);
            button.type = 'button';
            button.addEventListener('click', () => move(start, m));
            return button;
        }));
        $('chooser').hidden = false;
    } else {
        selected = cell.moves?.length ? { x: cell.x, y: cell.y } : null;
        draw();
    }
}

function drawCards() {
    const view = me ?? 'R';                      // από ποια πλευρά κοιτάμε
    const opponent = view === 'R' ? 'B' : 'R';

    const fill = (id, owner) => {
        $(id).replaceChildren(
            ...state.cards.filter((c) => c.owner === owner).map((c) => drawCard(c, owner === opponent))
        );
    };
    fill('cards-top', opponent);
    fill('card-side', 'S');
    fill('cards-bottom', view);
}

// Μικρό πλέγμα 5x5: μαύρο = το πιόνι, πράσινο = πού μπορεί να πάει.
function drawCard(card, upsideDown) {
    const box = el('div', `card ${card.stamp_color}`);
    box.append(el('strong', '', card.card_name));

    const sign = upsideDown ? -1 : 1;            // οι κάρτες του αντιπάλου φαίνονται ανάποδα
    const grid = el('div', 'mini');
    for (let dy = 2; dy >= -2; dy--) {
        for (let dx = -2; dx <= 2; dx++) {
            const isMove = card.moves.some((m) => m.dx * sign === dx && m.dy * sign === dy);
            const isCenter = dx === 0 && dy === 0;
            grid.append(el('span', isCenter ? 'center' : isMove ? 'move' : ''));
        }
    }
    box.append(grid);

    if (card.owner === 'S') {
        box.append(el('small', '', 'στην άκρη'));
    }

    // Κουμπί πάσο: μόνο στις δικές σου κάρτες, όταν δεν έχεις καμία κίνηση.
    const s = state.status;
    if (s.must_pass && s.p_turn === me && card.owner === me) {
        const button = el('button', '', 'Πάσο');
        button.type = 'button';
        button.addEventListener('click', () => act(() => api('pass', 'POST', { card: card.card_name })));
        box.append(button);
    }
    return box;
}

// Score του τρέχοντος (ή του τελευταίου) match: ένα κουτί ανά παίκτη και μία γραμμή πληροφοριών.
function drawScore() {
    const m = state.match;
    $('score').hidden = m === null;
    if (m === null) return;

    const statusText = { started: 'Σε εξέλιξη', ended: 'Τελείωσε', aborded: 'Ακυρώθηκε' }[m.status];
    const reasonText = { 'master captured': 'αιχμαλώτισε τον master', 'temple reached': 'έφτασε στον ναό' }[m.win_reason];

    // Κάθε κουτί δείχνει το όνομα και τις νίκες του παίκτη. Τονίζεται όποιος προηγείται.
    const side = (color, name, wins, otherWins) => {
        const box = el('div', `score-side ${color}`);
        if (wins > otherWins) box.classList.add('winner');
        box.append(el('strong', '', name ?? '-'), el('span', 'wins', String(wins)));
        return box;
    };

    $('score-title').textContent = `Score νικών (match #${m.match_id})`;
    $('score-body').replaceChildren(
        side('R', m.red_name, m.red_wins, m.blue_wins),
        side('B', m.blue_name, m.blue_wins, m.red_wins)
    );
    $('score-info').textContent =
        `${statusText} · Κινήσεις: ${m.moves}` + (reasonText ? ` · Νίκη: ${reasonText}` : '');
}

// Leaderboard: ένας πίνακας με τους top 5. Ανανεώνεται μόνος του με κάθε refresh.
function drawLeaderboard() {
    const rows = state.leaderboard.map((p, i) => {
        const tr = el('tr');
        [i + 1, p.username, p.wins, p.wins_master, p.wins_temple, p.captures, p.games]
            .forEach((value) => tr.append(el('td', '', String(value))));
        return tr;
    });

    if (rows.length === 0) {
        const tr = el('tr');
        const td = el('td', '', 'Δεν υπάρχουν ακόμη ολοκληρωμένα matches.');
        td.colSpan = 7;
        tr.append(td);
        rows.push(tr);
    }
    $('lb-body').replaceChildren(...rows);
}

// ---------- Εκκίνηση ----------

$('join-r').addEventListener('click', () => join('R'));
$('join-b').addEventListener('click', () => join('B'));
$('join').addEventListener('submit', (e) => e.preventDefault());   // το Enter να μη φορτώνει ξανά τη σελίδα

// Το όνομα γράφεται πάντα με κεφαλαία όσο πληκτρολογείς (και στο επικόλληση).
// Κρατάμε τη θέση του κέρσορα, ώστε να μη πηδά στο τέλος αν διορθώνεις στη μέση.
$('username').addEventListener('input', (e) => {
    const input = e.target;
    const pos = input.selectionStart;
    input.value = input.value.toUpperCase();
    input.setSelectionRange(pos, pos);
});

$('reset').addEventListener('click', () => {
    if (confirm('Να μηδενιστεί το παιχνίδι και για τους δύο παίκτες;')) {
        act(async () => {
            await api('board', 'POST');
            forgetToken();
        });
    }
});

// Ανανέωση κάθε 2 δευτερόλεπτα. Η επόμενη ξεκινά αφού τελειώσει η προηγούμενη.
async function loop() {
    if (!busy) await refresh();
    setTimeout(loop, 2000);
}
loop();
