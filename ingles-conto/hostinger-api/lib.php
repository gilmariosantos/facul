<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

/* ============================================================
 * ARMAZENAMENTO
 * Banco MySQL/MariaDB (padrão) ou arquivo JSON (se DB_NAME vazio).
 * ============================================================ */

/** Apresentação salva pelo editor: ['slides' => [...], 'polls' => [...], 'cover' => [...]] ou null. */
function saved_deck(): ?array
{
    static $d = false;
    if ($d !== false) {
        return $d;
    }
    if (use_db()) {
        $raw = db()->query('SELECT json FROM conto_deck WHERE id = 1')->fetchColumn();
    } else {
        $f   = dirname(DATA_FILE) . '/deck.json';
        $raw = is_file($f) ? file_get_contents($f) : false;
    }
    $d = $raw ? json_decode((string)$raw, true) : null;
    if (!is_array($d)) {
        $d = null;
    }
    return $d;
}

/** Perguntas: as do editor; senão polls.php; senão POLLS do config.php. */
function polls(): array
{
    static $p = null;
    if ($p === null) {
        $file = __DIR__ . '/polls.php';
        $base = is_file($file) ? (require $file) : (defined('POLLS') ? POLLS : []);
        $deck = saved_deck();
        if ($deck && !empty($deck['polls'])) {
            $p = $deck['polls'];
            // versão salva antes das traduções: usa a tradução do polls.php se a pergunta em inglês é a mesma
            foreach ($p as $id => $q) {
                if (empty($q['i18n']) && isset($base[$id]['i18n']) && ($base[$id]['question'] ?? null) === ($q['question'] ?? '')
                    && count($base[$id]['options'] ?? []) === count($q['options'] ?? [])) {
                    $p[$id]['i18n'] = $base[$id]['i18n'];
                }
            }
        } else {
            $p = $base;
        }
    }
    return $p;
}

/** Valida e limpa a apresentação enviada pelo editor. Lança exceção se estiver inválida. */
function clean_deck(array $in): array
{
    $str = function ($v, int $max): string {
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v) ?? '';
        return mb_substr(trim($v), 0, $max);
    };
    $polls = [];
    foreach (($in['polls'] ?? []) as $id => $p) {
        if (!preg_match('/^[a-z][a-z0-9_]{0,19}$/', (string)$id)) {
            throw new InvalidArgumentException("id de pergunta inválido: $id");
        }
        $opts = array_values(array_filter(array_map(fn($o) => $str($o, 80), (array)($p['options'] ?? [])), fn($o) => $o !== ''));
        if (count($opts) < 2 || count($opts) > 6) {
            throw new InvalidArgumentException("a pergunta \"$id\" precisa de 2 a 6 opções");
        }
        $q = ['question' => $str($p['question'] ?? '', 200), 'options' => $opts];
        foreach (['pt', 'es'] as $lg) {          // traduções (opcionais)
            $t = $p['i18n'][$lg] ?? null;
            if (!is_array($t)) {
                continue;
            }
            $tq = $str($t['question'] ?? '', 200);
            $to = array_map(fn($o) => $str($o, 80), array_slice(array_values((array)($t['options'] ?? [])), 0, count($opts)));
            $to = array_pad($to, count($opts), '');
            if ($tq !== '' || array_filter($to, fn($o) => $o !== '')) {
                $q['i18n'][$lg] = ['question' => $tq, 'options' => $to];
            }
        }
        if ($q['question'] === '') {
            throw new InvalidArgumentException("a pergunta \"$id\" está sem texto");
        }
        if (isset($p['correct']) && $p['correct'] !== null && $p['correct'] !== '') {
            $c = (int)$p['correct'];
            if ($c < 0 || $c >= count($opts)) {
                throw new InvalidArgumentException("resposta certa fora das opções em \"$id\"");
            }
            $q['correct'] = $c;
        }
        $polls[$id] = $q;
    }
    $types  = ['cover', 'join', 'scene', 'poll', 'text', 'rank', 'end'];
    $slides = [];
    $used   = [];
    foreach (array_slice((array)($in['slides'] ?? []), 0, 100) as $sl) {
        $t = (string)($sl['type'] ?? '');
        if (!in_array($t, $types, true)) {
            continue;
        }
        $o = ['type' => $t];
        if ($t === 'scene') {
            $o['art']  = preg_match('/^s[0-9]{1,2}$/', (string)($sl['art'] ?? '')) ? $sl['art'] : 's1';
            $o['tag']  = $str($sl['tag'] ?? '', 40);
            $o['text'] = $str($sl['text'] ?? '', 1500);
            if (!empty($sl['long'])) {
                $o['long'] = true;
            }
        } elseif ($t === 'poll') {
            $pid = (string)($sl['poll'] ?? '');
            if (!isset($polls[$pid])) {
                continue;
            }
            $o['poll'] = $pid;
            $used[$pid] = true;
        } elseif (in_array($t, ['cover', 'join', 'rank', 'end'], true)) {
            foreach (['tag' => 40, 'title' => 160, 'subtitle' => 200] as $k => $max) {
                if (isset($sl[$k]) && trim((string)$sl[$k]) !== '') {
                    $o[$k] = $str($sl[$k], $max);
                }
            }
        } elseif ($t === 'text') {
            $o['tag']   = $str($sl['tag'] ?? '', 40);
            $o['title'] = $str($sl['title'] ?? '', 120);
            $o['body']  = $str($sl['body'] ?? '', 1500);
        }
        if (isset($sl['i18n']) && is_array($sl['i18n'])) {   // traduções do slide (pt, es)
            foreach (['pt', 'es'] as $lg) {
                foreach (['tag' => 40, 'title' => 160, 'subtitle' => 200, 'text' => 1500, 'body' => 1500] as $k => $max) {
                    $v = $sl['i18n'][$lg][$k] ?? null;
                    if ($v !== null && trim((string)$v) !== '') {
                        $o['i18n'][$lg][$k] = $str($v, $max);
                    }
                }
            }
        }
        if (isset($sl['notes']) && trim((string)$sl['notes']) !== '') {
            $o['notes'] = $str($sl['notes'], 2000);   // roteiro da tela do apresentador
        }
        $slides[] = $o;
    }
    if (!$slides) {
        throw new InvalidArgumentException('a apresentação está vazia');
    }
    $polls = array_intersect_key($polls, $used);   // tira perguntas sem slide
    $cover = [];
    foreach (['title', 'university', 'course', 'teacher', 'student', 'class'] as $k) {
        if (isset($in['cover'][$k])) {
            $cover[$k] = $str($in['cover'][$k], 120);
        }
    }
    return ['slides' => $slides, 'polls' => $polls, 'cover' => $cover];
}

/** Salva (ou apaga, com null) a apresentação do editor. */
function save_deck(?array $deck): void
{
    $json = $deck === null ? null : json_encode($deck, JSON_UNESCAPED_UNICODE);
    if ($json !== null && strlen($json) > 300000) {
        throw new InvalidArgumentException('apresentação grande demais');
    }
    if (use_db()) {
        if ($json === null) {
            db()->exec('DELETE FROM conto_deck WHERE id = 1');
        } else {
            db()->prepare('INSERT INTO conto_deck (id, json) VALUES (1, ?) ON DUPLICATE KEY UPDATE json = VALUES(json)')->execute([$json]);
        }
        return;
    }
    $f = dirname(DATA_FILE) . '/deck.json';
    if ($json === null) {
        @unlink($f);
    } else {
        file_put_contents($f, $json, LOCK_EX);
    }
}

const LANGS = ['en', 'pt', 'es'];

/** Pergunta sem a resposta certa (para não vazar antes da hora).
 *  Com $lang (pt/es), devolve o texto traduzido quando houver tradução completa. */
function public_poll(string $id, ?string $lang = null): array
{
    $p = polls()[$id];
    unset($p['correct']);
    $p['quiz'] = isset(polls()[$id]['correct']);
    if ($lang !== null) {
        $t = $p['i18n'][$lang] ?? null;
        if ($t && !empty($t['question'])) {
            $p['question'] = $t['question'];
        }
        if ($t && isset($t['options']) && count($t['options']) === count($p['options'])) {
            $p['options'] = array_map(fn($o, $tr) => trim((string)$tr) !== '' ? $tr : $o, $p['options'], $t['options']);
        }
        unset($p['i18n']);
    }
    return $p;
}

function public_polls(): array
{
    $out = [];
    foreach (polls() as $id => $_) {
        $out[$id] = public_poll($id);
    }
    return $out;
}

function use_db(): bool
{
    return DB_NAME !== '';
}

/** Identificador da partida: muda a cada Zerar votos (os celulares saem e pedem o apelido de novo). */
function new_round(): string
{
    return bin2hex(random_bytes(6));
}

function now_ms(): int
{
    return (int)floor(microtime(true) * 1000);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // cria/atualiza as tabelas só uma vez (marca um arquivo em data/ para não repetir a cada consulta)
    $flag = __DIR__ . '/data/.schema-v7';
    if (is_file($flag)) {
        return $pdo;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_state (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        active VARCHAR(20) NULL,
        is_open TINYINT(1) NOT NULL DEFAULT 0,
        reveal TINYINT(1) NOT NULL DEFAULT 0,
        ends_at BIGINT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_votes (
        poll VARCHAR(20) NOT NULL,
        token VARCHAR(64) NOT NULL,
        opt TINYINT UNSIGNED NOT NULL,
        voted_ms BIGINT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (poll, token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_people (
        token VARCHAR(64) NOT NULL PRIMARY KEY,
        nick VARCHAR(40) NOT NULL,
        joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_deck (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        json MEDIUMTEXT NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_banned (
        nick VARCHAR(40) NOT NULL PRIMARY KEY
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_polls (
        poll VARCHAR(20) NOT NULL PRIMARY KEY,
        started_ms BIGINT NOT NULL,
        ends_ms BIGINT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (!$pdo->query("SHOW COLUMNS FROM conto_state LIKE 'ends_at'")->fetch()) {
        $pdo->exec('ALTER TABLE conto_state ADD COLUMN ends_at BIGINT NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM conto_state LIKE 'lang'")->fetch()) {
        $pdo->exec("ALTER TABLE conto_state ADD COLUMN lang VARCHAR(5) NOT NULL DEFAULT 'en'");
    }
    if (!$pdo->query("SHOW COLUMNS FROM conto_state LIKE 'round_id'")->fetch()) {
        $pdo->exec('ALTER TABLE conto_state ADD COLUMN round_id VARCHAR(16) NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM conto_votes LIKE 'voted_ms'")->fetch()) {
        $pdo->exec('ALTER TABLE conto_votes ADD COLUMN voted_ms BIGINT NULL AFTER opt');
    }
    $pdo->exec("INSERT IGNORE INTO conto_state (id) VALUES (1)");
    $pdo->prepare("UPDATE conto_state SET round_id = ? WHERE id = 1 AND round_id IS NULL")->execute([new_round()]);
    if (!is_dir(dirname($flag))) {
        @mkdir(dirname($flag), 0775, true);
    }
    @file_put_contents($flag, date('c'));
    return $pdo;
}

/* ---------- JSON (alternativa sem banco) ---------- */
function json_default(): array
{
    $votes = [];
    foreach (polls() as $id => $_) {
        $votes[$id] = [];
    }
    return ['active' => null, 'open' => false, 'reveal' => false, 'ends_at' => null, 'round' => new_round(),
            'votes' => $votes, 'people' => [], 'timing' => [], 'banned' => []];
}

function with_json(callable $fn, bool $write = false)
{
    $dir = dirname(DATA_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $fp = fopen(DATA_FILE, 'c+');
    if ($fp === false) {
        throw new RuntimeException('Sem permissão de escrita na pasta data/.');
    }
    flock($fp, $write ? LOCK_EX : LOCK_SH);
    $raw = stream_get_contents($fp);
    $s   = $raw ? json_decode($raw, true) : null;
    if (!is_array($s)) {
        $s = json_default();
    }
    foreach (polls() as $id => $_) {
        $s['votes'][$id] ??= [];
    }
    $s['people'] ??= [];
    $s['timing'] ??= [];
    $s['banned'] ??= [];
    $r = $fn($s);
    if ($write) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($s));
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $r;
}

/** voto no JSON: ['o' => opção, 'ms' => hora] (aceita o formato antigo: só o número) */
function jv_opt($v): int  { return is_array($v) ? (int)$v['o'] : (int)$v; }
function jv_ms($v): ?int  { return is_array($v) ? ($v['ms'] ?? null) : null; }

/* ---------- Estado ---------- */

/** ['active' => ?string, 'open' => bool, 'reveal' => bool, 'ends_at' => ?int (ms)] */
function st_get(): array
{
    if (use_db()) {
        $r = db()->query('SELECT active, is_open, reveal, ends_at, round_id, lang FROM conto_state WHERE id = 1')->fetch();
        return ['active' => $r['active'], 'open' => (bool)$r['is_open'], 'reveal' => (bool)$r['reveal'],
                'ends_at' => $r['ends_at'] !== null ? (int)$r['ends_at'] : null, 'round' => (string)$r['round_id'],
                'lang' => in_array($r['lang'], LANGS, true) ? $r['lang'] : 'en'];
    }
    return with_json(function (array &$s) {
        $s['round'] ??= new_round();
        return ['active' => $s['active'], 'open' => $s['open'], 'reveal' => $s['reveal'],
                'ends_at' => $s['ends_at'] ?? null, 'round' => $s['round'], 'lang' => $s['lang'] ?? 'en'];
    }, true);
}

/** Todos os votos de uma pergunta: [token => ['o' => opção, 'ms' => ?hora]] */
function st_votes(string $poll): array
{
    $out = [];
    if (use_db()) {
        $q = db()->prepare('SELECT token, opt, voted_ms FROM conto_votes WHERE poll = ? ORDER BY voted_ms, created_at');
        $q->execute([$poll]);
        foreach ($q as $r) {
            $out[$r['token']] = ['o' => (int)$r['opt'], 'ms' => $r['voted_ms'] !== null ? (int)$r['voted_ms'] : null];
        }
        return $out;
    }
    return with_json(function (array &$s) use ($poll) {
        $out = [];
        foreach ($s['votes'][$poll] ?? [] as $t => $v) {
            $out[(string)$t] = ['o' => jv_opt($v), 'ms' => jv_ms($v)];
        }
        return $out;
    });
}

/** Contagem por opção, total e voto do token. */
function st_poll_info(string $poll, string $token): array
{
    $counts = array_fill(0, count(polls()[$poll]['options']), 0);
    $votes  = st_votes($poll);
    foreach ($votes as $v) {
        if (isset($counts[$v['o']])) {
            $counts[$v['o']]++;
        }
    }
    $mine = ($token !== '' && isset($votes[$token])) ? $votes[$token]['o'] : null;
    return ['counts' => $counts, 'total' => array_sum($counts), 'mine' => $mine];
}

/** Grava o voto se a votação estiver aberta e dentro do tempo. */
function st_vote(string $poll, string $token, int $opt): bool
{
    $now = now_ms();
    if (use_db()) {
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->query('SELECT active, is_open, ends_at FROM conto_state WHERE id = 1 FOR UPDATE')->fetch();
        if ($st['active'] !== $poll || !$st['is_open'] || ($st['ends_at'] !== null && $now > (int)$st['ends_at'] + 1500)) {
            $pdo->rollBack();
            return false;
        }
        $q = $pdo->prepare('INSERT INTO conto_votes (poll, token, opt, voted_ms) VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE opt = VALUES(opt), voted_ms = VALUES(voted_ms)');
        $q->execute([$poll, $token, $opt, $now]);
        $pdo->commit();
        return true;
    }
    return with_json(function (array &$s) use ($poll, $token, $opt, $now) {
        $end = $s['ends_at'] ?? null;
        if ($s['active'] !== $poll || !$s['open'] || ($end !== null && $now > $end + 1500)) {
            return false;
        }
        $s['votes'][$poll][$token] = ['o' => $opt, 'ms' => $now];
        return true;
    }, true);
}

/** Guarda quando a pergunta abriu e quando termina (para o bônus de velocidade). */
function st_set_timing(string $poll, int $start, ?int $end): void
{
    if (use_db()) {
        db()->prepare('INSERT INTO conto_polls (poll, started_ms, ends_ms) VALUES (?, ?, ?)
                       ON DUPLICATE KEY UPDATE started_ms = VALUES(started_ms), ends_ms = VALUES(ends_ms)')
            ->execute([$poll, $start, $end]);
        return;
    }
    with_json(function (array &$s) use ($poll, $start, $end) {
        $s['timing'][$poll] = [$start, $end];
    }, true);
}

/** [poll => [start, end]] */
function st_timings(): array
{
    if (use_db()) {
        $out = [];
        foreach (db()->query('SELECT poll, started_ms, ends_ms FROM conto_polls') as $r) {
            $out[$r['poll']] = [(int)$r['started_ms'], $r['ends_ms'] !== null ? (int)$r['ends_ms'] : null];
        }
        return $out;
    }
    return with_json(fn(array &$s) => $s['timing']);
}

/** Comandos do apresentador. $secs = duração do cronômetro (0 = sem tempo). */
function st_control(string $cmd, string $poll, int $secs = 0): void
{
    if ($cmd === 'lang') {                       // idioma da apresentação (celulares acompanham)
        $lg = in_array($poll, LANGS, true) ? $poll : 'en';
        if (use_db()) {
            db()->prepare('UPDATE conto_state SET lang = ? WHERE id = 1')->execute([$lg]);
        } else {
            with_json(function (array &$s) use ($lg) { $s['lang'] = $lg; }, true);
        }
        return;
    }
    $now = now_ms();
    $end = $secs > 0 ? $now + $secs * 1000 : null;
    $cur = st_get();

    if ($cmd === 'activate') {
        if (!isset(polls()[$poll]) || $cur['active'] === $poll) {
            return;
        }
        st_set_timing($poll, $now, $end);
    }
    if ($cmd === 'open' && $cur['active'] !== null && isset(polls()[$cur['active']])) {
        st_set_timing($cur['active'], $now, $end);
    }

    if (use_db()) {
        $pdo = db();
        switch ($cmd) {
            case 'activate':
                $pdo->prepare('UPDATE conto_state SET active = ?, is_open = 1, reveal = 0, ends_at = ? WHERE id = 1')->execute([$poll, $end]);
                break;
            case 'open':
                $pdo->prepare('UPDATE conto_state SET is_open = 1, reveal = 0, ends_at = ? WHERE id = 1')->execute([$end]);
                break;
            case 'close':   $pdo->exec('UPDATE conto_state SET is_open = 0, ends_at = NULL WHERE id = 1'); break;
            case 'reveal':  $pdo->exec('UPDATE conto_state SET reveal = 1, is_open = 0, ends_at = NULL WHERE id = 1'); break;
            case 'hide':    $pdo->exec('UPDATE conto_state SET reveal = 0 WHERE id = 1'); break;
            case 'ranking': $pdo->exec("UPDATE conto_state SET active = 'rank', is_open = 0, reveal = 1, ends_at = NULL WHERE id = 1"); break;
            case 'reset':
                $pdo->exec('DELETE FROM conto_votes');
                $pdo->exec('DELETE FROM conto_people');
                $pdo->exec('DELETE FROM conto_polls');
                $pdo->exec('DELETE FROM conto_banned');
                $pdo->prepare('UPDATE conto_state SET active = NULL, is_open = 0, reveal = 0, ends_at = NULL, round_id = ? WHERE id = 1')->execute([new_round()]);
                break;
        }
        return;
    }
    with_json(function (array &$s) use ($cmd, $poll, $end) {
        switch ($cmd) {
            case 'activate': $s['active'] = $poll; $s['open'] = true; $s['reveal'] = false; $s['ends_at'] = $end; break;
            case 'open':     $s['open'] = true; $s['reveal'] = false; $s['ends_at'] = $end; break;
            case 'close':    $s['open'] = false; $s['ends_at'] = null; break;
            case 'reveal':   $s['reveal'] = true; $s['open'] = false; $s['ends_at'] = null; break;
            case 'hide':     $s['reveal'] = false; break;
            case 'ranking':  $s['active'] = 'rank'; $s['open'] = false; $s['reveal'] = true; $s['ends_at'] = null; break;
            case 'reset':    $s = json_default(); break;
        }
    }, true);
}

/* ---------- Pontuação ---------- */

/** Pontos de cada token numa pergunta: certa = 500 a 1000 (mais rápido = mais pontos). */
function poll_points(string $poll, ?array $timing): array
{
    $p = polls()[$poll] ?? null;
    if (!$p || !isset($p['correct'])) {
        return [];
    }
    $out = [];
    foreach (st_votes($poll) as $t => $v) {
        if ($v['o'] !== (int)$p['correct']) {
            $out[$t] = 0;
            continue;
        }
        $bonus = 500;
        if ($timing && $timing[1] !== null && $v['ms'] !== null && $timing[1] > $timing[0]) {
            $frac  = ($timing[1] - $v['ms']) / ($timing[1] - $timing[0]);
            $bonus = (int)round(500 * max(0.0, min(1.0, $frac)));
        }
        $out[$t] = 500 + $bonus;
    }
    return $out;
}

/** Ranking geral: [['t','n','pts','ok'], ...] do maior para o menor. */
function st_ranking(): array
{
    $people  = st_people();
    $timings = st_timings();
    $score   = [];
    foreach ($people as $i => $p) {
        $score[$p['t']] = ['t' => $p['t'], 'n' => $p['n'], 'pts' => 0, 'ok' => 0, 'i' => $i];
    }
    foreach (polls() as $id => $poll) {
        if (!isset($poll['correct'])) {
            continue;
        }
        foreach (poll_points($id, $timings[$id] ?? null) as $t => $pts) {
            if (isset($score[$t]) && $pts > 0) {
                $score[$t]['pts'] += $pts;
                $score[$t]['ok']++;
            }
        }
    }
    $list = array_values($score);
    usort($list, fn($a, $b) => [$b['pts'], $b['ok'], $a['i']] <=> [$a['pts'], $a['ok'], $b['i']]);
    return array_map(function ($r) { unset($r['i']); return $r; }, $list);
}

/** Tudo para exportar: ranking, respostas de cada jogador e resumo por pergunta. */
function st_export(): array
{
    $timings = st_timings();
    $rank    = st_ranking();
    $polls   = [];
    $answers = [];   // token => [poll => ['opt' => i, 'pts' => n]]
    foreach (polls() as $id => $p) {
        $votes  = st_votes($id);
        $pts    = poll_points($id, $timings[$id] ?? null);
        $counts = array_fill(0, count($p['options']), 0);
        foreach ($votes as $t => $v) {
            if (isset($counts[$v['o']])) {
                $counts[$v['o']]++;
            }
            $answers[$t][$id] = ['opt' => $v['o'], 'pts' => $pts[$t] ?? 0];
        }
        $polls[$id] = ['question' => $p['question'], 'options' => $p['options'],
                       'correct' => $p['correct'] ?? null, 'counts' => $counts, 'total' => count($votes)];
    }
    $players = [];
    foreach ($rank as $i => $r) {
        $players[] = ['pos' => $i + 1, 'nick' => $r['n'], 'pts' => $r['pts'], 'ok' => $r['ok'], 'answers' => $answers[$r['t']] ?? new stdClass()];
    }
    return ['date' => date('Y-m-d H:i'), 'players' => $players, 'polls' => $polls];
}

/* ---------- Participantes (apelidos) ---------- */

/** Limpa o apelido: sem tags, sem espaços extras, 2 a 20 caracteres. */
function clean_nick(string $nick): string
{
    $nick = strip_tags($nick);
    $nick = preg_replace('/[\x00-\x1F\x7F]/u', '', $nick) ?? '';
    $nick = trim(preg_replace('/\s+/u', ' ', $nick) ?? '');
    return mb_substr($nick, 0, 20);
}

/** Entra/renomeia. Retorna false se o apelido foi removido pelo apresentador. */
function st_join(string $token, string $nick): bool
{
    $key = mb_strtolower($nick);
    if (use_db()) {
        $q = db()->prepare('SELECT 1 FROM conto_banned WHERE nick = ?');
        $q->execute([$key]);
        if ($q->fetchColumn()) {
            return false;
        }
        $q = db()->prepare('INSERT INTO conto_people (token, nick) VALUES (?, ?) ON DUPLICATE KEY UPDATE nick = VALUES(nick)');
        $q->execute([$token, $nick]);
        return true;
    }
    return with_json(function (array &$s) use ($token, $nick, $key) {
        if (in_array($key, $s['banned'], true)) {
            return false;
        }
        $s['people'][$token] = $nick;
        return true;
    }, true);
}

function st_nick(string $token): ?string
{
    if ($token === '') {
        return null;
    }
    if (use_db()) {
        $q = db()->prepare('SELECT nick FROM conto_people WHERE token = ?');
        $q->execute([$token]);
        $v = $q->fetchColumn();
        return $v === false ? null : (string)$v;
    }
    return with_json(fn(array &$s) => $s['people'][$token] ?? null);
}

/** Lista de participantes na ordem de chegada: [['t' => token, 'n' => apelido], ...] */
function st_people(): array
{
    if (use_db()) {
        $rows = db()->query('SELECT token, nick FROM conto_people ORDER BY joined_at, nick')->fetchAll();
        return array_map(fn($r) => ['t' => $r['token'], 'n' => $r['nick']], $rows);
    }
    return with_json(function (array &$s) {
        $out = [];
        foreach ($s['people'] as $t => $n) {
            $out[] = ['t' => (string)$t, 'n' => $n];
        }
        return $out;
    });
}

/** Apelidos de quem votou em cada opção. */
function st_voters(string $poll): array
{
    $by    = array_fill(0, count(polls()[$poll]['options']), []);
    $names = [];
    foreach (st_people() as $p) {
        $names[$p['t']] = $p['n'];
    }
    foreach (st_votes($poll) as $t => $v) {
        $by[$v['o']][] = $names[$t] ?? '?';
    }
    return $by;
}

/** Remove um participante (e os votos dele) e bloqueia o apelido. */
function st_kick(string $token): void
{
    $nick = st_nick($token);
    if (use_db()) {
        if ($nick !== null) {
            db()->prepare('INSERT IGNORE INTO conto_banned (nick) VALUES (?)')->execute([mb_strtolower($nick)]);
        }
        db()->prepare('DELETE FROM conto_people WHERE token = ?')->execute([$token]);
        db()->prepare('DELETE FROM conto_votes WHERE token = ?')->execute([$token]);
        return;
    }
    with_json(function (array &$s) use ($token, $nick) {
        if ($nick !== null) {
            $s['banned'][] = mb_strtolower($nick);
        }
        unset($s['people'][$token]);
        foreach ($s['votes'] as $id => $_) {
            unset($s['votes'][$id][$token]);
        }
    }, true);
}

function is_presenter(): bool
{
    $key = (string)($_GET['key'] ?? $_POST['key'] ?? '');
    return $key !== '' && hash_equals(PRESENTER_KEY, $key);
}
