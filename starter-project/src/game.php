<?php
/**
 * Monster Battle Academy
 * Sprint 1: procedurele PHP (arrays en functies), zonder classes.
 */

function startGame(): void
{
    $_SESSION['game'] = [
        'player' => [
            'name' => 'Vuurstaart',
            'hp' => 100,
            'max_hp' => 100,
            'attack' => 16,
            'defense' => 4,
            'pokemon_id' => 5
        ],
        'reserve' => [
            'name' => 'Waterplof',
            'hp' => 90,
            'max_hp' => 90,
            'attack' => 14,
            'defense' => 6,
            'pokemon_id' => 7
        ],
        'opponent' => [
            'name' => 'Steenknal',
            'hp' => 110,
            'max_hp' => 110,
            'attack' => 12,
            'defense' => 5,
            'pokemon_id' => 95
        ],
        'message' => 'Een wild Steenknal verschijnt!',
        'winner' => null,
        'log' => ['Een wild Steenknal verschijnt!']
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
        $game['winner'] = 'opponent';
        addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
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
    startGame();
}

function switchMonster(array &$game): void
{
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
        $game['winner'] = 'opponent';
        addBattleLog($game, $game['player']['name'] . ' is verslagen. ' . $game['opponent']['name'] . ' heeft gewonnen!');
    }
}

function addBattleLog(array &$game, string $message): void
{
    $game['message'] = $message;
    $game['log'][] = $message;
}
