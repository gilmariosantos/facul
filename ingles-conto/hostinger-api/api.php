<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

/* ---------- CORS: libera o GitHub Pages ---------- */
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (ALLOWED_ORIGIN === '*') {
    header('Access-Control-Allow-Origin: *');
} elseif ($origin !== '' && rtrim($origin, '/') === rtrim(ALLOWED_ORIGIN, '/')) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Max-Age: 86400');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$action = (string)($_GET['action'] ?? $_POST['action'] ?? 'state');

try {
    switch ($action) {

        // Perguntas (o apresentador carrega ao abrir)
        case 'config':
            out(['ok' => true, 'polls' => public_polls(), 'storage' => use_db() ? 'mysql' : 'json']);

        // Apresentação editada (pública: sem as respostas certas)
        case 'deck':
            $d = saved_deck();
            out(['ok' => true, 'deck' => $d ? ['slides' => $d['slides'], 'cover' => $d['cover'] ?? [], 'polls' => public_polls()] : null]);

        // Editor: apresentação completa, com respostas certas
        case 'deck_full':
            if (!is_presenter()) {
                out(['ok' => false, 'error' => 'forbidden'], 403);
            }
            out(['ok' => true, 'deck' => saved_deck(), 'polls' => polls()]);

        // Editor: salvar / restaurar o padrão
        case 'deck_save':
        case 'deck_reset':
            if (!is_presenter() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                out(['ok' => false, 'error' => 'forbidden'], 403);
            }
            if ($action === 'deck_reset') {
                save_deck(null);
                out(['ok' => true]);
            }
            try {
                $deck = clean_deck((array)json_decode((string)($_POST['deck'] ?? ''), true));
            } catch (InvalidArgumentException $e) {
                out(['ok' => false, 'error' => 'invalid', 'detail' => $e->getMessage()], 400);
            }
            save_deck($deck);
            out(['ok' => true, 'slides' => count($deck['slides']), 'polls' => count($deck['polls'])]);

        // Exportar resultado (apresentador)
        case 'export':
            if (!is_presenter()) {
                out(['ok' => false, 'error' => 'forbidden'], 403);
            }
            out(['ok' => true] + st_export());

        // Confere a senha do apresentador
        case 'auth':
            out(['ok' => is_presenter()], is_presenter() ? 200 : 403);

        // Estado atual (plateia e apresentador consultam a cada 1,5–2 s)
        case 'state':
            $token = (string)($_GET['token'] ?? '');
            $s     = st_get();
            $res   = ['active' => $s['active'], 'open' => $s['open'], 'reveal' => $s['reveal'],
                      'endsAt' => $s['ends_at'], 'now' => now_ms(), 'round' => $s['round'], 'lang' => $s['lang']];
            $pres  = is_presenter();
            if ($token !== '') {
                $res['nick'] = st_nick($token);   // null = precisa (re)entrar com apelido
            }
            if ($pres) {
                $res['people'] = st_people();
            }
            if ($s['active'] === 'rank') {                 // tela final: ranking
                $rank = st_ranking();
                if ($pres) {
                    $res['ranking'] = array_map(fn($r) => ['n' => $r['n'], 'pts' => $r['pts'], 'ok' => $r['ok']], $rank);
                }
                foreach ($rank as $i => $r) {
                    if ($token !== '' && $r['t'] === $token) {
                        $res['myRank'] = ['pos' => $i + 1, 'of' => count($rank), 'pts' => $r['pts'], 'ok' => $r['ok']];
                    }
                }
            }
            if ($s['active'] !== null && isset(polls()[$s['active']])) {
                $id            = $s['active'];
                $info          = st_poll_info($id, $token);
                $res['poll']   = public_poll($id, $s['lang']);
                $res['total']  = $info['total'];
                $res['myVote'] = $info['mine'];
                if ($pres || $s['reveal']) {
                    $res['counts'] = $info['counts'];
                }
                if ($pres && $s['reveal']) {
                    $res['voters'] = st_voters($id);
                }
                if ($s['reveal'] && isset(polls()[$id]['correct'])) {   // quiz: mostra a certa e os pontos
                    $res['correct'] = (int)polls()[$id]['correct'];
                    if ($token !== '') {
                        $pts = poll_points($id, st_timings()[$id] ?? null);
                        $res['myPoints'] = $pts[$token] ?? null;
                    }
                }
            }
            out($res);

        // Aluno entra com apelido
        case 'join':
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                out(['ok' => false, 'error' => 'method'], 405);
            }
            $token = (string)($_POST['token'] ?? '');
            $nick  = clean_nick((string)($_POST['nick'] ?? ''));
            if (!preg_match('/^[a-zA-Z0-9]{16,64}$/', $token)) {
                out(['ok' => false, 'error' => 'invalid'], 400);
            }
            if (mb_strlen($nick) < 2) {
                out(['ok' => false, 'error' => 'nick'], 400);
            }
            if (!st_join($token, $nick)) {
                out(['ok' => false, 'error' => 'banned'], 409);
            }
            out(['ok' => true, 'nick' => $nick, 'round' => st_get()['round']]);

        // Voto da plateia
        case 'vote':
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                out(['ok' => false, 'error' => 'method'], 405);
            }
            $token  = (string)($_POST['token'] ?? '');
            $poll   = (string)($_POST['poll'] ?? '');
            $option = filter_var($_POST['option'] ?? null, FILTER_VALIDATE_INT);
            if (!preg_match('/^[a-zA-Z0-9]{16,64}$/', $token) || !isset(polls()[$poll])
                || $option === false || $option < 0 || $option >= count(polls()[$poll]['options'])) {
                out(['ok' => false, 'error' => 'invalid'], 400);
            }
            $ok = st_vote($poll, $token, $option);
            out($ok ? ['ok' => true] : ['ok' => false, 'error' => 'closed'], $ok ? 200 : 409);

        // Controles do apresentador
        case 'control':
            if (!is_presenter()) {
                out(['ok' => false, 'error' => 'forbidden'], 403);
            }
            $cmd = (string)($_POST['cmd'] ?? '');
            if ($cmd === 'kick') {
                st_kick((string)($_POST['token'] ?? ''));
            } else {
                $secs = max(0, min(600, (int)($_POST['secs'] ?? 0)));
                st_control($cmd, (string)($cmd === 'lang' ? ($_POST['lang'] ?? 'en') : ($_POST['poll'] ?? '')), $secs);
            }
            out(['ok' => true]);

        default:
            out(['ok' => false, 'error' => 'unknown action'], 400);
    }
} catch (Throwable $e) {
    out(['ok' => false, 'error' => 'server', 'detail' => $e->getMessage()], 500);
}
