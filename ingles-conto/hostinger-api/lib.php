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
        reveal TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS conto_votes (
        poll VARCHAR(20) NOT NULL,
        token VARCHAR(64) NOT NULL,
        opt TINYINT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (poll, token)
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
    return ['active' => null, 'open' => false, 'reveal' => false, 'votes' => $votes];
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

/** ['active' => ?string, 'open' => bool, 'reveal' => bool] */
function st_get(): array
{
    if (use_db()) {
        $r = db()->query('SELECT active, is_open, reveal FROM conto_state WHERE id = 1')->fetch();
        return ['active' => $r['active'], 'open' => (bool)$r['is_open'], 'reveal' => (bool)$r['reveal']];
    }
    return with_json(fn(array &$s) => ['active' => $s['active'], 'open' => $s['open'], 'reveal' => $s['reveal']]);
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
        $st = $pdo->query('SELECT active, is_open FROM conto_state WHERE id = 1 FOR UPDATE')->fetch();
        if ($st['active'] !== $poll || !$st['is_open']) {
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
        if ($s['active'] !== $poll || !$s['open']) {
            return false;
        }
        $s['votes'][$poll][$token] = $opt;
        return true;
    }, true);
}

/** Comandos do apresentador. */
function st_control(string $cmd, string $poll): void
{
    if (use_db()) {
        $pdo = db();
        switch ($cmd) {
            case 'activate':
                if (isset(POLLS[$poll])) {
                    $q = $pdo->prepare('UPDATE conto_state SET active = ?, is_open = 1, reveal = 0 WHERE id = 1 AND (active IS NULL OR active <> ?)');
                    $q->execute([$poll, $poll]);
                }
                break;
            case 'open':   $pdo->exec('UPDATE conto_state SET is_open = 1, reveal = 0 WHERE id = 1'); break;
            case 'close':  $pdo->exec('UPDATE conto_state SET is_open = 0 WHERE id = 1'); break;
            case 'reveal': $pdo->exec('UPDATE conto_state SET reveal = 1, is_open = 0 WHERE id = 1'); break;
            case 'hide':   $pdo->exec('UPDATE conto_state SET reveal = 0 WHERE id = 1'); break;
            case 'reset':
                $pdo->exec('DELETE FROM conto_votes');
                $pdo->exec('UPDATE conto_state SET active = NULL, is_open = 0, reveal = 0 WHERE id = 1');
                break;
        }
        return;
    }
    with_json(function (array &$s) use ($cmd, $poll) {
        switch ($cmd) {
            case 'activate':
                if (isset(POLLS[$poll]) && $s['active'] !== $poll) {
                    $s['active'] = $poll; $s['open'] = true; $s['reveal'] = false;
                }
                break;
            case 'open':   $s['open'] = true; $s['reveal'] = false; break;
            case 'close':  $s['open'] = false; break;
            case 'reveal': $s['reveal'] = true; $s['open'] = false; break;
            case 'hide':   $s['reveal'] = false; break;
            case 'reset':  $s = json_default(); break;
        }
    }, true);
}

function is_presenter(): bool
{
    $key = (string)($_GET['key'] ?? $_POST['key'] ?? '');
    return $key !== '' && hash_equals(PRESENTER_KEY, $key);
}
