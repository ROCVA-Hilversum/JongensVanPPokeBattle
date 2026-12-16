<?php
session_start();
require_once __DIR__ . '/src/game.php';
require_once __DIR__ . '/src/pokemon.php';
require_once __DIR__ . '/src/overworld.php';
require_once __DIR__ . '/src/battle-state.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function replyOverworldJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit;
}

if (!isset($_SESSION['adventure']) || isset($_SESSION['game'])) {
    replyOverworldJson(['error' => 'Er is geen actieve overworld.'], 409);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['state'])) {
    $adventure = $_SESSION['adventure'];
    $team = array_map(static fn(array $pokemon): array => [
        'id' => $pokemon['id'],
        'name' => $pokemon['name'],
        'hp' => (int)$pokemon['currentHp'],
        'maxHp' => (int)$pokemon['stats']['hp']
    ], $adventure['team']);

    replyOverworldJson([
        'map' => getOverworldTileMap(),
        'legend' => getOverworldTileLegend(),
        'player' => $adventure['player'],
        'trainers' => getVisibleOverworldTrainers($adventure),
        'team' => $team,
        'steps' => (int)$adventure['player']['steps'],
        'lastResult' => $adventure['lastResult'] ?? null,
        'pendingBattle' => is_array($adventure['pendingBattle'])
            ? [
                'kind' => $adventure['pendingBattle']['kind'],
                'pokemon' => [
                    'name' => $adventure['pendingBattle']['pokemon']['name'],
                    'level' => 50
                ],
                'trainer' => $adventure['pendingBattle']['trainer'],
                'slot' => $adventure['pendingBattle']['slot']
            ]
            : null
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    replyOverworldJson(['error' => 'Ongeldige aanvraagmethode.'], 405);
}

$request = json_decode(file_get_contents('php://input'), true);
if (!is_array($request) || !isset($request['action']) || !is_string($request['action'])) {
    replyOverworldJson(['error' => 'Ongeldige aanvraag.'], 400);
}

$adventure = &$_SESSION['adventure'];
if ($adventure['pendingBattle'] !== null && $request['action'] !== 'start-battle' && $request['action'] !== 'cancel-dialog') {
    replyOverworldJson(['error' => 'Bevestig of sluit eerst de ontmoeting.'], 409);
}

if ($request['action'] === 'step') {
    $x = filter_var($request['x'] ?? null, FILTER_VALIDATE_INT);
    $y = filter_var($request['y'] ?? null, FILTER_VALIDATE_INT);
    $direction = $request['direction'] ?? '';
    $player = $adventure['player'];
    $map = getOverworldTileMap();
    if ($x === false || $y === false || abs($x - $player['x']) + abs($y - $player['y']) !== 1
        || $x < 0 || $x >= $map['width'] || $y < 0 || $y >= $map['height']
        || !in_array($direction, ['up', 'down', 'left', 'right'], true)) {
        replyOverworldJson(['error' => 'Ongeldige stap.'], 400);
    }

    foreach (getVisibleOverworldTrainers($adventure) as $trainer) {
        if ($trainer['x'] === $x && $trainer['y'] === $y) {
            replyOverworldJson(['error' => 'Er staat een trainer op die tegel.'], 409);
        }
    }
    $terrain = $map['layers']['ground'][$y][$x];
    if ($map['layers']['collision'][$y][$x] === 1) {
        replyOverworldJson(['error' => 'Die tegel is niet begaanbaar.'], 409);
    }

    $adventure['player'] = [
        'x' => $x,
        'y' => $y,
        'direction' => $direction,
        'steps' => (int)$player['steps'] + 1
    ];
    $response = ['ok' => true, 'terrain' => $terrain];

    if ($terrain === 'h') {
        foreach ($adventure['team'] as &$pokemon) {
            $pokemon['currentHp'] = (int)$pokemon['stats']['hp'];
        }
        unset($pokemon);
        $response['healed'] = true;
        $response['message'] = 'Het Pokémon Center heeft je team volledig genezen!';
    } elseif ($terrain === 'd') {
        $response['message'] = 'De Poké Mart heeft vandaag geen voorraad.';
    } elseif ($terrain === 'g' && random_int(1, 100) <= 14) {
        $pokemon = chooseAdventurePokemon($adventure);
        $adventure['pendingBattle'] = [
            'kind' => 'wild',
            'pokemon' => $pokemon,
            'trainer' => null,
            'slot' => null
        ];
        $response['encounter'] = [
            'kind' => 'wild',
            'pokemon' => ['name' => $pokemon['name'], 'level' => 50]
        ];
    }

    replyOverworldJson($response);
}

if ($request['action'] === 'interact') {
    $x = filter_var($request['x'] ?? null, FILTER_VALIDATE_INT);
    $y = filter_var($request['y'] ?? null, FILTER_VALIDATE_INT);
    $player = $adventure['player'];
    if ($x === false || $y === false || abs($x - $player['x']) + abs($y - $player['y']) !== 1) {
        replyOverworldJson(['error' => 'Er is geen interactief object voor je.'], 400);
    }

    foreach (getOverworldTileMap()['layers']['interactables'] as $object) {
        if ($object['x'] !== $x || $object['y'] !== $y) {
            continue;
        }

        if ($object['type'] === 'clinic') {
            foreach ($adventure['team'] as &$pokemon) {
                $pokemon['currentHp'] = (int)$pokemon['stats']['hp'];
            }
            unset($pokemon);
            replyOverworldJson(['ok' => true, 'healed' => true, 'message' => 'Het Pokémon Center heeft je team volledig genezen!']);
        }
        if ($object['type'] === 'shop') {
            replyOverworldJson(['ok' => true, 'message' => 'De Poké Mart heeft vandaag geen voorraad.']);
        }
        if ($object['type'] === 'sign') {
            replyOverworldJson(['ok' => true, 'message' => 'Route 01 · Volg het pad naar het oosten.']);
        }
    }

    replyOverworldJson(['error' => 'Er staat geen interactief object op die tegel.'], 404);
}

if ($request['action'] === 'trainer') {
    $slot = filter_var($request['slot'] ?? null, FILTER_VALIDATE_INT);
    $visibleTrainers = getVisibleOverworldTrainers($adventure);
    if ($slot === false || !isset($visibleTrainers[$slot])) {
        replyOverworldJson(['error' => 'Deze trainer is niet beschikbaar.'], 400);
    }

    $roster = array_values(array_filter(
        getOverworldTrainerRoster(),
        static fn(array $trainer): bool => $trainer['id'] !== ($adventure['lastTrainerId'] ?? null)
    ));
    $trainer = $roster[array_rand($roster)];
    $pokemon = chooseAdventurePokemon($adventure);
    $adventure['lastTrainerId'] = $trainer['id'];
    $adventure['pendingBattle'] = [
        'kind' => 'trainer',
        'pokemon' => $pokemon,
        'trainer' => $trainer,
        'slot' => $slot
    ];

    replyOverworldJson([
        'encounter' => [
            'kind' => 'trainer',
            'trainer' => $trainer,
            'pokemon' => ['name' => $pokemon['name'], 'level' => 50],
            'slot' => $slot
        ]
    ]);
}

if ($request['action'] === 'cancel-dialog') {
    $adventure['pendingBattle'] = null;
    replyOverworldJson(['ok' => true]);
}

if ($request['action'] === 'start-battle') {
    $pending = $adventure['pendingBattle'];
    if (!is_array($pending) || !isset($pending['pokemon'])) {
        replyOverworldJson(['error' => 'Er is geen gevecht klaar om te starten.'], 409);
    }

    $team = $adventure['team'];
    $activeIndex = null;
    foreach ($team as $index => $pokemon) {
        if ((int)$pokemon['currentHp'] > 0) {
            $activeIndex = $index;
            break;
        }
    }
    if ($activeIndex === null) {
        replyOverworldJson(['error' => 'Je team heeft geen HP meer. Ga naar het herstelhuisje op de kaart.'], 409);
    }

    $team = array_merge(array_slice($team, $activeIndex), array_slice($team, 0, $activeIndex));
    $opponent = createAdventureOpponent($pending['pokemon'], $pending['kind'], $pending['trainer']);
    startGame($team, $opponent);
    $_SESSION['game']['source'] = 'overworld';
    $_SESSION['game']['log'] = $pending['kind'] === 'trainer'
        ? [$pending['trainer']['name'] . ' daagt je uit met ' . $pending['pokemon']['name'] . '!']
        : ['Een wilde ' . $pending['pokemon']['name'] . ' verschijnt!'];
    $_SESSION['game']['message'] = $_SESSION['game']['log'][0];
    $_SESSION['game']['player']['hp'] = (int)$team[0]['currentHp'];
    foreach ($_SESSION['game']['reserve'] as $index => &$reserve) {
        $reserve['hp'] = (int)$team[$index + 1]['currentHp'];
    }
    unset($reserve);
    $adventure['pendingBattle'] = null;
    replyOverworldJson(['ok' => true, 'state' => getBattleViewState($_SESSION['game'])]);
}

replyOverworldJson(['error' => 'Onbekende actie.'], 400);
