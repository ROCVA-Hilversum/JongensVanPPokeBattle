<?php
/**
 * Monster Battle Academy
 * Sprint 1: procedurele PHP (arrays en functies), zonder classes.
 */

function startGame(?array $team = null): void
{
    if ($team === null) {
        $player = [
            'name' => 'Vuurstaart',
            'hp' => 100,
            'max_hp' => 100,
            'attack' => 16,
            'defense' => 4,
            'pokemon_id' => 5
        ];
        $reserve = [
            'name' => 'Waterplof',
            'hp' => 90,
            'max_hp' => 90,
            'attack' => 14,
            'defense' => 6,
            'pokemon_id' => 7
        ];
    } else {
        $team = array_values($team);
        $player = createBattleMonster($team[0]);
        $reserve = array_map('createBattleMonster', array_slice($team, 1));
    }

    $_SESSION['game'] = [
        'player' => $player,
        'reserve' => $reserve,
        'opponent' => [
            'name' => 'Steenknal',
            'hp' => 110,
            'max_hp' => 110,
            'attack' => 12,
            'defense' => 5,
            'pokemon_id' => 95,
            'level' => 50,
            'types' => ['rock', 'ground'],
            'stats' => ['attack' => 45, 'defense' => 120, 'specialAttack' => 30, 'specialDefense' => 45],
            'moves' => [
                ['name' => 'Rock Throw', 'type' => 'Rock', 'power' => 50, 'accuracy' => 90, 'category' => 'physical', 'pp' => 15, 'effect' => null],
                ['name' => 'Bulldoze', 'type' => 'Ground', 'power' => 60, 'accuracy' => 100, 'category' => 'physical', 'pp' => 20, 'effect' => 'May lower the target’s Speed.'],
                ['name' => 'Tackle', 'type' => 'Normal', 'power' => 40, 'accuracy' => 100, 'category' => 'physical', 'pp' => 35, 'effect' => null],
                ['name' => 'Rock Slide', 'type' => 'Rock', 'power' => 75, 'accuracy' => 90, 'category' => 'physical', 'pp' => 10, 'effect' => 'May make the target flinch.']
            ]
        ],
        'message' => 'Een wild Steenknal verschijnt!',
        'winner' => null,
        'log' => ['Een wild Steenknal verschijnt!']
    ];
}

function createBattleMonster(array $pokemon): array
{
    $hp = (int)$pokemon['stats']['hp'];

    return [
        'name' => (string)$pokemon['name'],
        'hp' => $hp,
        'max_hp' => $hp,
        'attack' => (int)$pokemon['stats']['attack'],
        'defense' => (int)$pokemon['stats']['defense'],
        'pokemon_id' => (int)$pokemon['pokedexNumber'],
        'level' => 50,
        'types' => $pokemon['types'],
        'stats' => $pokemon['stats'],
        'moves' => $pokemon['moves']
    ];
}

function handleAction(array $formData): void
{
    $action = isset($formData['action']) ? (string)$formData['action'] : '';

    if ($action === 'reset') {
        resetGame();
        return;
    }

    if (!isset($_SESSION['game'])) {
        startGame();
    }

    $game = &$_SESSION['game'];

    if ($game['winner'] !== null) {
        addBattleLog($game, 'Het gevecht is afgelopen. Kies Opnieuw om nog eens te spelen.');
        return;
    }

    if ($action === 'switch') {
        switchMonster($game);
        return;
    }

    if (isDefeated($game['player'])) {
        addBattleLog($game, $game['player']['name'] . ' is verslagen. Kies Wisselen om een teamgenoot in te zetten.');
        return;
    }

    if ($action !== 'attack') {
        addBattleLog($game, 'Kies een geldige actie.');
        return;
    }

    $moveIndex = isset($formData['move_index']) ? filter_var($formData['move_index'], FILTER_VALIDATE_INT) : false;
    if ($moveIndex === false || !isset($game['player']['moves'][$moveIndex])) {
        $moveIndex = 0;
        foreach ($game['player']['moves'] as $index => $candidateMove) {
            if ($candidateMove['category'] !== 'status') {
                $moveIndex = $index;
                break;
            }
        }
    }

    $move = $game['player']['moves'][$moveIndex];
    $result = calculateMoveDamage($game['player'], $game['opponent'], $move);
    if (!$result['hit']) {
        addBattleLog($game, $game['player']['name'] . ' gebruikt ' . $move['name'] . ', maar mist!');
    } elseif ($move['category'] === 'status') {
        $effect = isset($move['effect']) && $move['effect'] !== null ? ' Effect: ' . $move['effect'] : '';
        addBattleLog($game, $game['player']['name'] . ' gebruikt ' . $move['name'] . '.' . $effect);
    } else {
        $damage = $result['damage'];
        $game['opponent']['hp'] = max(0, (int)$game['opponent']['hp'] - $damage);
        $effectivenessMessage = $result['effectiveness'] === 0.0
            ? ' Het heeft geen effect.'
            : ($result['effectiveness'] > 1.0 ? ' Het is super effectief!' : ($result['effectiveness'] < 1.0 ? ' Het is niet erg effectief.' : ''));
        addBattleLog($game, $game['player']['name'] . ' gebruikt ' . $move['name'] . ' en doet ' . $damage . ' schade!' . $effectivenessMessage);
    }

    if (isDefeated($game['opponent'])) {
        $game['winner'] = 'player';
        addBattleLog($game, $game['opponent']['name'] . ' is verslagen. Jij hebt gewonnen!');
        return;
    }

    performOpponentAttack($game);
}

function calculateMoveDamage(array $attacker, array $defender, array $move): array
{
    $accuracy = $move['accuracy'] ?? 100;
    if ($accuracy !== null && random_int(1, 100) > $accuracy) {
        return ['hit' => false, 'damage' => 0, 'effectiveness' => 1.0];
    }

    if ($move['category'] === 'status' || $move['power'] === null) {
        return ['hit' => true, 'damage' => 0, 'effectiveness' => 1.0];
    }

    $effectiveness = getTypeEffectiveness($move['type'], $defender['types'] ?? []);
    if ($effectiveness === 0.0) {
        return ['hit' => true, 'damage' => 0, 'effectiveness' => 0.0];
    }

    $attackStat = $move['category'] === 'physical' ? 'attack' : 'specialAttack';
    $defenseStat = $move['category'] === 'physical' ? 'defense' : 'specialDefense';
    $attack = (int)($attacker['stats'][$attackStat] ?? $attacker['attack'] ?? 10);
    $defense = max(1, (int)($defender['stats'][$defenseStat] ?? $defender['defense'] ?? 1));
    $level = (int)($attacker['level'] ?? 50);
    $baseDamage = (int)floor((floor((2 * $level / 5 + 2) * $move['power'] * $attack / $defense) / 50) + 2);
    $stab = in_array(strtolower($move['type']), array_map('strtolower', $attacker['types'] ?? []), true) ? 1.5 : 1.0;
    $randomFactor = random_int(85, 100) / 100;
    $damage = max(1, (int)floor($baseDamage * $stab * $effectiveness * $randomFactor));

    return ['hit' => true, 'damage' => $damage, 'effectiveness' => $effectiveness];
}

function performOpponentAttack(array &$game): void
{
    $moves = $game['opponent']['moves'] ?? [];
    if ($moves === []) {
        addBattleLog($game, $game['opponent']['name'] . ' kan geen aanval uitvoeren.');
        return;
    }

    $move = $moves[array_rand($moves)];
    $result = calculateMoveDamage($game['opponent'], $game['player'], $move);
    if ($move['category'] === 'status' || !$result['hit'] || $result['effectiveness'] === 0.0) {
        addBattleLog($game, $game['opponent']['name'] . ' gebruikt ' . $move['name'] . ', maar doet geen schade.');
    } else {
        $damage = $result['damage'];
        $game['player']['hp'] = max(0, (int)$game['player']['hp'] - $damage);
        $effectivenessMessage = $result['effectiveness'] > 1.0
            ? ' Het is super effectief!'
            : ($result['effectiveness'] < 1.0 ? ' Het is niet erg effectief.' : '');
        addBattleLog($game, $game['opponent']['name'] . ' gebruikt ' . $move['name'] . ' en doet ' . $damage . ' schade!' . $effectivenessMessage);
    }

    if (isDefeated($game['player'])) {
        if (hasAvailableReserve($game)) {
            addBattleLog($game, $game['player']['name'] . ' is verslagen. Kies Wisselen om door te gaan.');
        } else {
            $game['winner'] = 'opponent';
            addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
        }
    }
}

function isDefeated(array $monster): bool
{
    return (int)($monster['hp'] ?? 0) <= 0;
}

function resetGame(): void
{
    unset($_SESSION['game']);
}

function hasAvailableReserve(array $game): bool
{
    if (!isset($game['reserve'])) {
        return false;
    }

    foreach ($game['reserve'] as $reserve) {
        if (is_array($reserve) && !isDefeated($reserve)) {
            return true;
        }
    }

    return false;
}

function switchMonster(array &$game): void
{
    if (isset($game['reserve'][0]) && is_array($game['reserve'][0])) {
        $reserveCount = count($game['reserve']);
        $nextIndex = null;
        for ($index = 0; $index < $reserveCount; $index++) {
            $candidate = array_shift($game['reserve']);
            if ($nextIndex === null && !isDefeated($candidate)) {
                $nextIndex = $candidate;
            } else {
                $game['reserve'][] = $candidate;
            }
        }

        if ($nextIndex === null) {
            addBattleLog($game, 'Er is geen reserve-monster beschikbaar.');
            return;
        }

        $oldPlayer = $game['player'];
        $game['player'] = $nextIndex;
        $game['reserve'][] = $oldPlayer;
        addBattleLog($game, $game['player']['name'] . ' komt in de arena!');

        performOpponentAttack($game);
        return;
    }

    if (!isset($game['reserve'])) {
        addBattleLog($game, 'Er is geen reserve-monster beschikbaar.');
        return;
    }

    if (isDefeated($game['reserve'])) {
        addBattleLog($game, $game['reserve']['name'] . ' is verslagen en kan niet wisselen.');
        return;
    }

    $oldPlayer = $game['player'];
    $game['player'] = $game['reserve'];
    $game['reserve'] = $oldPlayer;
    addBattleLog($game, $game['player']['name'] . ' komt in de arena!');

    performOpponentAttack($game);
}

function addBattleLog(array &$game, string $message): void
{
    $game['message'] = $message;
    $game['log'][] = $message;
}
