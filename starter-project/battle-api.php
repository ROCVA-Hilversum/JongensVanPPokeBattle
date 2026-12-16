<?php
session_start();
require_once __DIR__ . '/src/game.php';
require_once __DIR__ . '/src/pokemon.php';
require_once __DIR__ . '/src/overworld.php';
require_once __DIR__ . '/src/battle-state.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function replyBattleJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    replyBattleJson(['error' => 'Ongeldige aanvraagmethode.'], 405);
}

$request = json_decode(file_get_contents('php://input'), true);
if (!is_array($request) || !isset($request['action']) || !is_string($request['action'])) {
    replyBattleJson(['error' => 'Ongeldige aanvraag.'], 400);
}
if (!isset($_SESSION['game'])) {
    replyBattleJson(['error' => 'Er is geen actieve battle.'], 409);
}

$action = $request['action'];
$game = &$_SESSION['game'];

if ($action === 'return_overworld') {
    if (($game['source'] ?? 'direct') !== 'overworld' || !isset($_SESSION['adventure']) || $game['winner'] === null) {
        replyBattleJson(['error' => 'De battle kan nog niet worden afgesloten.'], 409);
    }

    storeOverworldBattleResult($_SESSION['adventure'], $game);
    unset($_SESSION['game']);
    replyBattleJson(['view' => 'overworld']);
}

if (!in_array($action, ['attack', 'switch'], true)) {
    replyBattleJson(['error' => 'Ongeldige battle-actie.'], 400);
}
if ($game['winner'] !== null) {
    replyBattleJson(['error' => 'Deze battle is al afgelopen.'], 409);
}

$hpBefore = [];
foreach (array_merge([$game['player']], $game['reserve'] ?? []) as $member) {
    $hpBefore[(int)$member['pokemon_id']] = (int)$member['hp'];
}
$opponentHpBefore = (int)$game['opponent']['hp'];

handleAction(['action' => $action]);
$state = getBattleViewState($_SESSION['game']);
$hpAfter = [];
foreach ($state['team'] as $member) {
    $hpAfter[$member['pokemonId']] = $member['hp'];
}
$playerDamage = 0;
foreach ($hpBefore as $pokemonId => $hp) {
    $playerDamage += max(0, $hp - ($hpAfter[$pokemonId] ?? 0));
}
$state['actionResult'] = [
    'action' => $action,
    'playerDamage' => $playerDamage,
    'opponentDamage' => max(0, $opponentHpBefore - $state['opponent']['hp']),
    'status' => $state['status'],
    'message' => $state['message'],
    'battleLog' => $state['log']
];

replyBattleJson(['state' => $state]);
