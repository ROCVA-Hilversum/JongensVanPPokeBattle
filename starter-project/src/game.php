<?php
/**
 * Monster Battle Academy
 * Sprint 1: procedurele PHP (arrays en functies), zonder classes.
 */

function startGame(?array $team = null, ?array $opponent = null): void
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

    $opponent ??= [
        'name' => 'Steenknal',
        'hp' => 110,
        'max_hp' => 110,
        'attack' => 12,
        'defense' => 5,
        'pokemon_id' => 95
    ];

    $_SESSION['game'] = [
        'player' => $player,
        'reserve' => $reserve,
        'opponent' => $opponent,
        'message' => 'Een wild Steenknal verschijnt!',
        'winner' => null,
        'source' => 'direct',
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

    $damage = calculateDamage($game['player'], $game['opponent']);
    $game['opponent']['hp'] = max(0, (int)$game['opponent']['hp'] - $damage);
    addBattleLog($game, $game['player']['name'] . ' valt aan en doet ' . $damage . ' schade!');

    if (isDefeated($game['opponent'])) {
        $game['winner'] = 'player';
        addBattleLog($game, $game['opponent']['name'] . ' is verslagen. Jij hebt gewonnen!');
        return;
    }

    $counterDamage = calculateDamage($game['opponent'], $game['player']);
    $game['player']['hp'] = max(0, (int)$game['player']['hp'] - $counterDamage);
    addBattleLog($game, $game['opponent']['name'] . ' slaat terug en doet ' . $counterDamage . ' schade!');

    if (isDefeated($game['player'])) {
        if (hasAvailableReserve($game)) {
            addBattleLog($game, $game['player']['name'] . ' is verslagen. Kies Wisselen om door te gaan.');
        } else {
            $game['winner'] = 'opponent';
            addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
        }
    }
}

function calculateDamage(array $attacker, array $defender): int
{
    $attack = (int)($attacker['attack'] ?? 10);
    $defense = (int)($defender['defense'] ?? 0);
    $variation = random_int(-3, 3);

    return max(1, $attack + $variation - $defense);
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

        $counterDamage = calculateDamage($game['opponent'], $game['player']);
        $game['player']['hp'] = max(0, (int)$game['player']['hp'] - $counterDamage);
        addBattleLog($game, $game['opponent']['name'] . ' gebruikt de wisselbeurt voor ' . $counterDamage . ' schade!');

        if (isDefeated($game['player'])) {
            if (hasAvailableReserve($game)) {
                addBattleLog($game, $game['player']['name'] . ' is verslagen. Kies Wisselen om door te gaan.');
            } else {
                $game['winner'] = 'opponent';
                addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
            }
        }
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

    $counterDamage = calculateDamage($game['opponent'], $game['player']);
    $game['player']['hp'] = max(0, (int)$game['player']['hp'] - $counterDamage);
    addBattleLog($game, $game['opponent']['name'] . ' gebruikt de wisselbeurt voor ' . $counterDamage . ' schade!');

    if (isDefeated($game['player'])) {
        if (hasAvailableReserve($game)) {
            addBattleLog($game, $game['player']['name'] . ' is verslagen. Kies Wisselen om door te gaan.');
        } else {
            $game['winner'] = 'opponent';
            addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
        }
    }
}

function addBattleLog(array &$game, string $message): void
{
    $game['message'] = $message;
    $game['log'][] = $message;
}
