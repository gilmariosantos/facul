<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

/* ============================================================
 * ARMAZENAMENTO
 * Banco MySQL/MariaDB (padrão) ou arquivo JSON (se DB_NAME vazio).
 * Funções públicas: st_get, st_poll_info, st_vote, st_control.
 * ============================================================ */

function use_db(): bool
{
    return DB_NAME !== '';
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
    // cria as tabelas na primeira execução
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_state (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        active VARCHAR(20) NULL,
        is_open TINYINT(1) NOT NULL DEFAULT 0,
        reveal TINYINT(1) NOT NULL DEFAULT 0,
        ends_at BIGINT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // instalações antigas: adiciona a coluna do cronômetro se faltar
    if (!$pdo->query("SHOW COLUMNS FROM conto_state LIKE 'ends_at'")->fetch()) {
        $pdo->exec('ALTER TABLE conto_state ADD COLUMN ends_at BIGINT NULL');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_votes (
        poll VARCHAR(20) NOT NULL,
        token VARCHAR(64) NOT NULL,
        opt TINYINT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (poll, token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_people (
        token VARCHAR(64) NOT NULL PRIMARY KEY,
        nick VARCHAR(40) NOT NULL,
        joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("INSERT IGNORE INTO conto_state (id) VALUES (1)");
    return $pdo;
}

/* ---------- JSON (alternativa sem banco) ---------- */
function json_default(): array
{
    $votes = [];
    foreach (POLLS as $id => $_) {
        $votes[$id] = [];
    }
    return ['active' => null, 'open' => false, 'reveal' => false, 'ends_at' => null, 'votes' => $votes, 'people' => []];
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
    foreach (POLLS as $id => $_) {
        $s['votes'][$id] ??= [];
    }
    $s['people'] ??= [];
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

/* ---------- API de armazenamento ---------- */

function now_ms(): int
{
    return (int)floor(microtime(true) * 1000);
}

/** ['active' => ?string, 'open' => bool, 'reveal' => bool, 'ends_at' => ?int (ms)] */
function st_get(): array
{
    if (use_db()) {
        $r = db()->query('SELECT active, is_open, reveal, ends_at FROM conto_state WHERE id = 1')->fetch();
        return ['active' => $r['active'], 'open' => (bool)$r['is_open'], 'reveal' => (bool)$r['reveal'],
                'ends_at' => $r['ends_at'] !== null ? (int)$r['ends_at'] : null];
    }
    return with_json(fn(array &$s) => ['active' => $s['active'], 'open' => $s['open'], 'reveal' => $s['reveal'],
                                        'ends_at' => $s['ends_at'] ?? null]);
}

/** Contagem por opção, total e voto do token. */
function st_poll_info(string $poll, string $token): array
{
    $counts = array_fill(0, count(POLLS[$poll]['options']), 0);
    $mine   = null;
    if (use_db()) {
        $q = db()->prepare('SELECT opt, COUNT(*) n FROM conto_votes WHERE poll = ? GROUP BY opt');
        $q->execute([$poll]);
        foreach ($q as $row) {
            if (isset($counts[(int)$row['opt']])) {
                $counts[(int)$row['opt']] = (int)$row['n'];
            }
        }
        if ($token !== '') {
            $q = db()->prepare('SELECT opt FROM conto_votes WHERE poll = ? AND token = ?');
            $q->execute([$poll, $token]);
            $v    = $q->fetchColumn();
            $mine = $v === false ? null : (int)$v;
        }
    } else {
        with_json(function (array &$s) use ($poll, $token, &$counts, &$mine) {
            foreach ($s['votes'][$poll] as $opt) {
                if (isset($counts[$opt])) {
                    $counts[$opt]++;
                }
            }
            $mine = $token !== '' ? ($s['votes'][$poll][$token] ?? null) : null;
        });
    }
    return ['counts' => $counts, 'total' => array_sum($counts), 'mine' => $mine];
}

/** Grava o voto se a votação estiver aberta. */
function st_vote(string $poll, string $token, int $opt): bool
{
    if (use_db()) {
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->query('SELECT active, is_open, ends_at FROM conto_state WHERE id = 1 FOR UPDATE')->fetch();
        if ($st['active'] !== $poll || !$st['is_open'] || ($st['ends_at'] !== null && now_ms() > (int)$st['ends_at'] + 1500)) {
            $pdo->rollBack();
            return false;
        }
        $q = $pdo->prepare('INSERT INTO conto_votes (poll, token, opt) VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE opt = VALUES(opt)');
        $q->execute([$poll, $token, $opt]);
        $pdo->commit();
        return true;
    }
    return with_json(function (array &$s) use ($poll, $token, $opt) {
        $end = $s['ends_at'] ?? null;
        if ($s['active'] !== $poll || !$s['open'] || ($end !== null && now_ms() > $end + 1500)) {
            return false;
        }
        $s['votes'][$poll][$token] = $opt;
        return true;
    }, true);
}

/** Comandos do apresentador. $secs = duração do cronômetro (0 = sem tempo). */
function st_control(string $cmd, string $poll, int $secs = 0): void
{
    $end = $secs > 0 ? now_ms() + $secs * 1000 : null;
    if (use_db()) {
        $pdo = db();
        switch ($cmd) {
            case 'activate':
                if (isset(POLLS[$poll])) {
                    $q = $pdo->prepare('UPDATE conto_state SET active = ?, is_open = 1, reveal = 0, ends_at = ? WHERE id = 1 AND (active IS NULL OR active <> ?)');
                    $q->execute([$poll, $end, $poll]);
                }
                break;
            case 'open':
                $pdo->prepare('UPDATE conto_state SET is_open = 1, reveal = 0, ends_at = ? WHERE id = 1')->execute([$end]);
                break;
            case 'close':  $pdo->exec('UPDATE conto_state SET is_open = 0, ends_at = NULL WHERE id = 1'); break;
            case 'reveal': $pdo->exec('UPDATE conto_state SET reveal = 1, is_open = 0, ends_at = NULL WHERE id = 1'); break;
            case 'hide':   $pdo->exec('UPDATE conto_state SET reveal = 0 WHERE id = 1'); break;
            case 'reset':
                $pdo->exec('DELETE FROM conto_votes');
                $pdo->exec('DELETE FROM conto_people');
                $pdo->exec('UPDATE conto_state SET active = NULL, is_open = 0, reveal = 0, ends_at = NULL WHERE id = 1');
                break;
        }
        return;
    }
    with_json(function (array &$s) use ($cmd, $poll, $end) {
        switch ($cmd) {
            case 'activate':
                if (isset(POLLS[$poll]) && $s['active'] !== $poll) {
                    $s['active'] = $poll; $s['open'] = true; $s['reveal'] = false; $s['ends_at'] = $end;
                }
                break;
            case 'open':   $s['open'] = true; $s['reveal'] = false; $s['ends_at'] = $end; break;
            case 'close':  $s['open'] = false; $s['ends_at'] = null; break;
            case 'reveal': $s['reveal'] = true; $s['open'] = false; $s['ends_at'] = null; break;
            case 'hide':   $s['reveal'] = false; break;
            case 'reset':  $s = json_default(); break;
        }
    }, true);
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

function st_join(string $token, string $nick): void
{
    if (use_db()) {
        $q = db()->prepare('INSERT INTO conto_people (token, nick) VALUES (?, ?) ON DUPLICATE KEY UPDATE nick = VALUES(nick)');
        $q->execute([$token, $nick]);
        return;
    }
    with_json(function (array &$s) use ($token, $nick) {
        $s['people'][$token] = $nick;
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
    $by = array_fill(0, count(POLLS[$poll]['options']), []);
    if (use_db()) {
        $q = db()->prepare('SELECT v.opt, COALESCE(p.nick, "?") nick FROM conto_votes v
                            LEFT JOIN conto_people p ON p.token = v.token WHERE v.poll = ? ORDER BY v.created_at');
        $q->execute([$poll]);
        foreach ($q as $r) {
            $by[(int)$r['opt']][] = $r['nick'];
        }
        return $by;
    }
    return with_json(function (array &$s) use ($poll, $by) {
        foreach ($s['votes'][$poll] as $t => $opt) {
            $by[$opt][] = $s['people'][$t] ?? '?';
        }
        return $by;
    });
}

/** Remove um participante (e os votos dele). */
function st_kick(string $token): void
{
    if (use_db()) {
        db()->prepare('DELETE FROM conto_people WHERE token = ?')->execute([$token]);
        db()->prepare('DELETE FROM conto_votes WHERE token = ?')->execute([$token]);
        return;
    }
    with_json(function (array &$s) use ($token) {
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
